<?php
/**
 * SMCstylus_ShopFilters – Category filter that can render as a tree (several levels, counts per node); with the
 * tree setting off it is the stock filter.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-shop-filters
 */
declare(strict_types=1);

namespace SMCstylus\ShopFilters\Model\Layer\Filter;

use Magento\Catalog\Api\CategoryRepositoryInterface;
use Magento\Catalog\Model\Layer;
use Magento\Catalog\Model\ResourceModel\Category\CollectionFactory as CategoryCollectionFactory;
use Magento\Catalog\Model\Layer\Filter\DataProvider\CategoryFactory as CategoryDataProviderFactory;
use Magento\Catalog\Model\Layer\Filter\Item\DataBuilder;
use Magento\Catalog\Model\Layer\Filter\ItemFactory;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Escaper;
use Magento\Store\Model\StoreManagerInterface;
use SMCstylus\ShopFilters\Model\Config;
use SMCstylus\ShopFilters\Model\Layer\FacetCounter;
use SMCstylus\ShopFilters\Model\Url\FilterUrl;

class Category extends \Magento\CatalogSearch\Model\Layer\Filter\Category
{
    /** @var int the category selected through "cat" (0 = none) */
    private int $selectedId = 0;

    /** @var array<int,array>|null */
    private ?array $tree = null;

    /** @var array<int,array<int,array{id:int,name:string}>>|null parent id => children (active, by position), whole subtree */
    private ?array $subtree = null;

    /**
     * @param ItemFactory $filterItemFactory
     * @param StoreManagerInterface $storeManager
     * @param Layer $layer
     * @param DataBuilder $itemDataBuilder
     * @param Escaper $escaper
     * @param CategoryDataProviderFactory $categoryDataProviderFactory
     * @param Config $config
     * @param FilterUrl $filterUrl
     * @param FacetCounter $facetCounter
     * @param CategoryRepositoryInterface $categoryRepository
     * @param CategoryCollectionFactory $categoryCollectionFactory
     * @param array $data
     */
    public function __construct(
        ItemFactory $filterItemFactory,
        StoreManagerInterface $storeManager,
        Layer $layer,
        DataBuilder $itemDataBuilder,
        Escaper $escaper,
        CategoryDataProviderFactory $categoryDataProviderFactory,
        private readonly Config $config,
        private readonly FilterUrl $filterUrl,
        private readonly FacetCounter $facetCounter,
        private readonly CategoryRepositoryInterface $categoryRepository,
        private readonly CategoryCollectionFactory $categoryCollectionFactory,
        array $data = []
    ) {
        parent::__construct(
            $filterItemFactory,
            $storeManager,
            $layer,
            $itemDataBuilder,
            $escaper,
            $categoryDataProviderFactory,
            $data
        );
    }

    /**
     * @inheritdoc
     */
    public function apply(RequestInterface $request)
    {
        parent::apply($request);
        if (!$this->isTree()) {
            return $this;
        }
        foreach ($this->getLayer()->getState()->getFilters() as $item) {
            if ($item->getFilter() === $this) {
                $this->selectedId = (int)$item->getValue();
            }
        }
        $id = (int)$request->getParam($this->_requestVar);
        if (!$this->selectedId && $id > 0 && $id !== (int)$this->getLayer()->getCurrentCategory()->getId()) {
            // The stock filter drops the state item when a parent category is inactive at the default scope (the
            // store's root category is on this shop); the tree and the other filters' counts need it.
            $category = $this->selectable($id);
            if ($category) {
                $this->selectedId = $id;
                $this->getLayer()->getState()->addFilter($this->_createItem((string)$category->getName(), $id));
            }
        }
        // The stock filter lets the search aggregate only the children of the shown category; the tree needs
        // every level it shows (the placeholder takes the last value set).
        $ids = $this->descendantIds((int)$this->treeRoot()->getId(), $this->depth());
        if ($ids) {
            $this->getLayer()->getProductCollection()->addFieldToFilter('category_ids_to_aggregate', $ids);
        }
        return $this;
    }

    public function isTree(): bool
    {
        $storeId = (int)$this->getStoreId();
        return $this->config->isEnabled($storeId) && $this->config->isCategoryTree($storeId);
    }

