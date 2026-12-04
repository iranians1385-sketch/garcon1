<?php

namespace Tests\Feature\People;

use App\Models\AssistGrant;
use App\Models\CommunityPost;
use App\Models\PrJournalEntry;

class PeopleWorkspaceTest extends PeopleTestCase
{
    public function test_home_renders_personal_space(): void
    {
        $partner = $this->makePartner();
        $cafe = $this->makeCafe($this->makeOwner());
        $this->grant($partner, $cafe);

        $this->loginAs($partner);
        $this->inertiaGet(route('people.home'))
            ->assertOk()
            ->assertJsonPath('component', 'People/Home')
            ->assertJsonPath('props.stats.cafesSupported', 1);
    }

    public function test_cafe_directory_is_scoped_and_unassigned_profiles_are_read_only(): void
    {
        $partner = $this->makePartner();
        $owner = $this->makeOwner();
        $assigned = $this->makeCafe($owner, 'کافه من');
        $other = $this->makeCafe($owner, 'کافه دیگر');
        $otherPartner = $this->makePartner('همراه قبلی');
        $this->grant($partner, $assigned);
        \App\Models\CafeContact::create([
            'restaurant_id' => $other->id,
            'name' => 'مریم',
            'role' => 'manager',
            'phone' => '09120000000',
            'preferences' => 'صبح‌ها در دسترس است.',
            'created_by' => $owner->id,
        ]);
        PrJournalEntry::create([
            'pr_user_id' => $otherPartner->id,
            'restaurant_id' => $other->id,
            'type' => 'friendly_conversation',
            'happened' => 'خاطرهٔ همراه قبلی',
        ]);

        $this->loginAs($partner);
        $this->inertiaGet(route('people.cafes.index'))
            ->assertOk()
            ->assertJsonPath('component', 'People/Cafes/Index')
            ->assertJsonCount(1, 'props.cafes')
            ->assertJsonPath('props.cafes.0.title', 'کافه من');

        $this->inertiaGet(route('people.cafes.show', $assigned->id))
            ->assertOk()
            ->assertJsonPath('component', 'People/Cafes/Show')
            ->assertJsonPath('props.hasActiveGrant', true);

        $this->inertiaGet(route('people.cafes.show', $other->id))
            ->assertOk()
            ->assertJsonPath('props.hasActiveGrant', false)
            ->assertJsonPath('props.cafe.partnership_started_at', null)
            ->assertJsonPath('props.contacts.0.phone', '09120000000')
            ->assertJsonPath('props.timeline.0.happened', 'خاطرهٔ همراه قبلی');

        $this->assertDatabaseMissing('assist_grants', [
            'pr_user_id' => $partner->id,
            'restaurant_id' => $other->id,
        ]);

        $this->post(route('people.cafes.contacts.store', $other->id), [
            'name' => 'عضو جدید',
            'role' => 'staff',
        ])->assertNotFound();
    }

    public function test_revoked_grant_still_blocks_cafe_details(): void
    {
        $partner = $this->makePartner();
        $owner = $this->makeOwner();
        $cafe = $this->makeCafe($owner);
        $grant = $this->grant($partner, $cafe);
        $grant->revoke($owner);

        $this->loginAs($partner)
            ->inertiaGet(route('people.cafes.show', $cafe->id))
            ->assertNotFound();
    }

