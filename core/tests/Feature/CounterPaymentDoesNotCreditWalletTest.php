<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Transaction;
use App\Services\OrderCounterPaymentService;
use Tests\InsightDatabaseTestCase;

class CounterPaymentDoesNotCreditWalletTest extends InsightDatabaseTestCase
{
    public function test_confirming_counter_payment_does_not_increase_restaurant_wallet(): void
    {
        $restaurant = $this->makeRestaurant(['wallet' => 2500]);
        $menu = $this->makeMenu($restaurant, 'لاته', 20000);

        $order = $this->makePaidOrder($restaurant, '2026-08-28', [
            ['item_id' => $menu->id, 'unit_price' => 20000, 'quantity' => 1],
        ], [
            'is_paid' => 0,
            'status' => 'confirmed',
        ]);

        $transaction = Transaction::query()->create([
            'product_id' => $order->id,
            'product_main' => $order->id,
            'post_id' => $restaurant->id,
            'status' => Transaction::STATUS_PENDING,
            'amount' => 20000,
            'totalAmount' => 20000,
            'transaction_method' => 'order',
            'details' => (object) ['pay_via' => 'pay_on_counter'],
        ]);

        $confirmed = app(OrderCounterPaymentService::class)->confirmPayment($order->fresh());

        $this->assertTrue($confirmed);
        $this->assertEquals(2500, (float) $restaurant->fresh()->wallet);
        $this->assertEquals(1, (int) $order->fresh()->is_paid);

        $transaction->refresh();
        $this->assertEquals(Transaction::STATUS_SUCCESS, $transaction->status);

        $details = $transaction->details;
        $skipped = is_object($details) ? ($details->wallet_credit_skipped ?? false) : ($details['wallet_credit_skipped'] ?? false);
        $this->assertTrue((bool) $skipped);
    }
}
