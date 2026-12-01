<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Legacy `user.id` and `posts.id` are signed INT auto-increment columns
     * (see 2024_01_01_000000_create_user_table / 2024_01_01_000022_create_posts_table),
     * so foreign keys to them must be signed integers — foreignId() (bigint
     * unsigned) fails on MySQL with errno 150.
     *
     * Custom datetime columns use dateTime(), not timestamp(): with
     * explicit_defaults_for_timestamp=OFF and NO_ZERO_DATE, a second NOT NULL
     * TIMESTAMP column gets an invalid zero default (MySQL error 1067).
     */
    public function up(): void
    {
        $this->extendUserTypeEnum();
        $this->dropIncompleteAssistGrants();

        if (!Schema::hasTable('assist_grants')) {
            Schema::create('assist_grants', function (Blueprint $table) {
                $table->id();
                $table->integer('pr_user_id')->index();
                $table->foreign('pr_user_id')->references('id')->on('user')->cascadeOnDelete();
                $table->integer('restaurant_id')->index();
                $table->foreign('restaurant_id')->references('id')->on('posts')->cascadeOnDelete();
                $table->string('status', 32)->default('active')->index();
                $table->string('relationship_status', 32)->default('new')->index();
                $table->string('permission_template', 64)->default('standard');
                $table->json('permissions')->nullable();
                $table->integer('granted_by')->nullable()->index();
                $table->foreign('granted_by')->references('id')->on('user')->nullOnDelete();
                $table->dateTime('granted_at')->nullable();
                $table->integer('revoked_by')->nullable()->index();
                $table->foreign('revoked_by')->references('id')->on('user')->nullOnDelete();
                $table->dateTime('revoked_at')->nullable();
                $table->dateTime('last_interaction_at')->nullable()->index();
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->unique(['pr_user_id', 'restaurant_id'], 'assist_grants_pr_restaurant_unique');
            });
        }

        if (!Schema::hasTable('assist_sessions')) {
            Schema::create('assist_sessions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('grant_id')->constrained('assist_grants')->cascadeOnDelete();
                $table->integer('pr_user_id')->index();
                $table->foreign('pr_user_id')->references('id')->on('user')->cascadeOnDelete();
                $table->integer('restaurant_id')->index();
                $table->foreign('restaurant_id')->references('id')->on('posts')->cascadeOnDelete();
                $table->dateTime('started_at');
                $table->dateTime('expires_at')->index();
                $table->dateTime('ended_at')->nullable();
                $table->string('ip_address', 64)->nullable();
                $table->string('user_agent', 512)->nullable();
                $table->timestamps();

                $table->index(['pr_user_id', 'restaurant_id', 'ended_at']);
            });
        }

        if (!Schema::hasTable('assist_audit_logs')) {
            Schema::create('assist_audit_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('session_id')->nullable()->constrained('assist_sessions')->nullOnDelete();
                $table->foreignId('grant_id')->nullable()->constrained('assist_grants')->nullOnDelete();
                $table->integer('pr_user_id')->index();
                $table->foreign('pr_user_id')->references('id')->on('user')->cascadeOnDelete();
                $table->integer('restaurant_id')->index();
                $table->foreign('restaurant_id')->references('id')->on('posts')->cascadeOnDelete();
                $table->string('action', 128)->index();
                $table->string('permission', 128)->nullable()->index();
                $table->string('entity_type', 128)->nullable();
                $table->unsignedBigInteger('entity_id')->nullable();
                $table->json('metadata')->nullable();
                $table->string('ip_address', 64)->nullable();
                $table->dateTime('created_at')->nullable()->index();
            });
        }

        if (!Schema::hasTable('cafe_contacts')) {
            Schema::create('cafe_contacts', function (Blueprint $table) {
                $table->id();
                $table->integer('restaurant_id')->index();
                $table->foreign('restaurant_id')->references('id')->on('posts')->cascadeOnDelete();
                $table->string('name');
                $table->string('role', 32)->default('staff')->index();
                $table->string('phone', 32)->nullable();
                $table->text('preferences')->nullable();
                $table->text('notes')->nullable();
                $table->integer('created_by')->nullable()->index();
                $table->foreign('created_by')->references('id')->on('user')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('pr_journal_entries')) {
            Schema::create('pr_journal_entries', function (Blueprint $table) {
                $table->id();
                $table->integer('pr_user_id')->index();
                $table->foreign('pr_user_id')->references('id')->on('user')->cascadeOnDelete();
                $table->integer('restaurant_id')->index();
                $table->foreign('restaurant_id')->references('id')->on('posts')->cascadeOnDelete();
                $table->string('type', 48)->index();
                $table->string('mood', 32)->nullable();
                $table->text('happened');
                $table->text('learned')->nullable();
                $table->boolean('solved')->default(false)->index();
                $table->text('solved_text')->nullable();
                $table->boolean('needs_help')->default(false)->index();
                $table->date('follow_up_at')->nullable()->index();
                $table->json('photos')->nullable();
                $table->timestamps();

                $table->index(['pr_user_id', 'created_at']);
                $table->index(['restaurant_id', 'created_at']);
            });
        }

        if (!Schema::hasTable('community_posts')) {
            Schema::create('community_posts', function (Blueprint $table) {
                $table->id();
                $table->integer('author_id')->index();
                $table->foreign('author_id')->references('id')->on('user')->cascadeOnDelete();
                $table->integer('restaurant_id')->nullable()->index();
                $table->foreign('restaurant_id')->references('id')->on('posts')->nullOnDelete();
                $table->integer('shoutout_user_id')->nullable()->index();
                $table->foreign('shoutout_user_id')->references('id')->on('user')->nullOnDelete();
                $table->string('type', 32)->default('story')->index();
                $table->text('body');
                $table->timestamps();

                $table->index(['type', 'created_at']);
            });
        }

        if (!Schema::hasTable('community_post_reactions')) {
            Schema::create('community_post_reactions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('post_id')->constrained('community_posts')->cascadeOnDelete();
                $table->integer('user_id')->index();
                $table->foreign('user_id')->references('id')->on('user')->cascadeOnDelete();
                $table->string('reaction', 32)->default('heart');
                $table->timestamps();

                $table->unique(['post_id', 'user_id', 'reaction'], 'community_reactions_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('community_post_reactions');
        Schema::dropIfExists('community_posts');
        Schema::dropIfExists('pr_journal_entries');
        Schema::dropIfExists('cafe_contacts');
        Schema::dropIfExists('assist_audit_logs');
        Schema::dropIfExists('assist_sessions');
        Schema::dropIfExists('assist_grants');

        $this->revertUserTypeEnum();
    }

    /**
     * Community Partners are a distinct user_type. On MySQL the column is an
     * ENUM, so extend it the same way the sales_rep migration did.
     */
    private function extendUserTypeEnum(): void
    {
        if (DB::getDriverName() !== 'mysql' || !Schema::hasTable('user')) {
            return;
        }

        $table = DB::getTablePrefix() . 'user';
        $column = DB::selectOne("SHOW COLUMNS FROM `{$table}` WHERE Field = 'user_type'");

        if ($column && stripos($column->Type, 'community_partner') === false) {
            DB::statement("ALTER TABLE `{$table}` MODIFY `user_type` ENUM('user', 'admin', 'sales_rep', 'community_partner') NOT NULL DEFAULT 'user'");
        }
    }

    private function revertUserTypeEnum(): void
    {
        if (DB::getDriverName() !== 'mysql' || !Schema::hasTable('user')) {
            return;
        }

        $hasPartners = DB::table('user')->where('user_type', 'community_partner')->exists();
        if ($hasPartners) {
            return;
        }

        $table = DB::getTablePrefix() . 'user';
        $column = DB::selectOne("SHOW COLUMNS FROM `{$table}` WHERE Field = 'user_type'");

        if ($column && stripos($column->Type, 'community_partner') !== false) {
            DB::statement("ALTER TABLE `{$table}` MODIFY `user_type` ENUM('user', 'admin', 'sales_rep') NOT NULL DEFAULT 'user'");
        }
    }

    /**
     * A previous run of this migration on MySQL could create assist_grants
     * and then fail while adding its foreign keys (DDL commits implicitly).
     * That leftover table has no FKs and wrong column types, so drop it and
     * let the create above rebuild it correctly.
     */
    private function dropIncompleteAssistGrants(): void
    {
        if (DB::getDriverName() !== 'mysql' || !Schema::hasTable('assist_grants')) {
            return;
        }

        $table = DB::getTablePrefix() . 'assist_grants';
        $foreignKeys = DB::select(
            'SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE '
            . 'WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND REFERENCED_TABLE_NAME IS NOT NULL',
            [$table]
        );

        if (count($foreignKeys) === 0) {
            Schema::dropIfExists('assist_grants');
        }
    }
};
