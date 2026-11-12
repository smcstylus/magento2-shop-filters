<?php
/**
 * SMCstylus_ShopFilters – Source model of the hide-filters category attribute: the filterable attributes.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-shop-filters
 */
declare(strict_types=1);

namespace SMCstylus\ShopFilters\Model\Category\Attribute\Source;

use Magento\Eav\Model\Entity\Attribute\Source\AbstractSource;
use SMCstylus\ShopFilters\Model\Config\Source\FilterableAttributes as Filterable;

class FilterableAttributes extends AbstractSource
{
    public function __construct(private readonly Filterable $filterable)
    {
    }

    public function getAllOptions(): array
    {
        return $this->filterable->toOptionArray();
    }
}
