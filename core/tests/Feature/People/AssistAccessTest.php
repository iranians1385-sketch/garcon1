<?php

namespace Tests\Feature\People;

use App\Models\AssistAuditLog;
use App\Models\AssistGrant;
use App\Models\AssistSession;
use App\Services\People\AssistPermissions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;

class AssistAccessTest extends PeopleTestCase
{
    public function test_partner_without_grant_cannot_start_assist(): void
    {
        $partner = $this->makePartner();
        $cafe = $this->makeCafe($this->makeOwner());

        $this->loginAs($partner)
            ->post(route('people.assist.start', $cafe->id))
            ->assertForbidden();
    }

    public function test_non_partner_cannot_use_people_or_assist(): void
    {
        $owner = $this->makeOwner();
        $cafe = $this->makeCafe($owner);

        $this->loginAs($owner)
            ->post(route('people.assist.start', $cafe->id))
            ->assertForbidden();
    }

    public function test_partner_with_grant_can_open_workspace_and_identity_stays_theirs(): void
    {
        $partner = $this->makePartner();
        $cafe = $this->makeCafe($this->makeOwner());
        $this->grant($partner, $cafe);
        $this->makeMenuItem($cafe);

        $this->startAssist($partner, $cafe);

        $response = $this->inertiaGet(route('people.assist.workspace', $cafe->id));
        $response->assertOk()->assertJsonPath('component', 'People/Assist/Workspace');
        $response->assertJsonPath('props.prName', $partner->name);
        $response->assertJsonPath('props.auth.user.id', $partner->id);

        $this->assertDatabaseHas('assist_audit_logs', [
            'action' => 'assist.session.started',
            'pr_user_id' => $partner->id,
            'restaurant_id' => $cafe->id,
        ]);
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

        foreach (['finance.view', 'transactions.view', 'payments.gateway.manage', 'settlements.approve', 'staff.roles.manage', 'ownership.transfer', 'security.password.change', 'business.delete', 'assist.grants.manage', 'assist.permissions.escalate'] as $forbidden) {
            $this->assertTrue($permissions->isForbidden($forbidden), $forbidden);
            $this->assertFalse($permissions->isGrantable($forbidden), $forbidden);
        }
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

    public function test_assist_cannot_confirm_payment_state_orders(): void
    {
        $partner = $this->makePartner();
        $cafe = $this->makeCafe($this->makeOwner());
        $this->grant($partner, $cafe);

        $this->startAssist($partner, $cafe);

        // Leaving awaiting_payment is how the café counter records the
        // received payment; unpaid means online payment never completed.
        // Assist must not confirm either state.
        foreach (['awaiting_payment', 'unpaid'] as $status) {
            $order = $this->makeOrder($cafe, $status);

            $this->loginAs($partner)
                ->put(route('people.assist.orders.status', [$cafe->id, $order->id]), ['status' => 'confirmed'])
                ->assertStatus(422);

            $this->assertSame($status, $order->fresh()->status);
            $this->assertDatabaseMissing('assist_audit_logs', [
                'action' => 'assist.order.status.updated',
                'entity_id' => $order->id,
            ]);
        }
    }

    public function test_workspace_payload_is_gated_by_grant_permissions(): void
    {
        $partner = $this->makePartner();
        $cafe = $this->makeCafe($this->makeOwner());
        // menu_helper: menu + tables view/manage, but no orders.view,
        // no settings.operational and no reports.operational.view.
        $this->grant($partner, $cafe, 'menu_helper');
        $this->makeMenuItem($cafe);
        $this->makeOrder($cafe);
        $this->makeTable($cafe);

        $this->startAssist($partner, $cafe);

        $response = $this->inertiaGet(route('people.assist.workspace', $cafe->id));
        $response->assertOk();

        // Sections the grant may see are present…
        $this->assertNotEmpty($response->json('props.categories'));
        $this->assertNotEmpty($response->json('props.tables'));

        // …and sections it may not see are never sent, not just hidden.
        $this->assertSame([], $response->json('props.orders'));
        $this->assertNull($response->json('props.settings.description'));
        $this->assertNull($response->json('props.settings.address'));
        $this->assertSame(0, $response->json('props.operational.todayOrders'));
        $this->assertSame(0, $response->json('props.operational.activeOrders'));
    }

    public function test_menu_image_upload_requires_image_permission(): void
    {
        $cafe = $this->makeCafe($this->makeOwner());
        $item = $this->makeMenuItem($cafe);

        // Item management without the separate image permission.
        $partner = $this->makePartner();
        $this->grant($partner, $cafe, 'operations_helper', ['assist.menu.item.manage']);
        $this->startAssist($partner, $cafe);

        $this->loginAs($partner)
            ->post(route('people.assist.menu.items.store', $cafe->id), [
                'category_id' => $item->category_id,
                'name' => 'آیتم تصویری',
                'price' => 90000,
                'image' => UploadedFile::fake()->image('pixel.png', 12, 12),
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('menu', ['name' => 'آیتم تصویری']);
        $this->assertDatabaseHas('assist_audit_logs', [
            'action' => 'assist.access.denied',
            'permission' => 'assist.menu.image.manage',
            'pr_user_id' => $partner->id,
        ]);

        // The standard template carries the image permission and works.
        $partnerWithImage = $this->makePartner();
        $this->grant($partnerWithImage, $cafe);
        $this->startAssist($partnerWithImage, $cafe);

        $this->loginAs($partnerWithImage)
            ->post(route('people.assist.menu.items.store', $cafe->id), [
                'category_id' => $item->category_id,
                'name' => 'آیتم تصویری',
                'price' => 90000,
                'image' => UploadedFile::fake()->image('pixel.png', 12, 12),
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('menu', ['name' => 'آیتم تصویری']);
        $log = AssistAuditLog::where('action', 'assist.menu.item.created')
            ->where('pr_user_id', $partnerWithImage->id)
            ->latest('id')
            ->first();
        $this->assertNotNull($log);
        $this->assertTrue((bool) ($log->metadata['image_changed'] ?? false));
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
            ->assertRedirect(route('people.home'));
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
