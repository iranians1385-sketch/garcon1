<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('restaurant_customers', 'tier_locked')) {
            Schema::table('restaurant_customers', function (Blueprint $table) {
                $table->boolean('tier_locked')->default(false)->after('tier_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('restaurant_customers', 'tier_locked')) {
            Schema::table('restaurant_customers', function (Blueprint $table) {
                $table->dropColumn('tier_locked');
            });
        }
    }
};