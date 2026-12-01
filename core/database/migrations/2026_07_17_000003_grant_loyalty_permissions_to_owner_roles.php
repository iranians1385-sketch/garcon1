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
        $loyaltyPermissions = [
            'loyalty.view',
            'loyalty.manage',
            'loyalty.campaigns',
            'loyalty.sms',
        ];

        foreach ($loyaltyPermissions as $permissionName) {
            Permission::firstOrCreate([
                'name' => $permissionName,
                'guard_name' => $guard,
            ]);
        }

        $permissions = Permission::whereIn('name', $loyaltyPermissions)
            ->where('guard_name', $guard)
            ->get();

        BusinessRole::query()
            ->where('guard_name', $guard)
            ->where('name', 'owner')
            ->get()
            ->each(fn (BusinessRole $role) => $role->givePermissionTo($permissions));

        BusinessRole::query()
            ->where('guard_name', $guard)
            ->whereHas('permissions', fn ($query) => $query->where('name', 'restaurants.manage'))
            ->get()
            ->each(fn (BusinessRole $role) => $role->givePermissionTo($permissions));

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Permissions remain; only role grants are not rolled back.
    }
};
