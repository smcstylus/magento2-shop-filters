/**
 * SMCstylus_ShopFilters – storefront widget alias and the toolbar mixin.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-shop-filters
 */
var config = {
    map: {
        '*': {
            smcShopFilters: 'SMCstylus_ShopFilters/js/shop-filters'
        }
    },
    config: {
        mixins: {
            'Magento_Catalog/js/product/list/toolbar': {
                'SMCstylus_ShopFilters/js/toolbar-mixin': true
            }
        }
    }
};
