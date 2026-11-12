<?php
/**
 * SMCstylus_ShopFilters – Source model: filterable attributes.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-shop-filters
 */
declare(strict_types=1);

namespace SMCstylus\ShopFilters\Model\Config\Source;

use Magento\Catalog\Model\ResourceModel\Product\Attribute\CollectionFactory;
use Magento\Framework\Data\OptionSourceInterface;

class FilterableAttributes implements OptionSourceInterface
{
    public function __construct(private readonly CollectionFactory $collectionFactory)
    {
    }

    /**
     * Product attributes usable in the layered navigation, value = attribute code.
     */
    public function toOptionArray(): array
    {
        $collection = $this->collectionFactory->create()->addIsFilterableFilter()->setOrder('frontend_label', 'ASC');
        $options = [];
        foreach ($collection as $attribute) {
            $label = (string)$attribute->getDefaultFrontendLabel();
            $options[] = [
                'value' => $attribute->getAttributeCode(),
                'label' => ($label !== '' ? $label : $attribute->getAttributeCode()) . ' (' . $attribute->getAttributeCode() . ')',
            ];
        }

        return $options;
    }
}
