<?php

namespace App\Services\Venue;

use App\Models\Menu;
use App\Models\MenuCategory;
use App\Models\Post;

class VenueBusinessTypeService
{
    public const CAFE = 'cafe';
    public const RESTAURANT = 'restaurant';
    public const CAFE_RESTAURANT = 'cafe_restaurant';
    public const FOOD_COURT = 'food_court';

    public const MODE_LEGACY = 'legacy';
    public const MODE_SIMPLE = 'simple';
    public const MODE_COUNTERS = 'counters';

    public function optionKey(): string
    {
        return (string) config('venue_business_types.option_key', 'venue_business_type');
    }

    public function menuV2OptionKey(): string
    {
        return (string) config('venue_business_types.menu_v2_option_key', 'menu_management_v2');
    }

    /**
     * @return list<string>
     */
    public function validTypes(): array
    {
        return array_keys(config('venue_business_types.types', []));
    }

    public function isClassified(Post $venue): bool
    {
        $raw = post_options($venue->id, $this->optionKey());

        return is_string($raw) && $raw !== '' && in_array($raw, $this->validTypes(), true);
    }

    public function resolve(Post $venue): ?string
    {
        if (!$this->isClassified($venue)) {
            return null;
        }

        return (string) post_options($venue->id, $this->optionKey());
    }

    public function resolveOrDefaultForNew(Post $venue): string
    {
        return $this->resolve($venue)
            ?? (string) config('venue_business_types.default_for_new_venues', self::CAFE);
    }

    public function isSimpleBusinessType(?string $type): bool
    {
        return in_array($type, [self::CAFE, self::RESTAURANT, self::CAFE_RESTAURANT], true);
    }

    /**
     * Unclassified venues keep legacy split behavior (preserves production food courts).
     */
    public function shouldSplitOrdersByCounter(Post $venue): bool
    {
        if (!$this->isClassified($venue)) {
            return true;
        }

        $type = $this->resolve($venue);

        return (bool) config("venue_business_types.types.{$type}.split_orders_by_counter", false);
    }

    public function usesMenuManagementV2(Post $venue): bool
    {
        if (!$this->isClassified($venue)) {
            return false;
        }

        $flag = post_options($venue->id, $this->menuV2OptionKey(), '0');

        return filter_var($flag, FILTER_VALIDATE_BOOLEAN)
            || (string) $flag === '1';
    }

    /**
     * Cafe/restaurant/cafe_restaurant can use the flat "simple" owner UX only when the
     * hidden-counter model is safe (empty or exactly one root with no items on it).
     * Multi-root flat menus stay in legacy mode so production data is unchanged.
     */
    public function isEligibleForSimpleMenuUx(Post $venue): bool
    {
        if (!$this->isSimpleBusinessType($this->resolve($venue))) {
            return false;
        }

        $rootCount = $this->rootCategoryQuery($venue)->count();

        if ($rootCount === 0) {
            return true;
        }

        if ($rootCount !== 1) {
            return false;
        }

        $root = $this->rootCategoryQuery($venue)->first();
        if (!$root) {
            return true;
        }

        return !Menu::query()
            ->where('restaurant_id', $venue->id)
            ->where('category_id', $root->id)
            ->exists();
    }

    /**
     * Resolve owner/customer menu UX mode from business type + existing data shape.
     */
    public function resolveMenuUxMode(Post $venue): string
    {
        if (!$this->isClassified($venue)) {
            return self::MODE_LEGACY;
        }

        $type = $this->resolve($venue);

        if ($type === self::FOOD_COURT) {
            return self::MODE_COUNTERS;
        }

        if ($this->isSimpleBusinessType($type) && $this->isEligibleForSimpleMenuUx($venue)) {
            return self::MODE_SIMPLE;
        }

        return self::MODE_LEGACY;
    }

    /**
     * Create the default hidden counter only when the venue is a simple type
     * and has zero root categories. Never restructures existing menus.
     */
    public function ensureDefaultCounter(Post $venue): ?MenuCategory
    {
        if (!$this->isSimpleBusinessType($this->resolve($venue))) {
            return null;
        }

        $existing = $this->rootCategoryQuery($venue)->first();
        if ($existing) {
            return $existing;
        }

        return MenuCategory::query()->create([
            'restaurant_id' => $venue->id,
            'name' => $venue->title ?: 'منو',
            'position' => 0,
            'image' => 'default.png',
            'active' => '1',
        ]);
    }

