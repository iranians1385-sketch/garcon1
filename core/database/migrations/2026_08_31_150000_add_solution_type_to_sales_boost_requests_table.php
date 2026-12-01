<?php

use App\Models\SalesBoostRequest;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales_boost_requests', function (Blueprint $table) {
            if (! Schema::hasColumn('sales_boost_requests', 'solution_type')) {
                $table->string('solution_type', 30)->default(SalesBoostRequest::TYPE_SMS)->after('status');
            }
        });

        // Content production requests carry no audience or pricing data.
        Schema::table('sales_boost_requests', function (Blueprint $table) {
            $table->text('message_body')->nullable()->change();
            $table->unsignedInteger('audience_count')->nullable()->change();
            $table->unsignedInteger('unit_price')->nullable()->change();
            $table->unsignedBigInteger('total_price')->nullable()->change();
            $table->unsignedInteger('base_pool_size')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('sales_boost_requests', function (Blueprint $table) {
            if (Schema::hasColumn('sales_boost_requests', 'solution_type')) {
                $table->dropColumn('solution_type');
            }
        });
    }
};
