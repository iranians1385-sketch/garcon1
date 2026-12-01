<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('user')) {
            return;
        }

        if (!Schema::hasColumn('user', 'commission_balance')) {
            Schema::table('user', function (Blueprint $table) {
                $table->unsignedBigInteger('commission_balance')->default(0)->after('balance');
            });
        }

        if (!Schema::hasColumn('user', 'sales_rep_id')) {
            Schema::table('user', function (Blueprint $table) {
                $table->unsignedInteger('sales_rep_id')->nullable()->after('permission');
                $table->index('sales_rep_id');
            });
        }

        $table = DB::getTablePrefix() . 'user';
        $column = DB::selectOne("SHOW COLUMNS FROM `{$table}` WHERE Field = 'user_type'");

        if ($column && stripos($column->Type, 'sales_rep') === false) {
            DB::statement("ALTER TABLE `{$table}` MODIFY `user_type` ENUM('user', 'admin', 'sales_rep') NOT NULL DEFAULT 'user'");
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('user')) {
            return;
        }

        if (Schema::hasColumn('user', 'sales_rep_id')) {
            Schema::table('user', function (Blueprint $table) {
                $table->dropIndex(['sales_rep_id']);
                $table->dropColumn('sales_rep_id');
            });
        }

        if (Schema::hasColumn('user', 'commission_balance')) {
            Schema::table('user', function (Blueprint $table) {
                $table->dropColumn('commission_balance');
            });
        }

        $table = DB::getTablePrefix() . 'user';
        $column = DB::selectOne("SHOW COLUMNS FROM `{$table}` WHERE Field = 'user_type'");

        if ($column && stripos($column->Type, 'sales_rep') !== false) {
            DB::statement("ALTER TABLE `{$table}` MODIFY `user_type` ENUM('user', 'admin') NOT NULL DEFAULT 'user'");
        }
    }
};
