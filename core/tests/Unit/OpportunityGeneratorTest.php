<?php

namespace Tests\Unit;

use App\Services\Insights\OpportunityGenerator;
use Tests\TestCase;

class OpportunityGeneratorTest extends TestCase
{
    public function test_builds_star_and_weak_opportunities(): void
    {
        $stars = [[
            'item_id' => 1,
            'name' => 'لاته',
            'qty_d7' => 20,
            'revenue_d7' => 2000000,
            'wow_pct' => 25,
        ]];
        $weak = [[
            'item_id' => 2,
            'name' => 'کیک',
            'qty_d7' => 1,
            'qty_d30' => 12,
            'revenue_d7' => 80000,
            'wow_pct' => -50,
        ]];
        $pairs = [[
            'item_id_a' => 1,
            'item_id_b' => 2,
            'name_a' => 'لاته',
            'name_b' => 'کیک',
            'count' => 8,
        ]];

        $ops = (new OpportunityGenerator())->generate($stars, $weak, $pairs, 'high');

        $this->assertNotEmpty($ops);
        $types = array_column($ops, 'type');
        $this->assertContains('star_grow', $types);
        $this->assertContains('weak_revive', $types);
        $this->assertArrayHasKey('evidence', $ops[0]);
        $this->assertArrayHasKey('success_metric_7d', $ops[0]);
        $this->assertArrayHasKey('why_fa', $ops[0]);
        $this->assertArrayHasKey('what_to_do_fa', $ops[0]);
        $this->assertArrayHasKey('how_to_measure_fa', $ops[0]);
        $this->assertArrayHasKey('title_fa', $ops[0]);
        $this->assertArrayHasKey('priority', $ops[0]);
        $this->assertArrayHasKey('evidence_strength', $ops[0]);
        $this->assertArrayHasKey('sample_size', $ops[0]);
        $this->assertArrayHasKey('blocked_by', $ops[0]);
        $this->assertSame(7, $ops[0]['measurement_window_days']);
        $this->assertGreaterThan(0, $ops[0]['priority']);
        $this->assertLessThanOrEqual(5, count($ops));
    }

    public function test_stockout_blocks_aggressive_promotion(): void
    {
        $stars = [[
            'item_id' => 9,
            'name' => 'آیس لاته',
            'qty_d7' => 12,
            'qty_prev7' => 8,
            'revenue_d7' => 2000000,
            'wow_pct' => 50,
        ]];

        $ops = (new OpportunityGenerator())->generate($stars, [], [], 'high', [
            'items' => [[
                'item_id' => 9,
                'stockout_risk' => true,
            ]],
        ]);

        $this->assertNotEmpty($ops);
        $this->assertContains('stockout_risk', $ops[0]['blocked_by']);
        $this->assertStringContainsString('موجودی محدود', $ops[0]['action']);
        $this->assertLessThan(4, $ops[0]['priority']);
    }
}
