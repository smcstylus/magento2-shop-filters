<?php
/**
 * SMCstylus_ShopFilters – About page block.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-shop-filters
 */
declare(strict_types=1);

namespace SMCstylus\ShopFilters\Block\Adminhtml\About;

use SMCstylus\MainCore\Block\Adminhtml\AbstractAbout;

class Index extends AbstractAbout
{
    /**
     * @inheritdoc
     */
    public function getModuleSystemName(): string
    {
        return 'SMCstylus_ShopFilters';
    }

    public function getIconClass(): string
    {
        return 'ri-equalizer-line';
    }

    public function getConfigUrl(): ?string
    {
        return $this->getUrl('adminhtml/system_config/edit', ['section' => 'smc_shopfilters']);
    }

    public function getHelpUrl(): ?string
    {
        return $this->getUrl('smcshopfilters/help/index');
    }

    /**
     * @inheritdoc
     */
    public function getCapabilityGroups(): array
    {
        return [
            [
                'label' => (string)__('What it does'),
                'items' => [
                    ['icon' => 'ri-equalizer-line', 'title' => (string)__('Several values per filter'), 'text' => (string)__('Tick more than one value in a filter. Counters stay right, and old filter links keep working.')],
                    ['icon' => 'ri-flashlight-line', 'title' => (string)__('AJAX that is cached'), 'text' => (string)__('Filters, sorting and pagination load through a GET request that Varnish and the page cache can serve.')],
                    ['icon' => 'ri-price-tag-3-line', 'title' => (string)__('Price slider'), 'text' => (string)__('A slider with number fields for the price filter.')],
                    ['icon' => 'ri-node-tree', 'title' => (string)__('Category tree'), 'text' => (string)__('The category filter as a nested tree, with depth and start level.')],
                    ['icon' => 'ri-eye-off-line', 'title' => (string)__('Hide filters per category'), 'text' => (string)__('Choose in the category form which filters a category does not show.')],
                    ['icon' => 'ri-arrow-down-double-line', 'title' => (string)__('Infinite pagination'), 'text' => (string)__('A Load more button or loading on scroll.')],
                    ['icon' => 'ri-heart-line', 'title' => (string)__('AJAX wishlist'), 'text' => (string)__('Add to the wishlist or compare list without leaving the page.')],
                    ['icon' => 'ri-smartphone-line', 'title' => (string)__('Selected bar, drawer, scroll'), 'text' => (string)__('Chips with the chosen filters, a side drawer on phones, kept scroll position. All optional.')],
                    ['icon' => 'ri-shield-check-line', 'title' => (string)__('Safe links'), 'text' => (string)__('Only valid values are accepted; unclean filter links redirect to the clean form. No inline script.')],
                    ['icon' => 'ri-store-2-line', 'title' => (string)__('Per store view'), 'text' => (string)__('Every setting can differ for each store view.')],
                ],
            ],
        ];
    }

    /**
     * @inheritdoc
     */
    public function getSetupSteps(): array
    {
        return [
            [
                'title' => (string)__('Install'),
                'text' => (string)__('Run setup:upgrade, then setup:di:compile in production mode.'),
            ],
            [
                'title' => (string)__('Replace Mageplaza'),
                'text' => (string)__('If Mageplaza Layered Navigation or Ajax Layer is installed, disable both modules in the same step. They must not run together.'),
            ],
            [
                'title' => (string)__('Configure'),
                'text' => (string)__('Open Configuration and pick the options for each store view. Every setting is explained in Help.'),
            ],
        ];
    }
}
