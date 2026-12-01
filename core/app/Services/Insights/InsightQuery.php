<?php

namespace App\Services\Insights;

use App\Models\GrowthAction;
use App\Models\Menu;
use App\Models\Order;
use App\Models\Post;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class InsightQuery
{
    public function __construct(
        protected InsightRevenue $revenue
    ) {
    }

    /**
     * @return array{
     *     restaurant: Post,
     *     report_date: string,
     *     orders: Collection<int, Order>,
     *     previous_actions: Collection<int, GrowthAction>,
     *     customer_stats: array{new: int, returning: int, at_risk: array<int, array<string, mixed>>},
     *     counter_today: int,
     *     paid_today: int,
     *     cancelled_today: int,
     *     unpaid_today: int,
     *     unsold_menus: array<int, array<string, mixed>>
     * }
     */
    public function gather(int $restaurantId, string $reportDate): array
    {
        $restaurant = Post::query()->findOrFail($restaurantId);
        $end = Carbon::parse($reportDate)->startOfDay();
        $windowStart = $end->copy()->subDays(59)->toDateString();
        $endDate = $end->toDateString();

        $orders = Order::query()
            ->where('restaurant_id', $restaurantId)
            ->whereDate('created_at', '>=', $windowStart)
            ->whereDate('created_at', '<=', $endDate)
            ->with(['items.menu.category'])
            ->orderBy('created_at')
            ->get()
            ->filter(fn (Order $order) => $this->revenue->isEligible($order))
            ->values();

        $previousActions = GrowthAction::query()
            ->where('restaurant_id', $restaurantId)
            ->where('insight_date', '<=', $endDate)
            ->orderByDesc('insight_date')
            ->orderByDesc('id')
            ->limit(20)
            ->get();

        return [
            'restaurant' => $restaurant,
            'report_date' => $endDate,
            'orders' => $orders,
            'previous_actions' => $previousActions,
            'customer_stats' => $this->customerStats($restaurantId, $endDate, $orders),
            'counter_today' => $this->counterPaidCount($orders, $endDate),
            'paid_today' => $orders->filter(fn (Order $order) => $this->orderDate($order) === $endDate)->count(),
            'cancelled_today' => $this->statusCountToday($restaurantId, $endDate, 'cancelled'),
            'unpaid_today' => $this->unpaidCountToday($restaurantId, $endDate),
            'unsold_menus' => $this->unsoldActiveMenus($restaurantId, $orders),
            'tracked_menus' => $this->trackedMenus($restaurantId),
        ];
    }

    /**
     * @param  Collection<int, Order>  $windowOrders
     * @return array{new: int, returning: int, at_risk: array<int, array<string, mixed>>}
     */
    protected function customerStats(int $restaurantId, string $reportDate, Collection $windowOrders): array
    {
        $todayOrders = $windowOrders->filter(fn (Order $order) => $this->orderDate($order) === $reportDate);
        $todayPhones = $todayOrders
            ->pluck('phone_number')
            ->filter()
            ->map(fn ($phone) => $this->normalizePhone((string) $phone))
            ->unique()
            ->values();

        $new = 0;
        $returning = 0;

        foreach ($todayPhones as $phone) {
            $firstPaid = Order::query()
                ->where('restaurant_id', $restaurantId)
                ->where('phone_number', $phone)
                ->where('is_paid', 1)
                ->whereNotIn('status', ['cancelled', 'unpaid'])
                ->orderBy('created_at')
                ->orderBy('id')
                ->first();

            if ($firstPaid && $this->orderDate($firstPaid) === $reportDate) {
                $new++;
            } else {
                $returning++;
            }
        }

        $atRisk = [];
        $multiplier = (float) config('growth_insights.at_risk_interval_multiplier', 1.5);
        $minDays = (int) config('growth_insights.at_risk_min_days', 7);
        $fallbackMin = (int) config('growth_insights.at_risk_fallback_min_days', 14);
        $fallbackMax = (int) config('growth_insights.at_risk_fallback_max_days', 30);

        $visitsByPhone = [];
        foreach ($windowOrders as $order) {
            $phone = $this->normalizePhone((string) ($order->phone_number ?? ''));
            if ($phone === '') {
                continue;
            }
            $visitsByPhone[$phone][] = $this->orderDate($order);
        }

        $latestByPhone = Order::query()
            ->where('restaurant_id', $restaurantId)
            ->where('is_paid', 1)
            ->whereNotIn('status', ['cancelled', 'unpaid'])
            ->whereNotNull('phone_number')
            ->where('phone_number', '!=', '')
            ->selectRaw('phone_number, MAX(created_at) as last_at, SUM(price) as lifetime_spend, COUNT(*) as visit_count')
            ->groupBy('phone_number')
            ->get();

        $spendValues = [];
        $regular = 0;
        $dormant = 0;

        foreach ($latestByPhone as $row) {
            $phone = $this->normalizePhone((string) $row->phone_number);
            $lastDate = Carbon::parse($row->last_at)->toDateString();
            $lastVisitDays = Carbon::parse($reportDate)->diffInDays(Carbon::parse($lastDate));
            $lifetime = (int) round((float) $row->lifetime_spend);
            $spendValues[] = $lifetime;
            $visitCount = (int) $row->visit_count;
            if ($visitCount >= 3 && $lastVisitDays <= 30) {
                $regular++;
            }
            if ($lastVisitDays > 45) {
                $dormant++;
            }

            $dates = array_values(array_unique($visitsByPhone[$phone] ?? []));
            sort($dates);
            $expected = null;
            $strength = 'low';
            $isRisk = false;

            if (count($dates) >= 3) {
                $intervals = [];
                for ($i = 1; $i < count($dates); $i++) {
                    $intervals[] = Carbon::parse($dates[$i])->diffInDays(Carbon::parse($dates[$i - 1]));
                }
                sort($intervals);
                $expected = $intervals[(int) floor((count($intervals) - 1) / 2)];
                $strength = Evidence::strength(count($dates));
                $isRisk = $lastVisitDays >= $minDays && $lastVisitDays >= ($expected * $multiplier);
            } else {
                $isRisk = $lastDate >= Carbon::parse($reportDate)->subDays($fallbackMax)->toDateString()
                    && $lastDate <= Carbon::parse($reportDate)->subDays($fallbackMin)->toDateString();
            }

            if (!$isRisk) {
                continue;
            }

            $atRisk[] = [
                'id' => substr(hash('sha256', $phone), 0, 12),
                'phone_tail' => substr($phone, -4),
                'last_visit_days' => $lastVisitDays,
                'expected_visit_interval_days' => $expected,
                'visit_count' => $visitCount,
                'lifetime_spend' => $lifetime,
                'risk_score' => $expected
                    ? round(min(1, $lastVisitDays / max(1, $expected * $multiplier)), 2)
                    : 0.5,
                'evidence_strength' => $strength,
            ];
        }

        usort($atRisk, fn ($a, $b) => $b['lifetime_spend'] <=> $a['lifetime_spend']);

        $identified = $todayPhones->count();
        $repeatRate = $identified > 0 ? round(($returning / $identified) * 100, 1) : null;
        sort($spendValues);
        $medianLtv = 0;
        if ($spendValues) {
            $mid = (int) floor((count($spendValues) - 1) / 2);
            $medianLtv = $spendValues[$mid];
        }

        return [
            'new' => $new,
            'returning' => $returning,
            'at_risk' => array_slice($atRisk, 0, 8),
            'segments' => [
                'new' => $new,
                'returning' => $returning,
                'regular' => $regular,
                'at_risk' => count($atRisk),
                'dormant' => $dormant,
            ],
            'frequency' => [
                'at_risk_model' => 'behavior_relative_with_fallback_14_30',
                'sample_size' => $latestByPhone->count(),
                'evidence_strength' => Evidence::strength($latestByPhone->count()),
            ],
            'ltv' => [
                'median_lifetime_spend' => $medianLtv,
                'basis' => 'sum of orders.price for paid non-cancelled orders',
                'sample_size' => count($spendValues),
            ],
            'retention' => [
                'repeat_rate_today_pct' => $repeatRate,
                'identified_customers_today' => $identified,
                'status' => $identified > 0 ? 'ok' : 'insufficient_data',
            ],
        ];
    }

    /**
     * @param  Collection<int, Order>  $orders
     */
    protected function counterPaidCount(Collection $orders, string $reportDate): int
    {
        $today = $orders->filter(fn (Order $order) => $this->orderDate($order) === $reportDate);
        if ($today->isEmpty()) {
            return 0;
        }

        $ids = $today->pluck('id')->map(fn ($id) => (int) $id)->all();
        $counter = 0;

        $transactions = Transaction::query()
            ->where('transaction_method', 'order')
            ->where(function ($query) use ($ids) {
                $query->whereIn('product_main', $ids)
                    ->orWhereIn('product_id', $ids);
            })
            ->get();

        $seen = [];
        foreach ($transactions as $transaction) {
            $orderId = (int) ($transaction->product_main ?? $transaction->product_id ?? 0);
            if ($orderId <= 0 || isset($seen[$orderId]) || !in_array($orderId, $ids, true)) {
                continue;
            }

            $details = $transaction->details;
            $payVia = is_object($details) ? ($details->pay_via ?? null) : (is_array($details) ? ($details['pay_via'] ?? null) : null);
            if ($payVia === 'pay_on_counter') {
                $seen[$orderId] = true;
                $counter++;
            }
        }

        return $counter;
    }

    protected function statusCountToday(int $restaurantId, string $reportDate, string $status): int
    {
        return (int) Order::query()
            ->where('restaurant_id', $restaurantId)
            ->whereDate('created_at', $reportDate)
            ->where('status', $status)
            ->count();
    }

    protected function unpaidCountToday(int $restaurantId, string $reportDate): int
    {
        return (int) Order::query()
            ->where('restaurant_id', $restaurantId)
            ->whereDate('created_at', $reportDate)
            ->where(function ($query) {
                $query->where('status', 'unpaid')
                    ->orWhere(function ($inner) {
                        $inner->where(function ($paid) {
                            $paid->where('is_paid', 0)->orWhereNull('is_paid');
                        })->whereNotIn('status', ['cancelled']);
                    });
            })
            ->count();
    }

    /**
     * @param  Collection<int, Order>  $paidWindowOrders
     * @return array<int, array{item_id: int, name: string, category_name: ?string}>
     */
    protected function unsoldActiveMenus(int $restaurantId, Collection $paidWindowOrders): array
    {
        $soldIds = [];
        foreach ($paidWindowOrders as $order) {
            foreach ($order->items ?? [] as $item) {
                $id = (int) $item->item_id;
                if ($id > 0) {
                    $soldIds[$id] = true;
                }
            }
        }

        $query = Menu::query()
            ->where('restaurant_id', $restaurantId)
            // ENUM('0','1'): integer 1 matches unavailable ('0') — use string only
            ->where('active', '1')
            ->with('category')
            ->orderBy('name');

        if ($soldIds !== []) {
            $query->whereNotIn('id', array_keys($soldIds));
        }

        return $query->limit(8)->get()->map(function (Menu $menu) {
            return [
                'item_id' => (int) $menu->id,
                'name' => (string) $menu->name,
                'category_name' => $menu->category?->name,
            ];
        })->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function trackedMenus(int $restaurantId): array
    {
        return Menu::query()
            ->where('restaurant_id', $restaurantId)
            ->where(function ($query) {
                $query->where('track_inventory', 1)->orWhere('track_inventory', true);
            })
            ->get()
            ->map(function (Menu $menu) {
                return [
                    'item_id' => (int) $menu->id,
                    'name' => (string) $menu->name,
                    'available_qty' => (int) $menu->stock_quantity,
                    'restock_alert_quantity' => (int) ($menu->restock_alert_quantity ?? 0),
                    'track_inventory' => true,
                ];
            })
            ->all();
    }

    public function orderDate(Order $order): string
    {
        if (!$order->created_at) {
            return '';
        }

        return Carbon::parse($order->created_at)->toDateString();
    }

    protected function normalizePhone(string $phone): string
    {
        return preg_replace('/\D+/', '', $phone) ?: $phone;
    }
}
