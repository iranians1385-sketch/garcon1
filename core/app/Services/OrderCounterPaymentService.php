<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderPayment;
use App\Models\Post;
use App\Models\Transaction;
use App\Services\Loyalty\LoyaltyOrderHook;
use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class OrderCounterPaymentService
{
    public function __construct(
        protected OrderOnlinePaymentService $onlinePaymentService
    ) {
    }

    /**
     * Confirm pay-at-counter payment when the order leaves awaiting_payment.
     *
     * @param  array<int, array{method?: string, amount?: int|float|string}>|null  $tenders
     * @param  array{customer_name?: string, phone?: string}|null  $openAccountCustomer
     */
    public function confirmPayment(
        Order $order,
        ?array $tenders = null,
        ?int $recordedBy = null,
        ?array $openAccountCustomer = null
    ): bool {
        if (!$this->shouldConfirmPayment($order)) {
            return false;
        }

        $normalizedTenders = null;
        if ($tenders !== null) {
            $normalizedTenders = $this->normalizeTenders($tenders, $this->collectibleToman($order));
        }

        $confirmed = false;

        DB::transaction(function () use ($order, $normalizedTenders, $recordedBy, $openAccountCustomer, &$confirmed) {
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->first();

            if (!$lockedOrder || !$this->shouldConfirmPayment($lockedOrder)) {
                return;
            }

            $restaurant = Post::whereKey($lockedOrder->restaurant_id)->lockForUpdate()->first();

            if (!$restaurant) {
                return;
            }

            if ($normalizedTenders !== null) {
                $normalizedTenders = $this->normalizeTenders($normalizedTenders, $this->collectibleToman($lockedOrder));
            }

            $transactions = $this->findOrderTransactions($lockedOrder, [Transaction::STATUS_PENDING]);

            foreach ($transactions as $transaction) {
                $details = $this->normalizeDetails($transaction->details);

                // Counter sales are venue revenue, not platform wallet credits.
                $details['wallet_credit_skipped'] = true;
                $details['wallet_credit_skip_reason'] = 'counter_sales_not_wallet';
                $details['counter_confirmed_at'] = $details['counter_confirmed_at'] ?? now()->toIso8601String();
                if ($normalizedTenders !== null) {
                    $details = $this->applyTenderSnapshot($details, $normalizedTenders);
                }
                $transaction->details = $details;
                $transaction->transaction_gatway = 'cash';
                $transaction->status = Transaction::STATUS_SUCCESS;
                $transaction->save();
                $confirmed = true;
            }

            if ($confirmed || !(bool) $lockedOrder->is_paid) {
                $lockedOrder->is_paid = 1;
                $lockedOrder->payment_gateway = 'cash';
                $lockedOrder->save();
                $confirmed = true;
            }

            if ($confirmed && $normalizedTenders !== null) {
                $this->persistTenders($lockedOrder, $normalizedTenders, $recordedBy);
                $this->syncOpenAccountCharge($lockedOrder, $normalizedTenders, $openAccountCustomer, $recordedBy);
            }
        });

        if ($confirmed) {
            $order->refresh();
            try {
                app(LoyaltyOrderHook::class)->earnIfEligible($order);
            } catch (\Throwable $exception) {
                Log::warning('Loyalty earn after counter payment failed', [
                    'order_id' => $order->id,
                    'message' => $exception->getMessage(),
                ]);
            }
        }

        return $confirmed;
    }

    /**
     * Keep a still-pending counter transaction in step with an edited order total.
     * Applies the delta against the amount recorded for this order (details.order_amounts),
     * so a discount already applied to the transaction is preserved. Confirmed/paid
     * transactions are never touched. Returns the number of transactions updated.
     */
    public function syncPendingTransactionAmount(Order $order, float $newOrderAmount): int
    {
        $newOrderAmount = (float) round($newOrderAmount);
        $updated = 0;

        DB::transaction(function () use ($order, $newOrderAmount, &$updated) {
            $transactions = Transaction::query()
                ->where('transaction_method', 'order')
                ->where('status', Transaction::STATUS_PENDING)
                ->where(function ($query) use ($order) {
                    $this->applyOrderRelationConstraint($query, $order->id);
                })
                ->lockForUpdate()
                ->orderBy('id')
                ->get();

            foreach ($transactions as $transaction) {
                $details = json_decode(json_encode($transaction->details ?? []), true) ?: [];
                if (($details['pay_via'] ?? 'pay_on_counter') !== 'pay_on_counter') {
                    continue;
                }

                $orderIds = json_decode((string) $transaction->order_ids, true);
                $orderIds = is_array($orderIds) ? $orderIds : [];
                $amounts = is_array($details['order_amounts'] ?? null) ? $details['order_amounts'] : [];
                $key = (string) $order->id;

                if (array_key_exists($key, $amounts)) {
                    $old = (float) $amounts[$key];
                } elseif (count($orderIds) <= 1) {
                    $old = (float) ($transaction->base_amount ?? $transaction->amount ?? 0);
                } else {
                    Log::warning('Pending counter transaction not synced: no per-order amount', [
                        'transaction_id' => $transaction->id,
                        'order_id' => $order->id,
                    ]);
                    continue;
                }

                $delta = $newOrderAmount - $old;
                if (abs($delta) < 1) {
                    continue;
                }

                $amounts[$key] = $newOrderAmount;
                $details['order_amounts'] = $amounts;
                $transaction->details = $details;
                foreach (['amount', 'base_amount', 'totalAmount'] as $column) {
                    if ($transaction->{$column} !== null) {
                        $transaction->{$column} = max(0, (float) $transaction->{$column} + $delta);
                    }
                }
                $transaction->save();
                $updated++;
            }
        });

        return $updated;
    }

    public function collectibleToman(Order $order): int
    {
        $orderAmount = (int) round((float) ($order->price ?? 0));

        return OrderPaymentCalculator::gatewayPayableToman(
            $orderAmount,
            OrderServiceFeeResolver::rateForOrder($order)
        );
    }

    /**
     * @param  array<int, array{method?: string, amount?: int|float|string}>  $tenders
     * @return array<int, array{method: string, amount: int}>
     */
    public function normalizeTenders(array $tenders, int $expected): array
    {
        if ($expected <= 0) {
            return [];
        }

        if ($tenders === []) {
            throw new InvalidArgumentException('روش پرداخت را مشخص کنید.');
        }

        $merged = [];

        foreach ($tenders as $tender) {
            if (!is_array($tender)) {
                throw new InvalidArgumentException('روش پرداخت نامعتبر است.');
            }

            $method = (string) ($tender['method'] ?? '');
            if (!in_array($method, OrderPayment::METHODS, true)) {
                throw new InvalidArgumentException('روش پرداخت نامعتبر است.');
            }

            $amount = (int) round((float) ($tender['amount'] ?? 0));
            if ($amount <= 0) {
                throw new InvalidArgumentException('مبلغ هر روش باید بیشتر از صفر باشد.');
            }

            $merged[$method] = ($merged[$method] ?? 0) + $amount;
        }

        if (array_sum($merged) !== $expected) {
            throw new InvalidArgumentException(
                'جمع روش‌های پرداخت باید برابر '.price_format($expected).' تومان باشد.'
            );
        }

        $rows = [];
        foreach (OrderPayment::METHODS as $method) {
            if (!empty($merged[$method])) {
                $rows[] = [
                    'method' => $method,
                    'amount' => (int) $merged[$method],
                ];
            }
        }

        return $rows;
    }

    /**
     * Replace recorded tenders on an already settled counter order.
     *
     * @param  array<int, array{method?: string, amount?: int|float|string}>  $tenders
     * @param  array{customer_name?: string, phone?: string}|null  $openAccountCustomer
     * @return array<string, mixed>
     */
    public function updateTenders(
        Order $order,
        array $tenders,
        ?int $recordedBy = null,
        ?array $openAccountCustomer = null
    ): array {
        if (!$this->canEditTenders($order)) {
            throw new InvalidArgumentException('اصلاح روش پرداخت برای این سفارش ممکن نیست.');
        }

        $normalized = $this->normalizeTenders($tenders, $this->collectibleToman($order));

        DB::transaction(function () use ($order, $normalized, $recordedBy, $openAccountCustomer) {
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->first();

            if (!$lockedOrder || !$this->canEditTenders($lockedOrder)) {
                throw new InvalidArgumentException('اصلاح روش پرداخت برای این سفارش ممکن نیست.');
            }

            $normalized = $this->normalizeTenders($normalized, $this->collectibleToman($lockedOrder));
            $this->persistTenders($lockedOrder, $normalized, $recordedBy);
            $this->syncOpenAccountCharge($lockedOrder, $normalized, $openAccountCustomer, $recordedBy);

            $transactions = $this->findOrderTransactions($lockedOrder, [
                Transaction::STATUS_SUCCESS,
                Transaction::STATUS_PENDING,
            ]);

            foreach ($transactions as $transaction) {
                $details = $this->applyTenderSnapshot($this->normalizeDetails($transaction->details), $normalized);
                $transaction->details = $details;
                $transaction->save();
            }
        });

        $order->unsetRelation('payments');

        return $this->tenderPayload($order->fresh() ?: $order);
    }

    public function canEditTenders(Order $order): bool
    {
        if (!(bool) $order->is_paid) {
            return false;
        }

        if (in_array($order->status, ['cancelled', 'awaiting_payment', 'unpaid'], true)) {
            return false;
        }

        if ($this->isOnlineGatewayOrder($order)) {
            return false;
        }

        if (!$this->isCounterPaymentOrder($order) && strtolower((string) $order->payment_gateway) !== 'cash') {
            return false;
        }

        return true;
    }

    /**
     * @return array{
     *     tenders: array<int, array{method: string, amount: int, label: string}>,
     *     tender_label: string,
     *     tenders_recorded: bool,
     *     can_edit_tenders: bool,
     *     collectible_toman: int,
     *     open_account_remaining: int,
     *     has_open_account: bool
     * }
     */
    public function tenderPayload(Order $order): array
    {
        if (!$order->relationLoaded('payments')) {
            $order->load('payments');
        }

        $rows = $order->payments
            ->map(fn (OrderPayment $payment) => [
                'method' => $payment->method,
                'amount' => (int) $payment->amount,
                'label' => OrderPayment::label($payment->method),
            ])
            ->values()
            ->all();

        $openAccountService = app(OpenAccountService::class);
        $openRemaining = $openAccountService->remainingForOrder($order);

        return [
            'tenders' => $rows,
            'tender_label' => $this->tenderLabel($order, $rows),
            'tenders_recorded' => $rows !== [],
            'can_edit_tenders' => $this->canEditTenders($order),
            'collectible_toman' => $this->collectibleToman($order),
            'open_account_remaining' => $openRemaining,
            'has_open_account' => $openRemaining > 0
                || collect($rows)->contains(fn (array $row) => ($row['method'] ?? '') === OrderPayment::METHOD_OPEN_ACCOUNT),
        ];
    }

    /**
     * @param  array<int, array{method: string, amount: int}>  $rows
     */
    public function tenderLabel(Order $order, ?array $rows = null): string
    {
        if ($rows === null) {
            $rows = $this->tenderPayload($order)['tenders'];
        }

        if ($rows !== []) {
            return OrderPayment::summaryLabel($rows);
        }

        if ($this->showsMissingTenderLabel($order)) {
            return 'ثبت نشده';
        }

        return '';
    }

    /**
     * Mark order-related transactions as cancelled when an order is cancelled.
     */
    public function cancelRelatedTransactions(Order $order): void
    {
        $this->findOrderTransactions($order, [
            Transaction::STATUS_PENDING,
            Transaction::STATUS_SUCCESS,
        ])->each(function (Transaction $transaction) {
            $transaction->status = Transaction::STATUS_CANCEL;
            $transaction->save();
        });

        Transaction::query()
            ->where('transaction_method', 'service_fee')
            ->where('transaction_type', 'restaurant_service_fee')
            ->where(function ($query) use ($order) {
                $this->applyOrderRelationConstraint($query, $order->id);
            })
            ->whereIn('status', [Transaction::STATUS_PENDING, Transaction::STATUS_SUCCESS])
            ->update(['status' => Transaction::STATUS_CANCEL]);

        DB::transaction(function () use ($order) {
            app(OpenAccountService::class)->voidUnsettledForOrder($order);
        });
    }

    /**
     * Fix historical counter orders that advanced in journey but still have pending transactions.
     */
    public function reconcileStalePayments(array $restaurantIds): void
    {
        if (empty($restaurantIds)) {
            return;
        }

        $this->reconcilePendingCounterTransactions($restaurantIds);

        Order::query()
            ->whereIn('restaurant_id', $restaurantIds)
            ->whereNotIn('status', ['awaiting_payment', 'cancelled', 'unpaid'])
            ->where(function ($query) {
                $query->where('is_paid', 0)->orWhereNull('is_paid');
            })
            ->orderBy('id')
            ->chunkById(50, function ($orders) {
                foreach ($orders as $order) {
                    if ($this->shouldConfirmPayment($order)) {
                        $this->confirmPayment($order);
                    }
                }
            });
    }

    /**
     * Confirm pending counter-payment transactions whose orders already left awaiting_payment.
     */
    public function reconcilePendingCounterTransactions(array $restaurantIds): void
    {
        if (empty($restaurantIds)) {
            return;
        }

        $pendingTransactions = Transaction::query()
            ->whereIn('post_id', $restaurantIds)
            ->where('transaction_method', 'order')
            ->where('status', Transaction::STATUS_PENDING)
            ->orderBy('id')
            ->get();

        $processedOrderIds = [];

        foreach ($pendingTransactions as $transaction) {
            if (!$this->transactionIsCounterPayment($transaction)) {
                continue;
            }

            $orderId = (int) ($transaction->product_main ?? $transaction->product_id ?? 0);

            if ($orderId <= 0 || isset($processedOrderIds[$orderId])) {
                continue;
            }

            $order = Order::find($orderId);

            if (
                !$order
                || in_array($order->status, ['awaiting_payment', 'cancelled', 'unpaid'], true)
            ) {
                continue;
            }

            $processedOrderIds[$orderId] = true;

            if ($this->shouldConfirmPayment($order)) {
                $this->confirmPayment($order);
            }
        }
    }

    public function shouldConfirmPayment(Order $order): bool
    {
        if (in_array($order->status, ['awaiting_payment', 'cancelled', 'unpaid'], true)) {
            return false;
        }

        if (!$this->isCounterPaymentOrder($order)) {
            return false;
        }

        if ($this->findOrderTransactions($order, [Transaction::STATUS_PENDING])->isNotEmpty()) {
            return true;
        }

        return !(bool) $order->is_paid;
    }

    public function isCounterPaymentOrder(Order $order): bool
    {
        $payVia = $this->onlinePaymentService->resolvePayVia($order);

        if ($payVia === 'pay_on_counter') {
            return true;
        }

        if ($payVia === 'pay_online') {
            return false;
        }

        return $order->resolvePaymentMode() === 'on_table';
    }

    protected function transactionIsCounterPayment(Transaction $transaction): bool
    {
        $details = $this->normalizeDetails($transaction->details);

        if (($details['pay_via'] ?? null) === 'pay_on_counter') {
            return true;
        }

        $orderId = (int) ($transaction->product_main ?? $transaction->product_id ?? 0);
        $order = $orderId > 0 ? Order::find($orderId) : null;

        return $order && $this->isCounterPaymentOrder($order);
    }

    /**
     * Exclude transactions tied to cancelled orders from reporting queries.
     */
    public function scopeExcludeCancelledOrders(Builder $query, array $restaurantIds): Builder
    {
        $cancelledOrderIds = Order::query()
            ->whereIn('restaurant_id', $restaurantIds)
            ->where('status', 'cancelled')
            ->pluck('id')
            ->all();

        if (empty($cancelledOrderIds)) {
            return $query;
        }

        return $query->where(function (Builder $outer) use ($cancelledOrderIds) {
            $outer->whereNotIn('transaction_method', ['order', 'service_fee'])
                ->orWhere(function (Builder $inner) use ($cancelledOrderIds) {
                    $inner->whereNotIn('product_id', $cancelledOrderIds)
                        ->whereNotIn('product_main', $cancelledOrderIds)
                        ->where(function (Builder $jsonQuery) use ($cancelledOrderIds) {
                            foreach ($cancelledOrderIds as $cancelledOrderId) {
                                $jsonQuery->where(function (Builder $orderScope) use ($cancelledOrderId) {
                                    $orderScope->whereNull('order_ids')
                                        ->orWhere(function (Builder $idsQuery) use ($cancelledOrderId) {
                                            $idsQuery->whereJsonDoesntContain('order_ids', (int) $cancelledOrderId)
                                                ->whereJsonDoesntContain('order_ids', (string) $cancelledOrderId);
                                        });
                                });
                            }
                        });
                });
        });
    }

    protected function findOrderTransactions(Order $order, array $statuses)
    {
        return Transaction::query()
            ->where('transaction_method', 'order')
            ->whereIn('status', $statuses)
            ->where(function ($query) use ($order) {
                $this->applyOrderRelationConstraint($query, $order->id);
            })
            ->orderBy('id')
            ->get();
    }

    protected function applyOrderRelationConstraint(Builder $query, int $orderId): void
    {
        $query->where('product_main', $orderId)
            ->orWhere('product_id', $orderId)
            ->orWhereJsonContains('order_ids', $orderId)
            ->orWhereJsonContains('order_ids', (string) $orderId);
    }

    protected function isOnlineGatewayOrder(Order $order): bool
    {
        if ($this->onlinePaymentService->resolvePayVia($order) === 'pay_online') {
            return true;
        }

        return strtolower((string) $order->payment_gateway) === 'zarinpal';
    }

    /**
     * @param  array<int, array{method: string, amount: int}>  $rows
     */
    protected function showsMissingTenderLabel(Order $order): bool
    {
        if (!$this->canEditTenders($order) && !(bool) $order->is_paid) {
            return false;
        }

        if ($this->isOnlineGatewayOrder($order)) {
            return false;
        }

        if (in_array($order->status, ['awaiting_payment', 'unpaid', 'cancelled'], true)) {
            return false;
        }

        return $this->isCounterPaymentOrder($order)
            || strtolower((string) $order->payment_gateway) === 'cash';
    }

    /**
     * @param  array<int, array{method: string, amount: int}>  $rows
     */
    protected function persistTenders(Order $order, array $rows, ?int $recordedBy): void
    {
        OrderPayment::query()->where('order_id', $order->id)->delete();

        foreach ($rows as $row) {
            OrderPayment::query()->create([
                'order_id' => $order->id,
                'method' => $row['method'],
                'amount' => $row['amount'],
                'recorded_by' => $recordedBy,
            ]);
        }

        $order->unsetRelation('payments');
    }

    /**
     * @param  array<int, array{method: string, amount: int}>  $rows
     * @param  array{customer_name?: string, phone?: string}|null  $openAccountCustomer
     */
    protected function syncOpenAccountCharge(
        Order $order,
        array $rows,
        ?array $openAccountCustomer,
        ?int $recordedBy
    ): void {
        $openAmount = app(OpenAccountService::class)->openAccountAmountFromTenders($rows);
        app(OpenAccountService::class)->syncChargeForOrder(
            $order,
            $openAmount,
            $openAccountCustomer,
            $recordedBy
        );
    }

    /**
     * @param  array<string, mixed>  $details
     * @param  array<int, array{method: string, amount: int}>  $rows
     * @return array<string, mixed>
     */
    protected function applyTenderSnapshot(array $details, array $rows): array
    {
        $details['tenders'] = array_map(fn (array $row) => [
            'method' => $row['method'],
            'amount' => $row['amount'],
            'label' => OrderPayment::label($row['method']),
        ], $rows);
        $details['tender_summary'] = OrderPayment::summaryLabel($rows);

        return $details;
    }

    protected function normalizeDetails($details): array
    {
        if (is_object($details)) {
            return (array) $details;
        }

        if (is_array($details)) {
            return $details;
        }

        return [];
    }
}
