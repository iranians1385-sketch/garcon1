<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Post;
use App\Models\SalesRepEarning;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SalesRepCommissionService
{
    public const COMMISSION_RATE_OPTION_KEY = 'sales_rep_commission_rate';

    public static function commissionRateForRep(?int $salesRepId): float
    {
        if (empty($salesRepId)) {
            return 0.0;
        }

        $stored = user_options($salesRepId, self::COMMISSION_RATE_OPTION_KEY);

        if ($stored === false || $stored === null || $stored === '') {
            return 0.0;
        }

        return max(0.0, min(100.0, (float) $stored));
    }

    public static function calculateCommissionToman(int $platformFeeToman, float $ratePercent): int
    {
        if ($platformFeeToman <= 0 || $ratePercent <= 0) {
            return 0;
        }

        return (int) floor($platformFeeToman * $ratePercent / 100);
    }

    public function creditForOrderFee(
        Post $restaurant,
        Order $order,
        int $platformFeeToman,
        string $source,
        ?int $referenceTransactionId = null
    ): void {
        if ($platformFeeToman <= 0) {
            return;
        }

        $owner = User::find($restaurant->user_id);
        if (!$owner || empty($owner->sales_rep_id)) {
            return;
        }

        $salesRepId = (int) $owner->sales_rep_id;
        $salesRep = User::find($salesRepId);
        if (!$salesRep || !$salesRep->isSalesRep()) {
            return;
        }

        $rate = self::commissionRateForRep($salesRepId);
        $commission = self::calculateCommissionToman($platformFeeToman, $rate);
        if ($commission <= 0) {
            return;
        }

        $existingQuery = SalesRepEarning::query()
            ->where('sales_rep_id', $salesRepId)
            ->where('order_id', $order->id)
            ->where('source', $source)
            ->where('commission_toman', '>', 0);

        if ($referenceTransactionId) {
            $existingQuery->where('reference_transaction_id', $referenceTransactionId);
        }

        if ($existingQuery->exists()) {
            return;
        }

        DB::transaction(function () use (
            $salesRepId,
            $owner,
            $restaurant,
            $order,
            $platformFeeToman,
            $rate,
            $commission,
            $source,
            $referenceTransactionId
        ) {
            $lockedRep = User::whereKey($salesRepId)->lockForUpdate()->first();
            if (!$lockedRep) {
                return;
            }

            SalesRepEarning::create([
                'sales_rep_id' => $salesRepId,
                'business_owner_id' => $owner->id,
                'post_id' => $restaurant->id,
                'order_id' => $order->id,
                'platform_fee_toman' => $platformFeeToman,
                'commission_rate' => $rate,
                'commission_toman' => $commission,
                'source' => $source,
                'reference_transaction_id' => $referenceTransactionId,
                'created_at' => now(),
            ]);

            $lockedRep->commission_balance = ((int) ($lockedRep->commission_balance ?? 0)) + $commission;
            $lockedRep->save();
        });
    }

    public function reverseForOrderFee(
        Post $restaurant,
        Order $order,
        int $platformFeeReversalToman,
        string $source,
        ?int $referenceTransactionId = null
    ): void {
        if ($platformFeeReversalToman <= 0) {
            return;
        }

        $owner = User::find($restaurant->user_id);
        if (!$owner || empty($owner->sales_rep_id)) {
            return;
        }

        $salesRepId = (int) $owner->sales_rep_id;
        $salesRep = User::find($salesRepId);
        if (!$salesRep || !$salesRep->isSalesRep()) {
            return;
        }

        $rate = self::commissionRateForRep($salesRepId);
        $reversalAmount = self::calculateCommissionToman($platformFeeReversalToman, $rate);
        if ($reversalAmount <= 0) {
            return;
        }

        $existingQuery = SalesRepEarning::query()
            ->where('sales_rep_id', $salesRepId)
            ->where('order_id', $order->id)
            ->where('source', $source)
            ->where('commission_toman', '<', 0);

        if ($referenceTransactionId) {
            $existingQuery->where('reference_transaction_id', $referenceTransactionId);
        }

        if ($existingQuery->exists()) {
            return;
        }

        DB::transaction(function () use (
            $salesRepId,
            $owner,
            $restaurant,
            $order,
            $platformFeeReversalToman,
            $rate,
            $reversalAmount,
            $source,
            $referenceTransactionId
        ) {
            $lockedRep = User::whereKey($salesRepId)->lockForUpdate()->first();
            if (!$lockedRep) {
                return;
            }

            SalesRepEarning::create([
                'sales_rep_id' => $salesRepId,
                'business_owner_id' => $owner->id,
                'post_id' => $restaurant->id,
                'order_id' => $order->id,
                'platform_fee_toman' => $platformFeeReversalToman,
                'commission_rate' => $rate,
                'commission_toman' => -$reversalAmount,
                'source' => $source,
                'reference_transaction_id' => $referenceTransactionId,
                'created_at' => now(),
            ]);

            $newBalance = ((int) ($lockedRep->commission_balance ?? 0)) - $reversalAmount;
            if ($newBalance < 0) {
                Log::warning('Sales rep commission balance went negative on reversal', [
                    'sales_rep_id' => $salesRepId,
                    'order_id' => $order->id,
                    'reversal_amount' => $reversalAmount,
                ]);
            }

            $lockedRep->commission_balance = max(0, $newBalance);
            $lockedRep->save();
        });
    }

    public function syncCounterOrderFeeDelta(
        Post $restaurant,
        Order $order,
        int $feeDeltaToman,
        ?int $referenceTransactionId = null
    ): void {
        if ($feeDeltaToman > 0) {
            $this->creditForOrderFee($restaurant, $order, $feeDeltaToman, 'counter', $referenceTransactionId);
            return;
        }

        if ($feeDeltaToman < 0) {
            $this->reverseForOrderFee($restaurant, $order, abs($feeDeltaToman), 'counter', $referenceTransactionId);
        }
    }
}
