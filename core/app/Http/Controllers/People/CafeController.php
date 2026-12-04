<?php

namespace App\Http\Controllers\People;

use App\Http\Controllers\Controller;
use App\Models\AssistGrant;
use App\Models\CafeContact;
use App\Models\Post;
use App\Models\PrJournalEntry;
use App\Services\People\AssistAccessService;
use App\Services\People\AssistPermissions;
use App\Services\People\PeoplePresenter;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class CafeController extends Controller
{
    public function __construct(
        private PeoplePresenter $presenter,
        private AssistPermissions $permissions,
        private AssistAccessService $access
    ) {
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $filter = $request->query('filter', 'all');
        $search = trim((string) $request->query('q', ''));

        $grants = AssistGrant::query()
            ->active()
            ->where('pr_user_id', $user->id)
            ->with(['restaurant', 'prUser:id,name'])
            ->when($search !== '', fn ($q) => $q->whereHas('restaurant', fn ($r) => $r->where('title', 'like', "%{$search}%")))
            ->orderByDesc('last_interaction_at')
            ->get();

        $cards = $grants->map(function (AssistGrant $grant) use ($request, $user) {
            $card = $this->presenter->cafeCard($grant);
            $card['permissions'] = $this->permissions->effectivePermissions($grant);
            $card['session_active'] = $this->access->currentSession($request, $user, $grant->restaurant) !== null;

            return $card;
        });

        $cards = match ($filter) {
            'active' => $cards->filter(fn ($c) => in_array($c['health']['key'], ['healthy', 'growing'], true)),
            'attention' => $cards->filter(fn ($c) => $c['health']['key'] === 'needs_attention'),
            'recent' => $cards->filter(fn ($c) => $c['last_interaction_at'] && now()->diffInDays($c['last_interaction_at']) <= 14),
            'new' => $cards->filter(fn ($c) => $c['health']['key'] === 'new' || $c['relationship_status'] === 'new'),
            'inactive' => $cards->filter(fn ($c) => $c['health']['key'] === 'inactive' || $c['relationship_status'] === 'inactive'),
            default => $cards,
        };

        return Inertia::render('People/Cafes/Index', [
            'cafes' => $cards->values(),
            'filter' => $filter,
            'search' => $search,
        ]);
    }

    public function show(Request $request, Post $restaurant)
    {
        $user = $request->user();
        $grant = $this->permissions->activeGrantFor($user, $restaurant);
        $hasActiveGrant = $grant !== null;

        if (!$grant) {
            $existingGrant = AssistGrant::query()
                ->where('pr_user_id', $user->id)
                ->where('restaurant_id', $restaurant->id)
                ->first();

            abort_unless($existingGrant === null && $restaurant->user, 404);

            // Previewing a café must not create an assignment or an Assist session.
            $grant = new AssistGrant([
                'restaurant_id' => $restaurant->id,
                'pr_user_id' => $user->id,
                'status' => AssistGrant::STATUS_ACTIVE,
                'relationship_status' => 'new',
                'permission_template' => 'basic_support',
            ]);
            $grant->setRelation('restaurant', $restaurant);
            $grant->setRelation('prUser', $user);
        } else {
            $grant->load(['restaurant', 'prUser:id,name']);
        }

        $timeline = PrJournalEntry::query()
            ->where('restaurant_id', $restaurant->id)
            ->with(['prUser:id,name,image', 'restaurant:id,title'])
            ->latest()
            ->limit(30)
            ->get()
            ->map(fn (PrJournalEntry $entry) => $this->presenter->journalEntry($entry));

        $contacts = CafeContact::query()
            ->where('restaurant_id', $restaurant->id)
            ->orderByRaw("CASE role WHEN 'owner' THEN 0 WHEN 'manager' THEN 1 ELSE 2 END")
            ->get()
            ->map(fn (CafeContact $contact) => [
                'id' => $contact->id,
                'name' => $contact->name,
                'role' => $contact->role,
                'role_label' => $contact->roleLabel(),
                'phone' => $contact->phone,
                'preferences' => $contact->preferences,
                'notes' => $contact->notes,
            ]);

        $cafe = $this->presenter->cafeCard($grant);
        if (!$hasActiveGrant) {
            $cafe['partnership_started_at'] = null;
        }

        return Inertia::render('People/Cafes/Show', [
            'cafe' => $cafe,
            'hasActiveGrant' => $hasActiveGrant,
            'overview' => [
                'description' => $restaurant->description,
                'timing' => $restaurant->timing,
                'owner_name' => $restaurant->user?->name,
            ],
            'contacts' => $contacts,
            'timeline' => $timeline,
            'journalTypes' => config('assist.journal_types'),
            'journalMoods' => config('assist.journal_moods'),
            'relationshipStatuses' => config('assist.relationship_statuses'),
            'permissions' => $this->permissions->effectivePermissions($grant),
        ]);
    }

    public function storeContact(Request $request, Post $restaurant)
    {
        $grant = $this->permissions->activeGrantFor($request->user(), $restaurant);
        abort_unless($grant !== null, 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'role' => ['required', Rule::in(CafeContact::ROLES)],
            'phone' => ['nullable', 'string', 'max:32'],
            'preferences' => ['nullable', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        CafeContact::create([
            ...$data,
            'restaurant_id' => $restaurant->id,
            'created_by' => $request->user()->id,
        ]);

        return back()->with('success', 'عضو تازه‌ای به این مجموعه اضافه شد.');
    }

    public function updateContact(Request $request, Post $restaurant, CafeContact $contact)
    {
        $grant = $this->permissions->activeGrantFor($request->user(), $restaurant);
        abort_unless($grant !== null, 404);
        abort_unless((int) $contact->restaurant_id === (int) $restaurant->id, 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'role' => ['required', Rule::in(CafeContact::ROLES)],
            'phone' => ['nullable', 'string', 'max:32'],
            'preferences' => ['nullable', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $contact->update($data);

        return back()->with('success', 'اطلاعات مخاطب به‌روز شد.');
    }

    public function updateRelationship(Request $request, Post $restaurant)
    {
        $grant = $this->permissions->activeGrantFor($request->user(), $restaurant);
        abort_unless($grant !== null, 404);

        $data = $request->validate([
            'relationship_status' => ['required', Rule::in(array_keys(config('assist.relationship_statuses')))],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $grant->forceFill($data)->save();

        return back()->with('success', 'یادداشت رابطه به‌روز شد.');
    }
}
