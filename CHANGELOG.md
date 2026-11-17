# Changelog

All notable changes to this module are documented in this file.

The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

## [1.1.0] - 2026-11-17

### Added
- Wishlist hearts on every page (product list, product page, widgets) show whether the product is already in the
  customer's wishlist (class `active`, `aria-pressed`), also on pages served from the full page cache: the
  `wishlist` section carries every product id of the wishlist (`product_ids`).
- With AJAX Wishlist on, a click on a filled heart removes the product, on an empty one adds it, without leaving the
  page; the heart changes at once and goes back if the server refuses. A guest, or a customer whose session expired,
  gets a short note with a sign-in link. With the setting off, Magento's own add stays and a filled heart opens the
  wishlist.
- Translations of the new texts (en, ro, fr, de, it).

### Changed
- Adding a product that is already in the wishlist changes nothing (Magento's add would raise its quantity).
- No success message after a heart click: the heart itself is the feedback.

## [1.0.0] - 2026-11-12

First release, under the MIT licence. Needs SMCstylus Main Core 1.27.0 or later. Replaces Mageplaza Layered
Navigation and Ajax Layer (disable both in the same step).

### Added
- Layered navigation for category and search pages with several values per filter (OR inside a filter,
  AND between filters), correct counters, the markup, ids and CSS classes that themes already style, and
  `?code=id1,id2` links (old links keep working).
- AJAX product list through a cacheable GET (`shopfilters=1`, JSON `{products, navigation}`): filters, Clear
  All, removing a filter, sorting, page size and pagination, with browser history, a loading overlay (styled by
  the module, a theme's own `.ln_overlay` rules win) and a normal page load on a network error. The answer carries the page cache headers and tags, so Varnish and the built-in
  page cache store it and a product save purges it. Without JavaScript every filter is a plain link.
- Safe links: only valid attribute codes and option ids are accepted, with limits for values per filter and
  active filters; an unclean filter part redirects (301) to the clean form and leaves the other parameters
  alone; filter links are `nofollow`; no inline script; no Magento class is replaced.
- Price slider (two range and two number inputs), category filter as a tree (depth, start level, expand all),
  filters hidden per category (category field `smc_sf_hide_filters`, per store view), single-value filters.
- Infinite pagination (Load more button or loading on scroll) and AJAX wishlist / compare from the product
  list (one request per click, never added twice on an error; the wishlist part follows the store's wishlist
  switch).
- Optional, off by default: selected-filters bar, mobile filter drawer, kept scroll position.
- Product counter setting (hidden, number, or number with a translated text).
- Settings section Stores > Configuration > SMCstylus > Shop Filters, every setting per store view; Help and
  About pages in the admin; translations in en, ro, fr, de and it.
