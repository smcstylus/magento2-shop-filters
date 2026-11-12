<?php
/**
 * SMCstylus_ShopFilters – add to wishlist through AJAX (POST), the page stays where it is.
 *
 * Answers (shop-filters.js onActionClick):
 * - {success: true}: added.
 * - {success: false}: nothing was added (bad form key, guest, wishlist off, unknown product, or Magento refused the
 *   product): the widget submits the stock data-post form, which shows Magento's own page or message.
 * - {success: false, handled: true, added: bool}: an unexpected error (logged, error message queued). The product may
 *   already be in the wishlist, so the widget must not retry through the stock form (that would add it twice);
 *   added = true when the item was saved before the error.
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
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Data\Form\FormKey\Validator;
use Magento\Framework\DataObject;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Event\ManagerInterface as EventManager;
use Magento\Framework\Message\ManagerInterface as MessageManager;
use Magento\Framework\UrlInterface;
use Magento\Wishlist\Controller\WishlistProviderInterface;
use Magento\Wishlist\Helper\Data as WishlistHelper;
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
     * @param MessageManager $messageManager
     * @param EventManager $eventManager
     * @param UrlInterface $url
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
        private readonly MessageManager $messageManager,
        private readonly EventManager $eventManager,
        private readonly UrlInterface $url,
        private readonly LoggerManager $loggerManager
    ) {
    }

    /**
     * @return \Magento\Framework\Controller\Result\Json
     */
    public function execute()
    {
        $json = $this->jsonFactory->create();
        if (!$this->formKeyValidator->validate($this->request) || !$this->wishlistHelper->isAllow()) {
            return $json->setData(['success' => false]);
        }
        if (!$this->customerSession->isLoggedIn()) {
            return $json->setData(['success' => false, 'redirect' => $this->url->getUrl('customer/account/login')]);
        }
        $wishlist = $this->wishlistProvider->getWishlist();
        try {
            $product = $this->productRepository->getById((int)$this->request->getParam('product'));
        } catch (NoSuchEntityException) {
            $product = null;
        }
        if (!$wishlist || !$product || !$product->isVisibleInCatalog()) {
            return $json->setData(['success' => false]);
        }
        $added = false;
        try {
            $item = $wishlist->addNewItem($product, new DataObject(['product' => (int)$product->getId()]));
            if (is_string($item)) {
                throw new LocalizedException(__($item));
            }
            $added = true;
            if ($wishlist->isObjectNew()) {
                $wishlist->save();
            }
            $this->eventManager->dispatch(
                'wishlist_add_product',
                ['wishlist' => $wishlist, 'product' => $product, 'item' => $item]
            );
            $this->wishlistHelper->calculate();
            $this->messageManager->addComplexSuccessMessage(
                'addProductSuccessMessage',
                ['product_name' => $product->getName(), 'referer' => $this->url->getUrl('wishlist')]
            );
        } catch (\Throwable $e) {
            if (!$added && $e instanceof LocalizedException) {
                return $json->setData(['success' => false]); // refused by Magento, nothing saved
            }
            $this->loggerManager->getForModule('SMCstylus_ShopFilters')->error(
                'AJAX wishlist add failed: ' . $e->getMessage(),
                ['product' => (int)$product->getId(), 'added' => $added, 'exception' => $e]
            );
            $this->messageManager->addErrorMessage(__('We can\'t add the item to Wish List right now.'));
            return $json->setData(['success' => false, 'handled' => true, 'added' => $added]);
        }
        return $json->setData(['success' => true]);
    }
}
