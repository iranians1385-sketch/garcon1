<?php

namespace Tests\Feature;

use App\Models\DailyInsightPackage;
use App\Models\GrowthAction;
use App\Services\Insights\DailyInsightBuilder;
use Tests\InsightDatabaseTestCase;

class DailyInsightPersistTest extends InsightDatabaseTestCase
{
    public function test_upsert_is_idempotent_and_previous_actions_appear(): void
    {
        $restaurant = $this->makeRestaurant();
        $latte = $this->makeMenu($restaurant, 'لاته', 99999);
        $cake = $this->makeMenu($restaurant, 'کیک', 88888);

        $this->makePaidOrder($restaurant, '2026-08-28', [
            ['item_id' => $latte->id, 'unit_price' => 15000, 'quantity' => 4],
            ['item_id' => $cake->id, 'unit_price' => 9000, 'quantity' => 1],
        ]);
        $this->makePaidOrder($restaurant, '2026-08-28', [
            ['item_id' => $latte->id, 'unit_price' => 15000, 'quantity' => 2],
        ], ['is_paid' => 0, 'status' => 'pending']);

        $builder = app(DailyInsightBuilder::class);
        $first = $builder->persist($restaurant->id, '2026-08-28');
        $second = $builder->persist($restaurant->id, '2026-08-28');

        $this->assertEquals($first->id, $second->id);
        $this->assertEquals(1, DailyInsightPackage::query()->where('restaurant_id', $restaurant->id)->count());

        $payload = $second->payload;
        $this->assertEquals(15000 * 4 + 9000, $payload['sales']['today']['revenue']);
        $this->assertEquals(1, $payload['sales']['today']['orders']);
        $this->assertSame('لاته', $payload['items']['stars'][0]['name']);
        $this->assertNotEmpty($payload['opportunities']);
        $this->assertArrayHasKey('definitions', $payload['meta']);
        $this->assertArrayHasKey('glossary', $payload['meta']);
        $this->assertArrayHasKey('brief_fa', $payload);
        $this->assertArrayHasKey('ask', $payload);
        $this->assertArrayHasKey('why_fa', $payload['opportunities'][0]);

        GrowthAction::query()->create([
            'restaurant_id' => $restaurant->id,
            'insight_date' => '2026-08-28',
            'item_id' => $latte->id,
            'opportunity_id' => 'star-grow-'.$latte->id,
            'hypothesis' => 'لاته را بیشتر دیده کنیم',
            'channel' => 'manual',
            'status' => GrowthAction::STATUS_EXECUTED,
            'executed_at' => now(),
        ]);

        $rebuilt = $builder->persist($restaurant->id, '2026-08-28');
        $this->assertNotEmpty($rebuilt->payload['previous_actions']);
        $this->assertSame('لاته را بیشتر دیده کنیم', $rebuilt->payload['previous_actions'][0]['hypothesis']);
    }

    public function test_measure_fills_result_after_seven_days(): void
    {
        $restaurant = $this->makeRestaurant();
        $latte = $this->makeMenu($restaurant, 'لاته', 10000);

        $this->makePaidOrder($restaurant, now()->subDays(10)->toDateString(), [
            ['item_id' => $latte->id, 'unit_price' => 10000, 'quantity' => 1],
        ]);
        $this->makePaidOrder($restaurant, now()->subDays(2)->toDateString(), [
            ['item_id' => $latte->id, 'unit_price' => 10000, 'quantity' => 3],
        ]);

        $action = GrowthAction::query()->create([
            'restaurant_id' => $restaurant->id,
            'insight_date' => now()->subDays(8)->toDateString(),
            'item_id' => $latte->id,
            'hypothesis' => 'تست سنجش',
            'channel' => 'manual',
            'status' => GrowthAction::STATUS_EXECUTED,
            'executed_at' => now()->subDays(8),
        ]);

        $measured = app(\App\Services\Insights\GrowthActionMeasurer::class)->measureDue($restaurant->id);

        $this->assertEquals(1, $measured);
        $action->refresh();
        $this->assertNotNull($action->result_json);
        $this->assertEquals(10000, $action->result_json['before_7d']['revenue']);
        $this->assertEquals(30000, $action->result_json['after_7d']['revenue']);
    }
}
