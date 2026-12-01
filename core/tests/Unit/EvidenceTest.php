<?php

namespace Tests\Unit;

use App\Services\Insights\Evidence;
use Tests\TestCase;

class EvidenceTest extends TestCase
{
    public function test_sample_thresholds_are_centralized(): void
    {
        $this->assertSame('insufficient', Evidence::strength(0));
        $this->assertSame('insufficient', Evidence::strength(4));
        $this->assertSame('low', Evidence::strength(5));
        $this->assertSame('low', Evidence::strength(19));
        $this->assertSame('medium', Evidence::strength(20));
        $this->assertSame('medium', Evidence::strength(49));
        $this->assertSame('high', Evidence::strength(50));
    }
}
