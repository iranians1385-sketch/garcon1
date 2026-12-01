<?php

use App\Models\BusinessRole;
use App\Models\Option;
use App\Services\SalesBoostPricingService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('sales_boost_requests')) {
            Schema::create('sales_boost_requests', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('user_id');
                $table->unsignedInteger('post_id');
                $table->string('status', 20)->default('pending');
                $table->string('goal', 255);
                $table->text('message_body');
                $table->timestamp('preferred_send_at')->nullable();
                $table->text('notes')->nullable();
                $table->json('filters')->nullable();
                $table->unsignedInteger('audience_count');
                $table->unsignedInteger('unit_price');
                $table->unsignedBigInteger('total_price');
                $table->unsignedInteger('base_pool_size');
                $table->text('admin_note')->nullable();
                $table->string('ip', 45)->nullable();
                $table->timestamps();

                $table->index(['status', 'created_at']);
                $table->index(['user_id', 'created_at']);
                $table->index('post_id');
            });
        }

        $this->seedOptions();
        $this->grantOwnerPermission();
    }

    public function down(): void
    {
        Schema::dropIfExists('sales_boost_requests');
    }

    protected function seedOptions(): void
    {
        foreach (SalesBoostPricingService::DEFAULTS as $key => $value) {
            $optionKey = 'sales_boost_'.$key;
            if (Option::selectOptions($optionKey) !== false) {
                continue;
            }

            Option::updateOptions($optionKey, $value === null ? '' : ($value === true ? '1' : (string) $value));
        }
    }

    protected function grantOwnerPermission(): void
    {
        try {
            app(PermissionRegistrar::class)->forgetCachedPermissions();

            $permission = Permission::firstOrCreate([
                'name' => 'sales_boost.manage',
                'guard_name' => 'web',
            ]);

            BusinessRole::query()
                ->where('guard_name', 'web')
                ->where('name', 'owner')
                ->get()
                ->each(function (BusinessRole $role) use ($permission) {
                    if (!$role->hasPermissionTo($permission)) {
                        $role->givePermissionTo($permission);
                    }
                });

            app(PermissionRegistrar::class)->forgetCachedPermissions();
        } catch (\Throwable $exception) {
            // Older installations may not have Spatie's permission tables yet.
        }
    }
};
