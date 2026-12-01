<?php

namespace App\Services\Insights;

use App\Models\DailyInsightPackage;
use App\Models\GrowthAction;
use App\Models\Order;
use App\Models\Post;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class DailyInsightBuilder
{
    public function __construct(
        protected InsightRevenue $revenue,
        protected InsightQuery $query,
        protected OpportunityGenerator $opportunities
    ) {
    }

    public function persist(int $restaurantId, string $reportDate): DailyInsightPackage
    {
        $payload = $this->build($restaurantId, $reportDate);
        $date = $payload['meta']['date'];

        return DailyInsightPackage::query()->updateOrCreate(
            [
                'restaurant_id' => $restaurantId,
                'report_date' => $date,
            ],
            [
                'schema_version' => InsightRevenue::SCHEMA_VERSION,
                'payload' => $payload,
                'data_quality' => $payload['meta']['data_quality'],
            ]
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function build(int $restaurantId, string $reportDate): array
    {
        return $this->compose($this->query->gather($restaurantId, $reportDate));
    }

    /**
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    public function compose(array $context): array
    {
        /** @var Post $restaurant */
        $restaurant = $context['restaurant'];
        $reportDate = (string) $context['report_date'];
        /** @var Collection<int, Order> $orders */
        $orders = collect($context['orders'] ?? [])
            ->filter(fn (Order $order) => $this->revenue->isEligible($order))
            ->values();
        $previousActions = $context['previous_actions'] ?? collect();
        $customerStats = $this->enrichCustomers($context['customer_stats'] ?? ['new' => 0, 'returning' => 0, 'at_risk' => []]);
        $counterToday = (int) ($context['counter_today'] ?? 0);
        $paidToday = (int) ($context['paid_today'] ?? 0);
        $cancelledToday = (int) ($context['cancelled_today'] ?? 0);
        $unpaidToday = (int) ($context['unpaid_today'] ?? 0);
        $unsoldMenus = $context['unsold_menus'] ?? [];

        $quality = $this->dataQuality($orders);
        $items = $this->itemBlocks($orders, $reportDate, $unsoldMenus);
        $d7Start = Carbon::parse($reportDate)->subDays(6)->toDateString();
        $qtyByItem = $items['qty_d7_by_item'] ?? [];
        $hourly = (new HourlyAnalytics())->build($orders, $d7Start, $reportDate, $this->revenue);
        $basket = (new BasketAnalytics())->build($items['d7_baskets'] ?? [], $items['item_names'] ?? []);
        unset($items['d7_baskets'], $items['item_names'], $items['qty_d7_by_item']);
        $items['pairs'] = array_slice($basket['actionable_pairs'] ?? [], 0, 3);
        $sales = $this->salesBlock($orders, $reportDate, $items, $cancelledToday, $unpaidToday);
        $inventory = $this->inventoryBlock($context['tracked_menus'] ?? [], $qtyByItem, $items);
        $operations = $this->operationsBlock($cancelledToday, $unpaidToday, $paidToday);
        $quality['inventory_coverage_pct'] = empty($inventory['items']) ? 0.0 : 100.0;
        $quality['minimum_sample_requirements_met'] = (int) ($sales['d7']['orders'] ?? 0)
            >= (int) config('growth_insights.peak_min_orders', 5);
        $unavailable = $this->unavailableMetrics();
        $alerts = $this->alerts($sales, $quality, $counterToday, $paidToday);
        $opportunities = $this->opportunities->generate(
            $items['stars'],
            $items['weak'],
            $items['pairs'],
            $quality['confidence'],
            $inventory
        );

        if ($quality['confidence'] === 'low') {
            foreach ($opportunities as &$opportunity) {
                $caution = ' کیفیت داده پایین است؛ پیشنهاد را محتاطانه بگیر.';
                $opportunity['evidence'] = ($opportunity['evidence'] ?? '').$caution;
                $opportunity['why_fa'] = ($opportunity['why_fa'] ?? '').$caution;
            }
            unset($opportunity);
        }

        $signals = (new SignalEngine())->detect([
            'sales' => $sales,
            'items' => $items,
            'hourly_sales' => $hourly,
            'customers' => $customerStats,
            'inventory' => $inventory,
            'basket' => $basket,
        ]);

        $reportDay = Carbon::parse($reportDate);
        $payload = [
            'schema_version' => InsightRevenue::SCHEMA_VERSION,
            'meta' => [
                'restaurant_id' => (int) $restaurant->id,
                'restaurant_name' => (string) $restaurant->title,
                'date' => $reportDate,
                'timezone' => InsightRevenue::TIMEZONE,
                'definitions' => InsightRevenue::DEFINITIONS,
                'glossary' => InsightGlossary::all(),
                'data_quality' => $quality,
            ],
            'data_quality' => $quality,
            'sales' => $sales,
            'hourly_sales' => $hourly,
            'items' => $items,
            'basket' => $basket,
            'customers' => $customerStats,
            'menu_behavior' => [
                'status' => 'insufficient_data',
                'reason' => 'menu_views_not_tracked',
                'missing_fields' => ['menu_behavior.items.views', 'menu_behavior.items.add_to_cart'],
                'backfill' => 'future_only',
            ],
            'profitability' => [
                'status' => 'insufficient_data',
                'reason' => 'unit_cost_not_stored',
                'missing_fields' => ['unit_cost', 'margin_pct', 'profit'],
                'backfill' => 'future_only',
            ],
            'inventory' => $inventory,
            'operations' => $operations,
            'context' => [
                'weekday' => (int) $reportDay->dayOfWeekIso,
                'is_weekend' => (int) $reportDay->dayOfWeekIso >= 6,
                'holiday' => null,
                'weather' => null,
                'special_event' => null,
            ],
            'unavailable_metrics' => $unavailable,
            'signals' => $signals,
            'opportunities' => $opportunities,
            'previous_actions' => $this->serializeActions($previousActions),
            'alerts' => $alerts,
            'ask' => $this->askBlock(),
        ];

        $payload['brief_fa'] = $this->briefFa($payload);

        return $payload;
    }

    /**
     * @return array<string, mixed>
     */
    public function exportForAi(array $payload): array
    {
        $export = $payload;
        if (!empty($export['customers']['at_risk']) && is_array($export['customers']['at_risk'])) {
            $export['customers']['at_risk'] = array_map(function ($row) {
                unset($row['phone_tail']);

                return $row;
            }, $export['customers']['at_risk']);
        }

        $export['ask']['prompt'] = AiPrompt::text();

        return $export;
    }

    /**
     * @param  Collection<int, Order>  $orders
     * @return array<string, mixed>
     */
    protected function dataQuality(Collection $orders): array
    {
        $total = 0;
        $snapped = 0;

        foreach ($orders as $order) {
            foreach ($order->items ?? [] as $item) {
                $total++;
                if ($item->hasStoredUnitPrice()) {
                    $snapped++;
                }
            }
        }

        $pct = $total === 0 ? 100.0 : round(($snapped / $total) * 100, 1);
        $confidence = $pct >= 90 ? 'high' : ($pct >= 60 ? 'medium' : 'low');

        $withPhone = 0;
        foreach ($orders as $order) {
            if ($this->revenue->isEligible($order) && $this->hasPhone($order)) {
                $withPhone++;
            }
        }
        $orderCount = $orders->count();
        $phonePct = $orderCount === 0 ? 100.0 : round(($withPhone / $orderCount) * 100, 1);

        $missing = [];
        if ($pct < 90) {
            $missing[] = 'captured_unit_price';
        }
        $missing[] = 'unit_cost';
        $missing[] = 'menu_views';

        return [
            'overall_confidence' => $confidence,
            'orders_total' => $orderCount,
            'orders_with_captured_price_pct' => $pct,
            'orders_with_item_price_pct' => $pct,
            'orders_with_customer_pct' => $phonePct,
            'menu_event_coverage_pct' => 0,
            'cost_coverage_pct' => 0,
            'inventory_coverage_pct' => null,
            'unpaid_excluded' => true,
            'cancelled_excluded' => true,
            'confidence' => $confidence,
            'snapshot_lines' => $snapped,
            'total_lines' => $total,
            'missing_fields' => $missing,
            'meaning_fa' => InsightGlossary::all()['snapshot'],
        ];
    }

    protected function hasPhone(Order $order): bool
    {
        return trim((string) ($order->phone_number ?? '')) !== '';
    }

    /**
     * @param  Collection<int, Order>  $orders
     * @param  array<string, mixed>  $items
     * @return array<string, mixed>
     */
    protected function salesBlock(
        Collection $orders,
        string $reportDate,
        array $items,
        int $cancelledToday,
        int $unpaidToday
    ): array {
        $today = $this->sumWindow($orders, $reportDate, $reportDate);
        $d7Start = Carbon::parse($reportDate)->subDays(6)->toDateString();
        $d7 = $this->sumWindow($orders, $d7Start, $reportDate);
        $prevStart = Carbon::parse($reportDate)->subDays(13)->toDateString();
        $prevEnd = Carbon::parse($reportDate)->subDays(7)->toDateString();
        $prev7 = $this->sumWindow($orders, $prevStart, $prevEnd);
        $d30Start = Carbon::parse($reportDate)->subDays(29)->toDateString();
        $d30 = $this->sumWindow($orders, $d30Start, $reportDate);
        $prev30Start = Carbon::parse($reportDate)->subDays(59)->toDateString();
        $prev30End = Carbon::parse($reportDate)->subDays(30)->toDateString();
        $prev30 = $this->sumWindow($orders, $prev30Start, $prev30End);

        $d7Avg = round($d7['revenue'] / 7, 2);
        $revenueWow = MetricChange::compare((float) $d7['revenue'], (float) $prev7['revenue']);
        $orderWow = MetricChange::compare((float) $d7['orders'], (float) $prev7['orders']);
        $aovWow = MetricChange::compare((float) $d7['aov'], (float) $prev7['aov']);
        $qtyWow = MetricChange::compare((float) $d7['items_sold'], (float) $prev7['items_sold']);
        $mom = MetricChange::compare((float) $d30['revenue'], (float) $prev30['revenue']);
        $wow = $revenueWow['pct'];

        $glossary = InsightGlossary::all();
        $starShare = (float) ($items['stars'][0]['share_of_d7_revenue_pct'] ?? 0);
        $peakToday = $this->peakHour($orders, $reportDate, $reportDate);
        $peakD7 = $this->peakHour($orders, $d7Start, $reportDate);

        $today['meaning_fa'] = $glossary['revenue'];
        $d7['meaning_fa'] = 'درآمد و سفارش پرداخت‌شده از '.Carbon::parse($d7Start)->toDateString().' تا '.$reportDate.' (شامل خود روز گزارش).';
        $prev7['meaning_fa'] = 'بازه مقایسه: ۷روز قبل از پنجره اخیر، برای محاسبه روند.';

        return [
            'today' => $today,
            'd7' => $d7,
            'd7_avg' => $d7Avg,
            'd7_avg_meaning_fa' => 'میانگین درآمد روزانه در ۷روز اخیر (کل درآمد ۷روز ÷ ۷).',
            'prev7' => $prev7,
            'd30' => $d30,
            'prev30' => $prev30,
            'wow_pct' => $wow,
            'revenue_wow' => $revenueWow,
            'order_wow' => $orderWow,
            'aov_wow' => $aovWow,
            'quantity_wow' => $qtyWow,
            'mom_pct' => $mom['pct'],
            'revenue_mom' => $mom,
            'wow_meaning_fa' => $wow === null
                ? sprintf(
                    'روند درصدی اعلام نشد چون مبنا صفر است (change_type=%s). %s',
                    $revenueWow['change_type'],
                    $glossary['wow_pct']
                )
                : sprintf(
                    '۷روز اخیر نسبت به ۷روز قبل %s٪. %s',
                    $wow > 0 ? '+'.$wow : (string) $wow,
                    $glossary['wow_pct']
                ),
            'star_share_of_d7_revenue_pct' => $starShare,
            'star_share_meaning_fa' => 'سهم پرفروش‌ترین آیتم از درآمد ۷روز.',
            'peak_hour_today' => $peakToday,
            'peak_hour_d7' => $peakD7,
            'peak_hour_meaning_fa' => $glossary['peak_hour'],
            'operational_today' => [
                'cancelled' => $cancelledToday,
                'unpaid' => $unpaidToday,
                'meaning_fa' => 'لغو و پرداخت‌نشده داخل درآمد نیستند؛ فقط نشان می‌دهند کار عملیاتی روز چقدر نشت داشته.',
            ],
        ];
    }

    /**
     * @param  Collection<int, Order>  $orders
     * @return array{revenue: float, orders: int, aov: float, items_sold: int, items_per_order: float}
     */
    protected function sumWindow(Collection $orders, string $start, string $end): array
    {
        $subset = $orders->filter(function (Order $order) use ($start, $end) {
            $date = $this->orderDate($order);

            return $date >= $start && $date <= $end;
        });

        $revenue = 0.0;
        $itemsSold = 0;
        foreach ($subset as $order) {
            $revenue += $this->revenue->orderRevenue($order);
            foreach ($order->items ?? [] as $item) {
                $itemsSold += max(1, (int) $item->quantity);
            }
        }

        $count = $subset->count();

        return [
            'revenue' => round($revenue, 2),
            'orders' => $count,
            'aov' => $count > 0 ? round($revenue / $count, 2) : 0.0,
            'items_sold' => $itemsSold,
            'items_per_order' => $count > 0 ? round($itemsSold / $count, 2) : 0.0,
        ];
    }

    /**
     * @param  Collection<int, Order>  $orders
     * @return array{hour: int|null, orders: int, meaning_fa: string}
     */
    protected function peakHour(Collection $orders, string $start, string $end): array
    {
        $hours = [];
        foreach ($orders as $order) {
            $date = $this->orderDate($order);
            if ($date < $start || $date > $end || !$order->created_at) {
                continue;
            }
            $hour = (int) Carbon::parse($order->created_at)->format('G');
            $hours[$hour] = ($hours[$hour] ?? 0) + 1;
        }

        $minPeak = (int) config('growth_insights.peak_min_orders', 5);
        $total = array_sum($hours);

        if ($hours === [] || $total < $minPeak) {
            return [
                'hour' => null,
                'orders' => $total,
                'status' => 'insufficient_data',
                'meaning_fa' => sprintf('برای اعلام ساعت اوج حداقل %d سفارش لازم است (الان %d).', $minPeak, $total),
            ];
        }

        arsort($hours);
        $hour = (int) array_key_first($hours);

        return [
            'hour' => $hour,
            'orders' => $hours[$hour],
            'status' => 'ok',
            'meaning_fa' => sprintf('بیشترین سفارش پرداخت‌شده حوالی ساعت %02d:00 ثبت شده (%d سفارش).', $hour, $hours[$hour]),
        ];
    }

    /**
     * @param  Collection<int, Order>  $orders
     * @param  array<int, array<string, mixed>>  $unsoldMenus
     * @return array{stars: array<int, mixed>, weak: array<int, mixed>, pairs: array<int, mixed>, catalog_context: array<int, mixed>}
     */
    protected function itemBlocks(Collection $orders, string $reportDate, array $unsoldMenus): array
    {
        $d7Start = Carbon::parse($reportDate)->subDays(6)->toDateString();
        $prevStart = Carbon::parse($reportDate)->subDays(13)->toDateString();
        $prevEnd = Carbon::parse($reportDate)->subDays(7)->toDateString();
        $d30Start = Carbon::parse($reportDate)->subDays(29)->toDateString();

        $stats = [];
        $pairs = [];
        $d7BasketCount = 0;
        $d7Baskets = [];
        $itemNames = [];

        foreach ($orders as $order) {
            $date = $this->orderDate($order);
            $itemIdsInOrder = [];
            $isD7 = $date >= $d7Start && $date <= $reportDate;
            if ($isD7) {
                $d7BasketCount++;
            }

            foreach ($order->items ?? [] as $item) {
                $itemId = (int) $item->item_id;
                if ($itemId <= 0) {
                    continue;
                }

                $line = $this->revenue->line($item);
                $menu = $item->menu;
                $name = $menu->name ?? 'آیتم حذف‌شده';
                $category = $menu?->category?->name ?? null;
                $hour = $order->created_at ? (int) Carbon::parse($order->created_at)->format('G') : null;

                if (!isset($stats[$itemId])) {
                    $stats[$itemId] = [
                        'item_id' => $itemId,
                        'name' => $name,
                        'category_name' => $category,
                        'qty_today' => 0,
                        'revenue_today' => 0.0,
                        'qty_d7' => 0,
                        'revenue_d7' => 0.0,
                        'qty_prev7' => 0,
                        'revenue_prev7' => 0.0,
                        'qty_d30' => 0,
                        'revenue_d30' => 0.0,
                        'hour_counts' => [],
                    ];
                }

                $qty = max(1, (int) $item->quantity);
                if ($date === $reportDate) {
                    $stats[$itemId]['qty_today'] += $qty;
                    $stats[$itemId]['revenue_today'] += $line['amount'];
                }
                if ($isD7) {
                    $stats[$itemId]['qty_d7'] += $qty;
                    $stats[$itemId]['revenue_d7'] += $line['amount'];
                    if ($hour !== null) {
                        $stats[$itemId]['hour_counts'][$hour] = ($stats[$itemId]['hour_counts'][$hour] ?? 0) + $qty;
                    }
                }
                if ($date >= $prevStart && $date <= $prevEnd) {
                    $stats[$itemId]['qty_prev7'] += $qty;
                    $stats[$itemId]['revenue_prev7'] += $line['amount'];
                }
                if ($date >= $d30Start && $date <= $reportDate) {
                    $stats[$itemId]['qty_d30'] += $qty;
                    $stats[$itemId]['revenue_d30'] += $line['amount'];
                }

                $itemNames[$itemId] = $name;
                $itemIdsInOrder[$itemId] = $name;
            }

            $unique = array_keys($itemIdsInOrder);
            sort($unique);
            if ($isD7) {
                $d7Baskets[] = $unique;
            }
            if ($isD7 && count($unique) >= 2) {
                for ($i = 0; $i < count($unique); $i++) {
                    for ($j = $i + 1; $j < count($unique); $j++) {
                        $key = $unique[$i].'-'.$unique[$j];
                        if (!isset($pairs[$key])) {
                            $pairs[$key] = [
                                'item_id_a' => $unique[$i],
                                'item_id_b' => $unique[$j],
                                'name_a' => $itemIdsInOrder[$unique[$i]],
                                'name_b' => $itemIdsInOrder[$unique[$j]],
                                'count' => 0,
                            ];
                        }
                        $pairs[$key]['count']++;
                    }
                }
            }
        }

        $d7RevenueTotal = array_sum(array_column($stats, 'revenue_d7'));
        $pairByItem = [];

        foreach ($pairs as &$pair) {
            $pair['basket_share_pct'] = $d7BasketCount > 0
                ? round(($pair['count'] / $d7BasketCount) * 100, 1)
                : 0.0;
            $pair['meaning_fa'] = sprintf(
                'در %d سبد از %d سفارش ۷روز (%.1f٪) با هم آمده‌اند.',
                $pair['count'],
                $d7BasketCount,
                $pair['basket_share_pct']
            );
            $pairByItem[$pair['item_id_a']] = $pair['name_b'];
            $pairByItem[$pair['item_id_b']] = $pair['name_a'];
        }
        unset($pair);

        foreach ($stats as &$row) {
            $row['revenue_today'] = round($row['revenue_today'], 2);
            $row['revenue_d7'] = round($row['revenue_d7'], 2);
            $row['revenue_prev7'] = round($row['revenue_prev7'], 2);
            $row['revenue_d30'] = round($row['revenue_d30'], 2);
            $row['share_of_d7_revenue_pct'] = $d7RevenueTotal > 0
                ? round(($row['revenue_d7'] / $d7RevenueTotal) * 100, 1)
                : 0.0;
            $row['wow_change'] = MetricChange::compare((float) $row['qty_d7'], (float) $row['qty_prev7']);
            $row['wow_revenue_change'] = MetricChange::compare((float) $row['revenue_d7'], (float) $row['revenue_prev7']);
            $row['wow_pct'] = $row['wow_change']['pct'];
            $row['avg_unit_price'] = $row['qty_d7'] > 0 ? round($row['revenue_d7'] / $row['qty_d7'], 2) : 0.0;
            $row['flag'] = $this->itemFlag($row);
            $row['flag_meaning_fa'] = $this->flagMeaning($row['flag']);
            $row['suggested_pair_name'] = $pairByItem[$row['item_id']] ?? null;
            $hours = $row['hour_counts'];
            unset($row['hour_counts']);
            if ($hours) {
                arsort($hours);
                $peak = (int) array_key_first($hours);
                $row['peak_hour'] = $peak;
                $row['peak_hour_meaning_fa'] = sprintf('بیشترین فروش این آیتم حوالی ساعت %02d:00.', $peak);
            } else {
                $row['peak_hour'] = null;
                $row['peak_hour_meaning_fa'] = null;
            }
        }
        unset($row);

        $ranked = collect($stats)->sortByDesc('revenue_d7')->values();
        $stars = $ranked->filter(fn ($row) => $row['qty_d7'] > 0)->take(5)->values()->all();

        $weak = collect($stats)
            ->filter(function ($row) {
                return $row['flag'] === 'low_mover' || $row['flag'] === 'declining';
            })
            ->sortBy('qty_d7')
            ->take(5)
            ->values()
            ->all();

        $pairList = collect($pairs)
            ->sortByDesc('count')
            ->take(3)
            ->values()
            ->all();

        $catalog = [];
        foreach (array_slice($unsoldMenus, 0, 8) as $menu) {
            $catalog[] = [
                'item_id' => (int) ($menu['item_id'] ?? 0),
                'name' => (string) ($menu['name'] ?? ''),
                'category_name' => $menu['category_name'] ?? null,
                'meaning_fa' => InsightGlossary::all()['catalog_unsold'],
            ];
        }

        return [
            'stars' => $stars,
            'stars_meaning_fa' => InsightGlossary::all()['star'],
            'weak' => $weak,
            'weak_meaning_fa' => InsightGlossary::all()['weak'],
            'pairs' => $pairList,
            'pairs_meaning_fa' => InsightGlossary::all()['pair'],
            'catalog_context' => $catalog,
            'catalog_context_meaning_fa' => InsightGlossary::all()['catalog_unsold'],
            'd7_baskets' => $d7Baskets,
            'item_names' => $itemNames,
            'qty_d7_by_item' => collect($stats)->mapWithKeys(fn ($row) => [$row['item_id'] => $row['qty_d7']])->all(),
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     */
    protected function itemFlag(array $row): string
    {
        $wow = $row['wow_pct'];
        if ($row['qty_d7'] >= 3 && $wow !== null && $wow > 10) {
            return 'star';
        }
        if ($row['qty_d7'] >= 3 && $wow !== null && $wow <= -10) {
            return 'declining';
        }
        if ($row['qty_d7'] <= 1 && $row['qty_d30'] >= 1) {
            return 'low_mover';
        }
        if ($row['qty_d7'] >= 3) {
            return 'stable';
        }

        return 'low_mover';
    }

    protected function flagMeaning(string $flag): string
    {
        return match ($flag) {
            'star' => 'فروش ۷روز خوب و نسبت به هفته قبل در حال رشد است.',
            'declining' => 'هنوز حجم دارد ولی نسبت به هفته قبل افت کرده.',
            'stable' => 'حجم فروش قابل قبول و روند نزدیک به ثابت.',
            default => 'فروش ۷روز پایین است؛ یا تازه افت کرده یا کم‌حرکت است.',
        };
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    protected function briefFa(array $payload): string
    {
        $sales = $payload['sales'];
        $today = $sales['today'];
        $d7Avg = (float) $sales['d7_avg'];
        $wow = $sales['wow_pct'];
        $star = $payload['items']['stars'][0] ?? null;
        $weak = $payload['items']['weak'][0] ?? null;
        $quality = $payload['meta']['data_quality']['confidence'] ?? 'high';

        $lines = [];
        if ($d7Avg > 0) {
            $vs = $today['revenue'] >= $d7Avg ? 'بالاتر از' : 'پایین‌تر از';
            $lines[] = sprintf(
                'درآمد امروز %s تومان از %d سفارش پرداخت‌شده است؛ این رقم %s میانگین روزانه ۷روز (%s) است.',
                number_format((float) $today['revenue']),
                $today['orders'],
                $vs,
                number_format($d7Avg)
            );
        } else {
            $lines[] = sprintf(
                'درآمد امروز %s تومان از %d سفارش پرداخت‌شده است.',
                number_format((float) $today['revenue']),
                $today['orders']
            );
        }

        if ($wow === null) {
            $type = $sales['revenue_wow']['change_type'] ?? 'unknown';
            $lines[] = sprintf('روند درصدی ۷روز اعلام نشد (change_type=%s؛ مبنا صفر است).', $type);
        } else {
            $lines[] = sprintf('روند ۷روز نسبت به هفته قبل %s٪ است.', $wow > 0 ? '+'.$wow : (string) $wow);
        }

        if ($star) {
            $lines[] = sprintf(
                'ستاره فروش «%s» است: %d عدد در ۷روز و %.1f٪ از درآمد هفته.',
                $star['name'],
                $star['qty_d7'],
                $star['share_of_d7_revenue_pct']
            );
        }

        if ($weak) {
            $lines[] = sprintf(
                'اولویت کم‌فروش «%s» است (%s).',
                $weak['name'],
                $weak['flag_meaning_fa'] ?? 'فروش پایین'
            );
        }

        if ($quality !== 'high') {
            $lines[] = 'کیفیت قیمت قفل‌شده کامل نیست؛ پیشنهادها را محتاطانه بخوانید.';
        }

        return implode(' ', $lines);
    }

    /**
     * @param  array{new?: int, returning?: int, at_risk?: array<int, mixed>}  $stats
     * @return array<string, mixed>
     */
    protected function enrichCustomers(array $stats): array
    {
        $glossary = InsightGlossary::all();

        return [
            'new' => (int) ($stats['new'] ?? 0),
            'returning' => (int) ($stats['returning'] ?? 0),
            'at_risk' => $stats['at_risk'] ?? [],
            'segments' => $stats['segments'] ?? [],
            'frequency' => $stats['frequency'] ?? [],
            'ltv' => $stats['ltv'] ?? [],
            'retention' => $stats['retention'] ?? [],
            'new_meaning_fa' => $glossary['customer_new'],
            'returning_meaning_fa' => $glossary['customer_returning'],
            'at_risk_meaning_fa' => $glossary['customer_at_risk'],
        ];
    }

    /**
     * @param  array<string, mixed>  $sales
     * @param  array<string, mixed>  $quality
     * @return array<int, array<string, mixed>>
     */
    protected function alerts(array $sales, array $quality, int $counterToday, int $paidToday): array
    {
        $alerts = [];

        if ($quality['confidence'] !== 'high') {
            $alerts[] = [
                'code' => 'snapshot_coverage',
                'severity' => $quality['confidence'] === 'low' ? 'high' : 'medium',
                'message' => sprintf(
                    'پوشش قیمت قفل‌شده %.1f٪ است (confidence=%s). یعنی بعضی خطوط ممکن است با قیمت امروز منو بازسازی شده باشند.',
                    $quality['orders_with_captured_price_pct'],
                    $quality['confidence']
                ),
            ];
        }

        if ($sales['prev7']['revenue'] > 0 && $sales['wow_pct'] !== null && $sales['wow_pct'] <= -20) {
            $alerts[] = [
                'code' => 'revenue_drop',
                'severity' => 'high',
                'message' => sprintf(
                    'درآمد ۷روز %.1f٪ نسبت به هفته قبل افت کرده. این مقایسه دو پنجره ۷روزه است، نه امروز با دیروز.',
                    $sales['wow_pct']
                ),
            ];
        }

        $d7AvgOrders = $sales['d7']['orders'] / 7;
        if (
            $paidToday >= 8
            && $d7AvgOrders > 0
            && $paidToday >= ($d7AvgOrders * 1.5)
            && $counterToday / max(1, $paidToday) >= 0.8
        ) {
            $alerts[] = [
                'code' => 'counter_queue_pressure',
                'severity' => 'medium',
                'message' => 'حجم پرداخت در محل در روز گزارش نسبت به میانگین بالا است؛ احتمال فشار صف پیشخوان. این هشدار عملیاتی است نه معیار فروش.',
            ];
        }

        return $alerts;
    }

    /**
     * @param  Collection<int, GrowthAction>|array<int, mixed>  $actions
     * @return array<int, array<string, mixed>>
     */
    protected function serializeActions($actions): array
    {
        $rows = [];
        foreach ($actions as $action) {
            if ($action instanceof GrowthAction) {
                $rows[] = [
                    'id' => $action->id,
                    'date' => (string) $action->insight_date,
                    'item_id' => $action->item_id,
                    'hypothesis' => $action->hypothesis,
                    'channel' => $action->channel,
                    'status' => $action->status,
                    'executed' => $action->status === GrowthAction::STATUS_EXECUTED,
                    'executed_at' => optional($action->executed_at)?->toDateString(),
                    'result' => $action->result_json,
                    'meaning_fa' => 'اقدام ثبت‌شده توسط پشتیبان؛ نتیجه ۷روز بعد از اجرا در result می‌آید.',
                ];
            }
        }

        return $rows;
    }

    /**
     * @return array<string, mixed>
     */
    protected function askBlock(): array
    {
        return [
            'goal' => 'increase next-7-day paid item sales: grow stars and revive/pair weak movers',
            'ignore' => 'payment channel (online vs counter) unless a queue-pressure alert exists',
            'read_first' => ['brief_fa', 'glossary', 'meta.data_quality', 'unavailable_metrics', 'signals'],
            'do_not_invent' => ['unit_cost', 'margin_pct', 'menu_views', 'weather', 'prep_time'],
            'insufficient_data_policy' => 'if status=insufficient_data, say you do not know; never estimate unmarked metrics',
            'output_required' => [
                'diagnosis',
                'max_3_product_actions',
                'numeric_reasons_from_json',
                'success_metrics_7d',
                'what_not_to_do',
            ],
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $tracked
     * @param  array<int, int>  $qtyByItem
     * @param  array<string, mixed>  $items
     * @return array<string, mixed>
     */
    protected function inventoryBlock(array $tracked, array $qtyByItem, array $items): array
    {
        if ($tracked === []) {
            return [
                'status' => 'insufficient_data',
                'reason' => 'no_tracked_menu_items',
                'items' => [],
                'backfill' => 'partially_backfillable',
                'meaning_fa' => 'موجودی فقط برای آیتم‌هایی که ترک موجودی فعال دارند گزارش می‌شود. تاریخچه موجودی نداریم.',
            ];
        }

        $starIds = collect($items['stars'] ?? [])->pluck('item_id')->all();
        $rows = [];
        foreach ($tracked as $menu) {
            $id = (int) $menu['item_id'];
            $qty7 = (int) ($qtyByItem[$id] ?? 0);
            $daily = $qty7 / 7;
            $stock = (int) $menu['available_qty'];
            $days = $daily > 0 ? round($stock / $daily, 1) : null;
            $stockout = $stock <= 0 || ($days !== null && $days <= 2);
            $rows[] = [
                'item_id' => $id,
                'name' => $menu['name'],
                'available_qty' => $stock,
                'd7_qty' => $qty7,
                'days_of_stock' => $days,
                'stockout_risk' => $stockout,
                'promotable' => ! $stockout,
                'is_star' => in_array($id, $starIds, true),
            ];
        }

        return [
            'status' => 'ok',
            'items' => $rows,
            'backfill' => 'partially_backfillable',
            'meaning_fa' => 'موجودی فعلی است نه اسنپ‌شات تاریخی. days_of_stock از سرعت فروش ۷روز برآورد شده.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function operationsBlock(int $cancelledToday, int $unpaidToday, int $paidToday): array
    {
        $denom = $paidToday + $cancelledToday + $unpaidToday;

        return [
            'cancellation_rate_pct' => $denom > 0 ? round(($cancelledToday / $denom) * 100, 1) : null,
            'orders_paid_today' => $paidToday,
            'orders_cancelled_today' => $cancelledToday,
            'orders_unpaid_today' => $unpaidToday,
            'avg_prep_time_seconds' => null,
            'p95_prep_time_seconds' => null,
            'avg_queue_time_seconds' => null,
            'prep_time_status' => 'insufficient_data',
            'prep_time_reason' => 'order_status_timestamps_not_stored',
            'meaning_fa' => 'نرخ لغو از تعداد سفارش روز قابل محاسبه است. زمان آماده‌سازی ثبت نشده.',
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function unavailableMetrics(): array
    {
        return [
            ['status' => 'insufficient_data', 'reason' => 'unit_cost_not_stored', 'missing_fields' => ['profitability.margin_pct'], 'backfill' => 'future_only'],
            ['status' => 'insufficient_data', 'reason' => 'menu_views_not_tracked', 'missing_fields' => ['menu_behavior.items.views'], 'backfill' => 'future_only'],
            ['status' => 'insufficient_data', 'reason' => 'weather_not_tracked', 'missing_fields' => ['context.weather'], 'backfill' => 'future_only'],
            ['status' => 'insufficient_data', 'reason' => 'order_status_timestamps_not_stored', 'missing_fields' => ['operations.avg_prep_time_seconds'], 'backfill' => 'future_only'],
        ];
    }

    protected function orderDate(Order $order): string
    {
        if (!$order->created_at) {
            return '';
        }

        return Carbon::parse($order->created_at)->toDateString();
    }
}
