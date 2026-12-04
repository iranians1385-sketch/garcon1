<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\BusinessRole;
use App\Models\Country;
use App\Models\Post;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Validator;

class AccountantController extends Controller
{
    private const ASSIST_ROLE_PERMISSION_ALLOWLIST = [
        'menu.view',
        'inventory.view',
        'inventory.ingredients.manage',
        'inventory.stock.manage',
        'inventory.report.view',
    ];

    public function __construct()
    {
        $this->activeTheme = active_theme();
    }

    private function businessOwnerId(): int
    {
        $user = auth()->user();

        if ($user->permission === 'owner') {
            return (int) $user->id;
        }

        return (int) Post::whereJsonContains('user_ids', $user->id)->value('user_id');
    }

    private function ownerRestaurantIds(): array
    {
        return Post::where('user_id', $this->businessOwnerId())->pluck('id')->toArray();
    }

    private function accountantBelongsToOwner(User $user): bool
    {
        if ($user->permission === 'owner') {
            return false;
        }

        return Post::where('user_id', $this->businessOwnerId())
            ->whereJsonContains('user_ids', $user->id)
            ->exists();
    }

    private function validateOwnerRestaurants(array $restaurantIds): bool
    {
        if (empty($restaurantIds)) {
            return false;
        }

        return count(array_diff($restaurantIds, $this->ownerRestaurantIds())) === 0;
    }

    private function detachUserFromOwnerRestaurants(User $user): void
    {
        Post::where('user_id', $this->businessOwnerId())
            ->whereJsonContains('user_ids', $user->id)
            ->get()
            ->each(function (Post $restaurant) use ($user) {
                $currentIds = json_decode($restaurant->user_ids, true) ?? [];
                $currentIds = array_values(array_filter(
                    $currentIds,
                    fn ($id) => (int) $id !== (int) $user->id
                ));
                $restaurant->update(['user_ids' => $currentIds]);
            });
    }

    private function availableRoles()
    {
        return BusinessRole::query()
            ->with('permissions')
            ->forBusinessOwner($this->businessOwnerId())
            ->where('name', '!=', 'owner')
            ->orderByDesc('is_system')
            ->orderBy('name')
            ->get();
    }

    private function permissionLabelsMap(): array
    {
        return collect(config('business_permissions.permissions', []))
            ->mapWithKeys(fn ($permission, $name) => [$name => $permission['label'] ?? $name])
            ->toArray();
    }

    private function rolePayload(BusinessRole $role): array
    {
        return [
            'id' => $role->id,
            'name' => $role->name,
            'display_name' => $role->displayName(),
            'is_system' => (bool) $role->is_system,
            'permissions' => $role->permissions->pluck('name')->values()->toArray(),
        ];
    }

    private function findAssignableRole(int $roleId): ?BusinessRole
    {
        return BusinessRole::query()
            ->forBusinessOwner($this->businessOwnerId())
            ->where('name', '!=', 'owner')
            ->whereKey($roleId)
            ->first();
    }

    private function legacyPermissionForRole(BusinessRole $role): string
    {
        return in_array($role->name, ['accountant', 'receiver', 'waiter'], true) ? $role->name : 'accountant';
    }

    public function index()
    {
        $ownerId = $this->businessOwnerId();
        abort_if(!$ownerId, 403);

        $accountIds = Post::where('user_id', $ownerId)
            ->pluck('user_ids')
            ->flatMap(fn ($userIds) => json_decode($userIds, true) ?? [])
            ->unique()
            ->filter()
            ->values();

        $accounts = User::whereIn('id', $accountIds)
            ->with('roles')
            ->where('permission', '!=', 'owner')
            ->get();

        foreach ($accounts as $account) {
            $account->restaurants = Post::where('user_id', $ownerId)
                ->whereJsonContains('user_ids', $account->id)
                ->pluck('title')
                ->toArray();
        }

        $roles = $this->availableRoles();

        return Inertia::render('User/Accountants', [
            'accounts' => $accounts->map(fn (User $account) => [
                'id' => $account->id,
                'name' => $account->name,
                'phone_number' => $account->phone_number,
                'username' => $account->username,
                'permission' => $account->permission,
                'role_id' => $account->roles->first()?->id,
                'role_name' => $account->primaryRoleLabel(),
                'is_system_role' => (bool) $account->roles->first()?->is_system,
                'restaurants' => $account->restaurants,
            ]),
            'roles' => $roles->map(fn (BusinessRole $role) => [
                'id' => $role->id,
                'display_name' => $role->displayName(),
            ]),
            'rolesCount' => $roles->count(),
        ]);
    }

