<?php

namespace Tests\Unit;

use App\Models\Menu;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\Insights\InsightRevenue;
use Tests\TestCase;

class InsightRevenueTest extends TestCase
{
    public function test_excludes_unpaid_and_cancelled(): void
    {
        $revenue = new InsightRevenue();

        $paid = new Order(['is_paid' => 1, 'status' => 'completed']);
        $unpaid = new Order(['is_paid' => 0, 'status' => 'pending']);
        $cancelled = new Order(['is_paid' => 1, 'status' => 'cancelled']);
        $statusUnpaid = new Order(['is_paid' => 1, 'status' => 'unpaid']);

        $this->assertTrue($revenue->isEligible($paid));
        $this->assertFalse($revenue->isEligible($unpaid));
        $this->assertFalse($revenue->isEligible($cancelled));
        $this->assertFalse($revenue->isEligible($statusUnpaid));
    }

    public function test_snapshot_line_ignores_live_menu_price(): void
    {
        $item = new OrderItem([
            'unit_price' => 15000,
            'quantity' => 2,
        ]);
        $item->setRelation('menu', new Menu(['price' => 99999]));

        $revenue = new InsightRevenue();
        $line = $revenue->line($item);

        $this->assertTrue($line['from_snapshot']);
        $this->assertEquals(30000, $line['amount']);
        $this->assertEquals(30000, $item->resolveLineTotal());
    }

    public function test_order_revenue_skips_ineligible(): void
    {
        $item = new OrderItem(['unit_price' => 1000, 'quantity' => 1]);
        $order = new Order(['is_paid' => 0, 'status' => 'pending']);
        $order->setRelation('items', collect([$item]));

        $this->assertEquals(0, (new InsightRevenue())->orderRevenue($order));
    }
}
