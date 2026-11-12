<?php
/**
 * SMCstylus_ShopFilters – Swatch links of the layered navigation toggle the option inside the current selection.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-shop-filters
 */
declare(strict_types=1);

namespace SMCstylus\ShopFilters\Plugin\Block;

use Magento\Framework\App\RequestInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Swatches\Block\LayeredNavigation\RenderLayered;
use SMCstylus\ShopFilters\Model\Config;
use SMCstylus\ShopFilters\Model\Url\FilterUrl;

class SwatchUrl
{
    public function __construct(
        private readonly Config $config,
        private readonly FilterUrl $filterUrl,
        private readonly RequestInterface $request,
        private readonly StoreManagerInterface $storeManager
    ) {
    }

    public function aroundBuildUrl(RenderLayered $subject, callable $proceed, $attributeCode, $optionId)
    {
        if (!$this->config->isEnabled((int)$this->storeManager->getStore()->getId())) {
            return $proceed($attributeCode, $optionId);
        }
        // Replaces the stock URL entirely (no proceed): an after-plugin would build a URL only to throw it away.
        $code = (string)$attributeCode;
        $selected = $this->filterUrl->selected($code, $this->request->getParam($code));
        return $this->filterUrl->toggle($code, $selected, (int)$optionId);
    }
}
