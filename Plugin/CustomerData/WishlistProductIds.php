<?php
/**
 * SMCstylus_ShopFilters – every product id of the customer's wishlist in the "wishlist" section, so the hearts of
 * cached pages can show their state (the stock section only carries the last 3 items).
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-shop-filters
 */
declare(strict_types=1);

namespace SMCstylus\ShopFilters\Plugin\CustomerData;

use Magento\Framework\App\ResourceConnection;
use Magento\Wishlist\CustomerData\Wishlist;
use Magento\Wishlist\Helper\Data as WishlistHelper;

class WishlistProductIds
{
    public function __construct(
        private readonly WishlistHelper $wishlistHelper,
        private readonly ResourceConnection $resource
    ) {
    }

    /**
     * One plain query on wishlist_item (no product loading), limited to the store views the wishlist is shared with.
     *
     * @param Wishlist $subject
     * @param array $result
     * @return array
     */
    public function afterGetSectionData(Wishlist $subject, array $result): array
    {
        $result['product_ids'] = [];
        if (empty($result['counter'])) {
            return $result;
        }
        $wishlist = $this->wishlistHelper->getWishlist();
        if (!$wishlist->getId()) {
            return $result;
        }
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->distinct()
            ->from($this->resource->getTableName('wishlist_item'), 'product_id')
            ->where('wishlist_id = ?', (int) $wishlist->getId())
            ->where('store_id IN (?)', array_map('intval', $wishlist->getSharedStoreIds()));
        $result['product_ids'] = array_map('intval', $connection->fetchCol($select));

        return $result;
    }
}
