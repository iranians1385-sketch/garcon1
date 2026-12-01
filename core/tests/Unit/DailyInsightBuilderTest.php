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

class DailyInsightBuilderTest extends TestCase
{
    public function test_compose_counts_only_paid_snapshot_lines_and_builds_stars(): void
    {
        $restaurant = new Post(['title' => 'کافه آزمون']);
        $restaurant->id = 11;

        $starMenu = new Menu(['name' => 'لاته', 'price' => 50000]);
        $weakMenu = new Menu(['name' => 'چای', 'price' => 10000]);

        $paid = $this->order('2026-08-28', 1, true, 'completed', [
            $this->item(1, 12000, 3, $starMenu),
            $this->item(2, 8000, 1, $weakMenu),
        ]);
        $unpaid = $this->order('2026-08-28', 2, false, 'pending', [
            $this->item(1, 12000, 10, $starMenu),
        ]);
        $cancelled = $this->order('2026-08-28', 3, true, 'cancelled', [
            $this->item(1, 12000, 10, $starMenu),
        ]);

        $priorStar = $this->order('2026-08-21', 4, true, 'completed', [
            $this->item(1, 12000, 1, $starMenu),
        ]);

        $builder = new DailyInsightBuilder(
            new InsightRevenue(),
            $this->createMock(InsightQuery::class),
            new OpportunityGenerator()
        );

        $payload = $builder->compose([
            'restaurant' => $restaurant,
            'report_date' => '2026-08-28',
            'orders' => collect([$paid, $unpaid, $cancelled, $priorStar]),
            'previous_actions' => collect(),
            'customer_stats' => ['new' => 1, 'returning' => 0, 'at_risk' => []],
            'counter_today' => 0,
            'paid_today' => 1,
        ]);

        $this->assertEquals(1, $payload['sales']['today']['orders']);
        $this->assertEquals(12000 * 3 + 8000, $payload['sales']['today']['revenue']);
        $this->assertSame(4, $payload['sales']['today']['items_sold']);
        $this->assertSame('لاته', $payload['items']['stars'][0]['name']);
        $this->assertSame(3, $payload['items']['stars'][0]['qty_d7']);
        $this->assertArrayHasKey('share_of_d7_revenue_pct', $payload['items']['stars'][0]);
        $this->assertArrayHasKey('flag_meaning_fa', $payload['items']['stars'][0]);
        $this->assertGreaterThan(0, $payload['items']['stars'][0]['share_of_d7_revenue_pct']);
        $this->assertNotEmpty($payload['opportunities']);
        $this->assertArrayHasKey('why_fa', $payload['opportunities'][0]);
        $this->assertArrayHasKey('what_to_do_fa', $payload['opportunities'][0]);
        $this->assertArrayHasKey('how_to_measure_fa', $payload['opportunities'][0]);
        $this->assertArrayHasKey('definitions', $payload['meta']);
        $this->assertArrayHasKey('glossary', $payload['meta']);
        $this->assertArrayHasKey('revenue', $payload['meta']['glossary']);
        $this->assertNotEmpty($payload['brief_fa']);
        $this->assertSame(2, $payload['schema_version']);
        $this->assertArrayHasKey('output_required', $payload['ask']);
        $this->assertTrue($payload['meta']['data_quality']['unpaid_excluded']);
        $this->assertEquals(100.0, $payload['meta']['data_quality']['orders_with_captured_price_pct']);
        $this->assertSame('insufficient_data', $payload['profitability']['status']);
        $this->assertSame('insufficient_data', $payload['menu_behavior']['status']);
        $this->assertArrayHasKey('hourly_sales', $payload);
        $this->assertArrayHasKey('basket', $payload);
        $this->assertArrayHasKey('signals', $payload);
        $this->assertArrayHasKey('d30', $payload['sales']);
        $this->assertArrayHasKey('revenue_wow', $payload['sales']);
        $this->assertArrayHasKey('priority', $payload['opportunities'][0]);
        $this->assertArrayHasKey('wow_change', $payload['items']['stars'][0]);
        $this->assertSame('pct', $payload['items']['stars'][0]['wow_change']['change_type']);
        $this->assertNotEmpty($payload['unavailable_metrics']);
        $this->assertArrayHasKey('insufficient_data_policy', $payload['ask']);
    }

    public function test_zero_baseline_is_new_activity_not_100_percent(): void
    {
        $restaurant = new Post(['title' => 'کافه آزمون']);
        $restaurant->id = 12;
        $menu = new Menu(['name' => 'آیس لاته', 'price' => 100000]);

        $paid = $this->order('2026-08-28', 1, true, 'completed', [
            $this->item(334, 100000, 6, $menu),
        ]);

        $payload = $this->builder()->compose([
            'restaurant' => $restaurant,
            'report_date' => '2026-08-28',
            'orders' => collect([$paid]),
            'previous_actions' => collect(),
            'customer_stats' => ['new' => 0, 'returning' => 0, 'at_risk' => []],
            'counter_today' => 0,
            'paid_today' => 1,
        ]);

        $star = $payload['items']['stars'][0];
        $this->assertSame('new_activity', $star['wow_change']['change_type']);
        $this->assertNull($star['wow_pct']);
        $this->assertNull($payload['sales']['wow_pct']);
        $this->assertSame('new_activity', $payload['sales']['revenue_wow']['change_type']);
    }

    public function test_export_for_ai_strips_phone_tail_and_adds_prompt(): void
    {
        $builder = new DailyInsightBuilder(
            new InsightRevenue(),
            $this->createMock(InsightQuery::class),
            new OpportunityGenerator()
        );

        $export = $builder->exportForAi([
            'customers' => [
                'at_risk' => [[
                    'id' => 'abc',
                    'phone_tail' => '1234',
                    'last_visit_days' => 18,
                ]],
            ],
            'ask' => [],
        ]);

        $this->assertArrayNotHasKey('phone_tail', $export['customers']['at_risk'][0]);
        $this->assertNotEmpty($export['ask']['prompt']);
    }

    protected function builder(): DailyInsightBuilder
    {
        return new DailyInsightBuilder(
            new InsightRevenue(),
            $this->createMock(InsightQuery::class),
            new OpportunityGenerator()
        );
    }

    /**
     * @param  array<int, OrderItem>  $items
     */
    protected function order(string $date, int $id, bool $paid, string $status, array $items): Order
    {
        $order = new Order([
            'is_paid' => $paid ? 1 : 0,
            'status' => $status,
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
