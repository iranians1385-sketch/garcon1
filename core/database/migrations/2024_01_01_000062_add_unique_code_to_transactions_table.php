<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddUniqueCodeToTransactionsTable extends Migration
{
    public function up()
    {
        if (Schema::hasTable('transaction') && !Schema::hasColumn('transaction', 'unique_code')) {
            Schema::table('transaction', function (Blueprint $table) {
                $table->string('unique_code', 32)->unique()->nullable()->after('id');
            });
        }
    }

    public function down()
    {
        if (Schema::hasTable('transaction') && Schema::hasColumn('transaction', 'unique_code')) {
            Schema::table('transaction', function (Blueprint $table) {
                $table->dropColumn('unique_code');
            });
        }
    }
}