    /**
     * Nodes ['id','label','url','count','selected','open','children'] below the root (store root or current category),
     * down to category/tree_depth levels; categories without products are left out unless selected.
     *
     * @return array<int,array>
     */
    public function getTree(): array
    {
        if ($this->tree === null) {
            $counts = $this->selectedId
                // as if the selection were not there, so the other branches keep their numbers
                ? ($this->facetCounter->countWithout($this->getLayer(), 'cat', 'category') ?? [])
                : array_map(
                    static fn(array $m): int => (int)$m['count'],
                    $this->getLayer()->getProductCollection()->getFacetedData('category')
                );
            $this->tree = $this->nodes((int)$this->treeRoot()->getId(), $this->depth(), $counts);
        }
        return $this->tree;
    }

    /**
     * @return \Magento\Catalog\Api\Data\CategoryInterface|null the active category of this store's tree, or null
     */
    private function selectable(int $id)
    {
        try {
            $category = $this->categoryRepository->get($id, (int)$this->getStoreId());
        } catch (\Magento\Framework\Exception\NoSuchEntityException) {
            return null;
        }
        $rootId = (int)$this->_storeManager->getStore()->getRootCategoryId();
        return $category->getIsActive() && in_array($rootId, array_map('intval', explode('/', (string)$category->getPath())), true)
            ? $category : null;
    }

    private function treeRoot()
    {
        $storeId = (int)$this->getStoreId();
        return $this->config->getCategoryLevels($storeId) === 'root'
            ? $this->categoryRepository->get((int)$this->_storeManager->getStore()->getRootCategoryId(), $storeId)
            : $this->getLayer()->getCurrentCategory();
    }

    private function depth(): int
    {
        return $this->config->getCategoryTreeDepth((int)$this->getStoreId());
    }

    /**
     * Every active category of the tree below the root, down to the tree depth, in ONE query (children by parent id,
     * ordered by position); inactive parents hide their descendants as in the stock list.
     *
     * @return array<int,array<int,array{id:int,name:string}>>
     */
    private function subtree(): array
    {
        if ($this->subtree === null) {
            $root = $this->treeRoot();
            $level = (int)$root->getLevel();
            $collection = $this->categoryCollectionFactory->create();
            $collection->setStoreId((int)$this->getStoreId())
                ->addAttributeToSelect(['name'])
                ->addIsActiveFilter()
                ->addFieldToFilter('path', ['like' => $root->getPath() . '/%'])
                ->addFieldToFilter('level', ['gt' => $level, 'lte' => $level + $this->depth()])
                ->setOrder('position', 'ASC');
            $this->subtree = [];
            foreach ($collection as $category) {
                $this->subtree[(int)$category->getParentId()][] = ['id' => (int)$category->getId(), 'name' => (string)$category->getName()];
            }
        }
        return $this->subtree;
    }

    /**
     * @return int[]
     */
    private function descendantIds(int $parentId, int $depth): array
    {
        $ids = [];
        if ($depth < 1) {
            return $ids;
        }
        foreach ($this->subtree()[$parentId] ?? [] as $child) {
            $ids[] = $child['id'];
            $ids = array_merge($ids, $this->descendantIds($child['id'], $depth - 1));
        }
        return $ids;
    }

    /**
     * @param array<int,int> $counts category id => product count
     */
    private function nodes(int $parentId, int $depth, array $counts): array
    {
        $nodes = [];
        if ($depth < 1) {
            return $nodes;
        }
        $expand = $this->config->isCategoryExpand((int)$this->getStoreId());
        $currentId = (int)$this->getLayer()->getCurrentCategory()->getId();
        foreach ($this->subtree()[$parentId] ?? [] as $child) {
            $id = $child['id'];
            $selected = $id === $this->selectedId;
            $count = (int)($counts[$id] ?? 0);
            if ($count < 1 && !$selected) {
                continue;
            }
            $children = $this->nodes($id, $depth - 1, $counts);
            $nodes[] = [
                'id' => $id,
                'label' => $child['name'],
                // the page's own category is no "cat" filter: its link is the unfiltered page
                'url' => $this->filterUrl->build('cat', $selected || $id === $currentId ? [] : [$id]),
                'count' => $count,
                'selected' => $selected,
                'open' => $children && ($expand || $selected || $this->hasSelected($children)),
                'children' => $children,
            ];
        }
        return $nodes;
    }

    /**
     * @inheritdoc
     */
    protected function _getItemsData()
    {
        // The tree is built from the subtree; the stock item list (and its search work) is not needed.
        return $this->isTree() ? [] : parent::_getItemsData();
    }

    private function hasSelected(array $nodes): bool
    {
        foreach ($nodes as $node) {
            if ($node['selected'] || $this->hasSelected($node['children'])) {
                return true;
            }
        }
        return false;
    }
}
