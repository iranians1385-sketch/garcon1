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

        $owner = BusinessRole::where('name', 'owner')
            ->whereNull('business_owner_id')
            ->where('guard_name', $guard)
            ->first();

        if ($owner) {
            $owner->givePermissionTo(
                Permission::whereIn('name', $loyaltyPermissions)
                    ->where('guard_name', $guard)
                    ->get()
            );
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Permission::whereIn('name', [
            'loyalty.view',
            'loyalty.manage',
            'loyalty.campaigns',
            'loyalty.sms',
        ])->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
