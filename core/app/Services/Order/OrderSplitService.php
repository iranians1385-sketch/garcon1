<?php

namespace App\Services\Order;

use App\Models\Menu;
use App\Models\MenuCategory;
use App\Models\Post;
use App\Services\Venue\VenueBusinessTypeService;

class OrderSplitService
{
    public function __construct(
        private readonly VenueBusinessTypeService $businessTypeService
    ) {
    }

    public function itemsBelongToRestaurant(Post $restaurant, iterable $items): bool
    {
        $menuIds = [];

        foreach ($items as $item) {
            $item = (array) $item;
            $menuId = filter_var($item['id'] ?? null, FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 1],
            ]);

            if ($menuId === false) {
                return false;
            }

            $menuIds[] = $menuId;
        }

        $menuIds = array_values(array_unique($menuIds));

        return $menuIds !== []
            && Menu::query()
                ->where('restaurant_id', $restaurant->id)
                ->whereIn('id', $menuIds)
                ->count() === count($menuIds);
    }

    /**
     * Group cart line items into order buckets.
     *
     * Each bucket: ['category_id' => int|null, 'items' => array]
     * category_id is the main (counter) category when splitting; null for single-order buckets.
     *
     * @param  iterable<object|array<string, mixed>>  $items
     * @return list<array{category_id: int|null, items: list<object|array<string, mixed>>}>
     */
    public function resolveOrderBuckets(Post $restaurant, iterable $items): array
    {
        $itemsList = is_array($items) ? $items : iterator_to_array($items);

        if ($this->businessTypeService->shouldSplitOrdersByCounter($restaurant)) {
            return $this->splitByMainCategory($itemsList);
        }

        if ($itemsList === []) {
            return [];
        }

        return [
            [
                'category_id' => null,
                'items' => array_values($itemsList),
            ],
        ];
    }

    /**
     * @param  list<object|array<string, mixed>>  $items
     * @return list<array{category_id: int|null, items: list<object|array<string, mixed>>}>
     */
    private function splitByMainCategory(array $items): array
    {
        $buckets = [];
        $order = [];

        foreach ($items as $item) {
            $itemObj = is_array($item) ? (object) $item : $item;
            $menuId = $itemObj->id ?? null;
            if ($menuId === null) {
                continue;
            }

            $menu = Menu::find($menuId);
            if (!$menu) {
                continue;
            }

            $mainCategoryId = MenuCategory::resolveMainCategoryId((int) $menu->category_id);
            if (!$mainCategoryId) {
                continue;
            }

            if (!array_key_exists($mainCategoryId, $buckets)) {
                $buckets[$mainCategoryId] = [];
                $order[] = $mainCategoryId;
            }

            $buckets[$mainCategoryId][] = $itemObj;
        }

        $result = [];
        foreach ($order as $categoryId) {
            $result[] = [
                'category_id' => (int) $categoryId,
                'items' => array_values($buckets[$categoryId]),
            ];
        }

        return $result;
    }
}
