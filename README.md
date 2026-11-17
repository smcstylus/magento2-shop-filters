<div align="center">

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="media/readme/logo-light.svg">
  <img src="media/readme/logo.svg" alt="SMCstylus" width="72">
</picture>

# Shop Filters

**A layered navigation for the Magento 2 storefront: several values per filter, a cacheable AJAX product list, price slider and category tree, every setting per store view. A replacement for Mageplaza Layered Navigation.**

[![Magento](https://img.shields.io/badge/Magento-2.4.6%20–%202.4.6--p15-EE672F?logo=magento&logoColor=white)](#requirements)
[![PHP](https://img.shields.io/badge/PHP-8.1%20–%208.2-777BB4?logo=php&logoColor=white)](#requirements)
[![License: MIT](https://img.shields.io/badge/License-MIT-2ea44f)](LICENSE)
![Languages](https://img.shields.io/badge/i18n-en%20·%20ro%20·%20fr%20·%20de%20·%20it-0a7bbb)

[What it does](#what-it-does) · [Requirements](#requirements) · [Install](#install) · [Configuration](#configuration) · [Replacing Mageplaza](#replacing-mageplaza-layered-navigation) · [Uninstall](#uninstall)

<br>

<a href="media/readme/filters-storefront.png"><img src="media/readme/filters-storefront.png" alt="A category page with two values ticked in the Color filter, the Now shopping by block with Clear All and the product list" width="900"></a>

<sub>A category page with two values ticked in one filter: the chosen values on top, the counters after each value and the product list on the right (demo data).</sub>

</div>

---

## What it does

<table>
<tr>
<td width="33%" valign="top">

### ☑️ Several values per filter
Tick more than one value in a filter: values of one filter combine with OR, different filters with AND. Counters show what you would get by adding a value.

</td>
<td width="33%" valign="top">

### ⚡ AJAX that is cached
Filters, sorting, page size and pagination load through a GET request that Varnish and the page cache serve, and a product save purges.

</td>
<td width="33%" valign="top">

### 🔗 Old links keep working
`?color=83%2C85` stays the address format. Unclean links redirect (301) to the clean form; everything else in the address is left alone.

</td>
</tr>
<tr>
<td valign="top">

### 🎚️ Price slider
A slider with two number fields for the price filter, applied as `price=<from>-<to>`.

</td>
<td valign="top">

### 🌳 Category tree
The category filter as a nested tree, with depth, start level and expand all.

</td>
<td valign="top">

### 🙈 Hide filters per category
A field in the category form lists the filters a category does not show, per store view.

</td>
</tr>
<tr>
<td valign="top">

### ♾️ Infinite pagination
A Load more button or loading on scroll, or plain pagination.

</td>
<td valign="top">

### ❤️ AJAX wishlist
Hearts on every page show what is already in the wishlist; one click adds or removes the product without leaving the page.

</td>
<td valign="top">

### 📱 Optional extras
Bar with the chosen filters, side drawer for filters on phones, kept scroll position. All off by default.

</td>
</tr>
</table>

Also: the markup of the stock filters is kept (ids, `data-role` attributes, CSS classes), so themes that style a Mageplaza layered navigation keep their look; filter links carry `rel="nofollow"`; there is no inline script, so a strict Content Security Policy is fine; without JavaScript every filter is a plain link; with the module disabled for a store view that view uses the stock Magento layered navigation.

## Requirements

- Magento Open Source / Adobe Commerce 2.4.6 or later, tested up to 2.4.6-p15
- PHP 8.1 – 8.2
- [SMCstylus_MainCore](https://github.com/smcstylus/magento2-main-core) 1.27.0 or later
- Works with OpenSearch / Elasticsearch, Varnish and the built-in page cache. It does not replace any Magento class (no `preference`).

## Install

**Prerequisites:** a Magento store with Composer, and
[SMCstylus_MainCore](https://github.com/smcstylus/magento2-main-core) 1.27.0 or later
(Composer installs it as a dependency).

```bash
composer require smcstylus/module-shop-filters
bin/magento module:enable SMCstylus_ShopFilters
bin/magento setup:upgrade
bin/magento setup:di:compile   # production mode
bin/magento cache:flush
```

<details>
<summary>Without Composer</summary>

Copy the module to `app/code/SMCstylus/ShopFilters` (and SMCstylus_MainCore to
`app/code/SMCstylus/MainCore` if it is not there yet), then run the four `bin/magento` commands
above.

</details>

**First run:** open a category page or a search result page and tick two values in one filter. Open
**Stores → Configuration → SMCstylus → Shop Filters** to change the settings (the **Configure** button on
the module's About and Help pages opens it).

**Update:** `composer update smcstylus/module-shop-filters`, then `setup:upgrade`,
`setup:di:compile` (production mode) and `cache:flush`.

## Replacing Mageplaza Layered Navigation

Do it in one step, in a maintenance window: disable `Mageplaza_LayeredNavigation` and
`Mageplaza_AjaxLayer` and enable `SMCstylus_ShopFilters` in the same run. They must never be enabled
together: the filters would be drawn twice.

```bash
bin/magento module:disable Mageplaza_LayeredNavigation Mageplaza_AjaxLayer
composer require smcstylus/module-shop-filters
bin/magento module:enable SMCstylus_ShopFilters
bin/magento setup:upgrade
bin/magento setup:di:compile   # production mode
bin/magento cache:flush
```

- The markup, ids and CSS classes that Mageplaza themes style are kept, so the look stays. The counter
  text is now translated; set **Product Counter** to **Number** to show the number only.
- Settings are not imported: configure Shop Filters per store view. The Mageplaza category field for
  hidden filters is not migrated either; use **Hidden filters** in the category form.
- Theme code that reads the Mageplaza settings (`layered_navigation/general/...`) or overrides Mageplaza
  templates no longer has an effect: remove it. To change the markup, override the templates
  `SMCstylus_ShopFilters::layer/*.phtml` in your theme.

## Configuration

**Stores → Configuration → SMCstylus → Shop Filters.** Every setting can be set per website and per
store view.

<a href="media/readme/settings.png"><img src="media/readme/settings.png" alt="The Shop Filters configuration section: General, Display, Infinite Pagination, Price and Category Filter groups" width="700"></a>

<sub>The settings section, with the default values (demo data).</sub>

| Group | Setting | Default | What it does |
|---|---|---|---|
| General | Enabled | Yes | No: the store view uses the stock Magento layered navigation. |
| General | Load Products with AJAX | Yes | Filter clicks, sorting, page size and pagination update the list without a page load. |
| General | AJAX Wishlist | Yes | A logged-in customer adds to or removes from the wishlist (any page) and adds to the compare list (product list), and stays on the page; a guest gets a sign-in note. |
| Display | Product Counter | Number and text | After each value: nothing, the number, or the number with a translated text ("3 items"). |
| Display | Selected Filters Bar | No | Chips with the chosen values above the product list, and Clear all. |
| Display | Mobile Drawer | No | Below 768 px the filters open in a side drawer. |
| Display | Keep Scroll Position | No | The page does not jump to the product list after a filter click. |
| Infinite Pagination | Mode | Off | Off, a Load more button, or loading on scroll. |
| Price | Price Slider | Yes | The price filter as a slider (only when the price attribute is filterable). |
| Category Filter | Render as Tree | No | Nested tree instead of a flat list (needs Display Category Filter in Catalog → Catalog → Layered Navigation). |
| Category Filter | Tree Depth | 2 | 1 to 5 levels. |
| Category Filter | Start From | Current category | Root category or the current one. |
| Category Filter | Expand All | No | All branches open from the start. |
| Filters | Single-Value Attributes | none | Filters that allow one value at a time; all others allow several. |
| Limits | Maximum Values per Filter | 10 | Safety limit: a link with more values in one filter is cut and redirected. |
| Limits | Maximum Active Filters | 10 | Safety limit: a link with more filters is cut and redirected. |

**Hidden filters per category:** **Catalog → Categories**, section **Display Settings**, field **Hidden
filters** (per store view, empty by default). A hidden filter is neither shown nor accepted in the links
of that category.

Which attributes are filters, and in which order, stays Magento's decision (**Stores → Attributes →
Product**, tab Storefront Properties).

**About this module**

<a href="media/readme/admin-about.png"><img src="media/readme/admin-about.png" alt="The About page of the module in the Magento admin: what it does, the setup steps and the technical data" width="900"></a>

<sub>SMCstylus Tools, Shop Filters, About: the features and the three setup steps.</sub>

## Uninstall

```bash
bin/magento module:disable SMCstylus_ShopFilters
composer remove smcstylus/module-shop-filters
bin/magento setup:upgrade
bin/magento setup:di:compile   # production mode
bin/magento cache:flush
```

What stays in the database: the category attribute `smc_sf_hide_filters` (and its values) and the
`smc_shopfilters/*` rows of `core_config_data`. They are harmless; delete them by hand if you want
them gone. Nothing else is created.

## Where things are

- Admin: **SMCstylus Tools → Shop Filters → Configuration / Help / About**
- Settings: `smc_shopfilters/*` in `core_config_data` (section `smc_shopfilters` in `etc/adminhtml/system.xml`)
- Storefront templates: `view/frontend/templates/layer/*.phtml` (override them in your theme)
- AJAX: the same address with `shopfilters=1` returns JSON `{products, navigation}`

## Links

- Repository: <https://github.com/smcstylus/magento2-shop-filters>
- Changelog: [CHANGELOG.md](CHANGELOG.md)
- Issues: <https://github.com/smcstylus/magento2-shop-filters/issues>

## License

MIT. See [LICENSE](LICENSE), and [NOTICE](NOTICE) for the parts that come from others.

© Mihai Calin Simion · [simion.mihai.calin@gmail.com](mailto:simion.mihai.calin@gmail.com) · [smcstylus.com](https://smcstylus.com) · [github.com/smcstylus](https://github.com/smcstylus)
