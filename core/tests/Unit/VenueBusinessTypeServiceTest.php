<?php

namespace Tests\Unit;

use App\Models\Menu;
use App\Models\MenuCategory;
use App\Models\Post;
use App\Models\PostOption;
use App\Services\Order\OrderSplitService;
use App\Services\Venue\VenueBusinessTypeService;
use Tests\TestCase;

class VenueBusinessTypeServiceTest extends TestCase
{
    public function test_unclassified_venue_splits_orders_by_counter(): void
    {
        $venue = Post::query()->create([
            'title' => 'Unclassified '.uniqid(),
            'slug' => 'unclassified-'.uniqid(),
        ]);

        $service = app(VenueBusinessTypeService::class);

        $this->assertFalse($service->isClassified($venue));
        $this->assertTrue($service->shouldSplitOrdersByCounter($venue));
        $this->assertFalse($service->usesMenuManagementV2($venue));
        $this->assertSame(VenueBusinessTypeService::MODE_LEGACY, $service->resolveMenuUxMode($venue));
    }

    public function test_cafe_does_not_split_orders(): void
    {
        $venue = $this->makeClassifiedVenue(VenueBusinessTypeService::CAFE);
        $service = app(VenueBusinessTypeService::class);

        $this->assertTrue($service->isClassified($venue));
        $this->assertFalse($service->shouldSplitOrdersByCounter($venue));
    }

    public function test_food_court_splits_orders_and_uses_counters_mode(): void
    {
        $venue = $this->makeClassifiedVenue(VenueBusinessTypeService::FOOD_COURT);
        $service = app(VenueBusinessTypeService::class);

        $this->assertTrue($service->shouldSplitOrdersByCounter($venue));
        $profile = $service->menuManagementProfile($venue);
        $this->assertSame(VenueBusinessTypeService::MODE_COUNTERS, $profile['mode']);
        $this->assertTrue($profile['show_counter_ui']);
        $this->assertTrue($profile['show_subcategories']);
        $this->assertFalse($profile['customer_skip_dashboard']);
        $this->assertSame('افزودن پیشخوان', $profile['labels']['add_category']);
    }

    public function test_empty_cafe_is_simple_and_ensure_creates_one_root(): void
    {
        $venue = $this->makeClassifiedVenue(VenueBusinessTypeService::CAFE);
        $service = app(VenueBusinessTypeService::class);

        $this->assertTrue($service->isEligibleForSimpleMenuUx($venue));
        $this->assertSame(VenueBusinessTypeService::MODE_SIMPLE, $service->resolveMenuUxMode($venue));

        $counter = $service->ensureDefaultCounter($venue);
        $this->assertNotNull($counter);
        $this->assertSame($venue->title, $counter->name);
        $this->assertNull($counter->parent);

        $again = $service->ensureDefaultCounter($venue);
        $this->assertSame($counter->id, $again->id);
        $this->assertSame(1, MenuCategory::query()->where('restaurant_id', $venue->id)->whereNull('parent')->count());

        $profile = $service->menuManagementProfile($venue);
        $this->assertSame(VenueBusinessTypeService::MODE_SIMPLE, $profile['mode']);
        $this->assertTrue($profile['hide_root_categories']);
        $this->assertFalse($profile['show_subcategories']);
        $this->assertTrue($profile['customer_skip_dashboard']);
        $this->assertSame((int) $counter->id, (int) $profile['default_counter_id']);
        $this->assertSame('افزودن دسته', $profile['labels']['add_category']);
    }

    public function test_cafe_restaurant_shares_simple_mode_when_eligible(): void
    {
        $service = app(VenueBusinessTypeService::class);
        $venue = $this->makeClassifiedVenue(VenueBusinessTypeService::CAFE_RESTAURANT);
        $service->ensureDefaultCounter($venue);

        $profile = $service->menuManagementProfile($venue);
        $this->assertSame(VenueBusinessTypeService::MODE_SIMPLE, $profile['mode']);
        $this->assertTrue($profile['customer_skip_dashboard']);
    }

    public function test_restaurant_uses_simple_mode_like_cafe(): void
    {
        $service = app(VenueBusinessTypeService::class);
        $venue = $this->makeClassifiedVenue(VenueBusinessTypeService::RESTAURANT);

        $this->assertFalse($service->shouldSplitOrdersByCounter($venue));
        $this->assertTrue($service->isEligibleForSimpleMenuUx($venue));

        $counter = $service->ensureDefaultCounter($venue);
        $this->assertNotNull($counter);

        $profile = $service->menuManagementProfile($venue);
        $this->assertSame(VenueBusinessTypeService::MODE_SIMPLE, $profile['mode']);
        $this->assertTrue($profile['hide_root_categories']);
        $this->assertFalse($profile['show_counter_ui']);
    }

