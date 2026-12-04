<?php

namespace Tests\Feature\People;

use App\Models\AssistAuditLog;
use App\Models\AssistGrant;
use App\Models\AssistSession;
use App\Models\Post;
use App\Models\PostView;
use App\Models\PrJournalEntry;
use App\Services\People\AssistPermissions;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class AssistAccessTest extends PeopleTestCase
{
    public function test_partner_can_start_assist_on_any_cafe_with_default_permissions(): void
    {
        $partner = $this->makePartner();
        $owner = $this->makeOwner();
        $cafe = $this->makeCafe($owner);

        $this->loginAs($partner)
            ->post(route('people.assist.start', $cafe->id))
            ->assertRedirect(route('dashboard'));

        $grant = AssistGrant::query()
            ->where('pr_user_id', $partner->id)
            ->where('restaurant_id', $cafe->id)
            ->firstOrFail();
        $this->assertSame('standard', $grant->permission_template);
        $session = AssistSession::query()->where('grant_id', $grant->id)->firstOrFail();
        $this->assertLessThanOrEqual(3600, $session->expires_at->diffInSeconds($session->started_at));

        $this->inertiaGet(route('people.assist.workspace', $cafe->id))
            ->assertOk()
            ->assertJsonPath('component', 'People/Assist/Workspace')
            ->assertJsonPath('props.permissions', app(AssistPermissions::class)->effectivePermissions($grant));
    }

    public function test_assist_lists_all_cafes_with_owner_and_role(): void
    {
        $partner = $this->makePartner();
        $firstOwner = $this->makeOwner();
        $secondOwner = $this->makeOwner();
        $firstCafe = $this->makeCafe($firstOwner, 'کافه الف');
        $secondCafe = $this->makeCafe($secondOwner, 'کافه ب');
        $ownerlessCafe = Post::create([
            'title' => 'Legacy 6adf275e30fab',
            'slug' => 'legacy-6adf275e30fab',
        ]);

        $this->loginAs($partner);
        $response = $this->inertiaGet(route('people.assist.index'));

        $response->assertOk()
            ->assertJsonPath('component', 'People/Assist/Index')
            ->assertJsonCount(2, 'props.cafes')
            ->assertJsonPath('props.cafes.0.owner_name', $firstOwner->name)
            ->assertJsonPath('props.cafes.0.owner_role_label', 'مالک مجموعه')
            ->assertJsonPath('props.cafes.0.can_assist', true)
            ->assertJsonPath('props.cafes.1.owner_name', $secondOwner->name)
            ->assertJsonPath('props.cafes.1.id', $secondCafe->id)
            ->assertJsonMissing(['id' => $ownerlessCafe->id]);
    }

    public function test_non_partner_cannot_use_people_or_assist(): void
    {
        $owner = $this->makeOwner();
        $cafe = $this->makeCafe($owner);

        $this->loginAs($owner)
            ->post(route('people.assist.start', $cafe->id))
            ->assertForbidden();
    }

    public function test_partner_cannot_start_assist_for_ownerless_legacy_post(): void
    {
        $partner = $this->makePartner();
        $ownerlessCafe = Post::create([
            'title' => 'Legacy without owner',
            'slug' => 'legacy-without-owner',
        ]);

        $this->loginAs($partner)
            ->post(route('people.assist.start', $ownerlessCafe->id))
            ->assertForbidden();

        $this->assertDatabaseMissing('assist_grants', [
            'pr_user_id' => $partner->id,
            'restaurant_id' => $ownerlessCafe->id,
        ]);
    }

    public function test_partner_with_grant_can_open_workspace_and_identity_stays_theirs(): void
    {
        $partner = $this->makePartner();
        $owner = $this->makeOwner();
        $cafe = $this->makeCafe($owner);
        $this->grant($partner, $cafe);
        $order = $this->makeOrder($cafe);

        $this->startAssist($partner, $cafe);

        $awaitingPaymentOrder = $this->makeOrder($cafe, 'awaiting_payment');
        $response = $this->inertiaGet(route('people.assist.workspace', $cafe->id));

        $response->assertOk()->assertJsonPath('component', 'People/Assist/Workspace');
        $response->assertJsonPath('props.assistMode', true);
        $response->assertJsonPath('props.prName', $partner->name);
        $response->assertJsonPath('props.ownerName', $owner->name);
        $response->assertJsonPath('props.auth.user.id', $partner->id);
        $response->assertJsonMissingPath('props.cafe.phone');
        $response->assertJsonMissingPath('props.cafe.notes');
        $response->assertJsonPath('props.orders.0.id', $order->id);
        $response->assertJsonPath('props.orders.0.status', 'pending');
        $response->assertJsonMissingPath('props.orders.0.total');
        $response->assertJsonMissingPath('props.orders.0.customer_name');
        $response->assertJsonMissingPath('props.orders.0.payment');
        $response->assertJsonCount(1, 'props.orders');
        $orderPayload = $response->json('props.orders.0');
        $this->assertEqualsCanonicalizing(
            ['id', 'type', 'status', 'table_name', 'created_at', 'items'],
            array_keys($orderPayload)
        );
        $this->assertEqualsCanonicalizing(
            ['name', 'quantity'],
            array_keys($orderPayload['items'][0])
        );

        $this->loginAs($partner)
            ->put(route('people.assist.orders.status', [$cafe->id, $awaitingPaymentOrder->id]), ['status' => 'confirmed'])
            ->assertStatus(422);
        $this->assertSame('awaiting_payment', $awaitingPaymentOrder->fresh()->status);

        $this->assertDatabaseHas('assist_audit_logs', [
            'action' => 'assist.session.started',
            'pr_user_id' => $partner->id,
            'restaurant_id' => $cafe->id,
        ]);
        $this->assertDatabaseHas('assist_audit_logs', [
            'action' => 'assist.workspace.viewed',
            'pr_user_id' => $partner->id,
            'restaurant_id' => $cafe->id,
        ]);
    }

    public function test_native_assist_panels_render_owner_pages_with_tenant_scoped_redacted_orders(): void
    {
        $partner = $this->makePartner();
        $cafe = $this->makeCafe($this->makeOwner());
        $otherCafe = $this->makeCafe($this->makeOwner(), 'مجموعه دیگر');
        $this->grant($partner, $cafe);

        $order = $this->makeOrder($cafe);
        $order->forceFill([
            'customer_name' => 'مشتری محرمانه',
            'phone_number' => '09120000000',
            'address' => 'نشانی محرمانه',
            'message' => 'یادداشت محرمانه',
        ])->save();
        $this->makeOrder($otherCafe);
        $this->startAssist($partner, $cafe);

        $this->inertiaGet(route('people.assist.panel.venues', $cafe->id))
            ->assertOk()
            ->assertJsonPath('component', 'User/Restaurants')
            ->assertJsonPath('props.assistMode', true)
            ->assertJsonCount(1, 'props.restaurants')
            ->assertJsonPath('props.restaurants.0.id', $cafe->id);

        $ordersResponse = $this->inertiaGet(route('people.assist.panel.orders', $cafe->id));
        $ordersResponse->assertOk()
            ->assertJsonPath('component', 'User/Orders')
            ->assertJsonPath('props.assistMode', true)
            ->assertJsonCount(1, 'props.orders')
            ->assertJsonPath('props.orders.0.id', $order->id)
            ->assertJsonMissingPath('props.orders.0.customer_name')
            ->assertJsonMissingPath('props.orders.0.phone_number')
            ->assertJsonMissingPath('props.orders.0.address')
            ->assertJsonMissingPath('props.orders.0.message')
            ->assertJsonMissingPath('props.orders.0.payment')
            ->assertJsonMissingPath('props.orders.0.price')
            ->assertJsonMissingPath('props.orders.0.items.0.menu.price')
            ->assertJsonPath(
                'props.orders.0.routes.status',
                route('people.assist.orders.status', ['restaurant' => $cafe->id, 'order' => $order->id])
            );

        $garconResponse = $this->inertiaGet(route('people.assist.panel.garcon', $cafe->id));
        $garconResponse->assertOk()
            ->assertJsonPath('component', 'User/Garcon/Floor')
            ->assertJsonPath('props.assistMode', true)
            ->assertJsonCount(1, 'props.orders')
            ->assertJsonMissingPath('props.orders.0.customer_name')
            ->assertJsonMissingPath('props.orders.0.phone_number')
            ->assertJsonMissingPath('props.orders.0.price')
            ->assertJsonPath('props.routes.poll', route('people.assist.panel.garcon', $cafe->id));

        $this->loginAs($partner)
            ->putJson(route('people.assist.orders.status', [$cafe->id, $order->id]), ['status' => 'confirmed'])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('status', 'confirmed');
        $this->assertSame('confirmed', $order->fresh()->status);
    }

    public function test_assist_observation_requires_an_active_session_and_is_audited_without_the_note_body(): void
    {
        $partner = $this->makePartner();
        $cafe = $this->makeCafe($this->makeOwner());
        $this->grant($partner, $cafe);
        $payload = [
            'type' => 'problem_solving',
            'mood' => 'neutral',
            'happened' => 'مشکل چیدمان میزها مشاهده شد.',
            'learned' => 'نیاز به بازبینی چیدمان دارد.',
            'needs_help' => true,
        ];

        $this->loginAs($partner)
            ->post(route('people.assist.observations.store', $cafe->id), $payload)
            ->assertRedirect(route('people.assist.index'));

        $this->assertDatabaseCount('pr_journal_entries', 0);

        $this->startAssist($partner, $cafe);

        $this->loginAs($partner)
            ->post(route('people.assist.observations.store', $cafe->id), $payload)
            ->assertRedirect();

        $entry = PrJournalEntry::firstOrFail();
        $this->assertSame($partner->id, $entry->pr_user_id);
        $this->assertSame($cafe->id, $entry->restaurant_id);
        $this->assertSame($payload['happened'], $entry->happened);

        $audit = AssistAuditLog::query()
            ->where('action', 'assist.observation.created')
            ->firstOrFail();
        $this->assertSame($partner->id, $audit->pr_user_id);
        $this->assertSame($cafe->id, $audit->restaurant_id);
        $this->assertSame($entry->id, $audit->entity_id);
        $this->assertSame('problem_solving', $audit->metadata['type']);
        $this->assertArrayNotHasKey('happened', $audit->metadata);
    }

    public function test_community_partner_cannot_open_owner_or_sensitive_pages_during_assist(): void
    {
        $partner = $this->makePartner();
        $cafe = $this->makeCafe($this->makeOwner());
        $this->grant($partner, $cafe);
        $this->startAssist($partner, $cafe);

        foreach (['venues.index', 'reports.sales', 'loyalty.customers'] as $routeName) {
            $this->loginAs($partner)
                ->get(route($routeName))
                ->assertRedirect(route('dashboard'))
                ->assertSessionHas('quick_alert_type', 'error')
                ->assertSessionHas('quick_alert_message', 'برای این بخش دسترسی همراهی نداری؛ اطلاعات حساس محافظت شده‌اند.');
        }
    }

    public function test_workspace_requires_active_session(): void
    {
        $partner = $this->makePartner();
        $cafe = $this->makeCafe($this->makeOwner());
        $this->grant($partner, $cafe);

        $this->loginAs($partner)
            ->get(route('people.assist.workspace', $cafe->id))
            ->assertRedirect(route('people.assist.index'));
    }

    public function test_expired_session_is_rejected(): void
    {
        $partner = $this->makePartner();
        $cafe = $this->makeCafe($this->makeOwner());
        $grant = $this->grant($partner, $cafe);

        $session = AssistSession::create([
            'grant_id' => $grant->id,
            'pr_user_id' => $partner->id,
            'restaurant_id' => $cafe->id,
            'started_at' => now()->subHours(5),
            'expires_at' => now()->subHour(),
        ]);

        $this->loginAs($partner)
            ->withSession(['assist_session_id' => $session->id])
            ->get(route('people.assist.workspace', $cafe->id))
            ->assertRedirect(route('people.assist.index'));
    }

    public function test_revocation_is_immediate_and_ends_sessions(): void
    {
        $partner = $this->makePartner();
        $admin = $this->makeAdmin();
        $cafe = $this->makeCafe($this->makeOwner());
        $grant = $this->grant($partner, $cafe);

        $this->startAssist($partner, $cafe);

        $this->loginAs($admin)
            ->post(route('people.admin.grants.revoke', $grant->id))
            ->assertRedirect();

        $this->assertFalse($grant->fresh()->isActive());
        $this->assertDatabaseHas('assist_sessions', [
            'grant_id' => $grant->id,
        ]);
        $this->assertNotNull(AssistSession::where('grant_id', $grant->id)->first()->ended_at);

        $this->loginAs($partner)
            ->post(route('people.assist.start', $cafe->id))
            ->assertForbidden();
    }

    public function test_cross_tenant_menu_item_cannot_be_edited(): void
    {
        $partner = $this->makePartner();
        $owner = $this->makeOwner();
        $cafeA = $this->makeCafe($owner, 'کافه الف');
        $cafeB = $this->makeCafe($owner, 'کافه ب');
        $this->grant($partner, $cafeA);
        $itemB = $this->makeMenuItem($cafeB, 'آیتم کافه ب');

        $this->startAssist($partner, $cafeA);

        $this->loginAs($partner)
            ->put(route('people.assist.menu.items.update', [$cafeA->id, $itemB->id]), [
                'name' => 'تلاش برای ویرایش کافه دیگر',
                'price' => 1,
            ])
            ->assertNotFound();

        $this->assertSame('آیتم کافه ب', $itemB->fresh()->name);
    }

    public function test_forbidden_permissions_are_never_grantable(): void
    {
        $permissions = app(AssistPermissions::class);

        foreach (['finance.view', 'transactions.view', 'payments.gateway.manage', 'settlements.approve', 'reports.sales.view', 'assist.reports.export', 'customers.view', 'loyalty.customers.view', 'staff.roles.manage', 'ownership.transfer', 'security.password.change', 'business.delete', 'assist.grants.manage', 'assist.permissions.escalate'] as $forbidden) {
            $this->assertTrue($permissions->isForbidden($forbidden), $forbidden);
            $this->assertFalse($permissions->isGrantable($forbidden), $forbidden);
        }

        foreach ([
            'assist.loyalty.view',
            'assist.inventory.view',
            'assist.inventory.manage',
            'assist.access.roles.manage.limited',
        ] as $operationalPermission) {
            $this->assertTrue($permissions->isGrantable($operationalPermission), $operationalPermission);
        }

        foreach ([
            'assist.inventory.ingredient.delete',
            'assist.inventory.cost.view',
            'assist.inventory.suppliers.view',
            'assist.loyalty.customer.identity.view',
            'assist.loyalty.customer.export',
            'assist.loyalty.sms.send',
            'assist.access.roles.define',
            'assist.access.users.create',
            'assist.access.users.delete',
        ] as $sensitivePermission) {
            $this->assertTrue($permissions->isForbidden($sensitivePermission), $sensitivePermission);
            $this->assertFalse($permissions->isGrantable($sensitivePermission), $sensitivePermission);
        }
    }

    public function test_new_assist_areas_require_explicit_grants(): void
    {
        $partner = $this->makePartner();
        $cafe = $this->makeCafe($this->makeOwner());
        $this->grant($partner, $cafe, 'custom', ['assist.cafe.profile.view']);
        $this->startAssist($partner, $cafe);

        foreach ([
            route('people.assist.loyalty.dashboard', $cafe->id),
            route('people.assist.inventory.index', $cafe->id),
            route('people.assist.access.index', $cafe->id),
        ] as $url) {
            $this->loginAs($partner)->get($url)->assertForbidden();
        }

        $this->assertDatabaseHas('assist_audit_logs', [
            'action' => 'assist.access.denied',
            'pr_user_id' => $partner->id,
            'restaurant_id' => $cafe->id,
        ]);
    }

    public function test_assist_loyalty_pages_mask_customer_identity_and_private_details(): void
    {
        Schema::create('loyalty_tiers', function (Blueprint $table) {
            $table->id();
            $table->integer('restaurant_id');
            $table->string('name');
            $table->decimal('earn_multiplier', 5, 2)->default(1);
        });
        Schema::create('restaurant_customers', function (Blueprint $table) {
            $table->id();
            $table->integer('restaurant_id');
            $table->string('phone');
            $table->string('name')->nullable();
            $table->date('birthday')->nullable();
            $table->integer('points_balance')->default(0);
            $table->unsignedBigInteger('lifetime_spend')->default(0);
            $table->unsignedBigInteger('lifetime_orders')->default(0);
            $table->unsignedBigInteger('lifetime_points')->default(0);
            $table->unsignedBigInteger('tier_id')->nullable();
            $table->string('referral_code')->nullable();
            $table->timestamp('last_order_at')->nullable();
        });
        Schema::create('loyalty_point_ledgers', function (Blueprint $table) {
            $table->id();
            $table->integer('restaurant_id');
            $table->unsignedBigInteger('customer_id');
            $table->integer('points');
            $table->string('type');
            $table->string('reason');
            $table->string('note')->nullable();
            $table->timestamps();
        });

        $partner = $this->makePartner();
        $cafe = $this->makeCafe($this->makeOwner());
        $this->grant($partner, $cafe);
        $this->startAssist($partner, $cafe);

        $tierId = DB::table('loyalty_tiers')->insertGetId([
            'restaurant_id' => $cafe->id,
            'name' => 'طلایی',
            'earn_multiplier' => 2,
        ]);
        $customerId = DB::table('restaurant_customers')->insertGetId([
            'restaurant_id' => $cafe->id,
            'phone' => '09123456789',
            'name' => 'نام محرمانه مشتری',
            'birthday' => '1990-01-02',
            'points_balance' => 123,
            'lifetime_spend' => 987654,
            'lifetime_orders' => 17,
            'lifetime_points' => 321,
            'tier_id' => $tierId,
            'referral_code' => 'PRIVATECODE',
            'last_order_at' => now(),
        ]);
        DB::table('loyalty_point_ledgers')->insert([
            'restaurant_id' => $cafe->id,
            'customer_id' => $customerId,
            'points' => 123,
            'type' => 'credit',
            'reason' => 'order',
            'note' => 'یادداشت خصوصی',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->inertiaGet(route('people.assist.loyalty.customers', $cafe->id))
            ->assertOk()
            ->assertJsonPath('props.assistMode', true)
            ->assertJsonPath('props.customers.data.0.name', 'عضو باشگاه')
            ->assertJsonPath('props.customers.data.0.phone', '••••••••••')
            ->assertJsonPath('props.customers.data.0.lifetime_spend', null)
            ->assertJsonPath('props.customers.data.0.lifetime_orders', null)
            ->assertJsonMissing(['phone' => '09123456789'])
            ->assertJsonMissing(['name' => 'نام محرمانه مشتری']);

        $this->inertiaGet(route('people.assist.loyalty.customers.show', [$cafe->id, $customerId]))
            ->assertOk()
            ->assertJsonPath('props.customer.name', 'عضو باشگاه')
            ->assertJsonPath('props.customer.phone', '••••••••••')
            ->assertJsonPath('props.customer.lifetime_spend', null)
            ->assertJsonPath('props.customer.referral_code', null)
            ->assertJsonPath('props.ledgers.0.reason', 'تغییر امتیاز')
            ->assertJsonPath('props.ledgers.0.note', null)
            ->assertJsonMissing(['phone' => '09123456789'])
            ->assertJsonMissing(['note' => 'یادداشت خصوصی']);

        $this->put(route('people.assist.loyalty.customers', $cafe->id).'/'.$customerId, [
            'name' => 'ویرایش غیرمجاز',
        ])->assertStatus(405);
    }

    public function test_forbidden_permission_in_grant_row_is_still_denied(): void
    {
        $partner = $this->makePartner();
        $cafe = $this->makeCafe($this->makeOwner());
        $grant = $this->grant($partner, $cafe, 'standard', ['finance.view', 'transactions.view']);

        $permissions = app(AssistPermissions::class);
        $this->assertFalse($permissions->grantHas($grant, 'finance.view'));
        $this->assertFalse($permissions->grantHas($grant, 'transactions.view'));
        $this->assertNotContains('finance.view', $permissions->effectivePermissions($grant));
    }

    public function test_template_without_order_permission_cannot_update_order_status(): void
    {
        $partner = $this->makePartner();
        $cafe = $this->makeCafe($this->makeOwner());
        $this->grant($partner, $cafe, 'menu_helper');
        $order = $this->makeOrder($cafe);

        $this->startAssist($partner, $cafe);

        $this->inertiaGet(route('people.assist.workspace', $cafe->id))
            ->assertOk()
            ->assertJsonPath('props.orders', [])
            ->assertJsonPath('props.operational.todayOrders', null)
            ->assertJsonPath('props.settings', null);

        $this->loginAs($partner)
            ->put(route('people.assist.orders.status', [$cafe->id, $order->id]), ['status' => 'confirmed'])
            ->assertForbidden();

        $this->assertSame('pending', $order->fresh()->status);
        $this->assertDatabaseHas('assist_audit_logs', [
            'action' => 'assist.access.denied',
            'permission' => 'assist.orders.status.update',
            'pr_user_id' => $partner->id,
        ]);
    }

    public function test_custom_order_status_permission_implies_read_only_order_access(): void
    {
        $partner = $this->makePartner();
        $cafe = $this->makeCafe($this->makeOwner());
        $grant = $this->grant($partner, $cafe, 'custom', ['assist.orders.status.update']);

        $permissions = app(AssistPermissions::class);
        $this->assertTrue($permissions->grantHas($grant, 'assist.orders.view'));
        $this->assertTrue($permissions->grantHas($grant, 'assist.orders.status.update'));
        $this->assertFalse($permissions->grantHas($grant, 'assist.menu.view'));
    }

    public function test_order_status_transitions_are_operational_only(): void
    {
        $partner = $this->makePartner();
        $cafe = $this->makeCafe($this->makeOwner());
        $this->grant($partner, $cafe);
        $order = $this->makeOrder($cafe, 'pending');

        $this->startAssist($partner, $cafe);

        // Cancellation is not an Assist transition.
        $this->loginAs($partner)
            ->put(route('people.assist.orders.status', [$cafe->id, $order->id]), ['status' => 'cancelled'])
            ->assertSessionHasErrors('status');
        $this->assertSame('pending', $order->fresh()->status);

        // Skipping straight to completed is not allowed either.
        $this->loginAs($partner)
            ->put(route('people.assist.orders.status', [$cafe->id, $order->id]), ['status' => 'completed'])
            ->assertStatus(422);

        $this->loginAs($partner)
            ->put(route('people.assist.orders.status', [$cafe->id, $order->id]), ['status' => 'confirmed'])
            ->assertRedirect();
        $this->assertSame('confirmed', $order->fresh()->status);

        // The operational journey continues through preparation and ready.
        $this->loginAs($partner)
            ->put(route('people.assist.orders.status', [$cafe->id, $order->id]), ['status' => 'preparing'])
            ->assertRedirect();
        $this->assertSame('preparing', $order->fresh()->status);

        $this->loginAs($partner)
            ->put(route('people.assist.orders.status', [$cafe->id, $order->id]), ['status' => 'ready'])
            ->assertRedirect();
        $this->assertSame('ready', $order->fresh()->status);

        $this->loginAs($partner)
            ->put(route('people.assist.orders.status', [$cafe->id, $order->id]), ['status' => 'completed'])
            ->assertRedirect();
        $this->assertSame('completed', $order->fresh()->status);

        $this->assertDatabaseHas('assist_audit_logs', [
            'action' => 'assist.order.status.updated',
            'pr_user_id' => $partner->id,
            'entity_id' => $order->id,
        ]);
    }

    public function test_partner_can_create_table_with_code_and_default_zone(): void
    {
        $partner = $this->makePartner();
        $cafe = $this->makeCafe($this->makeOwner());
        $this->grant($partner, $cafe);

        $this->startAssist($partner, $cafe);

        $this->loginAs($partner)
            ->post(route('people.assist.tables.store', [$cafe->id]), [
                'code' => '7',
                'capacity' => 4,
                'occupancy_mode' => 'exclusive',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('restaurant_tables', [
            'restaurant_id' => $cafe->id,
            'code' => '7',
            'capacity' => 4,
        ]);
        $this->assertDatabaseHas('seating_zones', ['restaurant_id' => $cafe->id]);
        $this->assertDatabaseHas('assist_audit_logs', [
            'action' => 'assist.table.created',
            'pr_user_id' => $partner->id,
        ]);

        // Duplicate codes in the same café are rejected.
        $this->loginAs($partner)
            ->post(route('people.assist.tables.store', [$cafe->id]), ['code' => '7'])
            ->assertSessionHasErrors('code');
    }

    public function test_menu_edit_is_audited_with_pr_attribution(): void
    {
        $partner = $this->makePartner();
        $cafe = $this->makeCafe($this->makeOwner());
        $this->grant($partner, $cafe);
        $item = $this->makeMenuItem($cafe, 'لاته', 120000);

        $this->startAssist($partner, $cafe);

        $this->loginAs($partner)
            ->put(route('people.assist.menu.items.update', [$cafe->id, $item->id]), [
                'name' => 'لاته گرم',
                'price' => 130000,
                'active' => true,
            ])
            ->assertRedirect();

        $this->assertSame('لاته گرم', $item->fresh()->name);
        $this->assertDatabaseHas('assist_audit_logs', [
            'action' => 'assist.menu.item.updated',
            'pr_user_id' => $partner->id,
            'entity_id' => $item->id,
        ]);
    }

    public function test_no_financial_assist_routes_exist(): void
    {
        $assistRoutes = collect(Route::getRoutes())
            ->filter(fn ($route) => str_starts_with((string) $route->getName(), 'people.assist.'))
            ->map(fn ($route) => $route->uri().' '.$route->getName());

        foreach (['transaction', 'settlement', 'payment', 'finance', 'salary', 'wallet', 'gateway', 'cancel'] as $needle) {
            $this->assertFalse(
                $assistRoutes->contains(fn ($route) => str_contains(strtolower($route), $needle)),
                "Assist must not expose a {$needle} route"
            );
        }
    }

    public function test_partner_cannot_enter_owner_panel(): void
    {
        $partner = $this->makePartner();

        $this->loginAs($partner)
            ->get(route('dashboard'))
            ->assertRedirect(route('people.assist.index'));
    }

    public function test_started_assist_opens_owner_dashboard_scoped_to_cafe_without_switching_identity(): void
    {
        $partner = $this->makePartner();
        $owner = $this->makeOwner();
        $cafe = $this->makeCafe($owner);
        $otherCafe = $this->makeCafe($this->makeOwner());
        $this->startAssist($partner, $cafe);

        PostView::create(['post_id' => $cafe->id, 'date' => now()->subDays(2)]);
        PostView::create(['post_id' => $cafe->id, 'date' => now()->subDay()]);
        PostView::create(['post_id' => $otherCafe->id, 'date' => now()->subDay()]);

        $response = $this->inertiaGet(route('dashboard'));

        $response->assertOk()
            ->assertJsonPath('component', 'User/Dashboard')
            ->assertJsonPath('props.assistMode', true)
            ->assertJsonPath('props.assistContext.ownerName', $owner->name)
            ->assertJsonPath('props.assistContext.cafe.id', $cafe->id)
            ->assertJsonPath('props.auth.user.id', $partner->id)
            ->assertJsonMissingPath('props.assistContext.cafe.phone')
            ->assertJsonMissingPath('props.assistContext.cafe.notes');

        $this->assertSame(2, array_sum($response->json('props.data.series')));
        $this->assertDatabaseHas('assist_audit_logs', [
            'action' => 'assist.dashboard.viewed',
            'pr_user_id' => $partner->id,
            'restaurant_id' => $cafe->id,
        ]);
    }

    public function test_partner_cannot_escalate_own_grant(): void
    {
        $partner = $this->makePartner();
        $cafe = $this->makeCafe($this->makeOwner());
        $grant = $this->grant($partner, $cafe, 'menu_helper');

        // Grant management lives behind the admin middleware only.
        $this->loginAs($partner)
            ->put(route('people.admin.grants.update', $grant->id), [
                'permission_template' => 'standard',
                'relationship_status' => 'healthy',
            ])
            ->assertRedirect(route('home'));

        $this->assertSame('menu_helper', $grant->fresh()->permission_template);
    }

    public function test_audit_logs_are_immutable(): void
    {
        $partner = $this->makePartner();
        $cafe = $this->makeCafe($this->makeOwner());
        $this->grant($partner, $cafe);
        $this->startAssist($partner, $cafe);

        $log = AssistAuditLog::firstOrFail();

        $this->expectException(\LogicException::class);
        $log->update(['action' => 'tampered']);
    }
}
