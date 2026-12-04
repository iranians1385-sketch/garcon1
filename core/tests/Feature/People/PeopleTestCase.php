<?php

namespace Tests\Feature\People;

use App\Models\AssistGrant;
use App\Models\Menu;
use App\Models\MenuCategory;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Post;
use App\Models\RestaurantTable;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Minimal in-memory schema for Garcon People tests.
 *
 * The full legacy migration set targets the production MySQL install, so
 * these tests create only the tables the People/Assist code touches and
 * then run the real Garcon People migration on top.
 */
abstract class PeopleTestCase extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['database.default' => 'sqlite']);
        config(['database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        DB::reconnect('sqlite');

        $this->createBaseSchema();

        $migration = require database_path('migrations/2026_12_02_000001_create_garcon_people_tables.php');
        $migration->up();
    }

    protected function createBaseSchema(): void
    {
        Schema::create('user', function (Blueprint $table) {
            $table->integer('id', true);
            $table->string('name');
            $table->string('username')->nullable();
            $table->string('email')->unique();
            $table->string('phone_number')->nullable();
            $table->string('password');
            $table->string('user_type')->nullable();
            $table->integer('status')->default(1);
            $table->string('permission')->nullable();
            $table->string('image')->nullable();
            $table->string('group_id')->nullable();
            $table->string('country_code')->nullable();
            $table->string('country')->nullable();
            $table->unsignedInteger('sales_rep_id')->nullable();
            $table->integer('sms_credit_balance')->default(0);
            $table->timestamp('email_verified_at')->nullable();
            $table->string('remember_token')->nullable();
            $table->timestamp('lastactive')->nullable();
            $table->timestamps();
        });

        Schema::create('countries', function (Blueprint $table) {
            $table->increments('id');
            $table->string('code');
            $table->string('name');
        });

        Schema::create('user_options', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('user_id')->nullable();
            $table->string('option_name')->nullable();
            $table->text('option_value')->nullable();
        });

        Schema::create('posts', function (Blueprint $table) {
            $table->integer('id', true);
            $table->integer('user_id')->nullable();
            $table->string('slug')->nullable();
            $table->string('color', 10)->nullable();
            $table->string('title');
            $table->string('sub_title')->nullable();
            $table->text('description')->nullable();
            $table->string('main_image')->nullable()->default('default.png');
            $table->string('cover_image')->nullable()->default('default.png');
            $table->string('timing')->nullable();
            $table->string('address')->nullable();
            $table->string('phone', 20)->nullable();
            $table->text('user_ids')->nullable();
            $table->timestamps();
        });

        Schema::create('menu_categories', function (Blueprint $table) {
            $table->integer('id', true);
            $table->integer('restaurant_id')->nullable();
            $table->string('name')->nullable();
            $table->integer('parent')->nullable();
            $table->integer('position')->nullable()->default(999);
            $table->longText('translations')->nullable();
        });

        Schema::create('menu', function (Blueprint $table) {
            $table->integer('id', true);
            $table->integer('restaurant_id')->nullable();
            $table->integer('category_id')->nullable();
            $table->unsignedBigInteger('post_id')->nullable();
            $table->string('name');
            $table->text('description')->nullable();
            $table->float('price', 10, 0)->nullable()->default(0);
            $table->string('type')->default('veg');
            $table->string('image')->nullable()->default('default.png');
            $table->string('active')->default('1');
            $table->string('suggested')->default('0');
            $table->integer('position')->default(0);
            $table->text('allergies')->nullable();
            $table->text('translations')->nullable();
            $table->string('suggestion_title')->nullable();
            $table->boolean('track_inventory')->default(false);
            $table->integer('stock_quantity')->nullable();
            $table->boolean('disable_when_out_of_stock')->default(false);
            $table->integer('restock_alert_quantity')->nullable();
            $table->string('variant_pricing_mode')->nullable();
        });

        Schema::create('seating_zones', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('restaurant_id');
            $table->string('name', 120);
            $table->boolean('tracks_occupancy')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('restaurant_tables', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('restaurant_id');
            $table->unsignedInteger('zone_id');
            $table->string('code', 40);
            $table->unsignedSmallInteger('capacity')->default(2);
            $table->string('manual_status', 20)->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('tracks_occupancy')->default(true);
            $table->string('occupancy_mode', 20)->default('exclusive');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['restaurant_id', 'code']);
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->integer('id', true);
            $table->integer('restaurant_id')->nullable();
            $table->unsignedInteger('table_id')->nullable();
            $table->string('type')->nullable();
            $table->string('status')->default('pending');
            $table->decimal('price', 12, 2)->default(0);
            $table->boolean('is_paid')->default(false);
            $table->string('customer_name')->nullable();
            $table->string('phone_number')->nullable();
            $table->text('address')->nullable();
            $table->text('message')->nullable();
            $table->string('table_number')->nullable();
            $table->boolean('seen')->default(false);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('item_id')->nullable();
            $table->unsignedBigInteger('variation')->nullable();
            $table->integer('quantity')->default(1);
            $table->decimal('unit_price', 12, 2)->nullable();
        });

        Schema::create('order_item_extras', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_item_id');
            $table->unsignedBigInteger('extra_id')->nullable();
        });

        Schema::create('menu_extras', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
        });

        Schema::create('menu_variants', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
        });

        Schema::create('languages', function (Blueprint $table) {
            $table->id();
            $table->string('code');
            $table->string('name')->nullable();
            $table->string('direction')->default('rtl');
            $table->integer('active')->default(1);
        });
        DB::table('languages')->insert(['code' => 'fa', 'name' => 'فارسی', 'direction' => 'rtl', 'active' => 1]);

        Schema::create('options', function (Blueprint $table) {
            $table->increments('option_id');
            $table->string('option_name')->nullable();
            $table->text('option_value')->nullable();
        });

        Schema::create('post_views', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('post_id')->nullable();
            $table->dateTime('date')->nullable();
            $table->timestamps();
        });

        Schema::create('post_options', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('post_id')->nullable();
            $table->string('option_name')->nullable();
            $table->text('option_value')->nullable();
        });

        Schema::create('adsense', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->nullable();
            $table->integer('status')->default(0);
            $table->text('code')->nullable();
        });
    }

    protected function makePartner(string $name = 'Sara Partner'): User
    {
        return User::create([
            'name' => $name,
            'email' => 'pr-'.uniqid().'@example.test',
            'password' => bcrypt('password'),
            'user_type' => 'community_partner',
            'status' => 1,
            'email_verified_at' => now(),
        ]);
    }

    protected function makeAdmin(): User
    {
        return User::create([
            'name' => 'Garcon Admin',
            'email' => 'admin-'.uniqid().'@example.test',
            'password' => bcrypt('password'),
            'user_type' => 'admin',
            'status' => 1,
            'email_verified_at' => now(),
        ]);
    }

    protected function makeOwner(): User
    {
        return User::create([
            'name' => 'Cafe Owner',
            'email' => 'owner-'.uniqid().'@example.test',
            'password' => bcrypt('password'),
            'user_type' => 'user',
            'status' => 1,
            'permission' => 'owner',
            'email_verified_at' => now(),
        ]);
    }

    protected function makeCafe(User $owner, string $title = 'کافه آوان'): Post
    {
        return Post::create([
            'user_id' => $owner->id,
            'title' => $title,
            'slug' => 'cafe-'.uniqid(),
            'address' => 'تهران، خیابان ولیعصر',
        ]);
    }

    protected function grant(User $partner, Post $cafe, string $template = 'standard', ?array $permissions = null): AssistGrant
    {
        return AssistGrant::create([
            'pr_user_id' => $partner->id,
            'restaurant_id' => $cafe->id,
            'status' => AssistGrant::STATUS_ACTIVE,
            'permission_template' => $template,
            'permissions' => $permissions,
            'relationship_status' => 'growing',
            'granted_at' => now(),
        ]);
    }

    protected function makeMenuItem(Post $cafe, string $name = 'لاته', float $price = 120000): Menu
    {
        $category = MenuCategory::create([
            'restaurant_id' => $cafe->id,
            'name' => 'قهوه‌ها',
            'position' => 1,
        ]);

        return Menu::create([
            'restaurant_id' => $cafe->id,
            'category_id' => $category->id,
            'name' => $name,
            'price' => $price,
            'type' => 'veg',
            'active' => '1',
            'position' => 1,
        ]);
    }

    protected function makeOrder(Post $cafe, string $status = 'pending'): Order
    {
        $item = $this->makeMenuItem($cafe);

        $order = new Order();
        $order->forceFill([
            'restaurant_id' => $cafe->id,
            'type' => 'on-table',
            'status' => $status,
            'price' => 120000,
            'created_at' => now(),
        ]);
        $order->save();

        $orderItem = new OrderItem();
        $orderItem->forceFill([
            'order_id' => $order->id,
            'item_id' => $item->id,
            'quantity' => 1,
            'unit_price' => 120000,
        ]);
        $orderItem->save();

        return $order;
    }

    protected function makeTable(Post $cafe): RestaurantTable
    {
        $zone = \App\Models\SeatingZone::create([
            'restaurant_id' => $cafe->id,
            'name' => 'سالن',
            'tracks_occupancy' => true,
            'is_active' => true,
            'sort_order' => 0,
        ]);

        return RestaurantTable::create([
            'restaurant_id' => $cafe->id,
            'zone_id' => $zone->id,
            'code' => '1',
            'capacity' => 4,
            'manual_status' => null,
            'is_active' => true,
            'tracks_occupancy' => true,
            'occupancy_mode' => 'exclusive',
            'sort_order' => 1,
        ]);
    }

    /**
     * actingAs + keep AuthenticateSession's password hash in sync when a
     * test switches between users mid-test.
     */
    protected function loginAs(User $user)
    {
        $this->actingAs($user);
        session(['password_hash_web' => $user->password]);

        return $this;
    }

    protected function startAssist(User $partner, Post $cafe): void
    {
        $this->loginAs($partner)
            ->post(route('people.assist.start', $cafe->id))
            ->assertRedirect(route('dashboard'));
    }

    protected function inertiaGet(string $url)
    {
        $version = (new \App\Http\Middleware\HandleInertiaRequests())->version(request());

        return $this->withHeaders([
            'X-Inertia' => 'true',
            'X-Inertia-Version' => (string) ($version ?? ''),
        ])->get($url);
    }
}
