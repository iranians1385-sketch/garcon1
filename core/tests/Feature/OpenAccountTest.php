<?php

namespace Tests\Feature;

use App\Models\OpenAccountCharge;
use App\Models\OpenAccountSettlement;
use App\Models\OrderPayment;
use App\Models\RestaurantCustomer;
use App\Models\Transaction;
use App\Services\OpenAccountService;
use App\Services\OrderCounterPaymentService;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;
use Tests\InsightDatabaseTestCase;

class OpenAccountTest extends InsightDatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (!Schema::hasTable('open_account_charges') || !Schema::hasTable('restaurant_customers')) {
            $this->markTestSkipped('Open account tables missing. Run php artisan migrate.');
        }
    }

    public function test_open_account_tender_creates_charge_without_wallet_credit(): void
    {
        $restaurant = $this->makeRestaurant(['wallet' => 4000]);
        $menu = $this->makeMenu($restaurant, 'لاته', 25000);
        $order = $this->makePaidOrder($restaurant, '2026-09-21', [
            ['item_id' => $menu->id, 'unit_price' => 25000, 'quantity' => 1],
        ], [
            'is_paid' => 0,
            'status' => 'confirmed',
            'payment_gateway' => null,
            'customer_name' => 'علی تست',
            'phone_number' => '09121234567',
        ]);

        Transaction::query()->create([
            'product_id' => $order->id,
            'product_main' => $order->id,
            'post_id' => $restaurant->id,
            'status' => Transaction::STATUS_PENDING,
            'amount' => 25000,
            'totalAmount' => 25000,
            'transaction_method' => 'order',
            'details' => (object) ['pay_via' => 'pay_on_counter'],
        ]);

        $confirmed = app(OrderCounterPaymentService::class)->confirmPayment(
            $order->fresh(),
            [['method' => OrderPayment::METHOD_OPEN_ACCOUNT, 'amount' => 25000]],
            9,
            ['customer_name' => 'علی تست', 'phone' => '09121234567']
        );

        $this->assertTrue($confirmed);
        $this->assertEquals(4000, (float) $restaurant->fresh()->wallet);
        $this->assertSame(1, (int) $order->fresh()->is_paid);

        $charge = OpenAccountCharge::query()->where('order_id', $order->id)->first();
        $this->assertNotNull($charge);
        $this->assertSame(25000, (int) $charge->amount);
        $this->assertSame(0, (int) $charge->settled_amount);
        $this->assertSame(OpenAccountCharge::STATUS_OPEN, $charge->status);
        $this->assertTrue(app(OpenAccountService::class)->orderHasOpenBalance($order->fresh()));
    }

    public function test_open_account_requires_valid_phone(): void
    {
        $restaurant = $this->makeRestaurant();
        $menu = $this->makeMenu($restaurant, 'چای', 12000);
        $order = $this->makePaidOrder($restaurant, '2026-09-21', [
            ['item_id' => $menu->id, 'unit_price' => 12000, 'quantity' => 1],
        ], [
            'is_paid' => 0,
            'status' => 'confirmed',
            'customer_name' => 'بدون موبایل',
            'phone_number' => null,
        ]);

        Transaction::query()->create([
            'product_id' => $order->id,
            'product_main' => $order->id,
            'post_id' => $restaurant->id,
            'status' => Transaction::STATUS_PENDING,
            'amount' => 12000,
            'totalAmount' => 12000,
            'transaction_method' => 'order',
            'details' => (object) ['pay_via' => 'pay_on_counter'],
        ]);

        $this->expectException(InvalidArgumentException::class);

        app(OrderCounterPaymentService::class)->confirmPayment(
            $order->fresh(),
            [['method' => OrderPayment::METHOD_OPEN_ACCOUNT, 'amount' => 12000]],
            1,
            ['customer_name' => 'بدون موبایل', 'phone' => '123']
        );
    }

    public function test_partial_settle_uses_fifo_and_cancel_voids_remainder(): void
    {
        $restaurant = $this->makeRestaurant();
        $menu = $this->makeMenu($restaurant, 'کیک', 30000);
        $service = app(OrderCounterPaymentService::class);
        $openAccounts = app(OpenAccountService::class);

        $first = $this->makeCounterOpenAccountOrder($restaurant, $menu, 10000, '09123334455', 'سارا');
        $second = $this->makeCounterOpenAccountOrder($restaurant, $menu, 20000, '09123334455', 'سارا');

        $this->assertTrue($service->confirmPayment(
            $first->fresh(),
            [['method' => OrderPayment::METHOD_OPEN_ACCOUNT, 'amount' => 10000]],
            3,
            ['customer_name' => 'سارا', 'phone' => '09123334455']
        ));
        $this->assertTrue($service->confirmPayment(
            $second->fresh(),
            [['method' => OrderPayment::METHOD_OPEN_ACCOUNT, 'amount' => 20000]],
            3,
            ['customer_name' => 'سارا', 'phone' => '09123334455']
        ));

        $customer = RestaurantCustomer::query()
            ->where('restaurant_id', $restaurant->id)
            ->where('phone', '09123334455')
            ->first();
        $this->assertNotNull($customer);
        $this->assertSame(30000, $openAccounts->customerBalance($restaurant->id, $customer->id));

        $settlement = $openAccounts->settle(
            $restaurant->id,
            $customer->id,
            15000,
            OrderPayment::METHOD_CASH,
            3
        );

        $this->assertInstanceOf(OpenAccountSettlement::class, $settlement);
        $this->assertSame(15000, (int) $settlement->amount);
        $this->assertSame(15000, $openAccounts->customerBalance($restaurant->id, $customer->id));

        $firstCharge = OpenAccountCharge::query()->where('order_id', $first->id)->first();
        $secondCharge = OpenAccountCharge::query()->where('order_id', $second->id)->first();
        $this->assertSame(OpenAccountCharge::STATUS_SETTLED, $firstCharge->status);
        $this->assertSame(10000, (int) $firstCharge->settled_amount);
        $this->assertSame(OpenAccountCharge::STATUS_PARTIAL, $secondCharge->status);
        $this->assertSame(5000, (int) $secondCharge->settled_amount);
        $this->assertSame(15000, $secondCharge->remainingAmount());

        $service->cancelRelatedTransactions($second->fresh());
        $secondCharge->refresh();
        $this->assertSame(0, $secondCharge->remainingAmount());
        $this->assertSame(5000, (int) $secondCharge->amount);
        $this->assertSame(OpenAccountCharge::STATUS_SETTLED, $secondCharge->status);
        $this->assertSame(0, $openAccounts->customerBalance($restaurant->id, $customer->id));
    }

    private function makeCounterOpenAccountOrder($restaurant, $menu, int $amount, string $phone, string $name)
    {
        $order = $this->makePaidOrder($restaurant, '2026-09-21', [
            ['item_id' => $menu->id, 'unit_price' => $amount, 'quantity' => 1],
        ], [
            'is_paid' => 0,
            'status' => 'confirmed',
            'payment_gateway' => null,
            'customer_name' => $name,
            'phone_number' => $phone,
        ]);

        Transaction::query()->create([
            'product_id' => $order->id,
            'product_main' => $order->id,
            'post_id' => $restaurant->id,
            'status' => Transaction::STATUS_PENDING,
            'amount' => $amount,
            'totalAmount' => $amount,
            'transaction_method' => 'order',
            'details' => (object) ['pay_via' => 'pay_on_counter'],
        ]);

        return $order;
    }
}
