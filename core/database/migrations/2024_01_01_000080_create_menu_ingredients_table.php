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
        if (!Schema::hasTable('menu_ingredients')) {

            Schema::create('menu_ingredients', function (Blueprint $table) {
                $table->integer('id', true);
                $table->integer('menu_id')->nullable()->index('menu_id');
                $table->integer('ingredient_id')->nullable()->index('ingredient_id');
                $table->integer('quantity_used')->default(1); // تعداد/مقدار مورد استفاده از این ماده اولیه در هر واحد از این محصول
                $table->foreign('menu_id')->references('id')->on('menu')->onDelete('cascade');
                $table->foreign('ingredient_id')->references('id')->on('ingredients')->onDelete('cascade');
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('menu_ingredients');
    }
};
