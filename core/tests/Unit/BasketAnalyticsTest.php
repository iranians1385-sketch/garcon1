<?php

namespace Tests\Unit;

use App\Services\Insights\BasketAnalytics;
use Tests\TestCase;

class BasketAnalyticsTest extends TestCase
{
    public function test_low_count_pairs_are_not_actionable(): void
    {
        $baskets = [
            [1, 2],
            [1, 2],
            [3],
        ];

        $result = (new BasketAnalytics())->build($baskets, [1 => 'لاته', 2 => 'کیک', 3 => 'چای']);

        $this->assertSame(2, $result['common_pairs'][0]['count']);
        $this->assertSame('insufficient', $result['common_pairs'][0]['evidence_strength']);
        $this->assertSame([], $result['actionable_pairs']);
        $this->assertSame([], $result['attach_rates']);
        $this->assertEquals(1.67, $result['avg_items_per_order']);
    }

    public function test_min_support_pair_includes_attach_rate(): void
    {
        $baskets = [
            [1, 2],
            [1, 2],
            [1, 2],
            [1],
        ];

        $result = (new BasketAnalytics())->build($baskets, [1 => 'لاته', 2 => 'کیک']);

        $this->assertCount(1, $result['actionable_pairs']);
        $this->assertSame(3, $result['actionable_pairs'][0]['count']);
        $this->assertEquals(75.0, $result['actionable_pairs'][0]['attach_rate_pct']);
        $this->assertNotEmpty($result['attach_rates']);
        $this->assertNull($result['actionable_pairs'][0]['lift']);
    }
}
