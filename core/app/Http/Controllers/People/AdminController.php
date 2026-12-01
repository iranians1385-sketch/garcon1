<?php

namespace App\Http\Controllers\People;

use App\Http\Controllers\Controller;
use App\Models\AssistAuditLog;
use App\Models\AssistGrant;
use App\Models\Post;
use App\Models\PrJournalEntry;
use App\Models\User;
use App\Services\People\AssistPermissions;
use App\Services\People\CafeHealthService;
use App\Services\People\PeoplePresenter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

/**
 * Garcon leadership view of Garcon People: PR accounts, café assignments,
 * access grants, immediate revocation, audit trail and café health.
 * Completely separate from the PR workspace.
 */
class AdminController extends Controller
{
    public function __construct(
        private AssistPermissions $permissions,
        private CafeHealthService $health,
        private PeoplePresenter $presenter
    ) {
    }

    public function index(Request $request)
    {
        $partners = User::query()
            ->where('user_type', 'community_partner')
            ->orderBy('name')
            ->get()
            ->map(fn (User $user) => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'avatar_url' => $this->presenter->avatarUrl($user),
                'active_grants' => $user->activeAssistGrants()->count(),
                'journal_entries' => $user->journalEntries()->count(),
                'problems_solved' => $user->journalEntries()->where('solved', true)->count(),
            ]);

        $cafes = Post::query()
            ->orderBy('title')
            ->get(['id', 'title', 'user_id', 'address', 'main_image', 'cover_image', 'created_at'])
            ->map(fn (Post $post) => [
                'id' => $post->id,
                'title' => $post->title,
                'owner_name' => $post->user?->name,
                'address' => $post->address,
            ]);

        $grants = AssistGrant::query()
            ->with(['prUser:id,name', 'restaurant:id,title', 'grantedBy:id,name'])
            ->latest()
            ->get()
            ->map(fn (AssistGrant $grant) => [
                'id' => $grant->id,
                'pr_user_id' => $grant->pr_user_id,
                'pr_name' => $grant->prUser?->name,
                'restaurant_id' => $grant->restaurant_id,
                'restaurant_title' => $grant->restaurant?->title,
                'status' => $grant->status,
                'relationship_status' => $grant->relationship_status,
                'relationship_label' => config("assist.relationship_statuses.{$grant->relationship_status}"),
                'health' => $this->health->forGrant($grant),
                'permission_template' => $grant->permission_template,
                'permissions' => $this->permissions->effectivePermissions($grant),
                'granted_by' => $grant->grantedBy?->name,
                'granted_at' => $grant->granted_at?->toIso8601String(),
                'revoked_at' => $grant->revoked_at?->toIso8601String(),
                'last_interaction_at' => $grant->last_interaction_at?->toIso8601String(),
            ]);

        $auditLogs = AssistAuditLog::query()
            ->with(['prUser:id,name', 'restaurant:id,title'])
            ->latest('id')
            ->limit(60)
            ->get()
            ->map(fn (AssistAuditLog $log) => [
                'id' => $log->id,
                'action' => $log->action,
                'permission' => $log->permission,
                'pr_name' => $log->prUser?->name,
                'restaurant_title' => $log->restaurant?->title,
                'entity_type' => $log->entity_type,
                'entity_id' => $log->entity_id,
                'metadata' => $log->metadata,
                'created_at' => $log->created_at?->toIso8601String(),
            ]);

        $openHelp = PrJournalEntry::query()
            ->where('needs_help', true)
            ->with(['prUser:id,name', 'restaurant:id,title'])
            ->latest()
            ->limit(20)
            ->get()
            ->map(fn (PrJournalEntry $entry) => $this->presenter->journalEntry($entry));

