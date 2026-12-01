<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('menu_extras') && !Schema::hasColumn('menu_extras', 'extra_group_id')) {
            Schema::table('menu_extras', function (Blueprint $table) {
                $table->integer('extra_group_id')->nullable()->index('menu_extras_extra_group_id')->after('menu_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('menu_extras') && Schema::hasColumn('menu_extras', 'extra_group_id')) {
            Schema::table('menu_extras', function (Blueprint $table) {
                $table->dropColumn('extra_group_id');
            });
        }
    }
};
