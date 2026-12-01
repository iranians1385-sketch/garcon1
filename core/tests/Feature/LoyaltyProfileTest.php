<?php

namespace Tests\Feature;

use App\Http\Controllers\User\LoyaltyController;
use App\Models\RestaurantCustomer;
use App\Services\GuestPhoneTrustService;
use App\Services\Loyalty\CampaignService;
use App\Services\Loyalty\CustomerService;
use App\Services\Loyalty\LoyaltyCheckoutService;
use App\Services\Loyalty\PointsService;
use App\Services\SmsCreditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Tests\TestCase;

class LoyaltyProfileTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.foreign_key_constraints' => false,
        ]);
        DB::purge('sqlite');
        DB::setDefaultConnection('sqlite');

        Schema::create('posts', fn ($table) => $table->integer('id')->primary());
        Schema::create('orders', function ($table) {
            $table->increments('id');
            $table->integer('restaurant_id');
            $table->string('phone_number')->nullable();
            $table->integer('customer_id')->nullable();
            $table->string('type')->nullable();
            $table->string('status')->nullable();
            $table->integer('price')->nullable();
            $table->integer('points_earned')->default(0);
            $table->integer('points_redeemed')->default(0);
            $table->dateTime('created_at')->nullable();
        });
        Schema::create('order_items', function ($table) {
            $table->increments('id');
            $table->integer('order_id');
            $table->integer('item_id');
            $table->integer('quantity');
            $table->string('variant_title')->nullable();
        });
        Schema::create('menu', function ($table) {
            $table->increments('id');
            $table->string('name');
        });
        Schema::create('loyalty_point_ledgers', function ($table) {
            $table->increments('id');
            $table->integer('restaurant_id');
            $table->integer('customer_id');
            $table->integer('points');
            $table->string('type');
            $table->string('reason');
            $table->string('note')->nullable();
            $table->integer('order_id')->nullable();
            $table->dateTime('created_at')->nullable();
        });
        DB::table('posts')->insert([['id' => 10], ['id' => 20]]);
    }

    public function test_profile_returns_only_verified_customer_data_for_the_selected_restaurant(): void
    {
        DB::table('orders')->insert([
            [
                'id' => 1,
                'restaurant_id' => 10,
                'phone_number' => '09123456789',
                'customer_id' => 5,
                'type' => 'takeaway',
                'status' => 'completed',
                'price' => 45000,
                'created_at' => '2026-10-01 10:00:00',
            ],
            [
                'id' => 2,
                'restaurant_id' => 10,
                'phone_number' => '09999999999',
                'customer_id' => 6,
                'type' => 'delivery',
                'status' => 'completed',
                'price' => 80000,
                'created_at' => '2026-10-02 10:00:00',
            ],
            [
                'id' => 3,
                'restaurant_id' => 20,
                'phone_number' => '09123456789',
                'customer_id' => 7,
                'type' => 'takeaway',
                'status' => 'completed',
                'price' => 90000,
                'created_at' => '2026-10-03 10:00:00',
            ],
        ]);
        DB::table('menu')->insert(['id' => 1, 'name' => 'قهوه']);
        DB::table('order_items')->insert([
            'order_id' => 1,
            'item_id' => 1,
            'quantity' => 2,
            'variant_title' => null,
        ]);
        DB::table('loyalty_point_ledgers')->insert([
            'id' => 1,
            'restaurant_id' => 10,
            'customer_id' => 5,
            'points' => 12,
            'type' => 'credit',
            'reason' => 'order_earn',
            'note' => null,
            'order_id' => 1,
            'created_at' => '2026-10-01 10:00:00',
        ]);

        $customer = new RestaurantCustomer();
        $customer->forceFill([
            'id' => 5,
            'restaurant_id' => 10,
            'phone' => '09123456789',
            'name' => 'مشتری',
            'points_balance' => 12,
            'lifetime_orders' => 1,
            'lifetime_spend' => 45000,
        ]);
        $customer->setRelation('tier', null);

        $customerService = Mockery::mock(CustomerService::class);
        $customerService->shouldReceive('findByPhone')->once()->with(10, '09123456789')->andReturn($customer);
        $phoneTrust = Mockery::mock(GuestPhoneTrustService::class);
        $phoneTrust->shouldReceive('isVerifiedFor')->once()->with('09123456789')->andReturn(true);

        $controller = new LoyaltyController(
            $customerService,
            Mockery::mock(PointsService::class),
            Mockery::mock(CampaignService::class),
            Mockery::mock(LoyaltyCheckoutService::class),
            $phoneTrust,
            Mockery::mock(SmsCreditService::class),
        );

        $response = $controller->profile(Request::create('/loyalty/profile', 'GET', [
            'restaurant_id' => 10,
            'phone' => '09123456789',
        ]));
        $data = $response->getData(true);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame(12, $data['customer']['points_balance']);
        $this->assertCount(1, $data['orders']);
        $this->assertSame(1, $data['orders'][0]['id']);
        $this->assertSame(0, $data['orders'][0]['points_earned']);
        $this->assertSame('قهوه', $data['orders'][0]['items'][0]['name']);
        $this->assertCount(1, $data['points_history']);
        $this->assertSame(1, $data['points_history'][0]['order_id']);
    }

    public function test_profile_requires_verified_phone(): void
    {
        $phoneTrust = Mockery::mock(GuestPhoneTrustService::class);
        $phoneTrust->shouldReceive('isVerifiedFor')->once()->with('09123456789')->andReturn(false);
        $customerService = Mockery::mock(CustomerService::class);
        $customerService->shouldNotReceive('findByPhone');

        $controller = new LoyaltyController(
            $customerService,
            Mockery::mock(PointsService::class),
            Mockery::mock(CampaignService::class),
            Mockery::mock(LoyaltyCheckoutService::class),
            $phoneTrust,
            Mockery::mock(SmsCreditService::class),
        );

        $response = $controller->profile(Request::create('/loyalty/profile', 'GET', [
            'restaurant_id' => 10,
            'phone' => '09123456789',
        ]));

        $this->assertSame(422, $response->getStatusCode());
        $this->assertTrue($response->getData(true)['require_otp']);
    }
}