        return Inertia::render('People/Admin/Index', [
            'partners' => $partners,
            'cafes' => $cafes,
            'grants' => $grants,
            'auditLogs' => $auditLogs,
            'openHelp' => $openHelp,
            'templates' => collect(config('assist.templates'))->map(fn ($t, $key) => [
                'key' => $key,
                'label' => $t['label'],
                'permissions' => $t['permissions'],
            ])->values(),
            'allowedPermissions' => config('assist.allowed'),
            'restrictedPermissions' => config('assist.restricted'),
            'forbiddenPermissions' => config('assist.forbidden'),
            'relationshipStatuses' => config('assist.relationship_statuses'),
        ]);
    }

    public function storePartner(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:user,email'],
            'password' => ['required', 'string', 'min:8', 'max:72'],
        ]);

        User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'user_type' => 'community_partner',
            'status' => 1,
            'email_verified_at' => now(),
        ]);

        return back()->with('success', 'همراه جامعه تازه به تیم اضافه شد.');
    }

    public function storeGrant(Request $request)
    {
        $data = $request->validate([
            'pr_user_id' => ['required', 'integer', 'exists:user,id'],
            'restaurant_id' => ['required', 'integer', 'exists:posts,id'],
            'permission_template' => ['required', Rule::in(array_keys(config('assist.templates')))],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string'],
            'relationship_status' => ['nullable', Rule::in(array_keys(config('assist.relationship_statuses')))],
        ]);

        $partner = User::findOrFail($data['pr_user_id']);
        abort_unless($partner->isCommunityPartner(), 422, 'دسترسی Assist فقط برای همراهان جامعه صادر می‌شود.');

        $permissions = $this->sanitizePermissions($data['permissions'] ?? []);

        DB::transaction(function () use ($request, $data, $permissions) {
            $grant = AssistGrant::updateOrCreate(
                ['pr_user_id' => $data['pr_user_id'], 'restaurant_id' => $data['restaurant_id']],
                [
                    'status' => AssistGrant::STATUS_ACTIVE,
                    'permission_template' => $data['permission_template'],
                    'permissions' => $permissions,
                    'relationship_status' => $data['relationship_status'] ?? 'new',
                    'granted_by' => $request->user()->id,
                    'granted_at' => now(),
                    'revoked_by' => null,
                    'revoked_at' => null,
                ]
            );

            $this->adminAudit($request, $grant, 'assist.grant.issued');
        });

        return back()->with('success', 'دسترسی Assist صادر شد.');
    }

    public function updateGrant(Request $request, AssistGrant $grant)
    {
        $data = $request->validate([
            'permission_template' => ['required', Rule::in(array_keys(config('assist.templates')))],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string'],
            'relationship_status' => ['required', Rule::in(array_keys(config('assist.relationship_statuses')))],
        ]);

        DB::transaction(function () use ($request, $grant, $data) {
            $before = $this->permissions->effectivePermissions($grant);

            $grant->forceFill([
                'permission_template' => $data['permission_template'],
                'permissions' => $this->sanitizePermissions($data['permissions'] ?? []),
                'relationship_status' => $data['relationship_status'],
            ])->save();

            $this->adminAudit($request, $grant, 'assist.grant.updated', [
                'before' => $before,
                'after' => $this->permissions->effectivePermissions($grant),
            ]);
        });

        return back()->with('success', 'دسترسی به‌روز شد.');
    }

    public function revokeGrant(Request $request, AssistGrant $grant)
    {
        DB::transaction(function () use ($request, $grant) {
            $grant->revoke($request->user());
            $this->adminAudit($request, $grant, 'assist.grant.revoked');
        });

        return back()->with('success', 'دسترسی فوراً لغو شد و نشست‌های فعال بسته شدند.');
    }

    /**
     * Only registry-grantable permissions may ever be stored; forbidden or
     * unknown entries are dropped here and again at authorization time.
     */
    private function sanitizePermissions(array $permissions): array
    {
        return array_values(array_filter(
            $permissions,
            fn ($permission) => is_string($permission) && $this->permissions->isGrantable($permission)
        ));
    }

    private function adminAudit(Request $request, AssistGrant $grant, string $action, array $metadata = []): void
    {
        AssistAuditLog::create([
            'session_id' => null,
            'grant_id' => $grant->id,
            'pr_user_id' => $grant->pr_user_id,
            'restaurant_id' => $grant->restaurant_id,
            'action' => $action,
            'permission' => 'assist.grants.manage',
            'entity_type' => AssistGrant::class,
            'entity_id' => $grant->id,
            'metadata' => [...$metadata, 'admin_id' => $request->user()->id],
            'ip_address' => $request->ip(),
        ]);
    }
}
