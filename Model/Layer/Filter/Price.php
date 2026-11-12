<?php
/**
 * SMCstylus_ShopFilters – Price filter that shows a slider: its range is the lowest and highest price of the products
 * without the price selection, so the slider does not shrink while it is moved. With the slider off it is the stock
 * filter with native price ranges.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-shop-filters
 */
declare(strict_types=1);

namespace SMCstylus\ShopFilters\Model\Layer\Filter;

use Magento\Catalog\Model\Layer;
use Magento\Catalog\Model\Layer\Filter\DataProvider\PriceFactory;
use Magento\Catalog\Model\Layer\Filter\Dynamic\AlgorithmFactory;
use Magento\Catalog\Model\Layer\Filter\Item\DataBuilder;
use Magento\Catalog\Model\Layer\Filter\ItemFactory;
use Magento\Catalog\Model\ResourceModel\Layer\Filter\Price as PriceResource;
use Magento\Customer\Model\Session;
use Magento\Framework\Locale\FormatInterface;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Framework\Search\Dynamic\Algorithm;
use Magento\Store\Model\StoreManagerInterface;
use SMCstylus\ShopFilters\Model\Config;
use SMCstylus\ShopFilters\Model\Layer\FacetCounter;
use SMCstylus\ShopFilters\Model\Url\FilterUrl;

class Price extends \Magento\CatalogSearch\Model\Layer\Filter\Price
{
    private ?array $range = null;

    /**
     * @param ItemFactory $filterItemFactory
     * @param StoreManagerInterface $storeManager
     * @param Layer $layer
     * @param DataBuilder $itemDataBuilder
     * @param PriceResource $resource
     * @param Session $customerSession
     * @param Algorithm $priceAlgorithm
     * @param PriceCurrencyInterface $priceCurrency
     * @param AlgorithmFactory $algorithmFactory
     * @param PriceFactory $dataProviderFactory
     * @param Config $config
     * @param FacetCounter $facetCounter
     * @param FilterUrl $filterUrl
     * @param FormatInterface $localeFormat
     * @param array $data
     */
    public function __construct(
        ItemFactory $filterItemFactory,
        StoreManagerInterface $storeManager,
        Layer $layer,
        DataBuilder $itemDataBuilder,
        PriceResource $resource,
        Session $customerSession,
        Algorithm $priceAlgorithm,
        PriceCurrencyInterface $priceCurrency,
        AlgorithmFactory $algorithmFactory,
        PriceFactory $dataProviderFactory,
        private readonly Config $config,
        private readonly FacetCounter $facetCounter,
        private readonly FilterUrl $filterUrl,
        private readonly FormatInterface $localeFormat,
        array $data = []
    ) {
        parent::__construct(
            $filterItemFactory,
            $storeManager,
            $layer,
            $itemDataBuilder,
            $resource,
            $customerSession,
            $priceAlgorithm,
            $priceCurrency,
            $algorithmFactory,
            $dataProviderFactory,
            $data
        );
    }

    public function isSlider(): bool
    {
        $storeId = (int)$this->getStoreId();
        return $this->config->isEnabled($storeId) && $this->config->isPriceSlider($storeId);
    }

    /**
     * Prices are the ones of the search index (base currency, as in the URL).
     *
     * @return array{min: float, max: float, from: float, to: float}|null null when the products have no price range
     */
    public function getSliderRange(): ?array
    {
        if ($this->range === null) {
            $bounds = $this->facetCounter->priceBounds($this->getLayer());
            // Two decimals in the URL: never round the minimum up or the maximum down (a 46.075 product would drop out).
            $min = $bounds ? floor(round($bounds['min'] * 100, 6)) / 100 : 0.0;
            $max = $bounds ? ceil(round($bounds['max'] * 100, 6)) / 100 : 0.0;
            $from = $min;
            $to = $max;
            foreach ($this->getLayer()->getState()->getFilters() as $item) {
                if ($item->getFilter() === $this) {
                    [$f, $t] = array_values((array)$item->getValue()) + [null, null];
                    $from = is_numeric($f) ? (float)$f : $min;
                    $to = is_numeric($t) && (float)$t > 0 ? (float)$t : $max;
                }
            }
            $this->range = $max > $min ? compact('min', 'max', 'from', 'to') : [];
        }
        return $this->range ?: null;
    }

    /**
     * Data of the slider template: range, display rate and format, URL without the price.
     */
    public function getSliderConfig(): array
    {
        $range = $this->getSliderRange() ?? [];
        return $range + [
            'rate' => (float)$this->getCurrencyRate(),
            'format' => $this->localeFormat->getPriceFormat(),
            'url' => $this->filterUrl->build('price', []),
        ];
    }

    /**
     * @inheritdoc
     */
    protected function _getItemsData()
    {
        if (!$this->isSlider()) {
            return parent::_getItemsData();
        }
        $range = $this->getSliderRange();
        // One item keeps the filter listed (the block hides filters without items); the slider reads its own range.
        return $range ? [['label' => '', 'value' => $range['min'] . '-' . $range['max'], 'count' => 0]] : [];
    }
}
