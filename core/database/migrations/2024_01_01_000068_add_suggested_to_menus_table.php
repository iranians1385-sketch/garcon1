<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddSuggestedToMenusTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (Schema::hasTable('menu') && !Schema::hasColumn('menu', 'suggested')) {
            Schema::table('menu', function (Blueprint $table) {
                $table->enum('suggested', ['0', '1'])->default('0');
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
        if (Schema::hasTable('menu') && Schema::hasColumn('menu', 'suggested')) {
            Schema::table('menu', function (Blueprint $table) {
                $table->dropColumn('suggested');
            });
        }
    }
}
