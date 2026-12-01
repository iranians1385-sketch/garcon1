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
        if (Schema::hasTable('menu_variant_options') && !Schema::hasColumn('menu_variant_options', 'default_option_index')) {
            Schema::table('menu_variant_options', function (Blueprint $table) {
                $table->unsignedSmallInteger('default_option_index')->default(0)->after('options');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('menu_variant_options') && Schema::hasColumn('menu_variant_options', 'default_option_index')) {
            Schema::table('menu_variant_options', function (Blueprint $table) {
                $table->dropColumn('default_option_index');
            });
        }
    }
};
