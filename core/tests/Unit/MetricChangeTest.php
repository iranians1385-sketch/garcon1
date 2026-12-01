<?php

namespace Tests\Unit;

use App\Services\Insights\MetricChange;
use Tests\TestCase;

class MetricChangeTest extends TestCase
{
    public function test_zero_baseline_is_new_activity_not_percent(): void
    {
        $change = MetricChange::compare(6, 0);

        $this->assertSame('new_activity', $change['change_type']);
        $this->assertNull($change['pct']);
        $this->assertSame(6.0, $change['current']);
        $this->assertSame(0.0, $change['previous']);
    }

    public function test_wow_percent_uses_denominator(): void
    {
        $change = MetricChange::compare(9015000, 7660000);

        $this->assertSame('pct', $change['change_type']);
        $this->assertEquals(17.7, $change['pct']);
    }

    public function test_flat_zero_stays_flat(): void
    {
        $change = MetricChange::compare(0, 0);

        $this->assertSame('flat', $change['change_type']);
        $this->assertNull($change['pct']);
    }
}
