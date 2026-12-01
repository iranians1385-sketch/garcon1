<?php

use App\Models\BusinessRole;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $guard = 'web';
        $permissions = config('business_permissions.permissions', []);
        $systemRoles = config('business_permissions.system_roles', []);

        foreach (array_keys($permissions) as $permissionName) {
            Permission::firstOrCreate([
                'name' => $permissionName,
                'guard_name' => $guard,
            ]);
        }

        foreach ($systemRoles as $roleName => $roleConfig) {
            $role = BusinessRole::firstOrCreate(
                [
                    'name' => $roleName,
                    'guard_name' => $guard,
                    'business_owner_id' => null,
                ],
                ['is_system' => true]
            );

            $role->forceFill(['is_system' => true])->save();

            $rolePermissions = Permission::whereIn('name', $roleConfig['permissions'] ?? [])
                ->where('guard_name', $guard)
                ->get();

            $role->syncPermissions($rolePermissions);
        }

        User::where('user_type', 'user')
            ->whereIn('permission', array_keys($systemRoles))
            ->chunkById(100, function ($users) use ($guard) {
                foreach ($users as $user) {
                    $role = BusinessRole::where('guard_name', $guard)
                        ->where('name', $user->permission)
                        ->whereNull('business_owner_id')
                        ->first();

                    if ($role) {
                        $user->syncRoles([$role]);
                    }
                }
            });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $systemRoleNames = array_keys(config('business_permissions.system_roles', []));

        BusinessRole::whereIn('name', $systemRoleNames)
            ->whereNull('business_owner_id')
            ->delete();

        Permission::whereIn('name', array_keys(config('business_permissions.permissions', [])))->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
