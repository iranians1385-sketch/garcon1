<?php

namespace Tests\Unit;

use App\Models\Menu;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Post;
use App\Services\Insights\DailyInsightBuilder;
use App\Services\Insights\InsightQuery;
use App\Services\Insights\InsightRevenue;
use App\Services\Insights\OpportunityGenerator;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Tests\TestCase;

class GozarGoldenSalesTest extends TestCase
{
    public function test_gozar_window_totals_and_item_wow_stay_stable(): void
    {
        $restaurant = new Post(['title' => 'گذر']);
        $restaurant->id = 77;

        $ice = new Menu(['name' => 'آیس لاته', 'price' => 1]);
        $americano = new Menu(['name' => 'آمریکانو', 'price' => 1]);
        $sib = new Menu(['name' => 'سیب و به', 'price' => 1]);
        $cake = new Menu(['name' => 'چیزکیک سن سباستین وانیلی', 'price' => 1]);
        $latte = new Menu(['name' => 'لاته', 'price' => 1]);
        $filler = new Menu(['name' => 'سایر', 'price' => 1]);

        $orders = [];
        $id = 1;

        foreach (range(0, 11) as $offset) {
            $date = Carbon::parse('2026-08-22')->addDays($offset % 7)->toDateString();
            $orders[] = $this->order($date, $id++, [
                $this->item(99, 751250, 1, $filler),
            ]);
        }

        foreach ([0, 1, 2, 3, 4, 5, 6, 7, 8, 9] as $offset) {
            $date = Carbon::parse('2026-08-15')->addDays($offset)->toDateString();
            if ($offset > 6) {
                continue;
            }
            $orders[] = $this->order($date, $id++, [
                $this->item(99, 1094285.71, 1, $filler),
            ]);
        }

        $orders[] = $this->order('2026-08-28', $id++, [$this->item(334, 278333, 3, $ice)]);
        $orders[] = $this->order('2026-08-20', $id++, [$this->item(334, 278333, 2, $ice)]);
        $orders[] = $this->order('2026-08-27', $id++, [$this->item(311, 205000, 4, $americano)]);
        $orders[] = $this->order('2026-08-19', $id++, [$this->item(311, 205000, 5, $americano)]);
        $orders[] = $this->order('2026-08-26', $id++, [$this->item(189, 135000, 6, $sib)]);
        $orders[] = $this->order('2026-08-18', $id++, [$this->item(189, 135000, 3, $sib)]);
        $orders[] = $this->order('2026-08-25', $id++, [$this->item(401, 215000, 3, $cake)]);
        $orders[] = $this->order('2026-08-17', $id++, [$this->item(401, 215000, 1, $cake)]);
        $orders[] = $this->order('2026-08-16', $id++, [$this->item(188, 100000, 3, $latte)]);

        $payload = (new DailyInsightBuilder(
            new InsightRevenue(),
            $this->createMock(InsightQuery::class),
            new OpportunityGenerator()
        ))->compose([
            'restaurant' => $restaurant,
            'report_date' => '2026-08-28',
            'orders' => collect($orders),
            'previous_actions' => collect(),
            'customer_stats' => ['new' => 0, 'returning' => 0, 'at_risk' => []],
            'counter_today' => 0,
            'paid_today' => 2,
        ]);

        $byName = [];
        foreach ($payload['items']['stars'] as $row) {
            $byName[$row['name']] = $row;
        }
        foreach ($payload['items']['weak'] as $row) {
            $byName[$row['name']] = $row;
        }

        $this->assertSame('گذر', $payload['meta']['restaurant_name']);

        $this->assertSame(3, $byName['آیس لاته']['qty_d7']);
        $this->assertEquals(50.0, $byName['آیس لاته']['wow_pct']);
        $this->assertSame(4, $byName['آمریکانو']['qty_d7']);
        $this->assertEquals(-20.0, $byName['آمریکانو']['wow_pct']);
        $this->assertSame(6, $byName['سیب و به']['qty_d7']);
        $this->assertEquals(100.0, $byName['سیب و به']['wow_pct']);
        $this->assertSame(3, $byName['چیزکیک سن سباستین وانیلی']['qty_d7']);
        $this->assertEquals(200.0, $byName['چیزکیک سن سباستین وانیلی']['wow_pct']);
        $this->assertSame(0, $byName['لاته']['qty_d7'] ?? 0);
        $this->assertEquals(-100.0, $byName['لاته']['wow_pct']);
    }

    public function test_published_gozar_sales_totals(): void
    {
        $restaurant = new Post(['title' => 'گذر']);
        $restaurant->id = 78;
        $menu = new Menu(['name' => 'آیتم', 'price' => 1]);

        $orders = [];
        $id = 1;
        foreach (range(0, 11) as $i) {
            $date = Carbon::parse('2026-08-22')->addDays($i % 7)->toDateString();
            $orders[] = $this->order($date, $id++, [$this->item(1, 751250, 1, $menu)]);
        }
        foreach (range(0, 6) as $i) {
            $date = Carbon::parse('2026-08-15')->addDays($i)->toDateString();
            $amount = $i < 6 ? 1094285.71 : 1094285.74;
            $orders[] = $this->order($date, $id++, [$this->item(1, $amount, 1, $menu)]);
        }

        $payload = (new DailyInsightBuilder(
            new InsightRevenue(),
            $this->createMock(InsightQuery::class),
            new OpportunityGenerator()
        ))->compose([
            'restaurant' => $restaurant,
            'report_date' => '2026-08-28',
            'orders' => collect($orders),
            'previous_actions' => collect(),
            'customer_stats' => ['new' => 0, 'returning' => 0, 'at_risk' => []],
            'counter_today' => 0,
            'paid_today' => 2,
        ]);

        $this->assertEquals(12, $payload['sales']['d7']['orders']);
        $this->assertEquals(9015000, $payload['sales']['d7']['revenue']);
        $this->assertEquals(751250, $payload['sales']['d7']['aov']);
        $this->assertEquals(7660000, $payload['sales']['prev7']['revenue']);
        $this->assertEquals(17.7, $payload['sales']['wow_pct']);
        $this->assertEquals(17.7, $payload['sales']['revenue_wow']['pct']);
    }

    /**
     * @param  array<int, OrderItem>  $items
     */
    protected function order(string $date, int $id, array $items): Order
    {
        $order = new Order([
            'is_paid' => 1,
            'status' => 'completed',
        ]);
        $order->id = $id;
        $order->created_at = Carbon::parse($date.' 10:00:00');
        $order->setRelation('items', Collection::make($items));

        return $order;
    }

    protected function item(int $itemId, float $unit, int $qty, Menu $menu): OrderItem
    {
        $item = new OrderItem([
            'item_id' => $itemId,
            'unit_price' => $unit,
            'quantity' => $qty,
        ]);
        $item->setRelation('menu', $menu);

        return $item;
    }
}
