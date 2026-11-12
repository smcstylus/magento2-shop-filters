<?php
/**
 * SMCstylus_ShopFilters – Filters accepted on a category or search page: code => valid option ids.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-shop-filters
 */
declare(strict_types=1);

namespace SMCstylus\ShopFilters\Model;

use Magento\Catalog\Api\Data\CategoryInterface;
use Magento\Catalog\Model\Layer\Category\FilterableAttributeList as CategoryList;
use Magento\Catalog\Model\Layer\Search\FilterableAttributeList as SearchList;
use Magento\Catalog\Model\ResourceModel\Product\Attribute\CollectionFactory;
use SMCstylus\ShopFilters\Setup\Patch\Data\AddHideFiltersAttribute;

class AllowedFilters
{
    private ?array $candidates = null;

    public function __construct(
        private readonly CategoryList $categoryList,
        private readonly SearchList $searchList,
        private readonly CollectionFactory $collectionFactory
    ) {
    }

    /**
     * @param string[] $codes only these codes are looked at (the ones in the URL): option ids cost one query per attribute
     * @return array<string,int[]> filterable on the category and not hidden on it; 'price' => [] when price is filterable
     */
    public function forCategory(CategoryInterface $category, int $storeId, array $codes): array
    {
        $hidden = $category->getData(AddHideFiltersAttribute::CODE);
        $hidden = is_array($hidden) ? $hidden : explode(',', (string)$hidden);
        return array_diff_key($this->build($this->categoryList->getList(), $codes), array_flip($hidden));
    }

    /**
     * @param string[] $codes
     * @return array<string,int[]>
     */
    public function forSearch(int $storeId, array $codes): array
    {
        return $this->build($this->searchList->getList(), $codes);
    }

    /**
     * Every URL parameter that may be a filter in some context (filterable in category or in search), plus price.
     *
     * @return string[]
     */
    public function candidateCodes(): array
    {
        if ($this->candidates === null) {
            $collection = $this->collectionFactory->create();
            $collection->addFieldToFilter(
                ['additional_table.is_filterable', 'additional_table.is_filterable_in_search'],
                [['gt' => 0], ['gt' => 0]]
            );
            $this->candidates = array_unique(array_merge(['price'], $collection->getColumnValues('attribute_code')));
            $this->candidates = array_values(array_diff($this->candidates, ['cat']));
        }
        return $this->candidates;
    }

    /**
     * The same list the layer renders its items from, kept in the eav cache: no query once the cache is warm.
     *
     * @param \Magento\Eav\Model\Entity\Attribute\AbstractAttribute $attribute an attribute with a source model
     * @return int[] option ids (0/1 for a boolean)
     */
    public function optionIds($attribute): array
    {
        $values = array_column($attribute->getFrontend()->getSelectOptions(), 'value');
        return array_map('intval', array_values(array_filter($values, 'is_numeric')));
    }

    /**
     * @param string[] $codes
     */
    private function build(iterable $attributes, array $codes): array
    {
        $codes = array_flip($codes);
        $allowed = [];
        foreach ($attributes as $attribute) {
            $code = (string)$attribute->getAttributeCode();
            if (!isset($codes[$code])) {
                continue;
            }
            if ($code === 'price') {
                $allowed['price'] = [];
            } elseif ($code !== 'cat' && $attribute->getFrontendInput() !== 'price' && $attribute->usesSource()) {
                $allowed[$code] = $this->optionIds($attribute);
            }
        }
        return $allowed;
    }
}