    public function assistIndex(Request $request, Post $restaurant)
    {
        $this->assertAssistStaffScope($request, $restaurant);

        $safeRoles = $this->assistAssignableRoles($restaurant);
        $safeRoleIds = $safeRoles->pluck('id')->map(fn ($id) => (int) $id)->all();
        $staffIds = collect(json_decode($restaurant->user_ids ?? '[]', true) ?: [])
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique()
            ->values();

        $accounts = User::query()
            ->whereIn('id', $staffIds)
            ->where('permission', '!=', 'owner')
            ->where('user_type', 'user')
            ->with('roles')
            ->orderBy('name')
            ->get()
            ->reject(fn (User $account) => $account->isCommunityPartner())
            ->filter(fn (User $account) => $this->isAssignedOnlyToRestaurant($account, $restaurant))
            ->map(function (User $account) use ($safeRoleIds, $restaurant) {
                $role = $account->roles->first();

                return [
                    'id' => $account->id,
                    'name' => $account->name,
                    'permission' => $account->permission,
                    'role_id' => $role && in_array((int) $role->id, $safeRoleIds, true)
                        ? (int) $role->id
                        : null,
                    'role_name' => $account->primaryRoleLabel(),
                    'is_system_role' => (bool) $role?->is_system,
                    'restaurants' => [$restaurant->title],
                ];
            })
            ->values();

        return Inertia::render('User/Accountants', [
            'assistMode' => true,
            'assistRoleManagement' => true,
            'assistContext' => [
                'cafe' => ['id' => $restaurant->id, 'title' => $restaurant->title],
                'ownerName' => $request->attributes->get('assist_owner')?->name ?? '',
                'prName' => $request->user()->name ?? '',
                'restaurantId' => $restaurant->id,
                'sessionExpiresAt' => $request->attributes->get('assist_session')?->expires_at?->toIso8601String(),
                'permissions' => app(\App\Services\People\AssistPermissions::class)
                    ->effectivePermissions($request->attributes->get('assist_grant')),
            ],
            'assistRoleNotice' => $safeRoles->isEmpty()
                ? 'برای انتساب دسترسی، مالک باید ابتدا یک نقش عملیاتیِ محدود و بدون مجوز حساس تعریف کند.'
                : null,
            'restaurantId' => $restaurant->id,
            'accounts' => $accounts,
            'roles' => $safeRoles->map(fn (BusinessRole $role) => [
                'id' => $role->id,
                'display_name' => $role->displayName(),
            ])->values(),
            'rolesCount' => $safeRoles->count(),
        ]);
    }

    public function assistUpdateRole(Request $request, Post $restaurant, User $user)
    {
        $this->assertAssistStaffScope($request, $restaurant);
        abort_unless(
            (int) $user->id !== (int) $request->user()->id
                && $user->permission !== 'owner'
                && !$user->isCommunityPartner()
                && $this->isAssignedOnlyToRestaurant($user, $restaurant),
            404
        );

        $data = $request->validate([
            'role_id' => ['required', 'integer'],
        ]);

        $role = $this->assistAssignableRoles($restaurant)
            ->firstWhere('id', (int) $data['role_id']);
        abort_unless($role instanceof BusinessRole, 403, 'این نقش دسترسی عملیاتی امن ندارد.');

        $user->syncRoles([$role]);
        $user->permission = 'custom';
        $user->save();

        $grant = $request->attributes->get('assist_grant');
        $session = $request->attributes->get('assist_session');
        app(\App\Services\People\AssistAccessService::class)->audit(
            $request,
            $session,
            $grant,
            'assist.staff.role.updated',
            'assist.access.roles.manage.limited',
            ['role_id' => (int) $role->id],
            'user',
            (int) $user->id
        );

        return redirect()
            ->route('people.assist.access.index', ['restaurant' => $restaurant->id])
            ->with('success', 'دسترسی عملیاتی کارمند بروزرسانی شد.');
    }

    private function assertAssistStaffScope(Request $request, Post $restaurant): void
    {
        $assistRestaurant = $request->attributes->get('assist_restaurant');
        $grant = $request->attributes->get('assist_grant');

        abort_unless(
            $request->user()
                && $request->user()->isCommunityPartner()
                && $assistRestaurant instanceof Post
                && (int) $assistRestaurant->id === (int) $restaurant->id
                && $grant instanceof \App\Models\AssistGrant
                && app(\App\Services\People\AssistPermissions::class)
                    ->grantHas($grant, 'assist.access.roles.manage.limited'),
            403
        );
    }

