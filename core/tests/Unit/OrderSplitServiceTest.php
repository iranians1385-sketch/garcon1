<?php

namespace Tests\Unit;

use App\Models\Post;
use App\Services\Order\OrderSplitService;
use App\Services\Venue\VenueBusinessTypeService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Tests\TestCase;

class OrderSplitServiceTest extends TestCase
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

        Schema::create('menu', function ($table) {
            $table->increments('id');
            $table->integer('restaurant_id');
        });
        DB::table('menu')->insert([
            ['id' => 1, 'restaurant_id' => 10],
            ['id' => 2, 'restaurant_id' => 20],
        ]);
    }

    public function test_cart_lines_must_all_belong_to_the_requested_restaurant(): void
    {
        $restaurant = new Post();
        $restaurant->forceFill(['id' => 10]);
        $service = new OrderSplitService(Mockery::mock(VenueBusinessTypeService::class));

        $this->assertTrue($service->itemsBelongToRestaurant($restaurant, [
            (object) ['id' => 1, 'quantity' => 1],
        ]));
        $this->assertFalse($service->itemsBelongToRestaurant($restaurant, [
            (object) ['id' => 1],
            (object) ['id' => 2],
        ]));
        $this->assertFalse($service->itemsBelongToRestaurant($restaurant, [
            (object) ['id' => 'invalid'],
        ]));
        $this->assertFalse($service->itemsBelongToRestaurant($restaurant, []));
    }
}
