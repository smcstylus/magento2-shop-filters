<?php
/**
 * SMCstylus_ShopFilters – storefront view model: enabled flag, counter text and single-value check.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-shop-filters
 */
declare(strict_types=1);

namespace SMCstylus\ShopFilters\ViewModel;

use Magento\Framework\View\Element\Block\ArgumentInterface;
use SMCstylus\ShopFilters\Model\Config;

class Counter implements ArgumentInterface
{
    public function __construct(private readonly Config $config)
    {
    }

    public function isEnabled(): bool
    {
        return $this->config->isEnabled();
    }

    /**
     * hidden | number | number_text
     */
    public function mode(): string
    {
        return $this->config->getCounter();
    }

    public function label(int $count): string
    {
        return (string)($count === 1 ? __('item') : __('items'));
    }

    public function isSingleValue(string $code): bool
    {
        return in_array($code, $this->config->getSingleValueCodes(), true);
    }
}
