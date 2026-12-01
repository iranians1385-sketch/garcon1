<?php

namespace App\Services\Loyalty;

use App\Models\LoyaltySetting;
use App\Models\Order;
use App\Models\RestaurantCustomer;
use Illuminate\Support\Str;
use Morilog\Jalali\Jalalian;

class CustomerService
{
    public function __construct(
        private TierService $tierService,
    ) {
    }

    public function upsertFromOrder(Order $order, ?string $referralCode = null, ?string $birthday = null): ?RestaurantCustomer
    {
        $phone = normalize_iranian_mobile($order->phone_number);
        if (!$phone || !$order->restaurant_id) {
            return null;
        }

        $customer = RestaurantCustomer::firstOrNew([
            'restaurant_id' => $order->restaurant_id,
            'phone' => $phone,
        ]);

        if (!$customer->exists) {
            $customer->referral_code = $this->generateReferralCode($order->restaurant_id);
            if ($referralCode) {
                $referrer = RestaurantCustomer::where('restaurant_id', $order->restaurant_id)
                    ->where('referral_code', strtoupper(trim($referralCode)))
                    ->first();
                if ($referrer && (!$customer->exists || $referrer->id !== $customer->id)) {
                    $customer->referred_by_id = $referrer->id;
                }
            }
        }

        if ($order->customer_name) {
            $customer->name = $order->customer_name;
        }

        if ($order->type === 'delivery' && !empty($order->address)) {
            $customer->delivery_address = $order->address;
            if (!empty($order->delivery_lat)) {
                $customer->delivery_lat = $order->delivery_lat;
            }
            if (!empty($order->delivery_lng)) {
                $customer->delivery_lng = $order->delivery_lng;
            }
        }

        if ($birthday && !$customer->birthday) {
            $customer->birthday = $birthday;
        }

        $customer->last_order_at = $order->created_at ?: now();
        $customer->save();

        $this->ensureDefaultSettings((int) $order->restaurant_id);
        $this->tierService->recalculate($customer->fresh());

        return $customer->fresh(['tier']);
    }

