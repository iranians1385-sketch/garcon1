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
        if (!Schema::hasTable('settlement_requests')) {

            Schema::create('settlement_requests', function (Blueprint $table) {
                $table->id();
                $table->integer('user_id');
                $table->integer('amount');
                $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
                $table->text('admin_response')->nullable();
                $table->timestamps();

                $table->foreign('user_id')->references('id')->on('user')->onDelete('cascade');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('settlement_requests');
    }
};
