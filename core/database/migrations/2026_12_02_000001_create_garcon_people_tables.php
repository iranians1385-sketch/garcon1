<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('assist_grants')) {
            Schema::create('assist_grants', function (Blueprint $table) {
                $table->id();
                $table->foreignId('pr_user_id')->constrained('user')->cascadeOnDelete();
                $table->foreignId('restaurant_id')->constrained('posts')->cascadeOnDelete();
                $table->string('status', 32)->default('active')->index();
                $table->string('relationship_status', 32)->default('new')->index();
                $table->string('permission_template', 64)->default('standard');
                $table->json('permissions')->nullable();
                $table->foreignId('granted_by')->nullable()->constrained('user')->nullOnDelete();
                $table->timestamp('granted_at')->nullable();
                $table->foreignId('revoked_by')->nullable()->constrained('user')->nullOnDelete();
                $table->timestamp('revoked_at')->nullable();
                $table->timestamp('last_interaction_at')->nullable()->index();
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->unique(['pr_user_id', 'restaurant_id'], 'assist_grants_pr_restaurant_unique');
            });
        }

        if (!Schema::hasTable('assist_sessions')) {
            Schema::create('assist_sessions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('grant_id')->constrained('assist_grants')->cascadeOnDelete();
                $table->foreignId('pr_user_id')->constrained('user')->cascadeOnDelete();
                $table->foreignId('restaurant_id')->constrained('posts')->cascadeOnDelete();
                $table->timestamp('started_at');
                $table->timestamp('expires_at')->index();
                $table->timestamp('ended_at')->nullable();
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
                $table->foreignId('pr_user_id')->constrained('user')->cascadeOnDelete();
                $table->foreignId('restaurant_id')->constrained('posts')->cascadeOnDelete();
                $table->string('action', 128)->index();
                $table->string('permission', 128)->nullable()->index();
                $table->string('entity_type', 128)->nullable();
                $table->unsignedBigInteger('entity_id')->nullable();
                $table->json('metadata')->nullable();
                $table->string('ip_address', 64)->nullable();
                $table->timestamp('created_at')->nullable()->index();
            });
        }

        if (!Schema::hasTable('cafe_contacts')) {
            Schema::create('cafe_contacts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('restaurant_id')->constrained('posts')->cascadeOnDelete();
                $table->string('name');
                $table->string('role', 32)->default('staff')->index();
                $table->string('phone', 32)->nullable();
                $table->text('preferences')->nullable();
                $table->text('notes')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('user')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('pr_journal_entries')) {
            Schema::create('pr_journal_entries', function (Blueprint $table) {
                $table->id();
                $table->foreignId('pr_user_id')->constrained('user')->cascadeOnDelete();
                $table->foreignId('restaurant_id')->constrained('posts')->cascadeOnDelete();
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
                $table->foreignId('author_id')->constrained('user')->cascadeOnDelete();
                $table->foreignId('restaurant_id')->nullable()->constrained('posts')->nullOnDelete();
                $table->foreignId('shoutout_user_id')->nullable()->constrained('user')->nullOnDelete();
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
                $table->foreignId('user_id')->constrained('user')->cascadeOnDelete();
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
    }
};
