<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('daily_insight_packages')) {
            Schema::create('daily_insight_packages', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('restaurant_id');
                $table->date('report_date');
                $table->unsignedTinyInteger('schema_version')->default(1);
                $table->json('payload');
                $table->json('data_quality')->nullable();
                $table->timestamps();

                $table->unique(['restaurant_id', 'report_date'], 'daily_insight_packages_restaurant_date_unique');
                $table->index('report_date');
            });
        }

        if (!Schema::hasTable('growth_actions')) {
            Schema::create('growth_actions', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('restaurant_id');
                $table->date('insight_date');
                $table->unsignedInteger('item_id')->nullable();
                $table->string('opportunity_id', 80)->nullable();
                $table->text('hypothesis');
                $table->string('channel', 40)->nullable();
                $table->string('status', 20)->default('proposed');
                $table->timestamp('executed_at')->nullable();
                $table->json('result_json')->nullable();
                $table->unsignedInteger('created_by')->nullable();
                $table->timestamps();

                $table->index(['restaurant_id', 'insight_date']);
                $table->index(['status', 'executed_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('growth_actions');
        Schema::dropIfExists('daily_insight_packages');
    }
};
