<?php

use App\Models\BusinessRole;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    private function userTable(): string
    {
        $prefix = Schema::getConnection()->getTablePrefix();
        $table = (new User)->getTable();

        return $prefix.$table;
    }

    public function up(): void
    {
        $driver = Schema::getConnection()->getDriverName();
        $userTable = $this->userTable();

        if ($driver === 'mysql' && Schema::hasTable((new User)->getTable())) {
            DB::statement("ALTER TABLE `{$userTable}` MODIFY permission ENUM('owner', 'accountant', 'receiver', 'waiter') NOT NULL DEFAULT 'owner'");
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $guard = 'web';
        $roleConfig = config('business_permissions.system_roles.waiter', []);

        if (empty($roleConfig)) {
            return;
        }

        $role = BusinessRole::firstOrCreate(
            [
                'name' => 'waiter',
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

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        BusinessRole::query()
            ->where('name', 'waiter')
            ->whereNull('business_owner_id')
            ->delete();

        $driver = Schema::getConnection()->getDriverName();
        $userTable = $this->userTable();

        if ($driver === 'mysql' && Schema::hasTable((new User)->getTable())) {
            User::where('permission', 'waiter')->update(['permission' => 'receiver']);
            DB::statement("ALTER TABLE `{$userTable}` MODIFY permission ENUM('owner', 'accountant', 'receiver') NOT NULL DEFAULT 'owner'");
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