    public function defaultCounterId(Post $venue): ?int
    {
        $root = $this->rootCategoryQuery($venue)->first();

        return $root ? (int) $root->id : null;
    }

    public function isDefaultCounter(Post $venue, int $categoryId): bool
    {
        $defaultId = $this->defaultCounterId($venue);

        return $defaultId !== null && $defaultId === $categoryId;
    }

    /**
     * @return array<string, mixed>
     */
    public function menuManagementProfile(Post $venue): array
    {
        $type = $this->resolve($venue);
        $mode = $this->resolveMenuUxMode($venue);
        $classified = $this->isClassified($venue);

        $base = [
            'business_type' => $type,
            'is_classified' => $classified,
            'uses_menu_v2' => $this->usesMenuManagementV2($venue),
            'mode' => $mode,
            'default_counter_id' => null,
            'auto_default_counter' => false,
        ];

        if ($mode === self::MODE_SIMPLE) {
            return array_merge($base, [
                'show_counter_ui' => false,
                'hide_root_categories' => true,
                'show_subcategories' => false,
                'allow_category_nesting' => false,
                'auto_default_counter' => true,
                'default_counter_id' => $this->defaultCounterId($venue),
                'labels' => [
                    'category' => 'دسته',
                    'counter' => 'پیشخوان',
                    'add_category' => 'افزودن دسته',
                    'add_sub_category' => 'افزودن دسته',
                    'add_counter' => 'افزودن پیشخوان',
                    'empty' => 'اولین دسته منو را بسازید',
                    'subcategory_action' => 'دسته منو',
                ],
                'customer_dashboard_label' => 'دسته‌بندی',
                'customer_skip_dashboard' => true,
            ]);
        }

        if ($mode === self::MODE_COUNTERS) {
            return array_merge($base, [
                'show_counter_ui' => true,
                'hide_root_categories' => false,
                'show_subcategories' => true,
                'allow_category_nesting' => true,
                'labels' => [
                    'category' => 'دسته منو',
                    'counter' => 'پیشخوان',
                    'add_category' => 'افزودن پیشخوان',
                    'add_sub_category' => 'افزودن دسته منو',
                    'add_counter' => 'افزودن پیشخوان',
                    'empty' => 'اولین پیشخوان را بسازید',
                    'subcategory_action' => 'دسته منو',
                ],
                'customer_dashboard_label' => 'پیشخوان',
                'customer_skip_dashboard' => false,
            ]);
        }

        return array_merge($base, [
            'show_counter_ui' => false,
            'hide_root_categories' => false,
            'show_subcategories' => true,
            'allow_category_nesting' => true,
            'labels' => [
                'category' => ___('Category'),
                'counter' => ___('counter'),
                'add_category' => ___('Add Category'),
                'add_sub_category' => ___('Add Sub Category'),
                'add_counter' => 'افزودن پیشخوان',
                'empty' => ___('No categories available.'),
                'subcategory_action' => 'زیردسته',
            ],
            'customer_dashboard_label' => 'دسته‌بندی',
            'customer_skip_dashboard' => false,
        ]);
    }

    /**
     * @return \Illuminate\Database\Eloquent\Builder<MenuCategory>
     */
    private function rootCategoryQuery(Post $venue)
    {
        return MenuCategory::query()
            ->where('restaurant_id', $venue->id)
            ->where(function ($query) {
                $query->whereNull('parent')->orWhere('parent', 0);
            })
            ->orderBy('position')
            ->orderBy('id');
    }

    public function setBusinessType(Post $venue, ?string $type): void
    {
        if ($type === null || $type === '') {
            \App\Models\PostOption::query()
                ->where('post_id', $venue->id)
                ->where('option_name', $this->optionKey())
                ->delete();

            return;
        }

        if (!in_array($type, $this->validTypes(), true)) {
            throw new \InvalidArgumentException("Invalid venue business type: {$type}");
        }

        \App\Models\PostOption::updatePostOption($venue->id, $this->optionKey(), $type);
    }

    public function setMenuManagementV2(Post $venue, bool $enabled): void
    {
        \App\Models\PostOption::updatePostOption(
            $venue->id,
            $this->menuV2OptionKey(),
            $enabled ? '1' : '0'
        );
    }
}
