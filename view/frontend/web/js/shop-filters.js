/**
 * SMCstylus_ShopFilters – storefront widget: filter sections (accordion) and, with AJAX on, filters, clear links,
 * pagination and the toolbar loaded through a cacheable GET (?shopfilters=1) with browser history.
 *
 * The widget sits on the filter block, which is replaced on every load: each load creates a new instance (through
 * contentUpdated). Document handlers are bound once and always talk to the live instance.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-shop-filters
 */
define([
    'jquery',
    'mage/accordion',
    'Magento_PageCache/js/form-key-provider',
    'Magento_Customer/js/customer-data',
    'Magento_Catalog/js/price-utils',
    'mage/cookies',
    'mage/dataPost',
    'jquery-ui-modules/widget'
], function ($, accordion, formKeyInit, customerData, priceUtils) {
    'use strict';

    var PRODUCTS = '#layer-product-list',
        NAVIGATION = '#layered-filter-block-container',
        PANEL = '#layered-filter-block',
        DRAWER_ON = 'smc-sf-drawer-open', // body class while the mobile filter drawer is open
        current = null, // live instance with AJAX on
        openCodes = [], // codes of the sections open before the last load
        openNodes = [], // ids of the category tree branches open before the last load
        request = null,
        bound = false,
        scrollQueued = false,
        ajaxWishlist = false,
        wishlistActive = true;

    /**
     * @returns {Object|null} the widget that handles AJAX loads, if any is on the page
     */
    function active() {
        return current && $.contains(document, current.element[0]) ? current : null;
    }

    /**
     * Plain clicks only: ctrl/cmd/shift/middle click keep opening a new tab or window.
     *
     * @param {jQuery.Event} event
     * @returns {Boolean}
     */
    function isPlainClick(event) {
        return event.which === 1 && !event.ctrlKey && !event.metaKey && !event.shiftKey && !event.altKey;
    }

    /**
     * @param {jQuery.Event} event
     */
    function onLinkClick(event) {
        var widget = active(),
            href = this.getAttribute('href');

        if (!widget || !isPlainClick(event) || !href || href.charAt(0) === '#' || /^javascript:/i.test(href)) {
            return;
        }
        event.preventDefault();
        widget.load(this.href, true);
    }

    /**
     * A checkbox or radio behaves like the link next to it, with or without AJAX.
     */
    function onCheckboxClick() {
        var link = $(this).closest('li.item').find('a[href]').get(0),
            widget = active();

        if (!link) {
            return;
        }
        if (widget) {
            widget.load(link.href, true);
        } else {
            window.location = link.href;
        }
    }

    /**
     * Price slider: puts one moved input (range or number) in the four inputs and the label, from <= to.
     *
     * @param {HTMLElement} input the input that changed, or any input of the slider to just refresh the label
     * @param {Boolean} [moved] false = leave the values alone
     * @returns {Object} {box, cfg, from, to}
     */
    function syncSlider(input, moved) {
        var box = $(input).closest('.ln_slider_container'),
            cfg = box.data('smcSlider'),
            isFrom = $(input).is('.smc-slider-from, .smc-slider-from-num'),
            from = parseFloat(box.find('.smc-slider-from').val()),
            to = parseFloat(box.find('.smc-slider-to').val()),
            value = parseFloat(input.value);

        if (moved !== false) {
            value = isNaN(value) ? (isFrom ? cfg.min : cfg.max) : Math.min(cfg.max, Math.max(cfg.min, value));
            from = isFrom ? value : from;
            to = isFrom ? to : value;
            if (from > to) {
                from = isFrom ? to : from;
                to = isFrom ? to : from;
            }
        }
        box.find('.smc-slider-from, .smc-slider-from-num').val(from);
        box.find('.smc-slider-to, .smc-slider-to-num').val(to);
        box.find('.smc-slider-label').text(
            priceUtils.formatPrice(from * cfg.rate, cfg.format) + ' - ' + priceUtils.formatPrice(to * cfg.rate, cfg.format)
        );

        return {box: box, cfg: cfg, from: from, to: to};
    }

    /**
     * Live sync for the range thumbs only: a number field is clamped on change (blur/Enter), or a half-typed value
     * would be rewritten on every keystroke.
     */
    function onSliderInput() {
        if (this.type === 'range') {
            syncSlider(this);
        }
    }

    /**
     * Apply: canonical price=<from>-<to> (two decimals at most, no trailing zeros). The top of the range stays open
     * because the stock filter treats "to" as exclusive; the whole range means no price filter.
     */
    function onSliderChange() {
        var s = syncSlider(this),
            widget = active(),
            side = function (v) {
                return String(+v.toFixed(2));
            },
            url = s.cfg.url;

        if (s.from > s.cfg.min || s.to < s.cfg.max) {
            url += (url.indexOf('?') === -1 ? '?' : '&') + 'price=' + side(s.from) + '-' +
                (s.to < s.cfg.max ? side(s.to) : '');
        }
        if (widget) {
            widget.load(url, true);
        } else {
            window.location = url;
        }
    }

    /**
     * @param {jQuery.Event} event
     */
    function onPopState(event) {
        var state = event.originalEvent.state,
            widget = active();

        if (widget && state && state.smcShopFilters) {
            widget.load(state.smcShopFilters, false);
        }
    }

    /**
     * Heart / compare link: POST to the module (form key from the cookie), the page stays where it is. A guest keeps
     * the stock flow for the wishlist (login page), and so does every visitor when the wishlist is off.
     * Answers (see Controller/Ajax/Wishlist.php): success = added; failure = nothing added, the stock data-post form is
     * submitted (an expired session included); failure + handled = server error after which the product may already be
     * in the wishlist: no retry (it would add it twice), the queued error message shows through the sections reload.
     * An HTTP 5xx is treated like handled for the same reason; any other HTTP failure falls back to the stock form.
     * One request per link at a time: a double click sends one POST.
     *
     * @param {jQuery.Event} event
     */
    function onActionClick(event) {
        var link = $(this),
            wishlist = link.hasClass('towishlist'),
            post;

        try {
            post = JSON.parse(link.attr('data-post'));
        } catch (e) {
            return;
        }
        if (!ajaxWishlist || !isPlainClick(event)
            || (wishlist && (!wishlistActive || !customerData.get('customer')().firstname))
        ) {
            return;
        }
        event.preventDefault();
        event.stopPropagation(); // the stock data-post handler sits higher up
        if (link.data('smcBusy')) {
            return;
        }
        link.data('smcBusy', true);
        $.ajax({
            url: window.BASE_URL + 'smcshopfilters/ajax/' + (wishlist ? 'wishlist' : 'compare'),
            method: 'POST',
            dataType: 'json',
            data: {product: post.data.product, form_key: $.mage.cookies.get('form_key')}
        }).done(function (data) {
            if (data.success || data.added) {
                // No reload here: etc/frontend/sections.xml lets Magento's ajaxComplete handler reload the sections and
                // the messages in one request. A second "messages" load would come back empty (the first consumed them).
                link.addClass('active');
            } else if (!data.handled) {
                // Also an expired session: the stock action remembers the product and adds it after the login.
                $(document).dataPost('postData', post);
            }
        }).fail(function (xhr) {
            if (xhr.status < 500) {
                $(document).dataPost('postData', post);
            }
        }).always(function () {
            link.removeData('smcBusy');
        });
    }

    /**
     * Same grid position classes the theme's list template gives the server-rendered items (it runs once per full
     * render, so appended items need them again for the row clearing of its grid CSS).
     */
    function gridClasses(list) {
        var items = list.closest('.products.grid').find('.product-items > li.product-item'),
            n;

        for (n = 2; n <= 8; n++) {
            items.filter(':nth-child(' + n + 'n)').addClass('nth-child-' + n + 'n');
            items.filter(':nth-child(' + n + 'n+1)').addClass('nth-child-' + n + 'np1');
        }
    }

    /**
     * Add to Cart of the appended forms: the page's own catalogAddToCart init sits outside the item list, so the
     * answer's init script is read for its options and the widget is started on the appended forms only.
     *
     * @param {jQuery} page parsed answer
     * @param {jQuery} items appended items
     */
    function initAddToCart(page, items) {
        var forms = items.find('[data-role=tocart-form], .form.map.checkout'),
            options = null;

        page.find('script[type="text/x-magento-init"]').each(function () {
            var config;

            try {
                config = JSON.parse(this.text);
            } catch (e) {
                return;
            }
            $.each(config, function (selector, widgets) {
                if (widgets && widgets.catalogAddToCart !== undefined && /tocart-form/.test(selector)) {
                    options = widgets.catalogAddToCart || {};
                }
            });
        });

        if (options && forms.length) {
            require(['Magento_Catalog/js/catalog-add-to-cart'], function () {
                forms.catalogAddToCart(options);
            });
        }
    }

    /**
     * Infinite pagination: loads the page in data-next and appends its product items to the list (the rest of the
     * answer, filters included, is unchanged by definition). The marker comes with every products fragment, so a
     * normal load resets it to the first page of its own URL.
     *
     * @param {jQuery.Event} [event] click on the link: the plain href stays for modifier clicks and without the widget
     */
    function loadMore(event) {
        var box = $(PRODUCTS + ' .smc-sf-infinite'),
            url = box.attr('data-next'),
            list = $(PRODUCTS + ' .products.list.items').first(),
            xhr;

        if (event) {
            // The plain href stays (the browser follows it) for modifier clicks, without the widget and after a failure.
            if (!active() || !isPlainClick(event) || box.hasClass('smc-sf-failed')) {
                return;
            }
            event.preventDefault();
        }
        if (!url || request || !list.length || box.hasClass('smc-sf-failed')) {
            return;
        }
        box.find('.smc-sf-load-more').hide();
        box.find('.smc-sf-loading').prop('hidden', false);
        xhr = request = $.ajax({
            url: url + (url.indexOf('?') === -1 ? '?' : '&') + 'shopfilters=1',
            method: 'GET',
            dataType: 'json',
            cache: true
        }).done(function (data) {
            var page = $('<div>').html(data.products),
                items = page.find('.products.list.items > li.product-item');

            box.attr('data-next', page.find('.smc-sf-infinite').attr('data-next') || '');
            box.find('.smc-sf-load-more').attr('href', box.attr('data-next'));
            list.append(items);
            formKeyInit();
            gridClasses(list);
            initAddToCart(page, items);
            list.trigger('contentUpdated');
            window.history.replaceState($.extend({}, window.history.state, {smcShopFilters: url}), '', url);
        }).fail(function (jqXhr, status) {
            if (status !== 'abort') {
                box.addClass('smc-sf-failed'); // stop watching; the link stays visible and works as a plain link
            }
        }).always(function (a, status) {
            box.find('.smc-sf-loading').prop('hidden', true);
            box.find('.smc-sf-load-more').css('display', '');
            if (request === xhr) { // a newer load took over otherwise (last request wins)
                request = null;
                if (status === 'success') {
                    watchMarker(); // still in view after the append: look again
                }
            }
        });
    }

    /**
     * Scroll mode: the marker a screen ahead of the viewport, or already behind it (a jump to the end of the page),
     * loads the next page. A scroll check instead of IntersectionObserver, which does not fire for a jump past the marker.
     */
    function watchMarker() {
        var marker = $(PRODUCTS + ' .smc-sf-infinite[data-mode=scroll]:not(.smc-sf-failed)').get(0);

        if (marker && marker.getBoundingClientRect().top < window.innerHeight + 400) {
            loadMore();
        }
    }

    function onScroll() {
        if (!scrollQueued) {
            scrollQueued = true;
            window.requestAnimationFrame(function () {
                scrollQueued = false;
                watchMarker();
            });
        }
    }

    /**
     * Mobile drawer: open/close the filter block as an off-canvas panel (body class), with the dialog attributes,
     * focus into the panel and back to the button, and the button state. The class stays on the body, so the drawer
     * stays open while the visitor keeps choosing (the navigation is replaced on every load).
     *
     * @param {Boolean} open
     */
    function setDrawer(open) {
        var panel = $(PANEL),
            button = $('.smc-sf-drawer-toggle');

        $('body').toggleClass(DRAWER_ON, open);
        button.attr('aria-expanded', open ? 'true' : 'false');
        if (open) {
            panel.attr({role: 'dialog', 'aria-modal': 'true', 'aria-label': button.text()});
            panel.find('.smc-sf-drawer-close').trigger('focus');
        } else {
            panel.removeAttr('role aria-modal aria-label');
            if (button.is(':visible')) {
                button.trigger('focus');
            }
        }
    }

    /**
     * Tab stays inside the open drawer, Esc closes it.
     *
     * @param {jQuery.Event} event
     */
    function onDrawerKey(event) {
        var items;

        if (!$('body').hasClass(DRAWER_ON)) {
            return;
        }
        if (event.key === 'Escape') {
            setDrawer(false);
        } else if (event.key === 'Tab') {
            items = $(PANEL).find('a[href], button, input, select, [tabindex=0]').filter(':visible:not(:disabled)');
            if (!items.length) {
                return;
            }
            if (event.shiftKey && (document.activeElement === items[0] || !$.contains($(PANEL)[0], document.activeElement))) {
                event.preventDefault();
                items.last().trigger('focus');
            } else if (!event.shiftKey && document.activeElement === items[items.length - 1]) {
                event.preventDefault();
                items.first().trigger('focus');
            }
        }
    }

    /**
     * A click anywhere outside the panel and its button (the backdrop included) closes the drawer.
     *
     * @param {jQuery.Event} event
     */
    function onOutsideClick(event) {
        if ($('body').hasClass(DRAWER_ON) && !$(event.target).closest(PANEL + ', .smc-sf-drawer-toggle').length) {
            setDrawer(false);
        }
    }

    function bind() {
        $(PRODUCTS)
            .on('click.smcShopFilters', 'a.action.towishlist, a.action.tocompare', onActionClick);
        $(document)
            .on('click.smcShopFilters', '#layered-filter-block .filter-content a', onLinkClick)
            .on('click.smcShopFilters', PRODUCTS + ' .pages a', onLinkClick)
            .on('click.smcShopFilters', PRODUCTS + ' .smc-sf-selbar a', onLinkClick)
            .on('click.smcShopFilters', '.smc-sf-drawer-toggle', function () {
                setDrawer(true);
            })
            .on('click.smcShopFilters', '.smc-sf-drawer-close, .smc-sf-drawer-apply', function () {
                setDrawer(false);
            })
            .on('click.smcShopFilters', onOutsideClick)
            .on('keydown.smcShopFilters', onDrawerKey)
            .on('click.smcShopFilters', PRODUCTS + ' .smc-sf-load-more', loadMore)
            .on('click.smcShopFilters', '#layered-filter-block .filter-content li.item input', onCheckboxClick)
            .on('input.smcShopFilters', '#ln_slider_container_price input', onSliderInput)
            .on('change.smcShopFilters', '#ln_slider_container_price input', onSliderChange);
        $(window).on('popstate.smcShopFilters', onPopState);
    }

    $.widget('smc.shopFilters', {
        options: {
            ajax: true,
            keepScroll: false,
            drawer: null,
            ajaxWishlist: true,
            wishlistActive: true,
            infiniteMode: 'off',
            activeItems: []
        },

        /** @inheritdoc */
        _create: function () {
            this._accordion();
            this.element.find('#ln_slider_container_price input').first().each(function () {
                syncSlider(this, false);
            });

            ajaxWishlist = !!this.options.ajaxWishlist;
            wishlistActive = this.options.wishlistActive !== false;
            this._drawer();

            if (!bound) {
                bound = true;
                bind();
            }
            if (this.options.ajax) {
                current = this;
                this._infinite();

                if (!(window.history.state && window.history.state.smcShopFilters)) {
                    // Back to the first page of the visit restores it like any other loaded state.
                    window.history.replaceState(
                        $.extend({}, window.history.state, {smcShopFilters: window.location.href}),
                        '',
                        window.location.href
                    );
                }
            }
        },

        /**
         * Mobile drawer chrome, only with the option on: the button (outside the replaced fragments, made once) and
         * the close / apply buttons inside the panel (made again with every new navigation).
         *
         * @private
         */
        _drawer: function () {
            var labels = this.options.drawer,
                panel = this.element.closest(PANEL),
                open = $('body').hasClass(DRAWER_ON);

            if (!labels) {
                return;
            }
            $('body').addClass('smc-sf-drawer'); // the panel is off-canvas from here on (CSS, mobile only)
            if (!$('.smc-sf-drawer-toggle').length) {
                $('<button type="button" class="smc-sf-drawer-toggle" aria-controls="layered-filter-block" ' +
                    'aria-expanded="false"></button>').text(labels.open).insertBefore(PRODUCTS);
            }
            if (!panel.children('.smc-sf-drawer-head').length) {
                panel.prepend($('<div class="smc-sf-drawer-head">').append(
                    $('<button type="button" class="smc-sf-drawer-close"></button>').text(labels.close)
                ));
                panel.append($('<div class="smc-sf-drawer-foot">').append(
                    $('<button type="button" class="action primary smc-sf-drawer-apply"></button>').text(labels.apply)
                ));
            }
            if (open) {
                panel.attr({role: 'dialog', 'aria-modal': 'true', 'aria-label': labels.open, tabindex: '-1'});
            }
        },

        /**
         * Infinite pagination, once the widget is up: the toolbar pager gives way on the first page only (a page N
         * keeps it, the earlier pages stay reachable); the scroll listener exists only in scroll mode.
         *
         * @private
         */
        _infinite: function () {
            var marker = $(PRODUCTS + ' .smc-sf-infinite');

            $(PRODUCTS).toggleClass('smc-sf-infinite-on', marker.length > 0 && marker.attr('data-page') === '1');
            $(window).off('scroll.smcShopFilters');
            if (this.options.infiniteMode === 'scroll') {
                $(window).on('scroll.smcShopFilters', onScroll);
                $(watchMarker); // a short first page leaves the marker in view
            }
        },

        /**
         * Open: sections marked active by the server, the default codes and the ones open before the last load.
         *
         * @private
         */
        _accordion: function () {
            var codes = openCodes.concat(this.options.activeItems || []),
                items = this.element.find('[data-role=ln_collapsible]'),
                opened = [];

            if (!items.length) {
                return;
            }
            items.each(function (index) {
                if ($(this).hasClass('active') || codes.indexOf($(this).attr('attribute')) !== -1) {
                    opened.push(index);
                }
            });
            accordion({
                collapsibleElement: '[data-role=ln_collapsible]',
                header: '[data-role=ln_title]',
                content: '[data-role=ln_content]',
                openedState: 'active',
                collapsible: true,
                multipleCollapsible: true,
                active: opened
            }, this.element);
        },

        /**
         * Loads the products and the filters of a page URL and puts them in place.
         *
         * @param {String} url page URL, as the links have it (canonical, without the AJAX parameter)
         * @param {Boolean} push add a history entry (false when coming from Back/Forward)
         */
        load: function (url, push) {
            var keepScroll = this.options.keepScroll;

            url = url.split('#')[0];
            $('#ln_overlay').show();

            if (request) {
                request.abort();
            }
            request = $.ajax({
                url: url + (url.indexOf('?') === -1 ? '?' : '&') + 'shopfilters=1',
                method: 'GET',
                dataType: 'json',
                cache: true // Magento turns the jQuery cache off globally; a "_=" stamp would defeat Varnish
            }).done(function (data) {
                var list,
                    drawerOpen = $('body').hasClass(DRAWER_ON),
                    panelScroll = $(PANEL).scrollTop();

                openCodes = $(NAVIGATION).find('[data-role=ln_collapsible].active').map(function () {
                    return $(this).attr('attribute');
                }).get();
                openNodes = $(NAVIGATION).find('.smc-sf-tree details[open]').map(function () {
                    return $(this).closest('li').attr('data-category');
                }).get();
                list = $(PRODUCTS).html(data.products);
                $(NAVIGATION).html(data.navigation);
                $.each(openNodes, function (i, id) {
                    $(NAVIGATION).find('.smc-sf-tree li[data-category="' + id + '"] > details').attr('open', 'open');
                });
                formKeyInit(); // cached forms carry another visitor's form key
                list.trigger('contentUpdated');
                $(NAVIGATION).trigger('contentUpdated');
                if (drawerOpen) {
                    // The new panel replaced the old one: same scroll, focus back inside it.
                    $(PANEL).attr('tabindex', '-1').scrollTop(panelScroll).trigger('focus');
                }

                if (push) {
                    window.history.pushState({smcShopFilters: url}, '', url);
                }
                if (!keepScroll && !drawerOpen && list.length) {
                    window.scrollTo(0, Math.max(0, list.offset().top - 100)); // room for the theme's fixed header
                }
            }).fail(function (xhr, status) {
                if (status !== 'abort') {
                    window.location = url;
                }
            }).always(function () {
                request = null;
            });
        }
    });

    $.smc.shopFilters.active = active;

    return $.smc.shopFilters;
});
