<?php

namespace App\Services\Loyalty;

use App\Models\LoyaltyPointLedger;
use App\Models\LoyaltySetting;
use App\Models\Order;
use App\Models\RestaurantCustomer;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PointsService
{
    public function __construct(
        private TierService $tierService,
        private CustomerService $customerService,
    ) {
    }

    public function credit(
        RestaurantCustomer $customer,
        int $points,
        string $reason,
        ?int $orderId = null,
        ?string $note = null,
        ?int $createdBy = null
    ): LoyaltyPointLedger {
        if ($points <= 0) {
            throw new InvalidArgumentException('Points must be positive.');
        }

        $ledger = DB::transaction(function () use ($customer, $points, $reason, $orderId, $note, $createdBy) {
            $customer = RestaurantCustomer::whereKey($customer->id)->lockForUpdate()->firstOrFail();
            $customer->points_balance += $points;
            // Every credit counts towards lifetime points (tier basis).
            $customer->lifetime_points = (int) $customer->lifetime_points + $points;
            $customer->save();

            return LoyaltyPointLedger::create([
                'restaurant_id' => $customer->restaurant_id,
                'customer_id' => $customer->id,
                'points' => $points,
                'type' => 'credit',
                'reason' => $reason,
                'order_id' => $orderId,
                'note' => $note,
                'created_by' => $createdBy,
            ]);
        });

        $this->refreshTier($customer);

        return $ledger;
    }

    public function debit(
        RestaurantCustomer $customer,
        int $points,
        string $reason,
        ?int $orderId = null,
        ?string $note = null,
        ?int $createdBy = null
    ): LoyaltyPointLedger {
        if ($points <= 0) {
            throw new InvalidArgumentException('Points must be positive.');
        }

        $ledger = DB::transaction(function () use ($customer, $points, $reason, $orderId, $note, $createdBy) {
            $customer = RestaurantCustomer::whereKey($customer->id)->lockForUpdate()->firstOrFail();
            if ($customer->points_balance < $points) {
                throw new InvalidArgumentException('امتیاز کافی نیست.');
            }
            $customer->points_balance -= $points;
            // Redeeming never demotes; only a manual correction lowers lifetime points.
            if ($reason === 'manual') {
                $customer->lifetime_points = max(0, (int) $customer->lifetime_points - $points);
            }
            $customer->save();

            return LoyaltyPointLedger::create([
                'restaurant_id' => $customer->restaurant_id,
                'customer_id' => $customer->id,
                'points' => -$points,
                'type' => 'debit',
                'reason' => $reason,
                'order_id' => $orderId,
                'note' => $note,
                'created_by' => $createdBy,
            ]);
        });

        $this->refreshTier($customer);

        return $ledger;
    }

    private function refreshTier(RestaurantCustomer $customer): void
    {
        $fresh = RestaurantCustomer::find($customer->id);
        if ($fresh) {
            $this->tierService->recalculate($fresh);
        }
    }

    public function adjustManual(RestaurantCustomer $customer, int $delta, string $note, ?int $createdBy = null): LoyaltyPointLedger
    {
        if ($delta === 0) {
            throw new InvalidArgumentException('مقدار تغییر نمی‌تواند صفر باشد.');
        }

        return $delta > 0
            ? $this->credit($customer, $delta, 'manual', null, $note, $createdBy)
            : $this->debit($customer, abs($delta), 'manual', null, $note, $createdBy);
    }

    public function calculateEarnPoints(Order $order, LoyaltySetting $settings, float $multiplier = 1.0, float $campaignMultiplier = 1.0): int
    {
        if (!$settings->enabled || $settings->earn_amount <= 0 || $settings->earn_points <= 0) {
            return 0;
        }

        $amount = max(0, (int) ($order->price ?? 0) - (int) ($order->discount_amount ?? 0));
        if ($amount <= 0 && $order->relationLoaded('items')) {
            $amount = (int) $order->items->sum(fn ($item) => (int) $item->price * (int) $item->quantity);
        } elseif ($amount <= 0) {
            $amount = (int) $order->items()->get()->sum(fn ($item) => (int) $item->price * (int) $item->quantity);
        }

        $base = (int) floor(($amount / $settings->earn_amount) * $settings->earn_points);
        return (int) floor($base * $multiplier * $campaignMultiplier);
    }

    public function pointsToMoney(int $points, LoyaltySetting $settings): int
    {
        if ($points <= 0 || $settings->redeem_points <= 0) {
            return 0;
        }

        return (int) floor(($points / $settings->redeem_points) * $settings->redeem_amount);
    }

    public function moneyToPoints(int $amount, LoyaltySetting $settings): int
    {
        if ($amount <= 0 || $settings->redeem_amount <= 0) {
            return 0;
        }

        return (int) floor(($amount / $settings->redeem_amount) * $settings->redeem_points);
    }

    public function earnForOrder(Order $order, float $campaignMultiplier = 1.0): int
    {
        if (!$order->phone_number || $order->status === 'cancelled') {
            return 0;
        }

        $settings = $this->customerService->ensureDefaultSettings((int) $order->restaurant_id);
        if (!$settings->enabled) {
            return 0;
        }

        $customer = $this->customerService->upsertFromOrder($order);
        if (!$customer) {
            return 0;
        }

        $already = LoyaltyPointLedger::where('order_id', $order->id)
            ->where('reason', 'order_earn')
            ->exists();
        if ($already) {
            return (int) $order->points_earned;
        }

        $multiplier = (float) ($customer->tier?->earn_multiplier ?: 1);
        $points = $this->calculateEarnPoints($order, $settings, $multiplier, $campaignMultiplier);
        if ($points <= 0) {
            return 0;
        }

        $this->credit($customer, $points, 'order_earn', $order->id);
        $spend = max(0, (int) ($order->price ?? 0) - (int) ($order->discount_amount ?? 0));
        $customer->lifetime_spend = (int) $customer->lifetime_spend + $spend;
        $customer->lifetime_orders = (int) $customer->lifetime_orders + 1;
        $customer->last_order_at = $order->created_at ?: now();
        $order->customer_id = $customer->id;
        $order->points_earned = $points;
        $order->save();
        $customer->save();

        $this->tierService->recalculate($customer->fresh());
        $this->maybeRewardReferral($customer, $settings);

        return $points;
    }

    public function maybeRewardReferral(RestaurantCustomer $customer, LoyaltySetting $settings): void
    {
        if (!$settings->referral_enabled || !$customer->referred_by_id || $customer->referral_rewarded_at) {
            return;
        }

        if ((int) $customer->lifetime_orders < 1) {
            return;
        }

        $referrer = RestaurantCustomer::find($customer->referred_by_id);
        if (!$referrer || $settings->referral_bonus_points <= 0) {
            return;
        }

        $this->credit($referrer, (int) $settings->referral_bonus_points, 'referral', null, 'پاداش معرفی مشتری');
        $this->credit($customer, (int) $settings->referral_bonus_points, 'referral', null, 'پاداش عضویت با کد معرف');
        $customer->referral_rewarded_at = now();
        $customer->save();
    }
}
