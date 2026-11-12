<?php
/**
 * SMCstylus_ShopFilters – Backend of the hide-filters category attribute: list of attribute codes stored as a,b,c.
 * (Magento's ArrayBackend keeps only numeric values, which would empty a list of codes.)
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-shop-filters
 */
declare(strict_types=1);

namespace SMCstylus\ShopFilters\Model\Category\Attribute\Backend;

use Magento\Eav\Model\Entity\Attribute\Backend\AbstractBackend;

class CodeList extends AbstractBackend
{
    public function beforeSave($object)
    {
        $code = $this->getAttribute()->getAttributeCode();
        $value = $object->getData($code);
        if (is_array($value)) {
            $value = implode(',', array_unique(array_filter($value, 'strlen')));
            $object->setData($code, $value !== '' ? $value : null);
        }
        return parent::beforeSave($object);
    }
}
