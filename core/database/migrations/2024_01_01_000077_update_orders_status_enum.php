<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        $tableName = $this->resolveOrdersTable();

        if ($tableName && $this->statusColumnIsEnum($tableName)) {
            DB::statement("
                ALTER TABLE {$tableName}
                MODIFY COLUMN status ENUM('pending', 'confirmed', 'preparing', 'ready', 'completed', 'unpaid', 'cancelled') DEFAULT 'pending'
            ");
        } else {
            info('Skipping orders status migration: table not found or status is not enum.');
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        $tableName = $this->resolveOrdersTable();

        if ($tableName && $this->statusColumnIsEnum($tableName)) {
            DB::statement("
                ALTER TABLE {$tableName}
                MODIFY COLUMN status ENUM('pending', 'confirmed', 'preparing', 'ready', 'completed', 'unpaid') DEFAULT 'pending'
            ");
        } else {
            info('Skipping orders status migration rollback: table not found or status is not enum.');
        }
    }

    protected function resolveOrdersTable(): ?string
    {
        foreach (['orders', 'order'] as $table) {
            if (Schema::hasTable($table)) {
                return DB::getTablePrefix() . $table;
            }
        }

        return null;
    }

    protected function statusColumnIsEnum(string $tableName): bool
    {
        $column = DB::selectOne("SHOW COLUMNS FROM `{$tableName}` WHERE Field = 'status'");

        return $column && stripos($column->Type, 'enum') !== false;
    }
};

