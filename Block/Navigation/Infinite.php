<?php
/**
 * SMCstylus_ShopFilters – "load more" marker after the product list (infinite pagination).
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-shop-filters
 */
declare(strict_types=1);

namespace SMCstylus\ShopFilters\Block\Navigation;

use Magento\Catalog\Block\Product\ProductList\Toolbar;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use SMCstylus\ShopFilters\Model\Config as ModuleConfig;

class Infinite extends Template
{
    /**
     * @param Context $context
     * @param ModuleConfig $config
     * @param array $data
     */
    public function __construct(Context $context, private readonly ModuleConfig $config, array $data = [])
    {
        parent::__construct($context, $data);
    }

    /**
     * button | scroll, or empty when nothing may be rendered (mode off or module disabled). Without AJAX the
     * control is a plain link to the next page.
     */
    public function getMode(): string
    {
        $mode = $this->config->getInfiniteMode();
        return $this->config->isEnabled() && in_array($mode, ['button', 'scroll'], true)
            ? $mode
            : '';
    }

    /**
     * URL of the next page (current filters, sort and limit, no AJAX parameter), empty on the last one.
     */
    public function getNextUrl(): string
    {
        $toolbar = $this->getLayout()->getBlock('product_list_toolbar');
        // No collection: the list is not rendered (anchor category in "Static block only" mode).
        if (!$toolbar instanceof Toolbar || $toolbar->getCollection() === null
            || $toolbar->getCurrentPage() >= $toolbar->getLastPageNum()) {
            return '';
        }
        return html_entity_decode($toolbar->getPagerUrl(['p' => $toolbar->getCurrentPage() + 1]));
    }

    /**
     * Current page of the list (first page = the toolbar pager stays out of the way).
     */
    public function getCurrentPage(): int
    {
        $toolbar = $this->getLayout()->getBlock('product_list_toolbar');
        return $toolbar instanceof Toolbar && $toolbar->getCollection() !== null ? (int)$toolbar->getCurrentPage() : 0;
    }

    /** @inheritdoc */
    protected function _toHtml()
    {
        return $this->getMode() === '' || $this->getCurrentPage() === 0 ? '' : parent::_toHtml();
    }
}
