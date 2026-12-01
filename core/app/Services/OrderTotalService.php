<?php

namespace App\Services;

use App\Models\Order;

/**
 * Single source for an order's stored total (`orders.price`), shared by staff create/edit
 * and the stale-price repair command: sum of line totals (unit price snapshot incl. variants
 * and add-ons × qty) plus the delivery charge for delivery orders. Discounts live in
 * `discount_amount` and are not subtracted here (same as the create paths).
 */
class OrderTotalService
{
    public function itemsTotal(Order $order, $postOptions = null): float
    {
        $order->loadMissing(['items.menu', 'items.itemExtras.extra', 'items.variant']);

        $price = 0.0;
        foreach ($order->items as $item) {
            if (!$item->menu) {
                continue;
            }
            $price += (float) $item->resolveLineTotal();
        }

        if ($price > 0 && $order->type === 'delivery') {
            $postOptions = $postOptions ?: post_options($order->restaurant_id);
            $price += (float) ($postOptions->restaurant_delivery_charge ?? 0);
        }

        return $price;
    }

    /** True when every line carries a unit_price snapshot (the recomputed total is authoritative). */
    public function hasCompleteSnapshot(Order $order): bool
    {
        $order->loadMissing(['items.menu']);
        if ($order->items->isEmpty()) {
            return false;
        }
        foreach ($order->items as $item) {
            if (!$item->menu || !$item->hasStoredUnitPrice()) {
                return false;
            }
        }

        return true;
    }
}
