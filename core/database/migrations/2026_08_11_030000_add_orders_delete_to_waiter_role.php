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
        $role = BusinessRole::query()
            ->where('name', 'waiter')
            ->whereNull('business_owner_id')
            ->first();

        if (!$role) {
            return;
        }

        $permission = Permission::firstOrCreate(
            ['name' => 'orders.delete', 'guard_name' => $guard]
        );

        if (!$role->hasPermissionTo($permission)) {
            $role->givePermissionTo($permission);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $role = BusinessRole::query()
            ->where('name', 'waiter')
            ->whereNull('business_owner_id')
            ->first();

        if (!$role) {
            return;
        }

        $permission = Permission::query()
            ->where('name', 'orders.delete')
            ->where('guard_name', 'web')
            ->first();

        if ($permission && $role->hasPermissionTo($permission)) {
            $role->revokePermissionTo($permission);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