    private function assistAssignableRoles(Post $restaurant)
    {
        if (!$restaurant->user_id) {
            return collect();
        }

        return BusinessRole::query()
            ->with('permissions')
            ->forBusinessOwner((int) $restaurant->user_id)
            ->where('name', '!=', 'owner')
            ->get()
            ->filter(function (BusinessRole $role) {
                $permissions = $role->permissions->pluck('name')->all();

                return $permissions
                    && empty(array_diff($permissions, self::ASSIST_ROLE_PERMISSION_ALLOWLIST));
            })
            ->values();
    }

    private function isAssignedOnlyToRestaurant(User $user, Post $restaurant): bool
    {
        $assignedIds = Post::query()
            ->whereJsonContains('user_ids', $user->id)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        return count($assignedIds) === 1 && $assignedIds[0] === (int) $restaurant->id;
    }

    public function create()
    {
        $ownerId = $this->businessOwnerId();
        abort_if(!$ownerId, 403);

        $restaurants = Post::where('user_id', $ownerId)->get();
        $countries = Country::all();

        return Inertia::render('User/AccountantsCreate', [
            'restaurants' => $restaurants->map(fn (Post $restaurant) => [
                'id' => $restaurant->id,
                'title' => $restaurant->title,
            ]),
            'countries' => $countries->map(fn (Country $country) => [
                'id' => $country->id,
                'name' => $country->name,
            ]),
            'roles' => $this->availableRoles()->map(fn (BusinessRole $role) => $this->rolePayload($role)),
            'permissionLabels' => $this->permissionLabelsMap(),
        ]);
    }

    public function store(Request $request)
    {
        $phone = normalize_iranian_mobile($request->phone_number);
        if (!$phone) {
            return redirect()->back()
                ->withErrors(['phone_number' => 'شماره موبایل معتبر نیست.'])
                ->withInput();
        }

        $request->merge(['phone_number' => $phone]);

        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:50'],
            'username' => ['required', 'string', 'max:50', 'unique:user'],
            'phone_number' => ['required', 'string', 'max:20', 'unique:user,phone_number'],
            'password' => ['required', 'string', 'min:6'],
            'country' => 'required|exists:countries,id',
            'role_id' => ['required', 'integer'],
            'restaurants' => ['required', 'array', 'min:1'],
            'restaurants.*' => ['exists:posts,id'],
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        if (!$this->validateOwnerRestaurants($request->restaurants)) {
            return redirect()->back()
                ->with('error', 'مجموعه‌های انتخاب‌شده معتبر نیستند.')
                ->withInput();
        }

        $role = $this->findAssignableRole((int) $request->role_id);
        if (!$role) {
            return redirect()->back()
                ->withErrors(['role_id' => 'نقش انتخاب‌شده معتبر نیست.'])
                ->withInput();
        }

        $avatar = !empty($request->file('avatar'))
            ? image_upload($request->file('avatar'), 'storage/profile/', '150x150')
            : 'default_user.png';

        $country = Country::find($request->country);

        $user = User::create([
            'user_type' => 'user',
            'name' => $request->name,
            'username' => $request->username,
            'phone_number' => $phone,
            'email' => null,
            'password' => Hash::make($request->password),
            'image' => $avatar,
            'group_id' => config('settings.default_user_plan'),
            'country_code' => $country->code,
            'country' => $country->name,
            'permission' => $this->legacyPermissionForRole($role),
            'email_verified_at' => now(),
        ]);

        if (!$user) {
            return redirect()->back()->with('error', 'خطا در ایجاد کاربر.');
        }

        $user->syncRoles([$role]);

        foreach ($request->restaurants as $restaurantId) {
            $restaurant = Post::where('id', $restaurantId)
                ->where('user_id', $this->businessOwnerId())
                ->first();

            if (!$restaurant) {
                continue;
            }

            $currentIds = json_decode($restaurant->user_ids, true) ?? [];
            $restaurant->user_ids = json_encode(array_values(array_unique(array_merge($currentIds, [$user->id]))));
            $restaurant->save();
        }

        return redirect()->route('accountants.index')->with('success', 'حساب با موفقیت ایجاد شد.');
    }

