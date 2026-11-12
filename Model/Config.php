<?php
/**
 * SMCstylus_ShopFilters – Settings, per store view.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-shop-filters
 */
declare(strict_types=1);

namespace SMCstylus\ShopFilters\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

class Config
{
    /** Query parameter that asks for the AJAX (JSON) answer. */
    public const AJAX_PARAM = 'shopfilters';

    private const PREFIX = 'smc_shopfilters/';

    public function __construct(private readonly ScopeConfigInterface $scopeConfig)
    {
    }

    public function isEnabled(?int $storeId = null): bool
    {
        return $this->flag('general/enabled', $storeId);
    }

    public function isAjax(?int $storeId = null): bool
    {
        return $this->flag('general/ajax', $storeId);
    }

    public function isAjaxWishlist(?int $storeId = null): bool
    {
        return $this->flag('general/ajax_wishlist', $storeId);
    }

    /**
     * hidden | number | number_text
     */
    public function getCounter(?int $storeId = null): string
    {
        return $this->value('display/counter', $storeId);
    }

    public function isSelectedBar(?int $storeId = null): bool
    {
        return $this->flag('display/selected_bar', $storeId);
    }

    public function isMobileDrawer(?int $storeId = null): bool
    {
        return $this->flag('display/mobile_drawer', $storeId);
    }

    public function isKeepScroll(?int $storeId = null): bool
    {
        return $this->flag('display/keep_scroll', $storeId);
    }

    /**
     * off | button | scroll
     */
    public function getInfiniteMode(?int $storeId = null): string
    {
        return $this->value('infinite/mode', $storeId);
    }

    public function isPriceSlider(?int $storeId = null): bool
    {
        return $this->flag('price/slider', $storeId);
    }

    public function isCategoryTree(?int $storeId = null): bool
    {
        return $this->flag('category/render_tree', $storeId);
    }

    public function getCategoryTreeDepth(?int $storeId = null): int
    {
        return max(1, min(5, (int)$this->value('category/tree_depth', $storeId)));
    }

    /**
     * root | current
     */
    public function getCategoryLevels(?int $storeId = null): string
    {
        return $this->value('category/levels', $storeId);
    }

    public function isCategoryExpand(?int $storeId = null): bool
    {
        return $this->flag('category/expand', $storeId);
    }

    /**
     * Codes of the filters that allow ONE value; every other filter is multi-value.
     *
     * @return string[]
     */
    public function getSingleValueCodes(?int $storeId = null): array
    {
        return array_values(array_filter(array_map('trim', explode(',', $this->value('filters/single_value', $storeId)))));
    }

    public function getMaxValues(?int $storeId = null): int
    {
        return max(1, (int)$this->value('limits/max_values', $storeId));
    }

    public function getMaxFilters(?int $storeId = null): int
    {
        return max(1, (int)$this->value('limits/max_filters', $storeId));
    }

    private function flag(string $path, ?int $storeId): bool
    {
        return $this->scopeConfig->isSetFlag(self::PREFIX . $path, ScopeInterface::SCOPE_STORE, $storeId);
    }

    private function value(string $path, ?int $storeId): string
    {
        return (string)$this->scopeConfig->getValue(self::PREFIX . $path, ScopeInterface::SCOPE_STORE, $storeId);
    }
}
