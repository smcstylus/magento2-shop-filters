<?php
/**
 * SMCstylus_ShopFilters – JSON for the storefront widget (data-mage-init of the filter content).
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-shop-filters
 */
declare(strict_types=1);

namespace SMCstylus\ShopFilters\Block\Navigation;

use Magento\Catalog\Model\Layer\Resolver;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use Magento\Wishlist\Helper\Data as WishlistHelper;
use SMCstylus\ShopFilters\Model\Config as ModuleConfig;

class Config extends Template
{
    /** Sections that are open from the start, next to the applied filters. */
    private const OPEN_BY_DEFAULT = ['cat', 'size', 'color', 'price'];

    /**
     * @param Context $context
     * @param Resolver $layerResolver
     * @param ModuleConfig $config
     * @param Json $json
     * @param WishlistHelper $wishlistHelper
     * @param array $data
     */
    public function __construct(
        Context $context,
        private readonly Resolver $layerResolver,
        private readonly ModuleConfig $config,
        private readonly Json $json,
        private readonly WishlistHelper $wishlistHelper,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    public function getJson(): string
    {
        $codes = self::OPEN_BY_DEFAULT;
        foreach ($this->layerResolver->get()->getState()->getFilters() as $item) {
            $codes[] = (string)$item->getFilter()->getRequestVar();
        }
        return $this->json->serialize([
            'ajax' => $this->config->isAjax(),
            'ajaxWishlist' => $this->config->isAjaxWishlist(),
            'wishlistActive' => $this->wishlistHelper->isAllow(), // off: the heart keeps Magento's own flow
            'infiniteMode' => $this->config->getInfiniteMode(),
            'keepScroll' => $this->config->isKeepScroll(),
            'drawer' => $this->config->isMobileDrawer() ? [
                'open' => (string)__('Filters'),
                'close' => (string)__('Close'),
                'apply' => (string)__('Show results'),
            ] : null,
            'activeItems' => array_values(array_unique($codes)),
        ]);
    }
}
