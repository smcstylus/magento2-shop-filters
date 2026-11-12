<?php
/**
 * SMCstylus_ShopFilters – add to the compare list through AJAX (POST), the page stays where it is.
 *
 * Answers {success: true} when added, {success: false} otherwise; any error is logged and answered as a failure, then
 * the widget submits the stock data-post form. Adding a product to the compare list twice keeps one row, so that retry
 * is safe (unlike the wishlist, where it would raise the quantity).
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-shop-filters
 */
declare(strict_types=1);

namespace SMCstylus\ShopFilters\Controller\Ajax;

use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Helper\Product\Compare as CompareHelper;
use Magento\Catalog\Model\Product\Compare\ListCompare;
use Magento\Catalog\ViewModel\Product\Checker\AddToCompareAvailability;
use Magento\Customer\Model\Session;
use Magento\Customer\Model\Visitor;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Data\Form\FormKey\Validator;
use Magento\Framework\Event\ManagerInterface as EventManager;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Message\ManagerInterface as MessageManager;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\StoreManagerInterface;
use SMCstylus\MainCore\Logger\LoggerManager;

class Compare implements HttpPostActionInterface
{
    /**
     * @param RequestInterface $request
     * @param JsonFactory $jsonFactory
     * @param Validator $formKeyValidator
     * @param Session $customerSession
     * @param Visitor $visitor
     * @param ListCompare $listCompare
     * @param AddToCompareAvailability $availability
     * @param ProductRepositoryInterface $productRepository
     * @param CompareHelper $compareHelper
     * @param StoreManagerInterface $storeManager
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
        private readonly Visitor $visitor,
        private readonly ListCompare $listCompare,
        private readonly AddToCompareAvailability $availability,
        private readonly ProductRepositoryInterface $productRepository,
        private readonly CompareHelper $compareHelper,
        private readonly StoreManagerInterface $storeManager,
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
        if (!$this->formKeyValidator->validate($this->request)
            || !($this->visitor->getId() || $this->customerSession->isLoggedIn())
        ) {
            return $json->setData(['success' => false]);
        }
        try {
            $product = $this->productRepository->getById(
                (int)$this->request->getParam('product'),
                false,
                (int)$this->storeManager->getStore()->getId()
            );
        } catch (NoSuchEntityException) {
            return $json->setData(['success' => false]);
        }
        if (!$this->availability->isAvailableForCompare($product)) {
            return $json->setData(['success' => false]);
        }
        try {
            $this->listCompare->addProduct($product);
            $this->messageManager->addComplexSuccessMessage(
                'addCompareSuccessMessage',
                [
                    'product_name' => htmlspecialchars((string)$product->getName(), ENT_QUOTES),
                    'compare_list_url' => $this->url->getUrl('catalog/product_compare')
                ]
            );
            $this->eventManager->dispatch('catalog_product_compare_add_product', ['product' => $product]);
            $this->compareHelper->calculate();
        } catch (\Throwable $e) {
            $this->loggerManager->getForModule('SMCstylus_ShopFilters')->error(
                'AJAX compare add failed: ' . $e->getMessage(),
                ['product' => (int)$product->getId(), 'exception' => $e]
            );
            return $json->setData(['success' => false]);
        }
        return $json->setData(['success' => true]);
    }
}
