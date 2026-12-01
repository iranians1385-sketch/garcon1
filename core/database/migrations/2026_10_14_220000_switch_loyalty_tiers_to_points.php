<?php

use App\Services\Loyalty\TierService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tiers become point-based.
 *  - loyalty_tiers.min_points (new). Existing toman thresholds (min_spend, kept untouched) are
 *    converted with each venue's OWN earn rate: min_points = floor(min_spend * earn_points / earn_amount),
 *    i.e. the base points a customer earns by spending that amount. Only rows without min_points are filled.
 *  - restaurant_customers.lifetime_points (new) = credits + manual corrections from the points ledger
 *    (redemptions excluded).
 *  - All non-locked customers are re-placed (chunked, idempotent). tier_locked customers keep their tier.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('loyalty_tiers', 'min_points')) {
            Schema::table('loyalty_tiers', function (Blueprint $table) {
                $table->unsignedBigInteger('min_points')->nullable()->after('min_spend');
            });
        }

        if (!Schema::hasColumn('restaurant_customers', 'lifetime_points')) {
            Schema::table('restaurant_customers', function (Blueprint $table) {
                $table->unsignedBigInteger('lifetime_points')->default(0)->after('points_balance');
            });
        }

        $rates = DB::table('loyalty_settings')->get(['restaurant_id', 'earn_amount', 'earn_points'])->keyBy('restaurant_id');

        DB::table('loyalty_tiers')->whereNull('min_points')->orderBy('id')->chunkById(500, function ($tiers) use ($rates) {
            foreach ($tiers as $tier) {
                $rate = $rates[$tier->restaurant_id] ?? null;
                $amount = max(1, (int) ($rate->earn_amount ?? 10000));
                $points = max(1, (int) ($rate->earn_points ?? 1));
                DB::table('loyalty_tiers')->where('id', $tier->id)->update([
                    'min_points' => (int) floor(((int) $tier->min_spend) * $points / $amount),
                ]);
            }
        });

        $stats = app(TierService::class)->recalculateAll(null, true);
        if (app()->runningInConsole()) {
            echo sprintf("    loyalty tiers -> points: %d customers, %d lifetime totals set, %d tiers changed\n",
                $stats['customers'], $stats['points_updated'], $stats['tiers_changed']);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('restaurant_customers', 'lifetime_points')) {
            Schema::table('restaurant_customers', fn (Blueprint $table) => $table->dropColumn('lifetime_points'));
        }
        if (Schema::hasColumn('loyalty_tiers', 'min_points')) {
            Schema::table('loyalty_tiers', fn (Blueprint $table) => $table->dropColumn('min_points'));
        }
    }
};