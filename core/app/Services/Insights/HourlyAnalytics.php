<?php

namespace App\Services\Insights;

use App\Models\Order;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class HourlyAnalytics
{
    /**
     * @param  Collection<int, Order>  $orders
     * @return array<string, mixed>
     */
    public function build(Collection $orders, string $start, string $end, InsightRevenue $revenue): array
    {
        $minPeak = (int) config('growth_insights.peak_min_orders', 5);
        $hours = [];
        for ($h = 0; $h < 24; $h++) {
            $hours[$h] = ['hour' => $h, 'orders' => 0, 'revenue' => 0.0, 'aov' => 0.0];
        }

        $weekday = ['orders' => 0, 'revenue' => 0.0];
        $weekend = ['orders' => 0, 'revenue' => 0.0];

        foreach ($orders as $order) {
            if (!$order->created_at) {
                continue;
            }
            $date = Carbon::parse($order->created_at)->toDateString();
            if ($date < $start || $date > $end) {
                continue;
            }
            $hour = (int) Carbon::parse($order->created_at)->format('G');
            $rev = $revenue->orderRevenue($order);
            $hours[$hour]['orders']++;
            $hours[$hour]['revenue'] += $rev;

            $dow = (int) Carbon::parse($order->created_at)->dayOfWeekIso;
            if ($dow >= 6) {
                $weekend['orders']++;
                $weekend['revenue'] += $rev;
            } else {
                $weekday['orders']++;
                $weekday['revenue'] += $rev;
            }
        }

        $rows = [];
        $totalOrders = 0;
        $totalRevenue = 0.0;
        foreach ($hours as $row) {
            $row['revenue'] = round($row['revenue'], 2);
            $row['aov'] = $row['orders'] > 0 ? round($row['revenue'] / $row['orders'], 2) : 0.0;
            $totalOrders += $row['orders'];
            $totalRevenue += $row['revenue'];
            $rows[] = $row;
        }

        foreach ($rows as &$row) {
            $row['order_share_pct'] = $totalOrders > 0 ? round(($row['orders'] / $totalOrders) * 100, 1) : 0.0;
            $row['revenue_share_pct'] = $totalRevenue > 0 ? round(($row['revenue'] / $totalRevenue) * 100, 1) : 0.0;
        }
        unset($row);

        $active = array_values(array_filter($rows, fn ($row) => $row['orders'] > 0));
        usort($active, fn ($a, $b) => $b['orders'] <=> $a['orders']);

        $peak = null;
        $weak = null;
        if ($totalOrders >= $minPeak && $active !== []) {
            $peak = $active[0];
            $weak = $active[count($active) - 1];
        }

        return [
            'hours' => $rows,
            'weekday' => [
                'orders' => $weekday['orders'],
                'revenue' => round($weekday['revenue'], 2),
                'aov' => $weekday['orders'] > 0 ? round($weekday['revenue'] / $weekday['orders'], 2) : 0.0,
            ],
            'weekend' => [
                'orders' => $weekend['orders'],
                'revenue' => round($weekend['revenue'], 2),
                'aov' => $weekend['orders'] > 0 ? round($weekend['revenue'] / $weekend['orders'], 2) : 0.0,
            ],
            'peak' => $peak,
            'weak' => $weak,
            'peak_status' => $peak ? 'ok' : 'insufficient_data',
            'min_orders_for_peak' => $minPeak,
            'sample' => Evidence::of($totalOrders),
            'meaning_fa' => 'توزیع سفارش پرداخت‌شده بر اساس ساعت ثبت. اوج فقط وقتی اعلام می‌شود که تعداد سفارش به حداقل نمونه برسد.',
        ];
    }
}
