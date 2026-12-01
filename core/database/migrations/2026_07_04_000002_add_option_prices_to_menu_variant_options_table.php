<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('menu_variant_options') && !Schema::hasColumn('menu_variant_options', 'option_prices')) {
            Schema::table('menu_variant_options', function (Blueprint $table) {
                $table->json('option_prices')->nullable()->after('options');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('menu_variant_options') && Schema::hasColumn('menu_variant_options', 'option_prices')) {
            Schema::table('menu_variant_options', function (Blueprint $table) {
                $table->dropColumn('option_prices');
            });
        }
    }
};