    public function test_journal_entry_can_be_recorded_quickly_and_updates_interaction(): void
    {
        $partner = $this->makePartner();
        $cafe = $this->makeCafe($this->makeOwner());
        $grant = $this->grant($partner, $cafe);

        $this->loginAs($partner)
            ->post(route('people.journal.store'), [
                'restaurant_id' => $cafe->id,
                'type' => 'problem_solving',
                'mood' => 'great',
                'happened' => 'مشکل منوی تصویری رو با هم حل کردیم.',
                'learned' => 'تیم کافه با QR راحت‌تره.',
                'solved' => true,
                'solved_text' => 'منوی تصویری دوباره فعال شد.',
                'needs_help' => false,
                'follow_up_at' => now()->addWeek()->toDateString(),
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('pr_journal_entries', [
            'pr_user_id' => $partner->id,
            'restaurant_id' => $cafe->id,
            'solved' => 1,
        ]);
        $this->assertNotNull($grant->fresh()->last_interaction_at);
    }

    public function test_journal_rejects_unassigned_cafe(): void
    {
        $partner = $this->makePartner();
        $cafe = $this->makeCafe($this->makeOwner());

        $this->loginAs($partner)
            ->post(route('people.journal.store'), [
                'restaurant_id' => $cafe->id,
                'type' => 'friendly_conversation',
                'happened' => 'سلام کردیم.',
            ])
            ->assertForbidden();

        $this->assertSame(0, PrJournalEntry::count());
    }

    public function test_journal_entry_can_be_updated_by_its_author(): void
    {
        $partner = $this->makePartner();
        $cafe = $this->makeCafe($this->makeOwner());
        $this->grant($partner, $cafe);

        $this->loginAs($partner)
            ->post(route('people.journal.store'), [
                'restaurant_id' => $cafe->id,
                'type' => 'friendly_conversation',
                'mood' => 'good',
                'happened' => 'دیدار اول',
            ])
            ->assertRedirect();

        $entry = PrJournalEntry::firstOrFail();
        $this->put(route('people.journal.update', $entry->id), [
            'restaurant_id' => $cafe->id,
            'type' => 'problem_solving',
            'mood' => 'great',
            'happened' => 'مشکل منو را با هم حل کردیم.',
            'learned' => 'راهکار جدید را ثبت کردیم.',
            'solved' => true,
            'solved_text' => 'منو دوباره فعال شد.',
            'needs_help' => false,
        ])->assertRedirect();

        $this->assertDatabaseHas('pr_journal_entries', [
            'id' => $entry->id,
            'pr_user_id' => $partner->id,
            'type' => 'problem_solving',
            'happened' => 'مشکل منو را با هم حل کردیم.',
            'solved' => 1,
        ]);
    }

    public function test_journal_entry_cannot_be_updated_by_another_partner(): void
    {
        $author = $this->makePartner('Author');
        $otherPartner = $this->makePartner('Other partner');
        $cafe = $this->makeCafe($this->makeOwner());
        $this->grant($author, $cafe);

        $this->loginAs($author)
            ->post(route('people.journal.store'), [
                'restaurant_id' => $cafe->id,
                'type' => 'friendly_conversation',
                'happened' => 'خاطرهٔ خصوصی',
            ])
            ->assertRedirect();

        $entry = PrJournalEntry::firstOrFail();
        $this->loginAs($otherPartner)
            ->put(route('people.journal.update', $entry->id), [
                'restaurant_id' => $cafe->id,
                'type' => 'friendly_conversation',
                'happened' => 'تغییر غیرمجاز',
            ])
            ->assertNotFound();

        $this->assertSame('خاطرهٔ خصوصی', $entry->fresh()->happened);
    }

    public function test_community_shoutout_and_reaction(): void
    {
        $partner = $this->makePartner('Sara');
        $teammate = $this->makePartner('Reza');

        $this->loginAs($partner)
            ->post(route('people.community.store'), [
                'type' => 'shoutout',
                'body' => 'مرسی از رضا که امروز مشکل منوی سه تا کافه رو حل کرد.',
                'shoutout_user_id' => $teammate->id,
            ])
            ->assertRedirect();

        $post = CommunityPost::firstOrFail();
        $this->assertSame($teammate->id, $post->shoutout_user_id);

        $this->loginAs($teammate)
            ->post(route('people.community.react', $post->id))
            ->assertRedirect();

        $this->assertDatabaseHas('community_post_reactions', [
            'post_id' => $post->id,
            'user_id' => $teammate->id,
            'reaction' => 'heart',
        ]);

        $this->loginAs($partner);
        $this->inertiaGet(route('people.community.index'))
            ->assertOk()
            ->assertJsonPath('component', 'People/Community/Index')
            ->assertJsonPath('props.posts.0.hearts', 1);
    }

    public function test_community_post_can_be_updated_by_its_author(): void
    {
        $partner = $this->makePartner('Post author');

        $this->loginAs($partner)
            ->post(route('people.community.store'), [
                'type' => 'win',
                'body' => 'برد اول',
            ])
            ->assertRedirect();

        $post = CommunityPost::firstOrFail();
        $this->put(route('people.community.update', $post->id), [
            'type' => 'story',
            'body' => 'روایت تازه‌ای از این موفقیت.',
        ])->assertRedirect();

        $this->assertDatabaseHas('community_posts', [
            'id' => $post->id,
            'author_id' => $partner->id,
            'type' => 'story',
            'body' => 'روایت تازه‌ای از این موفقیت.',
        ]);
    }

    public function test_community_post_cannot_be_updated_by_another_partner(): void
    {
        $author = $this->makePartner('Author');
        $otherPartner = $this->makePartner('Other partner');

        $this->loginAs($author)
            ->post(route('people.community.store'), [
                'type' => 'win',
                'body' => 'نوشتهٔ اصلی',
            ])
            ->assertRedirect();

        $post = CommunityPost::firstOrFail();
        $this->loginAs($otherPartner)
            ->put(route('people.community.update', $post->id), [
                'type' => 'win',
                'body' => 'تغییر غیرمجاز',
            ])
            ->assertNotFound();

        $this->assertSame('نوشتهٔ اصلی', $post->fresh()->body);
    }

    public function test_journey_rewards_meaningful_impact(): void
    {
        $partner = $this->makePartner();
        $cafe = $this->makeCafe($this->makeOwner());
        $this->grant($partner, $cafe);

        PrJournalEntry::create([
            'pr_user_id' => $partner->id,
            'restaurant_id' => $cafe->id,
            'type' => 'problem_solving',
            'happened' => 'مشکل سفارش‌گیری حل شد.',
            'solved' => true,
        ]);

        $this->loginAs($partner);
        $response = $this->inertiaGet(route('people.journey.index'));
        $response->assertOk()->assertJsonPath('component', 'People/Journey/Index');
        $response->assertJsonPath('props.stats.problemsSolved', 1);

        $badges = collect($response->json('props.badges'));
        $this->assertTrue($badges->firstWhere('key', 'coffee_friend')['earned']);
        $this->assertTrue($badges->firstWhere('key', 'problem_solver')['earned']);
        $this->assertFalse($badges->firstWhere('key', 'community_hero')['earned']);
    }

    public function test_admin_can_issue_custom_grant_and_forbidden_permissions_are_rejected(): void
    {
        $admin = $this->makeAdmin();
        $cafe = $this->makeCafe($this->makeOwner());

        $this->loginAs($admin)
            ->post(route('people.admin.partners.store'), [
                'name' => 'New Partner',
                'email' => 'new-partner@example.test',
                'phone_number' => '+98 912 111 2233',
                'password' => 'secret-password',
            ])
            ->assertRedirect();

        $partner = \App\Models\User::where('email', 'new-partner@example.test')->firstOrFail();
        $this->assertTrue($partner->isCommunityPartner());
        $this->assertSame('09121112233', $partner->phone_number);

        $this->loginAs($admin)
            ->post(route('people.admin.grants.store'), [
                'pr_user_id' => $partner->id,
                'restaurant_id' => $cafe->id,
                'permission_template' => 'standard',
                'permissions' => ['finance.view', 'assist.orders.cancel'],
                'relationship_status' => 'new',
            ])
            ->assertSessionHasErrors();

        $this->assertDatabaseMissing('assist_grants', [
            'pr_user_id' => $partner->id,
            'restaurant_id' => $cafe->id,
        ]);

        $this->loginAs($admin)
            ->post(route('people.admin.grants.store'), [
                'pr_user_id' => $partner->id,
                'restaurant_id' => $cafe->id,
                'permission_template' => 'custom',
                'permissions' => ['assist.orders.status.update'],
                'relationship_status' => 'new',
            ])
            ->assertRedirect();

        $grant = AssistGrant::firstOrFail();
        $this->assertSame(['assist.orders.status.update'], $grant->permissions);

        $this->inertiaGet(route('people.admin.index'))
            ->assertOk()
            ->assertJsonPath('component', 'People/Admin/Index');
    }

    public function test_admin_created_partner_can_log_in_with_phone_number(): void
    {
        $this->loginAs($this->makeAdmin())
            ->post(route('people.admin.partners.store'), [
                'name' => 'Login Partner',
                'email' => 'login-partner@example.test',
                'phone_number' => '۰۹۱۲۱۱۱۲۲۳۳',
                'password' => 'secret-password',
            ])
            ->assertRedirect();

        $this->post(route('logout'));

        $this->post(route('login'), [
            'phone' => '+98 912 111 2233',
            'password' => 'secret-password',
        ])->assertRedirect(route('people.home'));

        $this->assertAuthenticatedAs(
            \App\Models\User::where('email', 'login-partner@example.test')->firstOrFail()
        );
    }

    public function test_admin_cannot_create_partner_with_invalid_phone_number(): void
    {
        $this->loginAs($this->makeAdmin())
            ->post(route('people.admin.partners.store'), [
                'name' => 'Invalid Phone Partner',
                'email' => 'invalid-phone-partner@example.test',
                'phone_number' => '12345',
                'password' => 'secret-password',
            ])
            ->assertSessionHasErrors('phone_number');

        $this->assertDatabaseMissing('user', ['email' => 'invalid-phone-partner@example.test']);
    }

    public function test_admin_can_edit_partner_without_replacing_an_unchanged_password(): void
    {
        $admin = $this->makeAdmin();
        $partner = $this->makePartner();
        $originalPassword = $partner->password;

        $this->loginAs($admin)
            ->put(route('people.admin.partners.update', $partner->id), [
                'name' => 'Updated Partner',
                'email' => 'updated-partner@example.test',
                'phone_number' => '۰۹۱۲۱۲۳۴۵۶۷',
                'password' => '',
            ])
            ->assertRedirect();

        $partner->refresh();
        $this->assertSame('Updated Partner', $partner->name);
        $this->assertSame('updated-partner@example.test', $partner->email);
        $this->assertSame('09121234567', $partner->phone_number);
        $this->assertSame($originalPassword, $partner->password);
    }

    public function test_admin_cannot_edit_a_non_partner_as_a_community_partner(): void
    {
        $admin = $this->makeAdmin();
        $owner = $this->makeOwner();

        $this->loginAs($admin)
            ->put(route('people.admin.partners.update', $owner->id), [
                'name' => 'Changed Owner',
                'email' => $owner->email,
                'phone_number' => '09121112233',
            ])
            ->assertNotFound();

        $this->assertDatabaseHas('user', [
            'id' => $owner->id,
            'name' => 'Cafe Owner',
        ]);
    }

    public function test_admin_user_datatable_handles_missing_and_invalid_order_parameters(): void
    {
        $admin = $this->makeAdmin();
        $this->makeOwner();
        $this->loginAs($admin);

        $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertJsonPath('recordsTotal', 2)
            ->assertJsonPath('recordsFiltered', 2);

        $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get(route('admin.users.index').'?'.http_build_query([
                'draw' => 2,
                'start' => 0,
                'length' => 10,
                'search' => ['value' => 'Cafe Owner'],
                'order' => [['column' => 999, 'dir' => 'desc;drop table user']],
            ]))
            ->assertOk()
            ->assertJsonPath('draw', 2)
            ->assertJsonPath('recordsTotal', 2)
            ->assertJsonPath('recordsFiltered', 1);
    }

    public function test_admin_can_create_a_user_with_phone_promote_them_to_pr_and_log_them_in(): void
    {
        $admin = $this->makeAdmin();
        \Illuminate\Support\Facades\Mail::fake();
        $this->mock(\App\Services\SmsCreditService::class, function ($mock) {
            $mock->shouldReceive('grantSignupCredits')->once()->andReturn(0);
        });
        \Illuminate\Support\Facades\DB::table('countries')->insert([
            'id' => 1,
            'code' => 'IR',
            'name' => 'Iran',
        ]);

        $this->loginAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'Existing Employee',
                'username' => 'existing-employee',
                'email' => 'existing-employee@example.test',
                'phone_number' => '+98 912 111 2233',
                'password' => 'password',
                'country' => 1,
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $employee = \App\Models\User::where('email', 'existing-employee@example.test')->firstOrFail();
        $this->assertSame('09121112233', $employee->phone_number);

        $this->put(route('admin.users.update', $employee->id), [
                'user_type' => 'community_partner',
                'name' => $employee->name,
                'username' => $employee->username,
                'email' => $employee->email,
                'phone_number' => $employee->phone_number,
                'country' => 1,
                'status' => 1,
                'email_status' => 1,
            ])
            ->assertRedirect();

        $employee->refresh();
        $this->assertTrue($employee->isCommunityPartner());
        $this->assertSame('owner', $employee->permission);

        $this->post(route('logout'));
        $this->post(route('login'), [
            'phone' => $employee->phone_number,
            'password' => 'password',
        ])->assertRedirect(route('people.home'));

        $this->assertAuthenticatedAs($employee);
    }

    public function test_admin_cannot_promote_user_to_community_partner_without_phone_number(): void
    {
        $admin = $this->makeAdmin();
        $employee = $this->makeOwner();
        \Illuminate\Support\Facades\DB::table('countries')->insert([
            'id' => 1,
            'code' => 'IR',
            'name' => 'Iran',
        ]);

        $this->loginAs($admin)
            ->put(route('admin.users.update', $employee->id), [
                'user_type' => 'community_partner',
                'name' => $employee->name,
                'username' => $employee->username,
                'email' => $employee->email,
                'phone_number' => '',
                'country' => 1,
                'status' => 1,
                'email_status' => 1,
            ])
            ->assertRedirect();

        $this->assertFalse($employee->fresh()->isCommunityPartner());
    }

    public function test_admin_area_is_closed_to_partners(): void
    {
        $partner = $this->makePartner();

        $this->loginAs($partner)
            ->get(route('people.admin.index'))
            ->assertRedirect(route('home'));
    }

    public function test_cafe_contact_can_be_added_by_assigned_partner(): void
    {
        $partner = $this->makePartner();
        $cafe = $this->makeCafe($this->makeOwner());
        $this->grant($partner, $cafe);

        $this->loginAs($partner)
            ->post(route('people.cafes.contacts.store', $cafe->id), [
                'name' => 'مریم',
                'role' => 'manager',
                'preferences' => 'قهوه ترک دوست داره و صبح‌ها زودتر در دسترسه.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('cafe_contacts', [
            'restaurant_id' => $cafe->id,
            'name' => 'مریم',
            'role' => 'manager',
        ]);

        $contact = \App\Models\CafeContact::where('restaurant_id', $cafe->id)->firstOrFail();
        $this->put(route('people.cafes.contacts.update', [
            'restaurant' => $cafe->id,
            'contact' => $contact->id,
        ]), [
            'name' => 'مریم رضایی',
            'role' => 'owner',
            'phone' => '09120000000',
            'preferences' => 'قهوه ترک',
            'notes' => 'صبح‌ها در دسترس است.',
        ])->assertRedirect();

        $this->assertDatabaseHas('cafe_contacts', [
            'id' => $contact->id,
            'restaurant_id' => $cafe->id,
            'name' => 'مریم رضایی',
            'role' => 'owner',
            'created_by' => $partner->id,
        ]);
    }

    public function test_partner_cannot_edit_a_contact_from_another_cafe(): void
    {
        $partner = $this->makePartner();
        $assignedCafe = $this->makeCafe($this->makeOwner(), 'کافه در دسترس');
        $otherCafe = $this->makeCafe($this->makeOwner(), 'کافه دیگر');
        $this->grant($partner, $assignedCafe);

        $contact = \App\Models\CafeContact::create([
            'restaurant_id' => $otherCafe->id,
            'name' => 'مخاطب خارج از محدوده',
            'role' => 'staff',
            'created_by' => $partner->id,
        ]);

        $this->loginAs($partner)
            ->put(route('people.cafes.contacts.update', [
                'restaurant' => $assignedCafe->id,
                'contact' => $contact->id,
            ]), [
                'name' => 'ویرایش غیرمجاز',
                'role' => 'manager',
            ])
            ->assertNotFound();

        $this->assertDatabaseHas('cafe_contacts', [
            'id' => $contact->id,
            'restaurant_id' => $otherCafe->id,
            'name' => 'مخاطب خارج از محدوده',
        ]);
    }
}
