<?php

namespace App\Services\Insights;

use App\Models\Order;
use App\Models\OrderItem;

class InsightRevenue
{
    public const SCHEMA_VERSION = 2;

    public const TIMEZONE = 'Asia/Tehran';

    public const DEFINITIONS = [
        'revenue' => 'paid orders only (online + counter confirmed); cancelled and unpaid excluded',
        'wallet' => 'online gateway credits only — not sales truth',
        'line' => 'captured unit_price × quantity when present; otherwise legacy reconstruct with quality flag',
    ];

    public function isEligible(Order $order): bool
    {
        if (($order->status ?? '') === 'cancelled' || ($order->status ?? '') === 'unpaid') {
            return false;
        }

        return (bool) $order->is_paid;
    }

    /**
     * @return array{amount: float, from_snapshot: bool}
     */
    public function line(OrderItem $item): array
    {
        $quantity = max(1, (int) ($item->quantity ?? 1));

        if ($item->hasStoredUnitPrice()) {
            return [
                'amount' => round((float) $item->unit_price * $quantity, 2),
                'from_snapshot' => true,
            ];
        }

        return [
            'amount' => round((float) $item->resolveLineTotal(), 2),
            'from_snapshot' => false,
        ];
    }

    public function lineAmount(OrderItem $item): float
    {
        return $this->line($item)['amount'];
    }

    public function orderRevenue(Order $order): float
    {
        if (!$this->isEligible($order)) {
            return 0.0;
        }

        $total = 0.0;
        foreach ($order->items ?? [] as $item) {
            $total += $this->lineAmount($item);
        }

        return round($total, 2);
    }
}
