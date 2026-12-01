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
        if (!Schema::hasTable('ingredients')) {

            Schema::create('ingredients', function (Blueprint $table) {
                $table->integer('id', true);
                $table->string('name');
                $table->text('description')->nullable();
                $table->integer('quantity')->default(0); // موجودی فعلی
                $table->integer('minimum_quantity')->default(0); // حداقل موجودی مورد نیاز
                $table->string('unit')->default('عدد'); // واحد اندازه‌گیری (گرم، کیلوگرم، عدد و...)
                $table->integer('post_id')->nullable()->index('post_id'); // مجموعه مربوطه
                $table->foreign('post_id')->references('id')->on('posts')->onDelete('cascade');
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ingredients');
    }
};