    public function edit(User $user)
    {
        if (!$this->accountantBelongsToOwner($user)) {
            return redirect()->route('accountants.index')->with('error', 'شما مجاز به ویرایش این کاربر نیستید.');
        }

        $ownerId = $this->businessOwnerId();
        $restaurants = Post::where('user_id', $ownerId)->get();
        $userRestaurants = Post::where('user_id', $ownerId)
            ->whereJsonContains('user_ids', $user->id)
            ->pluck('id')
            ->toArray();
        $countries = Country::all();
        $countryId = $countries->firstWhere('name', $user->country)?->id;

        return Inertia::render('User/AccountantsEdit', [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'username' => $user->username,
                'phone_number' => $user->phone_number,
                'permission' => $user->permission,
                'role_id' => $user->roles()->first()?->id,
                'country_id' => $countryId,
                'image' => $user->image,
            ],
            'restaurants' => $restaurants->map(fn (Post $restaurant) => [
                'id' => $restaurant->id,
                'title' => $restaurant->title,
            ]),
            'userRestaurantIds' => $userRestaurants,
            'countries' => $countries->map(fn (Country $country) => [
                'id' => $country->id,
                'name' => $country->name,
            ]),
            'roles' => $this->availableRoles()->map(fn (BusinessRole $role) => $this->rolePayload($role)),
            'permissionLabels' => $this->permissionLabelsMap(),
        ]);
    }

    public function update(Request $request, User $user)
    {
        if (!$this->accountantBelongsToOwner($user)) {
            return redirect()->route('accountants.index')->with('error', 'شما مجاز به ویرایش این کاربر نیستید.');
        }

        $phone = normalize_iranian_mobile($request->phone_number);
        if (!$phone) {
            return redirect()->back()
                ->withErrors(['phone_number' => 'شماره موبایل معتبر نیست.'])
                ->withInput();
        }

        $request->merge(['phone_number' => $phone]);

        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:50'],
            'username' => ['required', 'string', 'max:50', 'unique:user,username,' . $user->id],
            'phone_number' => ['required', 'string', 'max:20', 'unique:user,phone_number,' . $user->id],
            'password' => ['nullable', 'string', 'min:6'],
            'country' => 'required|exists:countries,id',
            'role_id' => ['required', 'integer'],
            'restaurants' => ['nullable', 'array'],
            'restaurants.*' => ['exists:posts,id'],
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        $restaurantIds = $request->restaurants ?? [];
        if (!$this->validateOwnerRestaurants($restaurantIds)) {
            return redirect()->back()
                ->with('error', 'مجموعه‌های انتخاب‌شده معتبر نیستند.')
                ->withInput();
        }

        $role = $this->findAssignableRole((int) $request->role_id);
        if (!$role) {
            return redirect()->back()
                ->withErrors(['role_id' => 'نقش انتخاب‌شده معتبر نیست.'])
                ->withInput();
        }

        $this->detachUserFromOwnerRestaurants($user);

        foreach ($restaurantIds as $restaurantId) {
            $restaurant = Post::where('id', $restaurantId)
                ->where('user_id', $this->businessOwnerId())
                ->first();

            if (!$restaurant) {
                continue;
            }

            $currentIds = json_decode($restaurant->user_ids, true) ?? [];
            if (!in_array($user->id, $currentIds)) {
                $currentIds[] = $user->id;
                $restaurant->update(['user_ids' => $currentIds]);
            }
        }

        $avatar = !empty($request->file('avatar'))
            ? image_upload($request->file('avatar'), 'storage/profile/', '150x150')
            : $user->image;

        $country = Country::find($request->country);

        $user->update([
            'name' => $request->name,
            'username' => $request->username,
            'phone_number' => $phone,
            'image' => $avatar,
            'password' => $request->password ? Hash::make($request->password) : $user->password,
            'country' => $country->name,
            'country_code' => $country->code,
            'permission' => $this->legacyPermissionForRole($role),
        ]);

        $user->syncRoles([$role]);

        return redirect()->route('accountants.index')->with('success', 'حساب با موفقیت ویرایش شد.');
    }

    public function destroy(User $user)
    {
        if (!$this->accountantBelongsToOwner($user)) {
            return redirect()->route('accountants.index')->with('error', 'شما مجاز به حذف این کاربر نیستید.');
        }

        $this->detachUserFromOwnerRestaurants($user);

        if (!Post::whereJsonContains('user_ids', $user->id)->exists()) {
            $user->delete();
        }

        return redirect()->route('accountants.index')->with('success', 'حساب با موفقیت حذف شد.');
    }
}
