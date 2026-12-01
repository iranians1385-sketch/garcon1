<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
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
        if (Schema::hasTable('orders')) {
            $table = DB::getTablePrefix() . 'orders';
            $column = DB::selectOne("SHOW COLUMNS FROM `{$table}` WHERE Field = 'status'");

            if ($column && stripos($column->Type, 'varchar') === false) {
                DB::statement("ALTER TABLE `{$table}` MODIFY `status` VARCHAR(50) NOT NULL DEFAULT 'pending'");
            }
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        if (Schema::hasTable('orders')) {
            $table = DB::getTablePrefix() . 'orders';
            DB::statement("ALTER TABLE `{$table}` MODIFY `status` ENUM('pending','confirmed','preparing','ready','completed','unpaid') NOT NULL DEFAULT 'pending'");
        }
    }
};
