<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('menu')) {
            return;
        }

        Schema::table('menu', function (Blueprint $table) {
            if (!Schema::hasColumn('menu', 'track_inventory')) {
                $table->boolean('track_inventory')->default(false);
            }
            if (!Schema::hasColumn('menu', 'stock_quantity')) {
                $table->integer('stock_quantity')->default(0);
            }
            if (!Schema::hasColumn('menu', 'disable_when_out_of_stock')) {
                $table->boolean('disable_when_out_of_stock')->default(true);
            }
            if (!Schema::hasColumn('menu', 'restock_alert_quantity')) {
                $table->integer('restock_alert_quantity')->default(5);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('menu', function (Blueprint $table) {
            $table->dropColumn('track_inventory');
            $table->dropColumn('stock_quantity');
            $table->dropColumn('disable_when_out_of_stock');
            $table->dropColumn('restock_alert_quantity');
        });
    }
};
