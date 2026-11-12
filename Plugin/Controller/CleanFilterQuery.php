<?php
/**
 * SMCstylus_ShopFilters – 301 to the clean filter URL (sorted ids, valid values only, limits, hidden filters dropped).
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-shop-filters
 */
declare(strict_types=1);

namespace SMCstylus\ShopFilters\Plugin\Controller;

use Magento\Catalog\Api\CategoryRepositoryInterface;
use Magento\Framework\App\ActionInterface;
use Magento\Framework\App\Request\Http;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Store\Model\StoreManagerInterface;
use SMCstylus\ShopFilters\Model\AllowedFilters;
use SMCstylus\ShopFilters\Model\Config;
use SMCstylus\ShopFilters\Model\Url\FilterQuery;

class CleanFilterQuery
{
    public function __construct(
        private readonly Config $config,
        private readonly FilterQuery $filterQuery,
        private readonly AllowedFilters $allowedFilters,
        private readonly CategoryRepositoryInterface $categoryRepository,
        private readonly StoreManagerInterface $storeManager,
        private readonly ResultFactory $resultFactory,
        private readonly Http $request
    ) {
    }

    /**
     * Around (not before) so that the redirect is a real result and the page is never built.
     */
    public function aroundExecute(ActionInterface $subject, callable $proceed)
    {
        $storeId = (int)$this->storeManager->getStore()->getId();
        if (!$this->config->isEnabled($storeId) || !$this->request->isGet()) {
            return $proceed();
        }

        $uri = (string)$this->request->getRequestUri();
        $queryString = (string)parse_url($uri, PHP_URL_QUERY);
        if ($queryString === '') {
            return $proceed();
        }

        // Raw pairs in their original order; a candidate pair is a filter parameter (plain name or name[]).
        $candidateCodes = array_flip($this->allowedFilters->candidateCodes());
        $pairs = [];
        $candidates = [];
        foreach (explode('&', $queryString) as $pair) {
            $name = urldecode(explode('=', $pair, 2)[0]);
            $isArray = str_contains($name, '[');
            $code = $isArray ? substr($name, 0, (int)strpos($name, '[')) : $name;
            if (!isset($candidateCodes[$code])) {
                $pairs[] = $pair;
                continue;
            }
            if (!isset($candidates[$code])) {
                $pairs[] = $code; // placeholder at the first position
            }
            $candidates[$code] = $isArray ? [] : urldecode(explode('=', $pair, 2)[1] ?? ''); // last wins, as in PHP
        }
        if (!$candidates) {
            return $proceed();
        }

        $allowed = $this->allowed($storeId, array_keys($candidates));
        if ($allowed === null) {
            return $proceed();
        }
        $result = $this->filterQuery->normalize(
            $candidates,
            $allowed,
            $this->config->getMaxValues($storeId),
            $this->config->getMaxFilters($storeId),
            $this->config->getSingleValueCodes($storeId)
        );
        $filters = $result['filters'];
        $isAjax = $this->request->getParam(Config::AJAX_PARAM) !== null;
        if ($isAjax && !$result['changed']) {
            return $proceed();
        }
        if ($isAjax) {
            // AJAX never redirects: the cleaned values replace the raw ones for this request.
            foreach (array_keys($candidates) as $code) {
                $value = $filters[$code] ?? null;
                $value = is_array($value) ? $this->filterQuery->format($value) : $value;
                $this->request->setParam($code, $value);
                if ($value === null) {
                    $this->request->getQuery()->offsetUnset($code);
                } else {
                    $this->request->getQuery()->set($code, $value);
                }
            }
            return $proceed();
        }

        $out = [];
        foreach ($pairs as $pair) {
            if (!isset($candidates[$pair])) {
                $out[] = $pair;
            } elseif (isset($filters[$pair])) {
                $value = is_array($filters[$pair]) ? $this->filterQuery->format($filters[$pair]) : $filters[$pair];
                $out[] = $pair . '=' . rawurlencode($value);
            }
        }
        $clean = implode('&', $out);
        if ($clean === $queryString) {
            return $proceed(); // already the one canonical form of this combination
        }
        // Relative Location: never depends on the scheme or host the backend sees behind the proxies.
        $location = (string)strtok($uri, '?') . ($clean !== '' ? '?' . $clean : '');
        $redirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);
        $redirect->setUrl($location)->setHttpResponseCode(301);
        return $redirect;
    }

    /**
     * @param string[] $codes filter codes present in the URL
     * @return array<string,int[]>|null null when the page kind or the category cannot be resolved
     */
    private function allowed(int $storeId, array $codes): ?array
    {
        if ($this->request->getControllerName() === 'result') {
            return $this->allowedFilters->forSearch($storeId, $codes);
        }
        try {
            $category = $this->categoryRepository->get((int)$this->request->getParam('id'), $storeId);
        } catch (NoSuchEntityException) {
            return null;
        }
        return $this->allowedFilters->forCategory($category, $storeId, $codes);
    }
}
