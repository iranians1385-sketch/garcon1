<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (Schema::hasTable('orders') && Schema::hasColumn('orders', 'status')) {
            $table = DB::getTablePrefix() . 'orders';
            DB::statement("ALTER TABLE `{$table}` MODIFY `status` ENUM('pending','confirmed','preparing','ready','completed','unpaid') NOT NULL DEFAULT 'pending'");
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        if (Schema::hasTable('orders') && Schema::hasColumn('orders', 'status')) {
            $table = DB::getTablePrefix() . 'orders';
            DB::statement("ALTER TABLE `{$table}` MODIFY `status` ENUM('pending','completed','unpaid') NOT NULL DEFAULT 'pending'");
        }
    }
};
