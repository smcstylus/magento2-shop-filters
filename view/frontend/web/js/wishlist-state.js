/**
 * SMCstylus_ShopFilters – hearts on every page.
 *
 * State: a heart whose product is in the wishlist gets "active" (the theme draws it filled), painted from the
 * "wishlist" section (product_ids, see Plugin/CustomerData), so it also works on pages from the full page cache.
 * "smc-wl-quiet" marks hearts filled from data, not by a click: the theme plays its burst only after a click.
 *
 * Click (AJAX Wishlist setting on): adds or removes the product (Controller/Ajax/Wishlist.php) and the page stays;
 * the heart changes at once and goes back if the server refuses. A guest gets a short note with a sign-in link.
 * Setting off: Magento's own add, and a filled heart opens the wishlist (the stock add would raise the quantity).
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-shop-filters
 */
define([
    'jquery',
    'Magento_Customer/js/customer-data',
    'mage/translate',
    'mage/cookies',
    'domReady!'
], function ($, customerData) {
    'use strict';

    var HEART = '[data-action="add-to-wishlist"]',
        wishlist = customerData.get('wishlist'),
        toastTimer = null;

    /**
     * @param {Element} link
     * @returns {String}
     */
    function productId(link) {
        try {
            return String(JSON.parse(link.getAttribute('data-post')).data.product);
        } catch (e) {
            return '';
        }
    }

    function paint() {
        var ids = (wishlist().product_ids || []).map(String);

        $(HEART).each(function () {
            var link = $(this),
                inList = ids.indexOf(productId(this)) !== -1;

            if (link.data('smcBusy')) {
                return; // a click is on its way; the reload after it paints this heart
            }
            if (inList && !link.hasClass('active')) {
                link.addClass('active smc-wl-quiet');
            } else if (!inList) {
                link.removeClass('active smc-wl-quiet');
            }
            link.attr('aria-pressed', inList ? 'true' : 'false');
        });
    }

    /**
     * @param {String} text
     * @param {Object} [link] {url, label}
     */
    function toast(text, link) {
        var box = $('#smc-wl-toast');

        if (!box.length) {
            box = $('<div id="smc-wl-toast" class="smc-wl-toast" role="status" aria-live="polite"></div>')
                .appendTo(document.body);
        }
        box.empty().append($('<span></span>').text(text));
        if (link) {
            box.append(' ', $('<a></a>').attr('href', link.url).text(link.label));
        }
        box.addClass('is-visible');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(function () {
            box.removeClass('is-visible');
        }, 5000);
    }

    /**
     * @param {Object} config
     */
    function signIn(config) {
        toast($.mage.__('Sign in to save products to your wish list.'), {
            url: config.loginUrl,
            label: $.mage.__('Sign In')
        });
    }

    /**
     * @param {jQuery} link
     * @param {Boolean} on
     * @param {Boolean} burst
     */
    function setHeart(link, on, burst) {
        link.toggleClass('active', on).toggleClass('smc-wl-quiet', on && !burst).attr('aria-pressed', String(on));
    }

    /**
     * @param {Object} config
     * @param {jQuery} link
     */
    function toggle(config, link) {
        var remove = link.hasClass('active');

        if (!customerData.get('customer')().firstname) {
            signIn(config);
            return;
        }
        if (link.data('smcBusy')) {
            return;
        }
        link.data('smcBusy', true);
        setHeart(link, !remove, true);
        $.ajax({
            url: config.url,
            method: 'POST',
            dataType: 'json',
            data: {product: productId(link[0]), remove: remove ? 1 : 0, form_key: $.mage.cookies.get('form_key')}
        }).done(function (data) {
            if (data.success) {
                return; // etc/frontend/sections.xml reloads the "wishlist" section, which repaints every heart
            }
            setHeart(link, remove, false);
            if (data.login) {
                signIn(config);
            } else {
                toast(data.message || $.mage.__('We can\'t update your wish list right now.'));
            }
        }).fail(function () {
            setHeart(link, remove, false);
            toast($.mage.__('We can\'t update your wish list right now.'));
        }).always(function () {
            link.removeData('smcBusy');
        });
    }

    return function (config) {
        wishlist.subscribe(paint);
        $(document).on('contentUpdated', paint);
        paint();

        // Capture phase: runs before the stock data-post handler and any other click handler of the heart.
        document.addEventListener('click', function (event) {
            var link = event.target.closest && event.target.closest(HEART);

            if (!link || (!config.ajax && !$(link).hasClass('active'))) {
                return;
            }
            event.preventDefault();
            event.stopPropagation();
            if (config.ajax) {
                toggle(config, $(link));
            } else {
                window.location.href = config.wishlistUrl;
            }
        }, true);
    };
});
