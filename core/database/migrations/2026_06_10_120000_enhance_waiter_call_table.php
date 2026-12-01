<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('waiter_call')) {
            return;
        }

        Schema::table('waiter_call', function (Blueprint $table) {
            if (!Schema::hasColumn('waiter_call', 'reason')) {
                $table->string('reason', 50)->default('other')->after('table_no');
            }
            if (!Schema::hasColumn('waiter_call', 'note')) {
                $table->text('note')->nullable()->after('reason');
            }
            if (!Schema::hasColumn('waiter_call', 'source')) {
                $table->string('source', 30)->nullable()->after('note');
            }
            if (!Schema::hasColumn('waiter_call', 'status')) {
                $table->string('status', 20)->default('pending')->after('source');
            }
            if (!Schema::hasColumn('waiter_call', 'created_at')) {
                $table->timestamp('created_at')->nullable()->after('status');
            }
            if (!Schema::hasColumn('waiter_call', 'resolved_at')) {
                $table->timestamp('resolved_at')->nullable()->after('created_at');
            }
            if (!Schema::hasColumn('waiter_call', 'resolved_by')) {
                $table->unsignedInteger('resolved_by')->nullable()->after('resolved_at');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('waiter_call')) {
            return;
        }

        Schema::table('waiter_call', function (Blueprint $table) {
            $columns = ['reason', 'note', 'source', 'status', 'created_at', 'resolved_at', 'resolved_by'];
            foreach ($columns as $column) {
                if (Schema::hasColumn('waiter_call', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
