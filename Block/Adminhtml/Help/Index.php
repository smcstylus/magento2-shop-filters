<?php
/**
 * SMCstylus_ShopFilters – Help page block.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-shop-filters
 */
declare(strict_types=1);

namespace SMCstylus\ShopFilters\Block\Adminhtml\Help;

use SMCstylus\MainCore\Block\Adminhtml\AbstractHelp;

class Index extends AbstractHelp
{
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

    public function getAboutUrl(): ?string
    {
        return $this->getUrl('smcshopfilters/about/index');
    }

    /**
     * @inheritdoc
     */
    public function getDocSections(): array
    {
        $yes = (string)__('Yes');
        $no = (string)__('No');
        return [
            [
                'id' => 'what',
                'title' => (string)__('What it does'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('Shop Filters replaces the layered navigation (the filters in the sidebar) of the category and search pages. A visitor can tick several values in one filter, the product list reloads without a full page load, and every setting can differ per store view.')],
                    ['type' => 'ul', 'items' => [
                        (string)__('Several values per filter: values of one filter are combined with OR, different filters with AND.'),
                        (string)__('Product list, sorting, page size and pagination load through a cacheable GET request, so Varnish and the built-in page cache serve repeated clicks.'),
                        (string)__('Price slider, category filter as a tree, filters hidden per category, Load more button or loading on scroll.'),
                        (string)__('Optional: bar with the chosen filters, side drawer for filters on phones, kept scroll position.'),
                        (string)__('Safe by default: only valid values are accepted and an unclean filter link redirects to its clean form.'),
                        (string)__('Works without JavaScript: every filter is a normal link.'),
                    ]],
                ],
            ],
            [
                'id' => 'settings',
                'title' => (string)__('Settings'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('Open them with the Configure button above (Stores > Configuration > SMCstylus > Shop Filters). Every setting can be changed per website and per store view, so each language can differ. The default is what a fresh install uses.')],
                    ['type' => 'table', 'head' => [(string)__('Setting'), (string)__('Default'), (string)__('What it does')], 'rows' => [
                        [(string)__('General > Enabled'), $yes, (string)__('No: this store view uses the stock Magento layered navigation (no AJAX answer, no redirect, stock templates).')],
                        [(string)__('General > Load Products with AJAX'), $yes, (string)__('Filter clicks, sorting, page size and pagination update the list without reloading the page. No: every click loads the page.')],
                        [(string)__('General > AJAX Wishlist'), $yes, (string)__('A logged-in customer adds to the wishlist or the compare list from the product list and stays on the page.')],
                        [(string)__('Display > Product Counter'), (string)__('Number and text'), (string)__('What follows each filter value: nothing (Hidden), the number (Number), or the number with a translated text such as "3 items" (Number and text).')],
                        [(string)__('Display > Selected Filters Bar'), $no, (string)__('Chips with the chosen values above the product list, each with a remove button, and Clear all.')],
                        [(string)__('Display > Mobile Drawer'), $no, (string)__('Below 768 px the filters open in a side drawer from a Filters button. The drawer stays open while you choose.')],
                        [(string)__('Display > Keep Scroll Position'), $no, (string)__('After a filter click the page stays where it is. No: it scrolls to the start of the product list.')],
                        [(string)__('Infinite Pagination > Mode'), (string)__('Off'), (string)__('Off, a Load more button under the list, or loading the next page when the visitor scrolls to the end.')],
                        [(string)__('Price > Price Slider'), $yes, (string)__('The price filter is a slider with two number fields instead of ranges. It only appears when the price attribute is filterable.')],
                        [(string)__('Category Filter > Render as Tree'), $no, (string)__('The category filter is a tree of nested categories instead of a flat list. It only appears when the category filter is shown (Stores > Configuration > Catalog > Catalog > Layered Navigation).')],
                        [(string)__('Category Filter > Tree Depth'), '2', (string)__('How many levels the tree shows, 1 to 5.')],
                        [(string)__('Category Filter > Start From'), (string)__('Current category'), (string)__('Root category: the tree starts at the store root. Current category: it starts at the category being browsed.')],
                        [(string)__('Category Filter > Expand All'), $no, (string)__('All branches are open from the start. No: only the branch of the current category.')],
                        [(string)__('Filters > Single-Value Attributes'), (string)__('none'), (string)__('Filters in this list allow one value at a time (the next click replaces the value). Every other filter allows several.')],
                        [(string)__('Limits > Maximum Values per Filter'), '10', (string)__('Safety limit: a link with more values in one filter is cut to this number and redirected.')],
                        [(string)__('Limits > Maximum Active Filters'), '10', (string)__('Safety limit: a link with more filters is cut to this number and redirected.')],
                    ]],
                ],
            ],
            [
                'id' => 'multi',
                'title' => (string)__('Several values in one filter'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('Every list, swatch and yes/no filter allows several values, combined with OR; different filters combine with AND. The counter of a value shows how many products you would get by adding it, and the other values of a filter you already use stay visible with their counters.')],
                    ['type' => 'p', 'text' => (string)__('The address format is the same as Magento\'s own: ?color=83%2C85 (ids separated by a comma). Values are sorted, so 83,85 and 85,83 are the same page in the cache. Links from before the module keep working. To make a filter accept one value only, add it to Single-Value Attributes.')],
                    ['type' => 'p', 'text' => (string)__('Which attributes are filters, and in which order, stays Magento\'s decision: Stores > Attributes > Product, tab Storefront Properties (Use in Layered Navigation, Use in Search Results Layered Navigation, Position).')],
                ],
            ],
            [
                'id' => 'ajax',
                'title' => (string)__('AJAX and cache'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('With AJAX on, a click requests the same address plus shopfilters=1 with GET and gets the product list and the filters back as JSON. The answer carries the cache headers and tags of the page: the second visitor with the same filters is served from Varnish or the page cache, and saving a product of the category purges it. The address in the browser changes as usual and Back and Forward work. On a network error the browser simply opens the link.')],
                    ['type' => 'p', 'text' => (string)__('After the list is replaced, the module triggers contentUpdated on it, so the theme scripts (lazy loading, swatches, quick view, add to cart) initialise the new products.')],
                ],
            ],
            [
                'id' => 'price',
                'title' => (string)__('Price slider'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('The slider range is the lowest and highest price of the products without the price selection. The chosen range is applied when the visitor lets go, as price=<from>-<to>. The two number fields are for typing. Turn the setting off to get the native price ranges back. If the price attribute is not a filter, there is nothing to show.')],
                ],
            ],
            [
                'id' => 'tree',
                'title' => (string)__('Category filter as a tree'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('The category filter itself must be on (Stores > Configuration > Catalog > Catalog > Layered Navigation > Display Category Filter). With Render as Tree the categories show nested, each branch opens and closes without JavaScript, and the branch of the current category is open. Use Start From and Tree Depth to choose the part of the tree, and Expand All to open everything.')],
                ],
            ],
            [
                'id' => 'hide',
                'title' => (string)__('Hide filters on a category'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('In the category form (Catalog > Categories, section Display Settings) the field Hidden filters lists the filters that are not shown on that category, and not accepted in its links either. It is per store view and empty by default.')],
                ],
            ],
            [
                'id' => 'infinite',
                'title' => (string)__('Infinite pagination'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('Load more button: the next page is added under the list when the button is clicked. Load on scroll: it is added when the visitor reaches the end of the list. The address does not change. On the first page the control takes the place of the pager; without JavaScript it is a plain link to the next page.')],
                ],
            ],
            [
                'id' => 'wishlist',
                'title' => (string)__('AJAX wishlist and compare'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('For a logged-in customer the heart (and compare) button of the product list sends a POST request with the form key, the customer stays on the page, the button changes to the added state, Magento\'s own message appears and the header counters refresh. A visitor who is not logged in gets the normal login page. On an error the browser opens the Magento link.')],
                ],
            ],
            [
                'id' => 'safe',
                'title' => (string)__('Safety'),
                'blocks' => [
                    ['type' => 'ul', 'items' => [
                        (string)__('Only codes of filterable attributes and only option ids that exist are accepted; the rest is ignored.'),
                        (string)__('If the filter part of a link is not clean (invalid, duplicated, unsorted, too many values or filters, hidden on the category), the page answers with a 301 redirect to the clean form. The other parameters (p, product_list_order, product_list_limit, q, tracking parameters, parameters of other modules) are left as they came. An AJAX request is never redirected.'),
                        (string)__('Filter links carry rel="nofollow". Canonical links stay the theme\'s.'),
                        (string)__('There is no inline script: the widget starts from a JSON block (text/x-magento-init), so a strict Content Security Policy is fine.'),
                    ]],
                ],
            ],
            [
                'id' => 'replace',
                'title' => (string)__('Replacing Mageplaza Layered Navigation'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('Do it in one step, in a maintenance window: disable Mageplaza_LayeredNavigation and Mageplaza_AjaxLayer and enable SMCstylus_ShopFilters in the same run. They must never be enabled together: the filters would be drawn twice.')],
                    ['type' => 'code', 'text' => "php bin/magento module:disable Mageplaza_LayeredNavigation Mageplaza_AjaxLayer\nphp bin/magento module:enable SMCstylus_ShopFilters\nphp bin/magento setup:upgrade\nphp bin/magento setup:di:compile   # production mode\nphp bin/magento cache:flush"],
                    ['type' => 'ul', 'items' => [
                        (string)__('The filter markup (ids, data-role attributes and CSS classes such as ln_overlay and layer-product-list) is the one Mageplaza themes style, so the look is kept. The counter text is now translated; set Product Counter to Number to show the number only.'),
                        (string)__('The settings are not imported: configure Shop Filters per store view. The Mageplaza category field for hidden filters is not migrated either; use Hidden filters on the category.'),
                        (string)__('Theme code that reads the Mageplaza settings (layered_navigation/general/...), or overrides Mageplaza templates, no longer has an effect: remove it. To change the markup, override the templates SMCstylus_ShopFilters::layer/*.phtml in your theme.'),
                    ]],
                ],
            ],
            [
                'id' => 'install',
                'title' => (string)__('Install'),
                'blocks' => [
                    ['type' => 'code', 'text' => "composer require smcstylus/module-shop-filters\nphp bin/magento module:enable SMCstylus_ShopFilters\nphp bin/magento setup:upgrade\nphp bin/magento setup:di:compile   # production mode\nphp bin/magento cache:flush"],
                    ['type' => 'p', 'text' => (string)__('setup:upgrade creates the category field Hidden filters. Open a category page of the shop and tick two values in one filter to check it.')],
                ],
            ],
            [
                'id' => 'trouble',
                'title' => (string)__('Troubleshooting'),
                'blocks' => [
                    ['type' => 'table', 'head' => [(string)__('Symptom'), (string)__('Cause and fix')], 'rows' => [
                        [(string)__('The filters are drawn twice'), (string)__('The Mageplaza layered navigation modules are still enabled. Disable them and run setup:upgrade.')],
                        [(string)__('A filter does not appear'), (string)__('The attribute is not filterable for that page, it is listed in Hidden filters of the category, or no product of the list has a value for it.')],
                        [(string)__('The price slider does not appear'), (string)__('The price attribute is not filterable, or Price Slider is off.')],
                        [(string)__('The category tree does not appear'), (string)__('Display Category Filter is off in Stores > Configuration > Catalog > Catalog > Layered Navigation, or Render as Tree is off.')],
                        [(string)__('A change of a setting has no effect'), (string)__('Flush the configuration and the full page caches (System > Cache Management).')],
                        [(string)__('Clicks reload the whole page'), (string)__('AJAX is off for that store view, JavaScript is blocked, or an error occurred; the plain link keeps working.')],
                    ]],
                ],
            ],
        ];
    }
}