    /**
     * Build a stored Gregorian birthday from Jalali month/day only.
     * Uses Jalali leap year 1399 so Esfand 30 is valid.
     */
    public function birthdayFromMonthDay(?int $month, ?int $day): ?string
    {
        if (!$month || !$day) {
            return null;
        }

        if ($month < 1 || $month > 12 || $day < 1 || $day > 31) {
            return null;
        }

        try {
            $jalali = new Jalalian(1399, $month, $day);

            return $jalali->toCarbon()->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }

    public function findByPhone(int $restaurantId, ?string $phone): ?RestaurantCustomer
    {
        $normalized = normalize_iranian_mobile($phone);
        if (!$normalized) {
            return null;
        }

        return RestaurantCustomer::where('restaurant_id', $restaurantId)
            ->where('phone', $normalized)
            ->with('tier')
            ->first();
    }

    public function ensureDefaultSettings(int $restaurantId): LoyaltySetting
    {
        $settings = LoyaltySetting::firstOrCreate(
            ['restaurant_id' => $restaurantId],
            []
        );

        if (!\App\Models\LoyaltyTier::where('restaurant_id', $restaurantId)->exists()) {
            $defaults = [
                ['name' => 'برنزی', 'min_points' => 0, 'earn_multiplier' => 1, 'sort_order' => 1],
                ['name' => 'نقره‌ای', 'min_points' => 200, 'earn_multiplier' => 1.25, 'sort_order' => 2],
                ['name' => 'طلایی', 'min_points' => 500, 'earn_multiplier' => 1.5, 'sort_order' => 3],
            ];
            foreach ($defaults as $tier) {
                \App\Models\LoyaltyTier::create(array_merge($tier, ['restaurant_id' => $restaurantId]));
            }
        }

        return $settings;
    }

    public function generateReferralCode(int $restaurantId): string
    {
        do {
            $code = strtoupper(Str::random(8));
        } while (
            RestaurantCustomer::where('restaurant_id', $restaurantId)
                ->where('referral_code', $code)
                ->exists()
        );

        return $code;
    }

    public function syncFromHistoricalOrders(int $restaurantId): int
    {
        $count = 0;
        Order::where('restaurant_id', $restaurantId)
            ->whereNotNull('phone_number')
            ->where('phone_number', '!=', '')
            ->orderBy('id')
            ->chunkById(200, function ($orders) use (&$count) {
                foreach ($orders as $order) {
                    $customer = $this->upsertFromOrder($order);
                    if ($customer) {
                        if (!$order->customer_id) {
                            $order->customer_id = $customer->id;
                            $order->save();
                        }
                        $count++;
                    }
                }
            });

        return $count;
    }

    /**
     * Suggest past guests for staff POS autofill (name / phone).
     * Merges loyalty customers with historical order guest fields.
     *
     * @return array<int, array{name: ?string, phone: ?string, source: string}>
     */
    public function suggestForOrder(int $restaurantId, string $query, int $limit = 8): array
    {
        $raw = trim($query);
        $normalized = to_english_digits($raw);
        if (mb_strlen($normalized) < 2) {
            return [];
        }

        $limit = max(1, min(15, $limit));
        $like = '%' . addcslashes($normalized, '%_\\') . '%';
        $digitQuery = preg_replace('/\D+/', '', $normalized) ?: '';
        $phoneLike = strlen($digitQuery) >= 2
            ? '%' . addcslashes($digitQuery, '%_\\') . '%'
            : null;

        $byKey = [];

        $loyalty = RestaurantCustomer::query()
            ->where('restaurant_id', $restaurantId)
            ->where(function ($q) use ($like, $phoneLike) {
                $q->where('name', 'like', $like);
                if ($phoneLike) {
                    $q->orWhere('phone', 'like', $phoneLike);
                } else {
                    $q->orWhere('phone', 'like', $like);
                }
            })
            ->orderByDesc('last_order_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get(['name', 'phone', 'last_order_at']);

        foreach ($loyalty as $row) {
            $this->pushSuggestRow($byKey, $row->name, $row->phone, 'loyalty');
        }

        if (count($byKey) < $limit) {
            $orders = Order::query()
                ->where('restaurant_id', $restaurantId)
                ->where(function ($q) use ($like, $phoneLike) {
                    $q->where('customer_name', 'like', $like);
                    if ($phoneLike) {
                        $q->orWhere('phone_number', 'like', $phoneLike);
                    } else {
                        $q->orWhere('phone_number', 'like', $like);
                    }
                })
                ->where(function ($q) {
                    $q->where(function ($inner) {
                        $inner->whereNotNull('customer_name')->where('customer_name', '!=', '');
                    })->orWhere(function ($inner) {
                        $inner->whereNotNull('phone_number')->where('phone_number', '!=', '');
                    });
                })
                ->orderByDesc('id')
                ->limit($limit * 4)
                ->get(['customer_name', 'phone_number']);

            foreach ($orders as $order) {
                $this->pushSuggestRow($byKey, $order->customer_name, $order->phone_number, 'order');
                if (count($byKey) >= $limit) {
                    break;
                }
            }
        }

        return array_values(array_slice($byKey, 0, $limit));
    }

    /**
     * @param  array<string, array{name: ?string, phone: ?string, source: string}>  $byKey
     */
    private function pushSuggestRow(array &$byKey, ?string $name, ?string $phone, string $source): void
    {
        $name = trim((string) $name) ?: null;
        $phoneRaw = trim((string) $phone) ?: null;
        $phone = $phoneRaw ? (normalize_iranian_mobile($phoneRaw) ?: $phoneRaw) : null;

        if (!$name && !$phone) {
            return;
        }

        $key = $phone ?: ('n:' . mb_strtolower($name));
        if (isset($byKey[$key])) {
            if (!$byKey[$key]['name'] && $name) {
                $byKey[$key]['name'] = $name;
            }
            if (!$byKey[$key]['phone'] && $phone) {
                $byKey[$key]['phone'] = $phone;
            }

            return;
        }

        $byKey[$key] = [
            'name' => $name,
            'phone' => $phone,
            'source' => $source,
        ];
    }
}
