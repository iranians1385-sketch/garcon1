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

    public function test_cafe_directory_and_profile_are_scoped_to_assignments(): void
    {
        $partner = $this->makePartner();
        $owner = $this->makeOwner();
        $assigned = $this->makeCafe($owner, 'کافه من');
        $other = $this->makeCafe($owner, 'کافه دیگر');
        $this->grant($partner, $assigned);

        $this->loginAs($partner);
        $this->inertiaGet(route('people.cafes.index'))
            ->assertOk()
            ->assertJsonPath('component', 'People/Cafes/Index')
            ->assertJsonCount(1, 'props.cafes')
            ->assertJsonPath('props.cafes.0.title', 'کافه من');

        $this->inertiaGet(route('people.cafes.show', $assigned->id))
            ->assertOk()
            ->assertJsonPath('component', 'People/Cafes/Show');

        $this->inertiaGet(route('people.cafes.show', $other->id))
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

    public function test_admin_can_create_partner_and_issue_grant_with_sanitized_permissions(): void
    {
        $admin = $this->makeAdmin();
        $cafe = $this->makeCafe($this->makeOwner());

        $this->loginAs($admin)
            ->post(route('people.admin.partners.store'), [
                'name' => 'New Partner',
                'email' => 'new-partner@example.test',
                'password' => 'secret-password',
            ])
            ->assertRedirect();

        $partner = \App\Models\User::where('email', 'new-partner@example.test')->firstOrFail();
        $this->assertTrue($partner->isCommunityPartner());

        $this->loginAs($admin)
            ->post(route('people.admin.grants.store'), [
                'pr_user_id' => $partner->id,
                'restaurant_id' => $cafe->id,
                'permission_template' => 'standard',
                'permissions' => ['finance.view', 'assist.orders.cancel'],
                'relationship_status' => 'new',
            ])
            ->assertRedirect();

        $grant = AssistGrant::firstOrFail();
        $this->assertNotContains('finance.view', $grant->permissions);
        $this->assertContains('assist.orders.cancel', $grant->permissions);

        $this->inertiaGet(route('people.admin.index'))
            ->assertOk()
            ->assertJsonPath('component', 'People/Admin/Index');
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
    }
}
