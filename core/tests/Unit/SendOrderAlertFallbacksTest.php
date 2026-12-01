<?php

namespace Tests\Unit;

use App\Console\Commands\SendOrderAlertFallbacks;
use App\Models\Post;
use App\Models\User;
use App\Services\SmsCreditService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Tests\TestCase;

class SendOrderAlertFallbacksTest extends TestCase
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

        Schema::create('posts', function ($table) {
            $table->integer('id')->primary();
            $table->integer('user_id')->nullable();
            $table->string('title');
        });
        Schema::create('post_options', function ($table) {
            $table->increments('id');
            $table->integer('post_id');
            $table->string('option_name');
            $table->text('option_value')->nullable();
        });
        Schema::create('orders', function ($table) {
            $table->integer('id')->primary();
            $table->integer('restaurant_id');
            $table->string('status');
            $table->boolean('seen')->default(false);
        });
        Schema::create('order_alert_fallbacks', function ($table) {
            $table->increments('id');
            $table->integer('order_id');
            $table->integer('restaurant_id');
            $table->integer('recipient_user_id');
            $table->string('mobile', 25);
            $table->timestamp('due_at');
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->text('last_error')->nullable();
            $table->timestamps();
        });
    }

    public function test_it_sends_sms_for_an_unseen_due_order(): void
    {
        $this->insertPendingAlert(false, 'pending');
        $smsCredits = Mockery::mock(SmsCreditService::class);
        $smsCredits->shouldReceive('ownerForRestaurant')->once()->andReturn(new User());
        $smsCredits->shouldReceive('sendBilled')->once()->andReturn(true);

        $result = (new SendOrderAlertFallbacks())->handle($smsCredits);

        $this->assertSame(0, $result);
        $row = DB::table('order_alert_fallbacks')->first();
        $this->assertNotNull($row->sent_at);
        $this->assertSame(1, (int) $row->attempts);
        $this->assertNull($row->cancelled_at);
    }

    public function test_it_cancels_the_fallback_when_the_order_was_seen(): void
    {
        $this->insertPendingAlert(true, 'pending');
        $smsCredits = Mockery::mock(SmsCreditService::class);
        $smsCredits->shouldNotReceive('ownerForRestaurant');
        $smsCredits->shouldNotReceive('sendBilled');

        (new SendOrderAlertFallbacks())->handle($smsCredits);

        $row = DB::table('order_alert_fallbacks')->first();
        $this->assertNotNull($row->cancelled_at);
        $this->assertNull($row->sent_at);
    }

    public function test_it_retries_a_failed_sms_without_marking_it_sent(): void
    {
        $this->insertPendingAlert(false, 'awaiting_payment');
        $smsCredits = Mockery::mock(SmsCreditService::class);
        $smsCredits->shouldReceive('ownerForRestaurant')
            ->once()
            ->with(Mockery::type(Post::class))
            ->andReturn(new User());
        $smsCredits->shouldReceive('sendBilled')->once()->andReturn(false);

        (new SendOrderAlertFallbacks())->handle($smsCredits);

        $row = DB::table('order_alert_fallbacks')->first();
        $this->assertNull($row->sent_at);
        $this->assertSame(1, (int) $row->attempts);
        $this->assertNotNull($row->last_error);
        $this->assertGreaterThan(now()->addMinutes(4)->timestamp, strtotime($row->due_at));
    }

    public function test_it_waits_for_online_payment_before_sending_a_fallback(): void
    {
        $this->insertPendingAlert(false, 'unpaid');
        $smsCredits = Mockery::mock(SmsCreditService::class);
        $smsCredits->shouldNotReceive('ownerForRestaurant');
        $smsCredits->shouldNotReceive('sendBilled');

        (new SendOrderAlertFallbacks())->handle($smsCredits);

        $row = DB::table('order_alert_fallbacks')->first();
        $this->assertNull($row->sent_at);
        $this->assertNull($row->cancelled_at);
        $this->assertSame(0, (int) $row->attempts);
        $this->assertGreaterThan(now()->addMinute()->timestamp, strtotime($row->due_at));
    }

    private function insertPendingAlert(bool $seen, string $status): void
    {
        DB::table('posts')->insert([
            'id' => 1,
            'user_id' => 10,
            'title' => 'Test venue',
        ]);
        DB::table('orders')->insert([
            'id' => 100,
            'restaurant_id' => 1,
            'status' => $status,
            'seen' => $seen,
        ]);
        DB::table('order_alert_fallbacks')->insert([
            'order_id' => 100,
            'restaurant_id' => 1,
            'recipient_user_id' => 10,
            'mobile' => '09123456789',
            'due_at' => now()->subMinute(),
            'attempts' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
