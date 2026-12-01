<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up()
    {
        if (Schema::hasTable('transaction') && !Schema::hasColumn('transaction', 'transaction_type')) {
            Schema::table('transaction', function (Blueprint $table) {
                $table->string('transaction_type')->nullable()->after('status');
            });
        }
    }

    public function down()
    {
        if (Schema::hasTable('transaction') && Schema::hasColumn('transaction', 'transaction_type')) {
            Schema::table('transaction', function (Blueprint $table) {
                $table->dropColumn('transaction_type');
            });
        }
    }
};
