<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('demo_requests')) {
            return;
        }

        Schema::table('demo_requests', function (Blueprint $table) {
            if (! Schema::hasColumn('demo_requests', 'admin_note')) {
                $table->text('admin_note')->nullable()->after('ip');
            }
            if (! Schema::hasColumn('demo_requests', 'contacted_at')) {
                $table->timestamp('contacted_at')->nullable()->after('admin_note');
            }
            if (! Schema::hasColumn('demo_requests', 'done_at')) {
                $table->timestamp('done_at')->nullable()->after('contacted_at');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('demo_requests')) {
            return;
        }

        Schema::table('demo_requests', function (Blueprint $table) {
            $columns = array_filter([
                Schema::hasColumn('demo_requests', 'admin_note') ? 'admin_note' : null,
                Schema::hasColumn('demo_requests', 'contacted_at') ? 'contacted_at' : null,
                Schema::hasColumn('demo_requests', 'done_at') ? 'done_at' : null,
            ]);

            if ($columns) {
                $table->dropColumn($columns);
            }
        });
    }
};
