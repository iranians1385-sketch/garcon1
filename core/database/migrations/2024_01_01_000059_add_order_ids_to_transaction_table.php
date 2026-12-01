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
        if (Schema::hasTable('transaction') && !Schema::hasColumn('transaction', 'order_ids')) {
            Schema::table('transaction', function (Blueprint $table) {
                $table->json('order_ids')->nullable();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('transaction') && Schema::hasColumn('transaction', 'order_ids')) {
            Schema::table('transaction', function (Blueprint $table) {
                $table->dropColumn('order_ids');
            });
        }
    }
};
