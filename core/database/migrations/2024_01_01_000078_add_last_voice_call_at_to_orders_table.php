<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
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
        $tableName = $this->resolveOrdersTable();
        
        if ($tableName && Schema::hasTable($tableName)) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                if (!Schema::hasColumn($tableName, 'last_voice_call_at')) {
                    $table->dateTime('last_voice_call_at')->nullable()->after('created_at');
                }
            });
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
        
        if ($tableName && Schema::hasTable($tableName)) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                if (Schema::hasColumn($tableName, 'last_voice_call_at')) {
                    $table->dropColumn('last_voice_call_at');
                }
            });
        }
    }

    protected function resolveOrdersTable(): ?string
    {
        foreach (['orders', 'order', 'qr_orders'] as $table) {
            if (Schema::hasTable($table)) {
                return $table;
            }
        }

        return null;
    }
};
