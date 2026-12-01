<?php

namespace Tests\Unit;

use App\Services\SalesBoostPricingService;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SalesBoostPricingServiceTest extends TestCase
{
    public function test_broadcast_quote_uses_base_rate_and_broadcast_limits(): void
    {
        $quote = app(SalesBoostPricingService::class)->calculate(3000, [], 17000);

        $this->assertFalse($quote['targeted']);
        $this->assertSame(3000, $quote['minimum']);
        $this->assertSame(17000, $quote['maximum']);
        $this->assertSame(5000, $quote['unit_price']);
        $this->assertSame(15000000, $quote['total_price']);
    }

    public function test_targeted_quote_adds_each_selected_filter_price(): void
    {
        $quote = app(SalesBoostPricingService::class)->calculate(750, [
            'gender' => 'female',
            'venue' => 'restaurant',
            'grade' => 'high',
            'time' => 'night',
            'exclude_inactive' => true,
        ], 17000);

        $this->assertTrue($quote['targeted']);
        $this->assertSame(500, $quote['minimum']);
        $this->assertSame(1000, $quote['maximum']);
        $this->assertSame(11500, $quote['unit_price']);
        $this->assertSame(8625000, $quote['total_price']);
    }

    public function test_targeted_quote_rejects_audience_above_cap(): void
    {
        $this->expectException(ValidationException::class);

        app(SalesBoostPricingService::class)->calculate(1001, [
            'gender' => 'male',
        ], 17000);
    }

    public function test_link_surcharge_adds_per_sms_fee_to_unit_and_total(): void
    {
        $quote = app(SalesBoostPricingService::class)->calculate(3000, [], 17000, true);

        $this->assertTrue($quote['include_link']);
        $this->assertSame(5000, $quote['link_surcharge']);
        $this->assertSame(10000, $quote['unit_price']);
        $this->assertSame(30000000, $quote['total_price']);
    }
}
