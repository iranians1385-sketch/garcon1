<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasTable('salary_payments')) {
            Schema::create('salary_payments', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('restaurant_id');
                $table->unsignedBigInteger('owner_id'); // مالک مجموعه
                $table->unsignedBigInteger('user_id'); // کارمند
                $table->decimal('amount', 10, 2);
                $table->string('description')->nullable();
                $table->unsignedBigInteger('withdraw_transaction_id')->nullable(); // تراکنش برداشت از مجموعه
                $table->unsignedBigInteger('deposit_transaction_id')->nullable(); // تراکنش واریز به کارمند
                $table->timestamps();

                // بدون Foreign Key Constraint برای جلوگیری از خطا
            });
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('salary_payments');
    }
};
