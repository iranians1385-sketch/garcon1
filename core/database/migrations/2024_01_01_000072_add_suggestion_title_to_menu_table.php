<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddSuggestionTitleToMenuTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (Schema::hasTable('menu') && !Schema::hasColumn('menu', 'suggestion_title')) {
            Schema::table('menu', function (Blueprint $table) {
                $table->string('suggestion_title')->nullable()->after('suggested');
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
        if (Schema::hasTable('menu') && Schema::hasColumn('menu', 'suggestion_title')) {
            Schema::table('menu', function (Blueprint $table) {
                $table->dropColumn('suggestion_title');
            });
        }
    }
}
