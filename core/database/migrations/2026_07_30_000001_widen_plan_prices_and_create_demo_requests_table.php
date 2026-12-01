<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            $table->decimal('monthly_price', 15, 2)->default(0)->change();
            $table->decimal('annual_price', 15, 2)->default(0)->change();
            $table->decimal('lifetime_price', 15, 2)->default(0)->change();
        });

        if (! Schema::hasTable('demo_requests')) {
            Schema::create('demo_requests', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->string('name')->nullable();
                $table->string('phone', 20);
                $table->string('subject')->nullable();
                $table->text('message')->nullable();
                $table->unsignedBigInteger('plan_id')->nullable();
                $table->string('plan_name')->nullable();
                $table->string('source', 50)->default('landing');
                $table->string('status', 30)->default('new');
                $table->string('ip', 45)->nullable();
                $table->timestamps();

                $table->index('phone');
                $table->index('status');
                $table->index('created_at');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('demo_requests');

        Schema::table('plans', function (Blueprint $table) {
            $table->double('monthly_price', 8, 2)->default(0)->change();
            $table->double('annual_price', 8, 2)->default(0)->change();
            $table->double('lifetime_price', 8, 2)->default(0)->change();
        });
    }
};
