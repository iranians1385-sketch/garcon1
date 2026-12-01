<?php

namespace Tests\Feature;

use App\Models\OrderPayment;
use App\Models\Transaction;
use App\Services\OrderCounterPaymentService;
use InvalidArgumentException;
use Tests\InsightDatabaseTestCase;

class OrderPaymentTenderTest extends InsightDatabaseTestCase
{
    public function test_split_tenders_are_stored_and_do_not_credit_wallet(): void
    {
        $restaurant = $this->makeRestaurant(['wallet' => 2500]);
        $menu = $this->makeMenu($restaurant, 'لاته', 20000);

        $order = $this->makePaidOrder($restaurant, '2026-09-13', [
            ['item_id' => $menu->id, 'unit_price' => 20000, 'quantity' => 1],
        ], [
            'is_paid' => 0,
            'status' => 'confirmed',
            'payment_gateway' => null,
        ]);

        Transaction::query()->create([
            'product_id' => $order->id,
            'product_main' => $order->id,
            'post_id' => $restaurant->id,
            'status' => Transaction::STATUS_PENDING,
            'amount' => 20000,
            'totalAmount' => 20000,
            'transaction_method' => 'order',
            'details' => (object) ['pay_via' => 'pay_on_counter'],
        ]);

        $service = app(OrderCounterPaymentService::class);
        $confirmed = $service->confirmPayment($order->fresh(), [
            ['method' => 'cash', 'amount' => 8000],
            ['method' => 'card_transfer', 'amount' => 7000],
            ['method' => 'cash', 'amount' => 5000],
        ], 12);

        $this->assertTrue($confirmed);
        $this->assertEquals(2500, (float) $restaurant->fresh()->wallet);
        $this->assertSame('cash', $order->fresh()->payment_gateway);

        $rows = OrderPayment::query()->where('order_id', $order->id)->orderBy('method')->get();
        $this->assertCount(2, $rows);
        $this->assertSame('card_transfer', $rows[0]->method);
        $this->assertSame(7000, (int) $rows[0]->amount);
        $this->assertSame('cash', $rows[1]->method);
        $this->assertSame(13000, (int) $rows[1]->amount);
        $this->assertSame(12, (int) $rows[1]->recorded_by);

        $payload = $service->tenderPayload($order->fresh());
        $this->assertSame('نقدی 13,000 + کارت به کارت 7,000', $payload['tender_label']);
        $this->assertTrue($payload['can_edit_tenders']);
    }

    public function test_tender_sum_must_match_collectible_amount(): void
    {
        $restaurant = $this->makeRestaurant();
        $menu = $this->makeMenu($restaurant, 'چای', 15000);
        $order = $this->makePaidOrder($restaurant, '2026-09-13', [
            ['item_id' => $menu->id, 'unit_price' => 15000, 'quantity' => 1],
        ], [
            'is_paid' => 0,
            'status' => 'confirmed',
        ]);

        Transaction::query()->create([
            'product_id' => $order->id,
            'product_main' => $order->id,
            'post_id' => $restaurant->id,
            'status' => Transaction::STATUS_PENDING,
            'amount' => 15000,
            'totalAmount' => 15000,
            'transaction_method' => 'order',
            'details' => (object) ['pay_via' => 'pay_on_counter'],
        ]);

        $this->expectException(InvalidArgumentException::class);

        try {
            app(OrderCounterPaymentService::class)->confirmPayment($order->fresh(), [
                ['method' => 'pos', 'amount' => 10000],
            ]);
        } finally {
            $this->assertSame(0, (int) $order->fresh()->is_paid);
            $this->assertSame(0, OrderPayment::query()->where('order_id', $order->id)->count());
        }
    }

    public function test_online_order_tenders_cannot_be_edited(): void
    {
        $restaurant = $this->makeRestaurant();
        $menu = $this->makeMenu($restaurant, 'کیک', 9000);
        $order = $this->makePaidOrder($restaurant, '2026-09-13', [
            ['item_id' => $menu->id, 'unit_price' => 9000, 'quantity' => 1],
        ], [
            'is_paid' => 1,
            'status' => 'confirmed',
            'payment_gateway' => 'zarinpal',
        ]);

        Transaction::query()->create([
            'product_id' => $order->id,
            'product_main' => $order->id,
            'post_id' => $restaurant->id,
            'status' => Transaction::STATUS_SUCCESS,
            'amount' => 9000,
            'totalAmount' => 9000,
            'transaction_method' => 'order',
            'transaction_gatway' => 'zarinpal',
            'details' => (object) ['pay_via' => 'pay_online'],
        ]);

        $this->expectException(InvalidArgumentException::class);
        app(OrderCounterPaymentService::class)->updateTenders($order->fresh(), [
            ['method' => 'cash', 'amount' => 9000],
        ]);
    }
}
