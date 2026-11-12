<?php
/**
 * SMCstylus_ShopFilters – selected-filters bar: one chip per active value, rendered only when the option is on.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-shop-filters
 */
declare(strict_types=1);

namespace SMCstylus\ShopFilters\Block\Navigation;

use Magento\Catalog\Model\Layer\Resolver;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use SMCstylus\ShopFilters\Model\Config as ModuleConfig;

class SelectedBar extends Template
{
    /**
     * @param Context $context
     * @param Resolver $layerResolver
     * @param ModuleConfig $config
     * @param array $data
     */
    public function __construct(
        Context $context,
        private readonly Resolver $layerResolver,
        private readonly ModuleConfig $config,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /**
     * @return array[] each {filter, label, url}: the remove URL drops this one value only
     */
    public function getChips(): array
    {
        $chips = [];
        foreach ($this->layerResolver->get()->getState()->getFilters() as $item) {
            $chips[] = [
                'filter' => (string)$item->getFilter()->getName(),
                'label' => strip_tags((string)$item->getLabel()),
                'url' => (string)$item->getRemoveUrl(),
            ];
        }
        return $chips;
    }

    /**
     * Same URL as the Clear All link of the filter block (its state block builds it).
     */
    public function getClearUrl(): string
    {
        $nav = $this->getLayout()->getBlock('catalog.leftnav') ?: $this->getLayout()->getBlock('catalogsearch.leftnav');
        return $nav ? (string)$nav->getClearUrl() : '';
    }

    /** @inheritdoc */
    protected function _toHtml()
    {
        return $this->config->isEnabled() && $this->config->isSelectedBar() && $this->getChips()
            ? parent::_toHtml()
            : '';
    }
}
