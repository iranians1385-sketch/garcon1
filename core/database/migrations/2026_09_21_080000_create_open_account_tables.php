<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('open_account_charges')) {
            Schema::create('open_account_charges', function (Blueprint $table) {
                $table->id();
                $table->integer('restaurant_id')->index();
                $table->unsignedBigInteger('customer_id')->index();
                $table->integer('order_id')->unique();
                $table->unsignedInteger('amount');
                $table->unsignedInteger('settled_amount')->default(0);
                $table->string('status', 20)->default('open')->index();
                $table->unsignedInteger('recorded_by')->nullable();
                $table->timestamp('voided_at')->nullable();
                $table->timestamps();

                $table->index(['restaurant_id', 'customer_id', 'status']);
            });
        }

        if (!Schema::hasTable('open_account_settlements')) {
            Schema::create('open_account_settlements', function (Blueprint $table) {
                $table->id();
                $table->integer('restaurant_id')->index();
                $table->unsignedBigInteger('customer_id')->index();
                $table->unsignedInteger('amount');
                $table->string('method', 32);
                $table->unsignedInteger('recorded_by')->nullable();
                $table->text('note')->nullable();
                $table->timestamps();

                $table->index(['restaurant_id', 'customer_id']);
            });
        }

        if (!Schema::hasTable('open_account_allocations')) {
            Schema::create('open_account_allocations', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('settlement_id')->index();
                $table->unsignedBigInteger('charge_id')->index();
                $table->unsignedInteger('amount');
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('open_account_allocations');
        Schema::dropIfExists('open_account_settlements');
        Schema::dropIfExists('open_account_charges');
    }
};
