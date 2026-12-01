<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sms_charge_requests', function (Blueprint $table) {
            $table->text('user_note')->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('sms_charge_requests', function (Blueprint $table) {
            $table->dropColumn('user_note');
        });
    }
};
