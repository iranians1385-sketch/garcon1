<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('menu_variant_options') && !Schema::hasColumn('menu_variant_options', 'price_input_mode')) {
            Schema::table('menu_variant_options', function (Blueprint $table) {
                $table->string('price_input_mode', 10)->default('delta')->after('option_prices');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('menu_variant_options') && Schema::hasColumn('menu_variant_options', 'price_input_mode')) {
            Schema::table('menu_variant_options', function (Blueprint $table) {
                $table->dropColumn('price_input_mode');
            });
        }
    }
};
