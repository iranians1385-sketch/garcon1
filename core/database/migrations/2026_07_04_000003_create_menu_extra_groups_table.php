<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('menu_extra_groups')) {
            Schema::create('menu_extra_groups', function (Blueprint $table) {
                $table->integer('id', true);
                $table->integer('menu_id')->nullable()->index('menu_extra_groups_menu_id');
                $table->string('title')->nullable();
                $table->integer('position')->default(9999);
                $table->boolean('active')->default(true);
                $table->longText('translations')->nullable();

                $table->foreign('menu_id')->references(['id'])->on('menu')->onDelete('CASCADE');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_extra_groups');
    }
};
