<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('restaurant_tables', function (Blueprint $table) {
            $table->string('occupancy_mode', 20)->default('exclusive')->after('capacity');
        });

        // Default column value is exclusive; only remap always-free tables.
        DB::table('restaurant_tables')
            ->where('tracks_occupancy', 0)
            ->update(['occupancy_mode' => 'always_free']);
    }

    public function down(): void
    {
        Schema::table('restaurant_tables', function (Blueprint $table) {
            $table->dropColumn('occupancy_mode');
        });
    }
};
