<?php
/**
 * SMCstylus_ShopFilters – Option counts of one filter as if that filter had no selection (every other active filter
 * still applied): one extra search query per filter with selected values, memoised per layer.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-shop-filters
 */
declare(strict_types=1);

namespace SMCstylus\ShopFilters\Model\Layer;

use Magento\Catalog\Model\Layer;
use Magento\Framework\Api\Search\SearchCriteriaBuilderFactory;
use Magento\Framework\Search\Dynamic\DataProviderInterface;
use Magento\Framework\Search\Dynamic\EntityStorageFactory;
use SMCstylus\MainCore\Logger\LoggerManager;
use Magento\CatalogSearch\Model\Layer\Filter\Category as CategoryFilter;
use Magento\CatalogSearch\Model\Layer\Filter\Decimal as DecimalFilter;
use Magento\CatalogSearch\Model\Layer\Filter\Price as PriceFilter;
use SMCstylus\ShopFilters\Model\Layer\Filter\Attribute as AttributeFilter;

class FacetCounter
{
    private \WeakMap $memo;

    /** @var array<string,true> messages already logged in this request */
    private array $logged = [];

    public function __construct(
        private readonly SearchCriteriaBuilderFactory $criteriaBuilderFactory,
        private readonly LoggerManager $loggerManager,
        private readonly DataProviderInterface $priceStats,
        private readonly EntityStorageFactory $entityStorageFactory
    ) {
        $this->memo = new \WeakMap();
    }

    /**
     * @param string|null $facet facet name when it is not the request var (category filter: "cat" / "category")
     * @return array<int,int>|null option id => product count; null when the layer's collection provider is unreachable
     */
    public function countWithout(Layer $layer, string $code, ?string $facet = null): ?array
    {
        $counts = $this->memo[$layer] ??= new \ArrayObject();
        $key = $code . '|' . $facet;
        if (!$counts->offsetExists($key)) {
            $counts[$key] = $this->count($layer, $code, $facet);
        }
        return $counts[$key];
    }

    /**
     * Lowest and highest price of the layer's products as if the price filter had no selection (every other active
     * filter still applied), as the search index holds them
     * (base currency); null when no product has a price or the layer's collection provider is unreachable.
     *
     * @return array{min: float, max: float}|null
     */
    public function priceBounds(Layer $layer): ?array
    {
        // Exact for any number of matches: the search engine sorts the whole result by price, the cheapest and the
        // dearest product are the first hit of each order, and the engine's own statistics read their price.
        $prices = [];
        foreach (['ASC', 'DESC'] as $direction) {
            $collection = $this->collectionWithout($layer, 'price');
            if ($collection === null) {
                return null;
            }
            // Stock's InventoryCatalog plugin puts "out of stock last" ahead of any order set; the range must cover every
            // listed product, so the flag that tells it the sort is done is set first.
            $collection->setFlag('is_sorted_by_oos', true);
            $collection->setOrder('price', $direction);
            $collection->setPageSize(1);
            $collection->getSize(); // runs the search; getAllIds() alone returns the whole catalog
            $ids = array_values(array_unique($collection->getAllIds()));
            $stats = $ids ? $this->priceStats->getAggregations($this->entityStorageFactory->create($ids)) : [];
            if (($stats['count'] ?? 0) < 1) {
                return null;
            }
            $prices[$direction] = (float)$stats[$direction === 'ASC' ? 'min' : 'max'];
        }
        return ['min' => $prices['ASC'], 'max' => $prices['DESC']];
    }

    private function count(Layer $layer, string $code, ?string $facet): ?array
    {
        $collection = $this->collectionWithout($layer, $code, $facet);
        if ($collection === null) {
            return null;
        }
        $counts = [];
        foreach ($collection->getFacetedData($facet ?? $code) as $value => $metrics) {
            $counts[(int)$value] = (int)$metrics['count'];
        }
        return $counts;
    }

    /**
     * Fresh collection of the layer with every active filter re-applied except the one with request var $code.
     */
    private function collectionWithout(Layer $layer, string $code, ?string $facet = null)
    {
        // The search criteria builder is shared and keeps every filter it ever received, so the layer's own search
        // runs first (as any stock filter makes it) and our collection gets a private builder.
        $layer->getProductCollection()->getFacetedData($facet ?? $code);
        // The provider the layer itself uses (category or search). No public getter exists; protected
        // Layer::$collectionProvider is unchanged from 2.4.6 to 2.4.8. If it ever goes away: stock counts + a warning.
        $provider = \Closure::bind(fn() => $this->collectionProvider ?? null, $layer, Layer::class)();
        if (!is_object($provider) || !method_exists($provider, 'getCollection')) {
            $this->warn('Layer::$collectionProvider is not readable; stock counts are shown for selected filters.');
            return null;
        }
        $category = $layer->getCurrentCategory();
        $collection = $provider->getCollection($category);
        $collection->setSearchCriteriaBuilder($this->criteriaBuilderFactory->create());
        // ponytail: re-adds only the category filter the stock category provider puts in getCollection(); a custom
        // provider adding other filters there loses them with the swapped builder (re-add them here if one appears).
        if (!$layer instanceof Layer\Search) {
            $collection->addCategoryFilter($category);
        }
        $layer->prepareProductCollection($collection);
        $collection->setPageSize(1); // only the aggregations are read: fetch one hit, not up to 10 000

        $ids = [];
        foreach ($layer->getState()->getFilters() as $item) {
            $filter = $item->getFilter();
            $var = (string)$filter->getRequestVar();
            $value = $item->getValue();
            if ($var === $code) {
                continue;
            }
            if ($filter instanceof AttributeFilter) {
                $ids[$var][] = (int)$value;
            } elseif ($filter instanceof CategoryFilter) {
                $collection->addFieldToFilter('category_ids', (int)$value);
            } elseif ($filter instanceof PriceFilter) {
                // Same condition as the stock price filter; its state value is [from, to].
                [$from, $to] = array_values((array)$value) + [null, null];
                $to = empty($to) || $from == $to ? $to : $to - PriceFilter::PRICE_DELTA;
                $collection->addFieldToFilter('price', ['from' => $from, 'to' => $to]);
            } elseif ($filter instanceof DecimalFilter) {
                [$from, $to] = explode('-', (string)$value) + [1 => ''];
                $collection->addFieldToFilter($var, ['from' => (float)$from, 'to' => (float)$to]);
            } else {
                $this->warn('Filter ' . get_class($filter) . " ($var) is not re-applied when counting; counts may be too high.");
            }
        }
        foreach ($ids as $var => $values) {
            $collection->addFieldToFilter($var, $values);
        }
        return $collection;
    }

    private function warn(string $message): void
    {
        if (!isset($this->logged[$message])) {
            $this->logged[$message] = true;
            $this->loggerManager->getForModule('SMCstylus_ShopFilters')->warning($message);
        }
    }
}
