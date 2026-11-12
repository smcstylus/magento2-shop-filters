<?php
/**
 * SMCstylus_ShopFilters – Filter item links built by our filters (toggle a value, remove one value).
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-shop-filters
 */
declare(strict_types=1);

namespace SMCstylus\ShopFilters\Plugin\Model\Layer;

use Magento\Catalog\Model\Layer\Filter\Item;

class FilterItemUrl
{
    public function afterGetUrl(Item $subject, $result)
    {
        return $subject->getData('smc_url') ?? $result;
    }

    public function afterGetRemoveUrl(Item $subject, $result)
    {
        return $subject->getData('smc_remove_url') ?? $result;
    }
}
