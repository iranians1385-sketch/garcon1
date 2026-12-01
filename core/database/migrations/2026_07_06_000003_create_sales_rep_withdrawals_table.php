<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('sales_rep_withdrawals')) {
            return;
        }

        Schema::create('sales_rep_withdrawals', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('sales_rep_id');
            $table->unsignedBigInteger('amount');
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->text('bank_info');
            $table->text('admin_response')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->index('sales_rep_id');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales_rep_withdrawals');
    }
};
