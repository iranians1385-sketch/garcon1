<?php

namespace App\Services\Loyalty;

use App\Models\LoyaltyPointLedger;
use App\Models\LoyaltyTier;
use App\Models\RestaurantCustomer;
use Illuminate\Support\Collection;

/**
 * Membership tiers are based on LIFETIME EARNED POINTS (restaurant_customers.lifetime_points),
 * not on purchase amount and not on the spendable balance. Redeeming points never demotes a
 * customer; a negative manual adjustment (owner correction) does reduce lifetime points.
 */
class TierService
{
    public function recalculate(RestaurantCustomer $customer): ?LoyaltyTier
    {
        // Owner set the level manually: keep it until switched back to automatic.
        if ($customer->tier_locked) {
            return $customer->tier_id ? LoyaltyTier::find($customer->tier_id) : null;
        }

        $tier = self::pickTier(
            $this->tiersFor((int) $customer->restaurant_id),
            (int) $customer->lifetime_points
        );

        $customer->tier_id = $tier?->id;
        if ($customer->isDirty('tier_id')) {
            $customer->save();
        }

        return $tier;
    }

    /** Highest tier whose min_points threshold the given lifetime points reach. */
    public static function pickTier(Collection $tiers, int $lifetimePoints): ?LoyaltyTier
    {
        return $tiers
            ->filter(fn (LoyaltyTier $t) => (int) $t->min_points <= $lifetimePoints)
            ->sort(fn ($a, $b) => [(int) $b->min_points, (int) $b->sort_order] <=> [(int) $a->min_points, (int) $a->sort_order])
            ->first();
    }

    public function tiersFor(int $restaurantId): Collection
    {
        return LoyaltyTier::where('restaurant_id', $restaurantId)->get();
    }

    /**
     * Ledger rows that count towards lifetime points: every credit (orders, birthday, referral,
     * manual +) plus manual debits (corrections). Redemptions (checkout debits) are excluded.
     */
    public static function lifetimeLedgerQuery()
    {
        return LoyaltyPointLedger::query()->where(function ($q) {
            $q->where('type', 'credit')->orWhere('reason', 'manual');
        });
    }

    /**
     * Rebuild lifetime_points from the ledger (optional) and recalculate tiers for all
     * non-locked customers. Chunked and idempotent: safe to run any number of times.
     *
     * @return array{customers:int, points_updated:int, tiers_changed:int}
     */
    public function recalculateAll(?int $restaurantId = null, bool $rebuildPoints = true, int $chunk = 500): array
    {
        $stats = ['customers' => 0, 'points_updated' => 0, 'tiers_changed' => 0];
        $tierCache = [];

        $query = RestaurantCustomer::query()->select(['id', 'restaurant_id', 'lifetime_points', 'tier_id', 'tier_locked']);
        if ($restaurantId) {
            $query->where('restaurant_id', $restaurantId);
        }

        $query->chunkById($chunk, function ($customers) use (&$stats, &$tierCache, $rebuildPoints) {
            $sums = [];
            if ($rebuildPoints) {
                $sums = self::lifetimeLedgerQuery()
                    ->whereIn('customer_id', $customers->pluck('id'))
                    ->groupBy('customer_id')
                    ->selectRaw('customer_id, SUM(points) as total')
                    ->pluck('total', 'customer_id');
            }

            foreach ($customers as $customer) {
                $stats['customers']++;
                $changes = [];

                if ($rebuildPoints) {
                    $points = max(0, (int) ($sums[$customer->id] ?? 0));
                    if ($points !== (int) $customer->lifetime_points) {
                        $changes['lifetime_points'] = $points;
                        $stats['points_updated']++;
                    }
                    $customer->lifetime_points = $points;
                }

                if (!$customer->tier_locked) {
                    $rid = (int) $customer->restaurant_id;
                    $tierCache[$rid] ??= $this->tiersFor($rid);
                    $tierId = self::pickTier($tierCache[$rid], (int) $customer->lifetime_points)?->id;
                    if ((int) $tierId !== (int) $customer->tier_id) {
                        $changes['tier_id'] = $tierId;
                        $stats['tiers_changed']++;
                    }
                }

                if ($changes) {
                    RestaurantCustomer::whereKey($customer->id)->update($changes);
                }
            }
        });

        return $stats;
    }
}