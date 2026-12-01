<?php

use App\Models\Option;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales_boost_requests', function (Blueprint $table) {
            if (! Schema::hasColumn('sales_boost_requests', 'include_link')) {
                $table->boolean('include_link')->default(false)->after('message_body');
            }
            if (! Schema::hasColumn('sales_boost_requests', 'message_link')) {
                $table->string('message_link', 500)->nullable()->after('include_link');
            }
            if (! Schema::hasColumn('sales_boost_requests', 'link_surcharge')) {
                $table->unsignedInteger('link_surcharge')->default(0)->after('message_link');
            }
        });

        if (Option::selectOptions('sales_boost_link_surcharge') === false) {
            Option::updateOptions('sales_boost_link_surcharge', '5000');
        }
    }

    public function down(): void
    {
        Schema::table('sales_boost_requests', function (Blueprint $table) {
            if (Schema::hasColumn('sales_boost_requests', 'link_surcharge')) {
                $table->dropColumn('link_surcharge');
            }
            if (Schema::hasColumn('sales_boost_requests', 'message_link')) {
                $table->dropColumn('message_link');
            }
            if (Schema::hasColumn('sales_boost_requests', 'include_link')) {
                $table->dropColumn('include_link');
            }
        });
    }
};
