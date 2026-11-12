<?php
/**
 * SMCstylus_ShopFilters – Attribute filter with several values (OR inside the filter), one state item per value and
 * counts that ignore the filter's own selection.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-shop-filters
 */
declare(strict_types=1);

namespace SMCstylus\ShopFilters\Model\Layer\Filter;

use Magento\Catalog\Model\Layer;
use Magento\Catalog\Model\Layer\Filter\Item\DataBuilder;
use Magento\Catalog\Model\Layer\Filter\ItemFactory;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Filter\StripTags;
use Magento\Store\Model\StoreManagerInterface;
use SMCstylus\ShopFilters\Model\AllowedFilters;
use SMCstylus\ShopFilters\Model\Config;
use SMCstylus\ShopFilters\Model\Layer\FacetCounter;
use SMCstylus\ShopFilters\Model\Url\FilterUrl;

class Attribute extends \Magento\CatalogSearch\Model\Layer\Filter\Attribute
{
    /** @var int[] */
    private array $selected = [];

    /**
     * @param ItemFactory $filterItemFactory
     * @param StoreManagerInterface $storeManager
     * @param Layer $layer
     * @param DataBuilder $itemDataBuilder
     * @param StripTags $tagFilter
     * @param Config $config
     * @param FilterUrl $filterUrl
     * @param FacetCounter $facetCounter
     * @param AllowedFilters $allowedFilters
     * @param array $data
     */
    public function __construct(
        ItemFactory $filterItemFactory,
        StoreManagerInterface $storeManager,
        Layer $layer,
        DataBuilder $itemDataBuilder,
        private readonly StripTags $tagFilter,
        private readonly Config $config,
        private readonly FilterUrl $filterUrl,
        private readonly FacetCounter $facetCounter,
        private readonly AllowedFilters $allowedFilters,
        array $data = []
    ) {
        parent::__construct($filterItemFactory, $storeManager, $layer, $itemDataBuilder, $tagFilter, $data);
    }

    /**
     * @inheritdoc
     */
    public function apply(RequestInterface $request)
    {
        if (!$this->isOn()) {
            return parent::apply($request);
        }
        $raw = $request->getParam($this->_requestVar);
        if (empty($raw) && !is_numeric($raw)) {
            return $this; // as the parent: no value, no option query ('0' is a boolean value)
        }
        $attribute = $this->getAttributeModel();
        $code = (string)$attribute->getAttributeCode();
        $this->selected = $this->filterUrl->selected($code, $raw, $this->allowedFilters->optionIds($attribute));
        if (!$this->selected) {
            return $this;
        }
        // An array value becomes a terms query: OR inside the filter, AND with the other filters.
        $this->getLayer()->getProductCollection()->addFieldToFilter($code, $this->selected);
        foreach ($this->selected as $id) {
            $label = $this->getOptionText($id);
            $item = $this->_createItem(is_array($label) ? implode(',', $label) : (string)$label, $id);
            $item->setData('smc_remove_url', $this->filterUrl->build($code, array_values(array_diff($this->selected, [$id]))));
            $this->getLayer()->getState()->addFilter($item);
        }
        // Unlike the parent, the items stay: the other values remain selectable.
        return $this;
    }

    /**
     * @inheritdoc
     */
    protected function _getItemsData()
    {
        if (!$this->selected || !$this->isOn()) {
            return parent::_getItemsData();
        }
        $attribute = $this->getAttributeModel();
        $counts = $this->facetCounter->countWithout($this->getLayer(), (string)$attribute->getAttributeCode());
        if ($counts === null) {
            return parent::_getItemsData(); // counting unavailable (logged): stock counts
        }
        $onlyWithResults = $this->getAttributeIsFilterable($attribute) === static::ATTRIBUTE_OPTIONS_ONLY_WITH_RESULTS;
        foreach ($attribute->getFrontend()->getSelectOptions() as $option) {
            if (!is_numeric($option['value'] ?? null)) {
                continue;
            }
            $count = $counts[(int)$option['value']] ?? 0;
            // A checked value always stays listed, even when the other filters leave it no product.
            if ($onlyWithResults && $count === 0 && !in_array((int)$option['value'], $this->selected, true)) {
                continue;
            }
            $this->itemDataBuilder->addItemData($this->tagFilter->filter($option['label']), $option['value'], $count);
        }
        return $this->itemDataBuilder->build();
    }

    /**
     * @inheritdoc
     */
    protected function _initItems()
    {
        parent::_initItems();
        if ($this->isOn()) {
            $code = (string)$this->getAttributeModel()->getAttributeCode();
            foreach ($this->_items as $item) {
                $id = (int)$item->getValue();
                $item->setData('smc_selected', in_array($id, $this->selected, true));
                $item->setData('smc_url', $this->filterUrl->toggle($code, $this->selected, $id));
            }
        }
        return $this;
    }

    private function isOn(): bool
    {
        return $this->config->isEnabled((int)$this->getStoreId());
    }
}
