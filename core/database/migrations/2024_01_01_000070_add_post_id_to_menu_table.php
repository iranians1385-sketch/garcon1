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
        if (Schema::hasTable('menu') && !Schema::hasColumn('menu', 'post_id')) {
            Schema::table('menu', function (Blueprint $table) {
                $table->unsignedBigInteger('post_id')->nullable()->after('restaurant_id');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('menu', function (Blueprint $table) {
            $table->dropColumn('post_id');
        });
    }
};
