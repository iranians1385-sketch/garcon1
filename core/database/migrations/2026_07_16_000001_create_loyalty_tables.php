<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('loyalty_tiers')) {
            Schema::create('loyalty_tiers', function (Blueprint $table) {
                $table->id();
                $table->integer('restaurant_id')->index();
                $table->string('name');
                $table->unsignedBigInteger('min_spend')->default(0);
                $table->decimal('earn_multiplier', 5, 2)->default(1);
                $table->json('benefits')->nullable();
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->timestamps();

                $table->foreign('restaurant_id')->references('id')->on('posts')->onDelete('cascade');
            });
        }

        if (!Schema::hasTable('loyalty_settings')) {
            Schema::create('loyalty_settings', function (Blueprint $table) {
                $table->id();
                $table->integer('restaurant_id')->unique();
                $table->boolean('enabled')->default(true);
                $table->unsignedInteger('earn_amount')->default(10000);
                $table->unsignedInteger('earn_points')->default(1);
                $table->unsignedInteger('redeem_points')->default(100);
                $table->unsignedInteger('redeem_amount')->default(10000);
                $table->unsignedInteger('min_redeem_points')->default(100);
                $table->unsignedTinyInteger('max_redeem_percent')->default(50);
                $table->unsignedInteger('birthday_bonus_points')->default(100);
                $table->boolean('birthday_enabled')->default(true);
                $table->unsignedInteger('referral_bonus_points')->default(50);
                $table->boolean('referral_enabled')->default(true);
                $table->string('discount_priority')->default('campaign,coupon,points');
                $table->timestamps();

                $table->foreign('restaurant_id')->references('id')->on('posts')->onDelete('cascade');
            });
        }

        if (!Schema::hasTable('restaurant_customers')) {
            Schema::create('restaurant_customers', function (Blueprint $table) {
                $table->id();
                $table->integer('restaurant_id')->index();
                $table->string('phone', 20);
                $table->string('name')->nullable();
                $table->date('birthday')->nullable();
                $table->integer('points_balance')->default(0);
                $table->unsignedBigInteger('lifetime_spend')->default(0);
                $table->unsignedBigInteger('lifetime_orders')->default(0);
                $table->unsignedBigInteger('tier_id')->nullable()->index();
                $table->string('referral_code', 16)->nullable();
                $table->unsignedBigInteger('referred_by_id')->nullable()->index();
                $table->timestamp('referral_rewarded_at')->nullable();
                $table->timestamp('birthday_rewarded_at')->nullable();
                $table->timestamp('last_order_at')->nullable();
                $table->timestamps();

                $table->unique(['restaurant_id', 'phone']);
                $table->unique(['restaurant_id', 'referral_code']);
                $table->foreign('restaurant_id')->references('id')->on('posts')->onDelete('cascade');
                $table->foreign('tier_id')->references('id')->on('loyalty_tiers')->nullOnDelete();
                $table->foreign('referred_by_id')->references('id')->on('restaurant_customers')->nullOnDelete();
            });
        }

        if (!Schema::hasTable('loyalty_point_ledgers')) {
            Schema::create('loyalty_point_ledgers', function (Blueprint $table) {
                $table->id();
                $table->integer('restaurant_id')->index();
                $table->unsignedBigInteger('customer_id')->index();
                $table->integer('points');
                $table->string('type', 20);
                $table->string('reason', 40);
                $table->integer('order_id')->nullable()->index();
                $table->string('note')->nullable();
                $table->unsignedInteger('created_by')->nullable();
                $table->timestamps();

                $table->foreign('restaurant_id')->references('id')->on('posts')->onDelete('cascade');
                $table->foreign('customer_id')->references('id')->on('restaurant_customers')->onDelete('cascade');
            });
        }

        if (!Schema::hasTable('restaurant_coupons')) {
            Schema::create('restaurant_coupons', function (Blueprint $table) {
                $table->id();
                $table->integer('restaurant_id')->index();
                $table->string('code', 40);
                $table->string('type', 20)->default('percent');
                $table->unsignedInteger('value');
                $table->unsignedBigInteger('min_order')->default(0);
                $table->unsignedInteger('limit')->nullable();
                $table->unsignedInteger('used')->default(0);
                $table->unsignedInteger('per_customer_limit')->default(1);
                $table->timestamp('starts_at')->nullable();
                $table->timestamp('ends_at')->nullable();
                $table->boolean('active')->default(true);
                $table->timestamps();

                $table->unique(['restaurant_id', 'code']);
                $table->foreign('restaurant_id')->references('id')->on('posts')->onDelete('cascade');
            });
        }

        if (!Schema::hasTable('coupon_redemptions')) {
            Schema::create('coupon_redemptions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('coupon_id')->index();
                $table->unsignedBigInteger('customer_id')->nullable()->index();
                $table->integer('order_id')->nullable()->index();
                $table->unsignedInteger('discount_amount')->default(0);
                $table->timestamps();

                $table->foreign('coupon_id')->references('id')->on('restaurant_coupons')->onDelete('cascade');
                $table->foreign('customer_id')->references('id')->on('restaurant_customers')->nullOnDelete();
            });
        }

        if (!Schema::hasTable('restaurant_campaigns')) {
            Schema::create('restaurant_campaigns', function (Blueprint $table) {
                $table->id();
                $table->integer('restaurant_id')->index();
                $table->string('title');
                $table->string('type', 40);
                $table->json('rules')->nullable();
                $table->string('audience', 40)->default('all');
                $table->json('audience_rules')->nullable();
                $table->timestamp('starts_at')->nullable();
                $table->timestamp('ends_at')->nullable();
                $table->string('status', 20)->default('draft');
                $table->unsignedInteger('usage_limit')->nullable();
                $table->unsignedInteger('used_count')->default(0);
                $table->text('sms_message')->nullable();
                $table->timestamp('sms_sent_at')->nullable();
                $table->timestamps();

                $table->foreign('restaurant_id')->references('id')->on('posts')->onDelete('cascade');
            });
        }

        if (!Schema::hasTable('campaign_redemptions')) {
            Schema::create('campaign_redemptions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('campaign_id')->index();
                $table->unsignedBigInteger('customer_id')->nullable()->index();
                $table->integer('order_id')->nullable()->index();
                $table->unsignedInteger('discount_amount')->default(0);
                $table->timestamps();

                $table->foreign('campaign_id')->references('id')->on('restaurant_campaigns')->onDelete('cascade');
                $table->foreign('customer_id')->references('id')->on('restaurant_customers')->nullOnDelete();
            });
        }

        if (!Schema::hasTable('loyalty_sms_logs')) {
            Schema::create('loyalty_sms_logs', function (Blueprint $table) {
                $table->id();
                $table->integer('restaurant_id')->index();
                $table->unsignedBigInteger('campaign_id')->nullable()->index();
                $table->unsignedBigInteger('customer_id')->nullable()->index();
                $table->string('phone', 20);
                $table->text('message');
                $table->string('status', 20)->default('pending');
                $table->string('error')->nullable();
                $table->timestamps();

                $table->foreign('restaurant_id')->references('id')->on('posts')->onDelete('cascade');
            });
        }

        if (Schema::hasTable('orders')) {
            Schema::table('orders', function (Blueprint $table) {
                if (!Schema::hasColumn('orders', 'customer_id')) {
                    $table->unsignedBigInteger('customer_id')->nullable()->after('restaurant_id')->index();
                }
                if (!Schema::hasColumn('orders', 'coupon_code')) {
                    $table->string('coupon_code', 40)->nullable()->after('message');
                }
                if (!Schema::hasColumn('orders', 'discount_amount')) {
                    $table->unsignedInteger('discount_amount')->default(0)->after('coupon_code');
                }
                if (!Schema::hasColumn('orders', 'points_earned')) {
                    $table->unsignedInteger('points_earned')->default(0)->after('discount_amount');
                }
                if (!Schema::hasColumn('orders', 'points_redeemed')) {
                    $table->unsignedInteger('points_redeemed')->default(0)->after('points_earned');
                }
                if (!Schema::hasColumn('orders', 'campaign_id')) {
                    $table->unsignedBigInteger('campaign_id')->nullable()->after('points_redeemed')->index();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('orders')) {
            Schema::table('orders', function (Blueprint $table) {
                foreach (['customer_id', 'coupon_code', 'discount_amount', 'points_earned', 'points_redeemed', 'campaign_id'] as $column) {
                    if (Schema::hasColumn('orders', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }

        Schema::dropIfExists('loyalty_sms_logs');
        Schema::dropIfExists('campaign_redemptions');
        Schema::dropIfExists('restaurant_campaigns');
        Schema::dropIfExists('coupon_redemptions');
        Schema::dropIfExists('restaurant_coupons');
        Schema::dropIfExists('loyalty_point_ledgers');
        Schema::dropIfExists('restaurant_customers');
        Schema::dropIfExists('loyalty_settings');
        Schema::dropIfExists('loyalty_tiers');
    }
};
