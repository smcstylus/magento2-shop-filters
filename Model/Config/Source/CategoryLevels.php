<?php
/**
 * SMCstylus_ShopFilters – Source model: CategoryLevels.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-shop-filters
 */
declare(strict_types=1);

namespace SMCstylus\ShopFilters\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;

class CategoryLevels implements OptionSourceInterface
{
    public function toOptionArray(): array
    {
        return [
            ['value' => 'root', 'label' => __('Root category')],
            ['value' => 'current', 'label' => __('Current category')],
        ];
    }
}
