<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Models\Post;
use App\Models\Transaction;
use App\Services\OrderCounterPaymentService;
use App\Services\OrderTotalService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Repairs orders whose stored total (orders.price) no longer matches their items because
 * PostController@updateOrder did not save the recomputed price (fixed Oct 2026).
 *
 * Safe + idempotent: only UNPAID, still-active orders with no successful payment transaction are
 * changed, and only to the total the panel already shows (legacy rows without unit_price keep a
 * higher stored total, as the panel does); paid/closed/online orders are only reported.
 * Re-running finds nothing left to fix. Default is a dry run; pass --apply to write.
 */
class RepairStaleOrderPrices extends Command
{
    protected $signature = 'orders:repair-stale-prices
        {--apply : Write the fixes (default: report only)}
        {--restaurant= : Limit to one venue id}
        {--all : Also list paid/closed mismatches in the report (never modified)}';

    protected $description = 'Report/repair unpaid active orders whose stored price differs from their items total';

    public function handle(OrderTotalService $totals, OrderCounterPaymentService $counter): int
    {
        $apply = (bool) $this->option('apply');
        $counts = ['checked' => 0, 'mismatch' => 0, 'repairable' => 0, 'repaired' => 0, 'tx_synced' => 0,
            'skipped_paid_or_closed' => 0, 'skipped_no_snapshot' => 0, 'skipped_online' => 0];
        $rows = [];

        $query = Order::query()->with(['items.menu', 'items.itemExtras.extra', 'items.variant'])->orderBy('id');
        if ($this->option('restaurant')) {
            $query->where('restaurant_id', (int) $this->option('restaurant'));
        }

        $closedByVenue = [];

        $query->chunkById(200, function ($orders) use ($totals, $counter, $apply, &$counts, &$rows, &$closedByVenue) {
            foreach ($orders as $order) {
                $counts['checked']++;
                $stored = (float) $order->price;
                $computed = $totals->itemsTotal($order);
                if ($computed <= 0 || abs($computed - $stored) < 1) {
                    continue;
                }
                $counts['mismatch']++;

                $venueId = (int) $order->restaurant_id;
                if (!array_key_exists($venueId, $closedByVenue)) {
                    $venue = Post::find($venueId);
                    $keys = $venue ? $venue->getOrderJourneyCompletedStatusKeys() : [];
                    $closedByVenue[$venueId] = array_values(array_unique(array_merge($keys ?: ['completed'], ['cancelled', 'unpaid'])));
                }

                $reason = $this->skipReason($order, $closedByVenue[$venueId], $totals);
                $row = ['id' => $order->id, 'venue' => $venueId, 'status' => $order->status, 'paid' => (int) $order->is_paid,
                    'stored' => $stored, 'items' => $computed, 'action' => $reason ?: ($apply ? 'repaired' : 'would repair')];

                if ($reason) {
                    $counts[$reason]++;
                    if ($this->option('all') || $reason !== 'skipped_paid_or_closed') {
                        $rows[] = $row;
                    }
                    continue;
                }

                $counts['repairable']++;
                if ($apply) {
                    DB::transaction(function () use ($order, $computed, $counter, &$counts) {
                        $locked = Order::whereKey($order->id)->lockForUpdate()->first();
                        if (!$locked || (int) $locked->is_paid === 1) {
                            return;
                        }
                        $locked->price = $computed;
                        $locked->save();
                        $counts['tx_synced'] += $counter->syncPendingTransactionAmount($locked, $computed);
                        $counts['repaired']++;
                    });
                }
                $rows[] = $row;
            }
        });

        if ($rows) {
            $this->table(array_keys($rows[0]), $rows);
        }
        $this->line(json_encode($counts));
        if (!$apply && $counts['repairable'] > 0) {
            $this->info('Dry run. Re-run with --apply to repair the "would repair" rows.');
        }

        return self::SUCCESS;
    }

    private function skipReason(Order $order, array $closed, OrderTotalService $totals): ?string
    {
        if ((int) $order->is_paid === 1 || in_array($order->status, $closed, true)) {
            return 'skipped_paid_or_closed';
        }
        $hasSuccess = Transaction::query()
            ->whereIn('status', [Transaction::STATUS_SUCCESS])
            ->where(function ($q) use ($order) {
                $q->where('product_main', $order->id)->orWhere('product_id', $order->id)
                    ->orWhereJsonContains('order_ids', $order->id)->orWhereJsonContains('order_ids', (string) $order->id);
            })
            ->where('transaction_method', 'order')
            ->exists();
        if ($hasSuccess) {
            return 'skipped_paid_or_closed';
        }
        if (strtolower((string) $order->payment_gateway) === 'zarinpal') {
            return 'skipped_online';
        }
        if (!$totals->hasCompleteSnapshot($order) && (float) $order->price > $totals->itemsTotal($order)) {
            // legacy lines without unit_price: the panel keeps (and shows) the higher stored checkout total
            return 'skipped_no_snapshot';
        }

        return null;
    }
}
