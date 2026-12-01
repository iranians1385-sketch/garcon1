<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('menu_categories')) {
            return;
        }

        Schema::table('menu_categories', function (Blueprint $table) {
            if (!Schema::hasColumn('menu_categories', 'description')) {
                $table->string('description', 500)->nullable()->after('name');
            }
            if (!Schema::hasColumn('menu_categories', 'active')) {
                $table->enum('active', ['0', '1'])->default('1')->after('position');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('menu_categories')) {
            return;
        }

        Schema::table('menu_categories', function (Blueprint $table) {
            if (Schema::hasColumn('menu_categories', 'description')) {
                $table->dropColumn('description');
            }
            if (Schema::hasColumn('menu_categories', 'active')) {
                $table->dropColumn('active');
            }
        });
    }
};
