<?php

use App\Models\BusinessRole;
use App\Models\Option;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('user')) {
            Schema::table('user', function (Blueprint $table) {
                if (!Schema::hasColumn('user', 'sms_credit_balance')) {
                    $table->unsignedInteger('sms_credit_balance')->default(0);
                }
                if (!Schema::hasColumn('user', 'sms_low_balance_notified_at')) {
                    $table->timestamp('sms_low_balance_notified_at')->nullable();
                }
                if (!Schema::hasColumn('user', 'sms_depleted_notified_at')) {
                    $table->timestamp('sms_depleted_notified_at')->nullable();
                }
            });
        }

        if (!Schema::hasTable('sms_credit_packages')) {
            Schema::create('sms_credit_packages', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('interval', 20)->default('monthly');
                $table->unsignedBigInteger('price')->default(0);
                $table->unsignedInteger('sms_count')->default(0);
                $table->string('badge')->nullable();
                $table->text('description')->nullable();
                $table->unsignedInteger('position')->default(0);
                $table->boolean('status')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('sms_credit_ledgers')) {
            Schema::create('sms_credit_ledgers', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('user_id');
                $table->unsignedInteger('restaurant_id')->nullable();
                $table->integer('delta');
                $table->unsignedInteger('balance_after')->default(0);
                $table->unsignedInteger('segments')->default(0);
                $table->unsignedInteger('chars')->default(0);
                $table->string('reason', 80)->default('send');
                $table->json('meta')->nullable();
                $table->timestamps();

                $table->index(['user_id', 'created_at']);
            });
        }

        if (!Schema::hasTable('sms_charge_requests')) {
            Schema::create('sms_charge_requests', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('user_id');
                $table->unsignedBigInteger('package_id')->nullable();
                $table->string('package_name')->nullable();
                $table->unsignedBigInteger('price')->default(0);
                $table->unsignedInteger('sms_count')->default(0);
                $table->string('status', 20)->default('pending');
                $table->text('admin_note')->nullable();
                $table->string('ip', 45)->nullable();
                $table->timestamps();

                $table->index(['status', 'created_at']);
                $table->index('user_id');
            });
        }

        $this->seedPackages();
        $this->seedOptions();
        $this->grantOwnerPermission();
    }

    public function down(): void
    {
        Schema::dropIfExists('sms_charge_requests');
        Schema::dropIfExists('sms_credit_ledgers');
        Schema::dropIfExists('sms_credit_packages');

        if (Schema::hasTable('user')) {
            Schema::table('user', function (Blueprint $table) {
                if (Schema::hasColumn('user', 'sms_depleted_notified_at')) {
                    $table->dropColumn('sms_depleted_notified_at');
                }
                if (Schema::hasColumn('user', 'sms_low_balance_notified_at')) {
                    $table->dropColumn('sms_low_balance_notified_at');
                }
                if (Schema::hasColumn('user', 'sms_credit_balance')) {
                    $table->dropColumn('sms_credit_balance');
                }
            });
        }
    }

    protected function seedPackages(): void
    {
        if (!Schema::hasTable('sms_credit_packages')) {
            return;
        }

        $rows = [
            [
                'name' => 'پلن کسب و کار کوچک',
                'interval' => 'monthly',
                'price' => 1320000,
                'sms_count' => 4000,
                'badge' => null,
                'position' => 1,
            ],
            [
                'name' => 'پلن کسب و کار بزرگ',
                'interval' => 'monthly',
                'price' => 2640000,
                'sms_count' => 8000,
                'badge' => null,
                'position' => 2,
            ],
            [
                'name' => 'پلن کسب و کار کوچک',
                'interval' => 'annual',
                'price' => 10320000,
                'sms_count' => 48000,
                'badge' => '۲ ماه مهمان ما باشید',
                'position' => 3,
            ],
            [
                'name' => 'پلن کسب و کار بزرگ',
                'interval' => 'annual',
                'price' => 20640000,
                'sms_count' => 96000,
                'badge' => '۲ ماه مهمان ما باشید',
                'position' => 4,
            ],
        ];

        $now = now();
        foreach ($rows as $row) {
            $exists = DB::table('sms_credit_packages')
                ->where('name', $row['name'])
                ->where('interval', $row['interval'])
                ->exists();
            if ($exists) {
                continue;
            }
            DB::table('sms_credit_packages')->insert(array_merge($row, [
                'description' => null,
                'status' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]));
        }
    }

    protected function seedOptions(): void
    {
        $defaults = [
            'sms_otp_free' => '1',
            'sms_low_balance_threshold' => '400',
            'sms_chars_per_unit' => '64',
            'sms_provider_notify_phone' => '09020479012',
            'sms_charge_request_message' => "درخواست شارژ اعتبار پیامکی\nمالک: {name}\nشماره: {phone}\nپلن: {package}\nتعداد: {count} پیامک\nمبلغ: {price} تومان",
            'sms_low_balance_message' => 'اعتبار پیامکی مجموعه شما به {balance} پیامک رسیده است. لطفاً از پنل، درخواست شارژ ثبت کنید.',
        ];

        foreach ($defaults as $key => $value) {
            if (Option::selectOptions($key) === false) {
                Option::updateOptions($key, $value);
            }
        }
    }

    protected function grantOwnerPermission(): void
    {
        try {
            app(PermissionRegistrar::class)->forgetCachedPermissions();

            $guard = 'web';
            $permission = Permission::firstOrCreate([
                'name' => 'sms_credit.manage',
                'guard_name' => $guard,
            ]);

            BusinessRole::query()
                ->where('guard_name', $guard)
                ->where('name', 'owner')
                ->get()
                ->each(function (BusinessRole $role) use ($permission) {
                    if (!$role->hasPermissionTo($permission)) {
                        $role->givePermissionTo($permission);
                    }
                });

            app(PermissionRegistrar::class)->forgetCachedPermissions();
        } catch (\Throwable $exception) {
            // Spatie tables may not exist on older installs.
        }
    }
};
