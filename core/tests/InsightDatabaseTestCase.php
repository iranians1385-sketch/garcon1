<?php

namespace Tests;

use App\Models\Menu;
use App\Models\MenuCategory;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Post;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Schema;

abstract class InsightDatabaseTestCase extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (!Schema::hasTable('daily_insight_packages') || !Schema::hasTable('growth_actions')) {
            $this->markTestSkipped('Insight tables missing. Run php artisan migrate.');
        }
    }

    protected function makeRestaurant(array $attrs = []): Post
    {
        return Post::query()->create(array_merge([
            'title' => 'Insight Test Cafe '.uniqid(),
            'slug' => 'insight-test-'.uniqid(),
            'wallet' => 1000,
        ], $attrs));
    }

    protected function makeMenu(Post $restaurant, string $name, float $price): Menu
    {
        $category = MenuCategory::query()->create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Test Cat',
            'position' => 1,
        ]);

        $menu = new Menu();
        $menu->restaurant_id = $restaurant->id;
        $menu->category_id = $category->id;
        $menu->name = $name;
        $menu->price = $price;
        $menu->type = 'veg';
        $menu->active = '1';
        $menu->save();

        return $menu;
    }

    protected function makePaidOrder(Post $restaurant, string $date, array $lines, array $attrs = []): Order
    {
        $order = new Order();
        $order->forceFill(array_merge([
            'restaurant_id' => $restaurant->id,
            'type' => 'on-table',
            'status' => 'completed',
            'is_paid' => 1,
            'price' => 0,
            'created_at' => $date.' 12:00:00',
        ], $attrs));
        $order->save();

        $total = 0;
        foreach ($lines as $line) {
            $item = new OrderItem();
            $item->forceFill([
                'order_id' => $order->id,
                'item_id' => $line['item_id'],
                'quantity' => $line['quantity'] ?? 1,
                'unit_price' => $line['unit_price'],
            ]);
            $item->save();
            $total += ((float) $line['unit_price']) * (int) ($line['quantity'] ?? 1);
        }

        $order->price = $total;
        $order->save();

        return $order->fresh(['items.menu']);
    }
}
