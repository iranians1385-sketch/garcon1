<?php

namespace App\Services\Insights;

use App\Models\GrowthAction;
use App\Models\Order;
use Carbon\Carbon;

class GrowthActionMeasurer
{
    public function __construct(
        protected InsightRevenue $revenue
    ) {
    }

    public function measureDue(?int $restaurantId = null): int
    {
        $cutoff = now()->subDays(7);
        $query = GrowthAction::query()
            ->where('status', GrowthAction::STATUS_EXECUTED)
            ->whereNotNull('executed_at')
            ->where('executed_at', '<=', $cutoff)
            ->whereNull('result_json');

        if ($restaurantId) {
            $query->where('restaurant_id', $restaurantId);
        }

        $measured = 0;
        foreach ($query->get() as $action) {
            $action->result_json = $this->measure($action);
            $action->save();
            $measured++;
        }

        return $measured;
    }

    /**
     * @return array<string, mixed>
     */
    public function measure(GrowthAction $action): array
    {
        $executed = Carbon::parse($action->executed_at)->startOfDay();
        $beforeStart = $executed->copy()->subDays(7)->toDateString();
        $beforeEnd = $executed->copy()->subDay()->toDateString();
        $afterStart = $executed->toDateString();
        $afterEnd = $executed->copy()->addDays(6)->toDateString();

        $itemId = $action->item_id ? (int) $action->item_id : null;

        return [
            'before_7d' => $this->windowStats((int) $action->restaurant_id, $beforeStart, $beforeEnd, $itemId),
            'after_7d' => $this->windowStats((int) $action->restaurant_id, $afterStart, $afterEnd, $itemId),
            'measured_at' => now()->toIso8601String(),
        ];
    }

    /**
     * @return array{revenue: float, qty: int, orders: int}
     */
    protected function windowStats(int $restaurantId, string $start, string $end, ?int $itemId): array
    {
        $orders = Order::query()
            ->where('restaurant_id', $restaurantId)
            ->where('is_paid', 1)
            ->whereNotIn('status', ['cancelled', 'unpaid'])
            ->whereDate('created_at', '>=', $start)
            ->whereDate('created_at', '<=', $end)
            ->with('items')
            ->get();

        $revenue = 0.0;
        $qty = 0;
        $orderCount = 0;

        foreach ($orders as $order) {
            $matched = false;
            foreach ($order->items ?? [] as $item) {
                if ($itemId && (int) $item->item_id !== $itemId) {
                    continue;
                }
                $matched = true;
                $revenue += $this->revenue->lineAmount($item);
                $qty += max(1, (int) $item->quantity);
            }
            if ($matched || $itemId === null) {
                $orderCount++;
            }
        }

        return [
            'revenue' => round($revenue, 2),
            'qty' => $qty,
            'orders' => $orderCount,
        ];
    }
}
