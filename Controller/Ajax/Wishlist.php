<?php
/**
 * SMCstylus_ShopFilters – heart toggle through AJAX (POST): adds the product to the wishlist, or removes it with
 * remove=1; the page stays where it is.
 *
 * Answers (wishlist-state.js):
 * - {success: true}: the product is in the wishlist (add) or no longer in it (remove). Adding a product that is already
 *   there changes nothing (the stock add would raise its quantity).
 * - {success: false, login: true}: guest or expired session.
 * - {success: false, message}: nothing changed (bad form key, wishlist off, unknown product, Magento refused it, or an
 *   unexpected error, which is logged).
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-shop-filters
 */
declare(strict_types=1);

namespace SMCstylus\ShopFilters\Controller\Ajax;

use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Customer\Model\Session;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Data\Form\FormKey\Validator;
use Magento\Framework\DataObject;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Event\ManagerInterface as EventManager;
use Magento\Wishlist\Controller\WishlistProviderInterface;
use Magento\Wishlist\Helper\Data as WishlistHelper;
use Magento\Wishlist\Model\Wishlist as WishlistModel;
use SMCstylus\MainCore\Logger\LoggerManager;

class Wishlist implements HttpPostActionInterface
{
    /**
     * @param RequestInterface $request
     * @param JsonFactory $jsonFactory
     * @param Validator $formKeyValidator
     * @param Session $customerSession
     * @param WishlistProviderInterface $wishlistProvider
     * @param ProductRepositoryInterface $productRepository
     * @param WishlistHelper $wishlistHelper
     * @param EventManager $eventManager
     * @param LoggerManager $loggerManager
     */
    public function __construct(
        private readonly RequestInterface $request,
        private readonly JsonFactory $jsonFactory,
        private readonly Validator $formKeyValidator,
        private readonly Session $customerSession,
        private readonly WishlistProviderInterface $wishlistProvider,
        private readonly ProductRepositoryInterface $productRepository,
        private readonly WishlistHelper $wishlistHelper,
        private readonly EventManager $eventManager,
        private readonly LoggerManager $loggerManager
    ) {
    }

    /**
     * @return Json
     */
    public function execute()
    {
        $json = $this->jsonFactory->create();
        if (!$this->customerSession->isLoggedIn()) {
            return $json->setData(['success' => false, 'login' => true]);
        }
        $wishlist = $this->wishlistHelper->isAllow() && $this->formKeyValidator->validate($this->request)
            ? $this->wishlistProvider->getWishlist()
            : null;
        $productId = (int)$this->request->getParam('product');
        if (!$wishlist || $productId <= 0) {
            return $this->failed($json);
        }
        $remove = (bool)$this->request->getParam('remove');
        try {
            $items = $this->items($wishlist, $productId);
            if ($remove) {
                foreach ($items as $item) {
                    $item->delete();
                }
            } elseif (!count($items)) {
                $failure = $this->add($wishlist, $productId);
                if ($failure !== null) {
                    return $this->failed($json, $failure);
                }
            }
            $this->wishlistHelper->calculate();
        } catch (\Throwable $e) {
            $this->loggerManager->getForModule('SMCstylus_ShopFilters')->error(
                'AJAX wishlist ' . ($remove ? 'remove' : 'add') . ' failed: ' . $e->getMessage(),
                ['product' => $productId, 'exception' => $e]
            );
            return $this->failed($json);
        }
        return $json->setData(['success' => true]);
    }

    /**
     * @param WishlistModel $wishlist
     * @param int $productId
     * @return \Magento\Wishlist\Model\ResourceModel\Item\Collection
     */
    private function items(WishlistModel $wishlist, int $productId)
    {
        // main_table: the collection joins the category index, which has a product_id column too
        return $wishlist->getItemCollection()->addFieldToFilter('main_table.product_id', $productId);
    }

    /**
     * @param WishlistModel $wishlist
     * @param int $productId
     * @return string|null why Magento refused the product, null when it was added
     * @throws \Exception
     */
    private function add(WishlistModel $wishlist, int $productId): ?string
    {
        try {
            $product = $this->productRepository->getById($productId);
        } catch (NoSuchEntityException) {
            return '';
        }
        if (!$product->isVisibleInCatalog()) {
            return '';
        }
        try {
            $item = $wishlist->addNewItem($product, new DataObject(['product' => $productId]));
        } catch (LocalizedException $e) {
            return $e->getMessage();
        }
        if (is_string($item)) {
            return $item;
        }
        if ($wishlist->isObjectNew()) {
            $wishlist->save();
        }
        $this->eventManager->dispatch(
            'wishlist_add_product',
            ['wishlist' => $wishlist, 'product' => $product, 'item' => $item]
        );
        return null;
    }

    private function failed(Json $json, string $message = ''): Json
    {
        return $json->setData([
            'success' => false,
            'message' => $message !== '' ? $message : (string)__('We can\'t update your wish list right now.'),
        ]);
    }
}
