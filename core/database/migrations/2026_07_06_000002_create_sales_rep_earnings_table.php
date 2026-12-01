<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('sales_rep_earnings')) {
            return;
        }

        Schema::create('sales_rep_earnings', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('sales_rep_id');
            $table->unsignedInteger('business_owner_id');
            $table->unsignedInteger('post_id')->nullable();
            $table->unsignedInteger('order_id')->nullable();
            $table->unsignedBigInteger('platform_fee_toman')->default(0);
            $table->decimal('commission_rate', 8, 4)->default(0);
            $table->bigInteger('commission_toman');
            $table->enum('source', ['online', 'counter', 'adjustment'])->default('online');
            $table->unsignedInteger('reference_transaction_id')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index('sales_rep_id');
            $table->index('business_owner_id');
            $table->index('order_id');
            $table->index(['order_id', 'source']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales_rep_earnings');
    }
};
