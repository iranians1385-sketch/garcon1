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
        if (Schema::hasTable('posts') && !Schema::hasColumn('posts', 'user_ids')) {
            Schema::table('posts', function (Blueprint $table) {
                $table->json('user_ids')->nullable()->after('user_id');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('posts') && Schema::hasColumn('posts', 'user_ids')) {
            Schema::table('posts', function (Blueprint $table) {
                $table->dropColumn('user_ids');
            });
        }
    }
};
