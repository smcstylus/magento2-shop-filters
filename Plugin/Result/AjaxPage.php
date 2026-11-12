<?php
/**
 * SMCstylus_ShopFilters – AJAX answer (?shopfilters=1): the product list and the filters as JSON, with the cache headers
 * and tags of the page, so Varnish / the built-in page cache store it and purge it like the page.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-shop-filters
 */
declare(strict_types=1);

namespace SMCstylus\ShopFilters\Plugin\Result;

use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\View\Result\Page;
use Magento\PageCache\Model\Layout\LayoutPlugin;
use SMCstylus\ShopFilters\Model\Config;

class AjaxPage
{
    private const ACTIONS = ['catalog_category_view', 'catalogsearch_result_index'];

    public function __construct(
        private readonly Config $config,
        private readonly HttpRequest $request,
        private readonly LayoutPlugin $pageCacheLayout
    ) {
    }

    /**
     * @return Page|mixed
     */
    public function aroundRenderResult(Page $subject, callable $proceed, ResponseInterface $response)
    {
        if (!$response instanceof HttpResponse
            || !($this->request->isGet() || $this->request->isHead()) // HEAD shares the cache key of GET
            || $this->request->getParam(Config::AJAX_PARAM) === null
            || !in_array($this->request->getFullActionName(), self::ACTIONS, true)
            || !$this->config->isEnabled()
            || !$this->config->isAjax()
        ) {
            return $proceed($response);
        }

        // Links built from the current query or URL (clear link, pager, toolbar, the uenc return URL of cart/compare
        // forms) must not carry the AJAX parameter: they are clicked or followed outside the AJAX call.
        $this->request->setQueryValue(Config::AJAX_PARAM, null);
        $this->request->setRequestUri(rtrim((string)preg_replace(
            '/(?<=[?&])' . Config::AJAX_PARAM . '(?:=[^&]*)?(?:&|$)/',
            '',
            (string)$this->request->getRequestUri()
        ), '?&'));
        $layout = $subject->getLayout();
        $layout->publicBuild(); // generation sets the public cache headers (Magento LayoutPlugin::afterGenerateElements)
        $products = $layout->getBlock('smc.shopfilters.products');
        $navigation = $layout->getBlock('smc.shopfilters.navigation');
        if (!$products || !$navigation) {
            return $proceed($response); // our layout handle is missing: not a filter page
        }
        // Counts as AJAX with or without X-Requested-With, so block-level AJAX rewrites (e.g. SMCstylus_Webp <picture>)
        // are always in the cached answer.
        $this->request->setParam('isAjax', true);
        $json = json_encode(
            ['products' => $products->getChildHtml(), 'navigation' => $navigation->getChildHtml()],
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR
        );
        // X-Magento-Tags by Magento's own rule (identities of every block, ESI blocks skipped under Varnish), after the
        // blocks have rendered so the product list knows its products.
        $this->pageCacheLayout->afterGetOutput($layout, '');
        $response->representJson($json);
        return $subject;
    }
}