    public function test_multi_root_cafe_stays_legacy_and_ensure_does_not_add_root(): void
    {
        $venue = $this->makeClassifiedVenue(VenueBusinessTypeService::CAFE);
        MenuCategory::query()->create([
            'restaurant_id' => $venue->id,
            'name' => 'Cat A',
            'position' => 1,
        ]);
        MenuCategory::query()->create([
            'restaurant_id' => $venue->id,
            'name' => 'Cat B',
            'position' => 2,
        ]);

        $service = app(VenueBusinessTypeService::class);
        $this->assertFalse($service->isEligibleForSimpleMenuUx($venue));
        $this->assertSame(VenueBusinessTypeService::MODE_LEGACY, $service->resolveMenuUxMode($venue));

        $service->ensureDefaultCounter($venue);
        $this->assertSame(2, MenuCategory::query()->where('restaurant_id', $venue->id)->whereNull('parent')->count());

        $profile = $service->menuManagementProfile($venue);
        $this->assertSame(VenueBusinessTypeService::MODE_LEGACY, $profile['mode']);
        $this->assertFalse($profile['customer_skip_dashboard']);
    }

    public function test_cafe_with_items_on_single_root_stays_legacy(): void
    {
        $venue = $this->makeClassifiedVenue(VenueBusinessTypeService::CAFE);
        $root = MenuCategory::query()->create([
            'restaurant_id' => $venue->id,
            'name' => 'Flat category',
            'position' => 1,
        ]);
        Menu::query()->create([
            'restaurant_id' => $venue->id,
            'category_id' => $root->id,
            'name' => 'Item',
            'price' => 1000,
            'type' => 'veg',
            'active' => '1',
        ]);

        $service = app(VenueBusinessTypeService::class);
        $this->assertFalse($service->isEligibleForSimpleMenuUx($venue));
        $this->assertSame(VenueBusinessTypeService::MODE_LEGACY, $service->resolveMenuUxMode($venue));
    }

    public function test_food_court_ensure_does_not_create_counter(): void
    {
        $venue = $this->makeClassifiedVenue(VenueBusinessTypeService::FOOD_COURT);
        $service = app(VenueBusinessTypeService::class);

        $this->assertNull($service->ensureDefaultCounter($venue));
        $this->assertSame(0, MenuCategory::query()->where('restaurant_id', $venue->id)->count());
    }

    public function test_order_split_service_single_bucket_for_cafe(): void
    {
        $venue = $this->makeClassifiedVenue(VenueBusinessTypeService::CAFE);
        [$catA, $catB, $menuA, $menuB] = $this->makeTwoCounterMenus($venue);

        $items = [
            (object) ['id' => $menuA->id, 'quantity' => 1],
            (object) ['id' => $menuB->id, 'quantity' => 2],
        ];

        $buckets = app(OrderSplitService::class)->resolveOrderBuckets($venue, $items);

        $this->assertCount(1, $buckets);
        $this->assertNull($buckets[0]['category_id']);
        $this->assertCount(2, $buckets[0]['items']);
    }

    public function test_order_split_service_splits_for_food_court(): void
    {
        $venue = $this->makeClassifiedVenue(VenueBusinessTypeService::FOOD_COURT);
        [, , $menuA, $menuB] = $this->makeTwoCounterMenus($venue);

        $items = [
            (object) ['id' => $menuA->id, 'quantity' => 1],
            (object) ['id' => $menuB->id, 'quantity' => 1],
        ];

        $buckets = app(OrderSplitService::class)->resolveOrderBuckets($venue, $items);

        $this->assertCount(2, $buckets);
        $this->assertNotEquals($buckets[0]['category_id'], $buckets[1]['category_id']);
    }

    public function test_order_split_service_splits_for_unclassified_legacy(): void
    {
        $venue = Post::query()->create([
            'title' => 'Legacy '.uniqid(),
            'slug' => 'legacy-'.uniqid(),
        ]);
        [, , $menuA, $menuB] = $this->makeTwoCounterMenus($venue);

        $items = [
            (object) ['id' => $menuA->id, 'quantity' => 1],
            (object) ['id' => $menuB->id, 'quantity' => 1],
        ];

        $buckets = app(OrderSplitService::class)->resolveOrderBuckets($venue, $items);

        $this->assertCount(2, $buckets);
    }

    private function makeClassifiedVenue(string $type): Post
    {
        $venue = Post::query()->create([
            'title' => 'Venue '.uniqid(),
            'slug' => 'venue-'.uniqid(),
        ]);
        PostOption::updatePostOption($venue->id, 'venue_business_type', $type);

        return $venue;
    }

    /**
     * @return array{0: MenuCategory, 1: MenuCategory, 2: Menu, 3: Menu}
     */
    private function makeTwoCounterMenus(Post $venue): array
    {
        $catA = MenuCategory::query()->create([
            'restaurant_id' => $venue->id,
            'name' => 'Counter A',
            'position' => 1,
        ]);
        $catB = MenuCategory::query()->create([
            'restaurant_id' => $venue->id,
            'name' => 'Counter B',
            'position' => 2,
        ]);

        $menuA = Menu::query()->create([
            'restaurant_id' => $venue->id,
            'category_id' => $catA->id,
            'name' => 'Item A',
            'price' => 10000,
            'type' => 'veg',
            'active' => '1',
        ]);
        $menuB = Menu::query()->create([
            'restaurant_id' => $venue->id,
            'category_id' => $catB->id,
            'name' => 'Item B',
            'price' => 15000,
            'type' => 'veg',
            'active' => '1',
        ]);

        return [$catA, $catB, $menuA, $menuB];
    }
}
