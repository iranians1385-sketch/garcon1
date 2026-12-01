<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('restaurant_coupons')) {
            return;
        }

        Schema::table('restaurant_coupons', function (Blueprint $table) {
            if (!Schema::hasColumn('restaurant_coupons', 'max_discount')) {
                $table->unsignedBigInteger('max_discount')->nullable()->after('value');
            }
            if (!Schema::hasColumn('restaurant_coupons', 'title')) {
                $table->string('title', 120)->nullable()->after('code');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('restaurant_coupons')) {
            return;
        }

        Schema::table('restaurant_coupons', function (Blueprint $table) {
            if (Schema::hasColumn('restaurant_coupons', 'max_discount')) {
                $table->dropColumn('max_discount');
            }
            if (Schema::hasColumn('restaurant_coupons', 'title')) {
                $table->dropColumn('title');
            }
        });
    }
};
