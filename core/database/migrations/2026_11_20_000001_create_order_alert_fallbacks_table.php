<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('order_alert_fallbacks')) {
            return;
        }

        Schema::create('order_alert_fallbacks', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->integer('order_id');
            $table->integer('restaurant_id');
            $table->integer('recipient_user_id');
            $table->string('mobile', 25);
            $table->timestamp('due_at')->index();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->text('last_error')->nullable();
            $table->timestamps();

            $table->unique(['order_id', 'recipient_user_id']);
            $table->index(['sent_at', 'cancelled_at', 'due_at'], 'order_alert_fallbacks_pending_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_alert_fallbacks');
    }
};
