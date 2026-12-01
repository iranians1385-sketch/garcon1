<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddPhoneNumberToUsersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (Schema::hasTable('user') && !Schema::hasColumn('user', 'phone_number')) {
            Schema::table('user', function (Blueprint $table) {
                $table->string('phone_number')->nullable()->after('email');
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
        if (Schema::hasTable('user') && Schema::hasColumn('user', 'phone_number')) {
            Schema::table('user', function (Blueprint $table) {
                $table->dropColumn('phone_number');
            });
        }
    }
}