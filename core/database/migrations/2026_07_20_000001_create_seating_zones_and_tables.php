<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seating_zones', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('restaurant_id');
            $table->string('name', 120);
            $table->boolean('tracks_occupancy')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->foreign('restaurant_id')
                ->references('id')
                ->on('posts')
                ->cascadeOnDelete();
            $table->index(['restaurant_id', 'sort_order']);
        });

        Schema::create('restaurant_tables', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('restaurant_id');
            $table->unsignedInteger('zone_id');
            $table->string('code', 40);
            $table->unsignedSmallInteger('capacity')->default(2);
            $table->string('manual_status', 20)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->foreign('restaurant_id')
                ->references('id')
                ->on('posts')
                ->cascadeOnDelete();
            $table->foreign('zone_id')
                ->references('id')
                ->on('seating_zones')
                ->cascadeOnDelete();
            $table->unique(['restaurant_id', 'code']);
            $table->index(['restaurant_id', 'zone_id', 'sort_order']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedInteger('table_id')->nullable()->after('table_number');
            $table->foreign('table_id')
                ->references('id')
                ->on('restaurant_tables')
                ->nullOnDelete();
            $table->index('table_id');
        });

        Schema::table('waiter_call', function (Blueprint $table) {
            $table->unsignedInteger('table_id')->nullable()->after('table_no');
            $table->foreign('table_id')
                ->references('id')
                ->on('restaurant_tables')
                ->nullOnDelete();
            $table->index('table_id');
        });
    }

    public function down(): void
    {
        Schema::table('waiter_call', function (Blueprint $table) {
            $table->dropForeign(['table_id']);
            $table->dropIndex(['table_id']);
            $table->dropColumn('table_id');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['table_id']);
            $table->dropIndex(['table_id']);
            $table->dropColumn('table_id');
        });

        Schema::dropIfExists('restaurant_tables');
        Schema::dropIfExists('seating_zones');
    }
};
