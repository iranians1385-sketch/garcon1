<?php

use App\Models\BusinessRole;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $guard = 'web';
        $menuPermissions = collect(config('business_permissions.permissions', []))
            ->keys()
            ->filter(fn ($name) => str_starts_with($name, 'menu.'))
            ->values();

        foreach ($menuPermissions as $permissionName) {
            Permission::firstOrCreate([
                'name' => $permissionName,
                'guard_name' => $guard,
            ]);
        }

        $expandedPermissions = Permission::whereIn('name', $menuPermissions)
            ->where('guard_name', $guard)
            ->get();

        BusinessRole::whereHas('permissions', function ($query) use ($guard) {
            $query->where('name', 'menu.manage')
                ->where('guard_name', $guard);
        })->get()->each(function (BusinessRole $role) use ($expandedPermissions) {
            $role->givePermissionTo($expandedPermissions);
        });

        foreach (config('business_permissions.system_roles', []) as $roleName => $roleConfig) {
            $role = BusinessRole::where('name', $roleName)
                ->whereNull('business_owner_id')
                ->where('guard_name', $guard)
                ->first();

            if (!$role) {
                continue;
            }

            $permissions = Permission::whereIn('name', $roleConfig['permissions'] ?? [])
                ->where('guard_name', $guard)
                ->get();

            $role->syncPermissions($permissions);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
