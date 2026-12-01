<?php

namespace Tests\Unit;

use App\Services\Insights\SignalEngine;
use Tests\TestCase;

class SignalEngineTest extends TestCase
{
    public function test_detects_star_decline_and_skips_peak_without_sample(): void
    {
        $signals = (new SignalEngine())->detect([
            'sales' => [
                'd7' => ['orders' => 12, 'revenue' => 100],
                'revenue_wow' => ['change_type' => 'pct', 'pct' => -25],
            ],
            'items' => [
                'stars' => [[
                    'item_id' => 1,
                    'name' => 'آمریکانو',
                    'qty_d7' => 4,
                    'qty_prev7' => 5,
                    'wow_change' => ['change_type' => 'pct', 'pct' => -20],
                    'share_of_d7_revenue_pct' => 12,
                ]],
                'weak' => [],
            ],
            'hourly_sales' => [
                'peak_status' => 'insufficient_data',
                'peak' => null,
            ],
            'customers' => ['at_risk' => []],
            'inventory' => ['items' => []],
            'basket' => ['actionable_pairs' => []],
        ]);

        $types = array_column($signals, 'type');
        $this->assertContains('revenue_decline', $types);
        $this->assertContains('star_decline', $types);
        $this->assertNotContains('peak_hour', $types);
        $this->assertNotContains('star_growth', $types);
    }

    public function test_zero_baseline_star_is_new_activity_growth(): void
    {
        $signals = (new SignalEngine())->detect([
            'sales' => ['d7' => ['orders' => 3], 'revenue_wow' => ['change_type' => 'new_activity']],
            'items' => [
                'stars' => [[
                    'item_id' => 334,
                    'name' => 'آیس لاته',
                    'qty_d7' => 3,
                    'qty_prev7' => 0,
                    'wow_change' => ['change_type' => 'new_activity', 'pct' => null],
                ]],
                'weak' => [],
            ],
            'hourly_sales' => ['peak_status' => 'insufficient_data'],
            'customers' => ['at_risk' => []],
            'inventory' => ['items' => []],
            'basket' => ['actionable_pairs' => []],
        ]);

        $this->assertContains('star_growth', array_column($signals, 'type'));
    }
}
