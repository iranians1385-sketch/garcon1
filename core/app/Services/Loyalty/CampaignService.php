<?php

namespace App\Services\Loyalty;

use App\Jobs\SendLoyaltySmsCampaignJob;
use App\Models\CampaignRedemption;
use App\Models\RestaurantCampaign;
use App\Models\RestaurantCustomer;
use Illuminate\Support\Collection;

class CampaignService
{
    public function activeDiscountCampaigns(int $restaurantId): Collection
    {
        return RestaurantCampaign::where('restaurant_id', $restaurantId)
            ->whereIn('type', [
                RestaurantCampaign::TYPE_PERCENT,
                RestaurantCampaign::TYPE_FIXED,
                RestaurantCampaign::TYPE_BXGY,
            ])
            ->where('status', 'active')
            ->get()
            ->filter(fn (RestaurantCampaign $c) => $c->isActiveNow())
            ->values();
    }

    public function activePointsMultiplier(int $restaurantId): float
    {
        $campaign = RestaurantCampaign::where('restaurant_id', $restaurantId)
            ->where('type', RestaurantCampaign::TYPE_POINTS_MULTIPLIER)
            ->where('status', 'active')
            ->get()
            ->first(fn (RestaurantCampaign $c) => $c->isActiveNow());

        if (!$campaign) {
            return 1.0;
        }

        return (float) ($campaign->rules['multiplier'] ?? 1);
    }

    public function customerMatchesAudience(RestaurantCampaign $campaign, ?RestaurantCustomer $customer): bool
    {
        $audience = $campaign->audience ?: 'all';
        if ($audience === 'all') {
            return true;
        }

        if (!$customer) {
            return $audience === 'all';
        }

        $rules = $campaign->audience_rules ?? [];

        if ($audience === 'tier') {
            $tierIds = $rules['tier_ids'] ?? [];
            return in_array((int) $customer->tier_id, array_map('intval', $tierIds), true);
        }

        if ($audience === 'recent') {
            $days = (int) ($rules['days'] ?? 30);
            return $customer->last_order_at && $customer->last_order_at->gte(now()->subDays($days));
        }

        if ($audience === 'inactive') {
            $days = (int) ($rules['days'] ?? 30);
            return !$customer->last_order_at || $customer->last_order_at->lt(now()->subDays($days));
        }

        if ($audience === 'selected') {
            $ids = array_map('intval', $rules['customer_ids'] ?? []);
            return in_array((int) $customer->id, $ids, true);
        }

        return true;
    }

    /**
     * @param  array<int, array{price?:int|float, quantity?:int, id?:int}>  $cartItems
     */
    public function bestCartDiscount(int $restaurantId, int $subtotal, array $cartItems = [], ?RestaurantCustomer $customer = null): array
    {
        $best = [
            'campaign_id' => null,
            'discount' => 0,
            'title' => null,
            'type' => null,
        ];

        foreach ($this->activeDiscountCampaigns($restaurantId) as $campaign) {
            if (!$this->customerMatchesAudience($campaign, $customer)) {
                continue;
            }

            $discount = $this->calculateCampaignDiscount($campaign, $subtotal, $cartItems);
            if ($discount > $best['discount']) {
                $best = [
                    'campaign_id' => $campaign->id,
                    'discount' => $discount,
                    'title' => $campaign->title,
                    'type' => $campaign->type,
                ];
            }
        }

        return $best;
    }

    /**
     * @param  array<int, array{price?:int|float, quantity?:int}>  $cartItems
     */
    public function calculateCampaignDiscount(RestaurantCampaign $campaign, int $subtotal, array $cartItems = []): int
    {
        $rules = $campaign->rules ?? [];

        if ($campaign->type === RestaurantCampaign::TYPE_PERCENT) {
            $percent = (int) ($rules['percent'] ?? 0);
            $minOrder = (int) ($rules['min_order'] ?? 0);
            if ($subtotal < $minOrder || $percent <= 0) {
                return 0;
            }
            return (int) floor($subtotal * $percent / 100);
        }

        if ($campaign->type === RestaurantCampaign::TYPE_FIXED) {
            $value = (int) ($rules['amount'] ?? 0);
            $minOrder = (int) ($rules['min_order'] ?? 0);
            if ($subtotal < $minOrder || $value <= 0) {
                return 0;
            }
            return min($subtotal, $value);
        }

        if ($campaign->type === RestaurantCampaign::TYPE_BXGY) {
            $buy = max(1, (int) ($rules['buy'] ?? 2));
            $get = max(1, (int) ($rules['get'] ?? 1));
            $prices = [];
            foreach ($cartItems as $item) {
                $qty = max(1, (int) ($item['quantity'] ?? 1));
                $price = (int) ($item['price'] ?? 0);
                for ($i = 0; $i < $qty; $i++) {
                    $prices[] = $price;
                }
            }
            if (count($prices) < $buy + $get) {
                // treat as every buy+get group: cheapest get items free
            }
            sort($prices);
            $group = $buy + $get;
            $freeCount = (int) floor(count($prices) / $group) * $get;
            if ($freeCount <= 0) {
                return 0;
            }
            return (int) array_sum(array_slice($prices, 0, $freeCount));
        }

        return 0;
    }

    public function redeem(RestaurantCampaign $campaign, ?RestaurantCustomer $customer, ?int $orderId, int $discount): void
    {
        CampaignRedemption::create([
            'campaign_id' => $campaign->id,
            'customer_id' => $customer?->id,
            'order_id' => $orderId,
            'discount_amount' => $discount,
        ]);
        $campaign->increment('used_count');
    }

    public function audienceCustomers(RestaurantCampaign $campaign): Collection
    {
        $query = RestaurantCustomer::where('restaurant_id', $campaign->restaurant_id);

        if ($campaign->audience === 'tier') {
            $tierIds = $campaign->audience_rules['tier_ids'] ?? [];
            $query->whereIn('tier_id', $tierIds);
        } elseif ($campaign->audience === 'recent') {
            $days = (int) ($campaign->audience_rules['days'] ?? 30);
            $query->where('last_order_at', '>=', now()->subDays($days));
        } elseif ($campaign->audience === 'inactive') {
            $days = (int) ($campaign->audience_rules['days'] ?? 30);
            $query->where(function ($q) use ($days) {
                $q->whereNull('last_order_at')
                    ->orWhere('last_order_at', '<', now()->subDays($days));
            });
        } elseif ($campaign->audience === 'selected') {
            $ids = collect($campaign->audience_rules['customer_ids'] ?? [])
                ->map(fn ($id) => (int) $id)
                ->filter(fn ($id) => $id > 0)
                ->unique()
                ->values()
                ->all();
            if ($ids === []) {
                return collect();
            }
            $query->whereIn('id', $ids);
        }

        return $query->get();
    }

    public function dispatchSms(RestaurantCampaign $campaign): void
    {
        SendLoyaltySmsCampaignJob::dispatch($campaign->id);
    }
}
