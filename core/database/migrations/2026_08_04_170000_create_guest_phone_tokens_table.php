<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guest_phone_tokens', function (Blueprint $table) {
            $table->id();
            $table->string('phone', 20);
            $table->string('token_hash', 64)->unique();
            $table->string('user_agent_hash', 64)->nullable();
            $table->timestamp('expires_at');
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();

            $table->index(['phone', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guest_phone_tokens');
    }
};
