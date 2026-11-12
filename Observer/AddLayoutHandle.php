<?php
/**
 * SMCstylus_ShopFilters – layout handles of the filter markup, only when enabled for the store view.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-shop-filters
 */
declare(strict_types=1);

namespace SMCstylus\ShopFilters\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use SMCstylus\ShopFilters\Model\Config;

class AddLayoutHandle implements ObserverInterface
{
    public function __construct(private readonly Config $config)
    {
    }

    public function execute(Observer $observer): void
    {
        $update = $observer->getEvent()->getData('layout')->getUpdate();
        $handles = $update->getHandles();
        if (in_array('catalog_category_view_type_layered', $handles, true)) {
            $handle = 'smc_shopfilters_category';
        } elseif (in_array('catalogsearch_result_index', $handles, true)) {
            $handle = 'smc_shopfilters_search';
        } else {
            return;
        }
        if ($this->config->isEnabled()) {
            $update->addHandle($handle);
        }
    }
}
