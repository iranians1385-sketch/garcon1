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
        $permissions = collect(config('business_permissions.permissions', []))->keys();

        foreach ($permissions as $permissionName) {
            Permission::firstOrCreate([
                'name' => $permissionName,
                'guard_name' => $guard,
            ]);
        }

        $expandedPermissionsByParent = [
            'restaurants.manage' => [
                'restaurants.view',
                'restaurants.create',
                'restaurants.edit',
                'restaurants.delete',
                'restaurants.qr.manage',
                'restaurants.journeys.manage',
            ],
            'orders.manage' => [
                'orders.edit',
                'orders.status.manage',
                'orders.delete',
                'orders.call_customer',
                'orders.waiter_calls.manage',
            ],
            'orders.view' => [
                'orders.history.view',
            ],
            'settlements.manage' => [
                'settlements.view',
                'settlements.create',
                'settlements.approve',
                'settlements.delete',
            ],
            'staff.manage' => [
                'staff.users.manage',
                'staff.roles.manage',
            ],
            'inventory.manage' => [
                'inventory.view',
                'inventory.ingredients.manage',
                'inventory.stock.manage',
                'inventory.report.view',
            ],
        ];

        foreach ($expandedPermissionsByParent as $parentPermission => $expandedPermissionNames) {
            $expandedPermissions = Permission::whereIn('name', $expandedPermissionNames)
                ->where('guard_name', $guard)
                ->get();

            BusinessRole::whereHas('permissions', function ($query) use ($guard, $parentPermission) {
                $query->where('name', $parentPermission)
                    ->where('guard_name', $guard);
            })->get()->each(function (BusinessRole $role) use ($expandedPermissions) {
                $role->givePermissionTo($expandedPermissions);
            });
        }

        foreach (config('business_permissions.system_roles', []) as $roleName => $roleConfig) {
            $role = BusinessRole::where('name', $roleName)
                ->whereNull('business_owner_id')
                ->where('guard_name', $guard)
                ->first();

            if (!$role) {
                continue;
            }

            $rolePermissions = Permission::whereIn('name', $roleConfig['permissions'] ?? [])
                ->where('guard_name', $guard)
                ->get();

            $role->syncPermissions($rolePermissions);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
