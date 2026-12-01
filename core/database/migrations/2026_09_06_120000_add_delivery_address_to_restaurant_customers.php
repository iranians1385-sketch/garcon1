<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('restaurant_customers')) {
            return;
        }

        Schema::table('restaurant_customers', function (Blueprint $table) {
            if (!Schema::hasColumn('restaurant_customers', 'delivery_address')) {
                $table->string('delivery_address', 500)->nullable()->after('name');
            }
            if (!Schema::hasColumn('restaurant_customers', 'delivery_lat')) {
                $table->decimal('delivery_lat', 10, 7)->nullable()->after('delivery_address');
            }
            if (!Schema::hasColumn('restaurant_customers', 'delivery_lng')) {
                $table->decimal('delivery_lng', 10, 7)->nullable()->after('delivery_lat');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('restaurant_customers')) {
            return;
        }

        Schema::table('restaurant_customers', function (Blueprint $table) {
            $columns = ['delivery_address', 'delivery_lat', 'delivery_lng'];
            foreach ($columns as $column) {
                if (Schema::hasColumn('restaurant_customers', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
