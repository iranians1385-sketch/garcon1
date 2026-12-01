<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up()
    {
        if (Schema::hasTable('settlement_requests') && !Schema::hasColumn('settlement_requests', 'post_id')) {
            Schema::table('settlement_requests', function (Blueprint $table) {
                $table->unsignedBigInteger('post_id')->nullable();
            });
        }
    }

    public function down()
    {
        Schema::table('settlement_requests', function (Blueprint $table) {

        });
    }
};
