<?php
/**
 * SMCstylus_ShopFilters – Current selection of a filter and the links that change it (canonical query, page dropped).
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-shop-filters
 */
declare(strict_types=1);

namespace SMCstylus\ShopFilters\Model\Url;

use Magento\Catalog\Model\Product\ProductList\Toolbar;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\StoreManagerInterface;
use SMCstylus\ShopFilters\Model\Config;

class FilterUrl
{
    public function __construct(
        private readonly UrlInterface $urlBuilder,
        private readonly FilterQuery $filterQuery,
        private readonly Config $config,
        private readonly StoreManagerInterface $storeManager
    ) {
    }

    /**
     * Same rules as the clean-URL redirect, for requests that never went through it (POST, AJAX, other paths):
     * valid ids only, at most max_values, one value for a single-value filter.
     *
     * @param mixed $raw the request parameter of the filter
     * @param int[]|null $valid option ids of the attribute; null = trust the parsed ids
     * @return int[] ascending
     */
    public function selected(string $code, $raw, ?array $valid = null): array
    {
        if (!is_scalar($raw)) {
            return [];
        }
        $raw = (string)$raw;
        $storeId = $this->storeId();
        $result = $this->filterQuery->normalize(
            [$code => $raw],
            [$code => $valid ?? $this->filterQuery->parse($raw)],
            $this->config->getMaxValues($storeId),
            1,
            $this->config->getSingleValueCodes($storeId)
        );
        $ids = $result['filters'][$code] ?? [];
        sort($ids);
        return $ids;
    }

    /**
     * Link that adds $id to the selection or removes it; a single-value filter replaces its value instead of adding.
     *
     * @param int[] $selected
     */
    public function toggle(string $code, array $selected, int $id): string
    {
        $next = $this->isSingle($code) && !in_array($id, $selected, true)
            ? [$id]
            : $this->filterQuery->toggle($selected, $id);
        return $this->build($code, $next);
    }

    /**
     * Current URL with the filter set to $ids (removed when empty), other parameters kept, page and AJAX flag dropped.
     *
     * @param int[] $ids
     */
    public function build(string $code, array $ids): string
    {
        return $this->urlBuilder->getUrl('*/*/*', [
            '_current' => true,
            '_use_rewrite' => true,
            '_query' => [
                $code => $ids ? $this->filterQuery->format($ids) : null,
                Toolbar::PAGE_PARM_NAME => null,
                Config::AJAX_PARAM => null,
            ],
        ]);
    }

    private function isSingle(string $code): bool
    {
        return in_array($code, $this->config->getSingleValueCodes($this->storeId()), true);
    }

    private function storeId(): int
    {
        return (int)$this->storeManager->getStore()->getId();
    }
}
