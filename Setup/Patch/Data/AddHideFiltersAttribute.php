<?php
/**
 * SMCstylus_ShopFilters – Adds the category attribute smc_sf_hide_filters (filters not shown on that category).
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-shop-filters
 */
declare(strict_types=1);

namespace SMCstylus\ShopFilters\Setup\Patch\Data;

use Magento\Catalog\Model\Category;
use SMCstylus\ShopFilters\Model\Category\Attribute\Backend\CodeList;
use Magento\Eav\Model\Entity\Attribute\ScopedAttributeInterface;
use Magento\Eav\Setup\EavSetupFactory;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;
use SMCstylus\ShopFilters\Model\Category\Attribute\Source\FilterableAttributes;

class AddHideFiltersAttribute implements DataPatchInterface
{
    public const CODE = 'smc_sf_hide_filters';

    public function __construct(
        private readonly ModuleDataSetupInterface $setup,
        private readonly EavSetupFactory $eavSetupFactory
    ) {
    }

    public function apply(): self
    {
        $eav = $this->eavSetupFactory->create(['setup' => $this->setup]);
        if (!$eav->getAttributeId(Category::ENTITY, self::CODE)) {
            $eav->addAttribute(Category::ENTITY, self::CODE, [
                'type' => 'varchar',
                'label' => 'Hidden filters',
                'input' => 'multiselect',
                'source' => FilterableAttributes::class,
                'backend' => CodeList::class,
                'required' => false,
                'global' => ScopedAttributeInterface::SCOPE_STORE,
                'visible' => true,
                'sort_order' => 90,
                'group' => 'Display Settings',
                'note' => 'Layered navigation filters that are not shown (and not accepted in the URL) on this category.',
            ]);
        }
        return $this;
    }

    public static function getDependencies(): array
    {
        return [];
    }

    public function getAliases(): array
    {
        return [];
    }
}
