<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\BusinessRole;
use App\Models\Post;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class RoleController extends Controller
{
    private function businessOwnerId(): int
    {
        $user = auth()->user();

        if ($user->permission === 'owner') {
            return (int) $user->id;
        }

        return (int) Post::whereJsonContains('user_ids', $user->id)->value('user_id');
    }

    private function permissionOptions(): array
    {
        return collect(config('business_permissions.permissions', []))
            ->map(fn ($permission, $name) => [
                'name' => $name,
                'label' => $permission['label'] ?? $name,
                'group' => $permission['group'] ?? 'عمومی',
            ])
            ->values()
            ->toArray();
    }

    private function permissionLabelsMap(): array
    {
        return collect(config('business_permissions.permissions', []))
            ->mapWithKeys(fn ($permission, $name) => [$name => $permission['label'] ?? $name])
            ->toArray();
    }

    private function ownerStaffIds(int $ownerId): array
    {
        return Post::where('user_id', $ownerId)
            ->pluck('user_ids')
            ->flatMap(fn ($userIds) => json_decode($userIds, true) ?? [])
            ->unique()
            ->filter()
            ->values()
            ->toArray();
    }

    private function rolePayload(BusinessRole $role, array $staffIds = []): array
    {
        $staffCount = empty($staffIds)
            ? 0
            : DB::table('model_has_roles')
                ->where('role_id', $role->id)
                ->where('model_type', User::class)
                ->whereIn('model_id', $staffIds)
                ->count();

        return [
            'id' => $role->id,
            'name' => $role->name,
            'display_name' => $role->displayName(),
            'is_system' => (bool) $role->is_system,
            'permissions' => $role->permissions->pluck('name')->values()->toArray(),
            'staff_count' => $staffCount,
        ];
    }

    private function findEditableRole(int $id, int $ownerId): BusinessRole
    {
        $role = BusinessRole::where('business_owner_id', $ownerId)->findOrFail($id);

        abort_if($role->is_system, 403, 'نقش‌های سیستمی قابل ویرایش نیستند.');

        return $role;
    }

    public function index()
    {
        $ownerId = $this->businessOwnerId();
        abort_if(!$ownerId, 403);

        $staffIds = $this->ownerStaffIds($ownerId);

        $roles = BusinessRole::query()
            ->with('permissions')
            ->forBusinessOwner($ownerId)
            ->where('name', '!=', 'owner')
            ->orderByDesc('is_system')
            ->orderBy('name')
            ->get()
            ->map(fn (BusinessRole $role) => $this->rolePayload($role, $staffIds));

        return Inertia::render('User/Roles', [
            'roles' => $roles,
            'permissions' => $this->permissionOptions(),
            'permissionLabels' => $this->permissionLabelsMap(),
            'staffCount' => count($staffIds),
        ]);
    }

    public function create()
    {
        return Inertia::render('User/RolesCreate', [
            'permissions' => $this->permissionOptions(),
        ]);
    }

    public function store(Request $request)
    {
        $ownerId = $this->businessOwnerId();
        abort_if(!$ownerId, 403);

        $availablePermissions = array_keys(config('business_permissions.permissions', []));

        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:100'],
            'permissions' => ['required', 'array', 'min:1'],
            'permissions.*' => ['required', 'in:' . implode(',', $availablePermissions)],
        ]);

        $validator->after(function ($validator) use ($request, $ownerId) {
            if (array_key_exists($request->name, config('business_permissions.system_roles', []))) {
                $validator->errors()->add('name', 'این نام برای نقش‌های سیستمی رزرو شده است.');
            }

            $exists = BusinessRole::where('business_owner_id', $ownerId)
                ->where('guard_name', 'web')
                ->where('name', $request->name)
                ->exists();

            if ($exists) {
                $validator->errors()->add('name', 'نقشی با این نام قبلا ساخته شده است.');
            }
        });

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        $role = BusinessRole::create([
            'name' => $request->name,
            'guard_name' => 'web',
            'business_owner_id' => $ownerId,
            'is_system' => false,
        ]);

        $role->syncPermissions($request->permissions);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return redirect()->route('roles.index')->with('success', 'نقش با موفقیت ساخته شد.');
    }

    public function edit(BusinessRole $role)
    {
        $ownerId = $this->businessOwnerId();
        abort_if(!$ownerId, 403);

        $role = $this->findEditableRole((int) $role->id, $ownerId);
        $role->load('permissions');

        return Inertia::render('User/RolesEdit', [
            'role' => $this->rolePayload($role),
            'permissions' => $this->permissionOptions(),
        ]);
    }

    public function update(Request $request, BusinessRole $role)
    {
        $ownerId = $this->businessOwnerId();
        abort_if(!$ownerId, 403);

        $role = $this->findEditableRole((int) $role->id, $ownerId);
        $availablePermissions = array_keys(config('business_permissions.permissions', []));

        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:100'],
            'permissions' => ['required', 'array', 'min:1'],
            'permissions.*' => ['required', 'in:' . implode(',', $availablePermissions)],
        ]);

        $validator->after(function ($validator) use ($request, $role, $ownerId) {
            if (array_key_exists($request->name, config('business_permissions.system_roles', []))) {
                $validator->errors()->add('name', 'این نام برای نقش‌های سیستمی رزرو شده است.');
            }

            $exists = BusinessRole::where('business_owner_id', $ownerId)
                ->where('guard_name', 'web')
                ->where('name', $request->name)
                ->where('id', '!=', $role->id)
                ->exists();

            if ($exists) {
                $validator->errors()->add('name', 'نقشی با این نام قبلا ساخته شده است.');
            }
        });

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        $role->update(['name' => $request->name]);
        $role->syncPermissions($request->permissions);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return redirect()->route('roles.index')->with('success', 'نقش با موفقیت ویرایش شد.');
    }

    public function destroy(BusinessRole $role)
    {
        $ownerId = $this->businessOwnerId();
        abort_if(!$ownerId, 403);

        $role = $this->findEditableRole((int) $role->id, $ownerId);
        $role->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return redirect()->route('roles.index')->with('success', 'نقش با موفقیت حذف شد.');
    }
}
