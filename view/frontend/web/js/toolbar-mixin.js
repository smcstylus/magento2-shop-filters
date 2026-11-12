/**
 * SMCstylus_ShopFilters – sort, limit and mode of the product toolbar go through the filter widget when it loads
 * pages by AJAX; otherwise Magento's own page change.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-shop-filters
 */
define([
    'jquery',
    'SMCstylus_ShopFilters/js/shop-filters'
], function ($, shopFilters) {
    'use strict';

    return function (toolbar) {
        $.widget('mage.productListToolbarForm', toolbar, {
            /**
             * Same URL as Magento's GET branch of changeUrl, loaded by the filter widget instead of location.href.
             * Derived from Magento_Catalog/js/product/list/toolbar.js changeUrl (Magento, OSL-3.0/AFL-3.0; see NOTICE).
             *
             * @param {String} paramName
             * @param {*} paramValue
             * @param {*} defaultValue
             */
            changeUrl: function (paramName, paramValue, defaultValue) {
                var widget = shopFilters.active(),
                    params,
                    page,
                    query;

                if (!widget || this.options.post) {
                    return this._super(paramName, paramValue, defaultValue);
                }
                params = this.getUrlParams();
                page = this.getCurrentPage();

                if (page > 1 && paramName === this.options.mode) {
                    delete params[this.options.page];
                }
                if (page > 1 && paramName === this.options.limit) {
                    page = Math.floor(this.getCurrentLimit() * (page - 1) / paramValue) + 1;

                    if (page > 1) {
                        params[this.options.page] = page;
                    } else {
                        delete params[this.options.page];
                    }
                }
                params[paramName] = paramValue;

                if (paramValue == defaultValue) { //eslint-disable-line eqeqeq
                    delete params[paramName];
                }
                query = $.param(params);
                widget.load(this.options.url.split('?')[0] + (query.length ? '?' + query : ''), true);
            }
        });

        return $.mage.productListToolbarForm;
    };
});
