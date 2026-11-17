<?php
/**
 * SMCstylus_ShopFilters – options of the heart script on every page (same for every visitor, so the page cache keeps
 * it); nothing when the wishlist is off.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-shop-filters
 */
declare(strict_types=1);

namespace SMCstylus\ShopFilters\Block;

use Magento\Framework\Serialize\Serializer\Json;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use Magento\Wishlist\Helper\Data as WishlistHelper;
use SMCstylus\ShopFilters\Model\Config as ModuleConfig;

class WishlistState extends Template
{
    /**
     * @param Context $context
     * @param ModuleConfig $config
     * @param WishlistHelper $wishlistHelper
     * @param Json $json
     * @param array $data
     */
    public function __construct(
        Context $context,
        private readonly ModuleConfig $config,
        private readonly WishlistHelper $wishlistHelper,
        private readonly Json $json,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    public function getJson(): string
    {
        return $this->json->serialize([
            'ajax' => $this->config->isAjaxWishlist(),
            'url' => $this->getUrl('smcshopfilters/ajax/wishlist'),
            'wishlistUrl' => $this->getUrl('wishlist'),
            'loginUrl' => $this->getUrl('customer/account/login'),
        ]);
    }

    protected function _toHtml()
    {
        return $this->wishlistHelper->isAllow() ? parent::_toHtml() : '';
    }
}
