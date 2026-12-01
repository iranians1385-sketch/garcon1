<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Post;
use App\Models\Transaction;
use App\Services\SmsCreditService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class OrderOnlinePaymentService
{
    public const ADJUSTMENT_TRANSACTION_METHOD = 'order_adjustment';
    public const MANUAL_CHARGE_TRANSACTION_METHOD = 'order_manual_charge';
    public const REFUND_TRANSACTION_TYPE = 'order_refund';

    public function __construct(
        protected ZarinpalRefundService $zarinpalRefundService
    ) {
    }

    public function isOnlinePaidOrder(Order $order): bool
    {
        if (!(bool) $order->is_paid) {
            return false;
        }

        return $this->resolvePayVia($order) === 'pay_online'
            && $this->findOrderPaymentTransaction($order) !== null;
    }

    public function resolvePayVia(Order $order): ?string
    {
        $transactions = Transaction::where('transaction_method', 'order')
            ->where(function ($query) use ($order) {
                $query->whereJsonContains('order_ids', (int) $order->id)
                    ->orWhereJsonContains('order_ids', (string) $order->id)
                    ->orWhere('product_main', $order->id)
                    ->orWhere('product_id', $order->id);
            })
            ->latest('id')
            ->get();

        foreach ($transactions as $transaction) {
            $details = $this->normalizeDetails($transaction->details);
            if (!empty($details['pay_via'])) {
                return $details['pay_via'];
            }
        }

        return null;
    }

    /**
     * Per-order payment transaction (amount without fee).
     */
    public function findOrderPaymentTransaction(Order $order): ?Transaction
    {
        return Transaction::query()
            ->where('transaction_method', 'order')
            ->where('status', Transaction::STATUS_SUCCESS)
            ->where(function ($query) use ($order) {
                $query->where('product_main', $order->id)
                    ->orWhere('product_id', $order->id)
                    ->orWhereJsonContains('order_ids', (int) $order->id)
                    ->orWhereJsonContains('order_ids', (string) $order->id);
            })
            ->orderByDesc('id')
            ->first();
    }

    /**
     * Gateway source transaction used for Zarinpal authority/ref_id.
     */
    public function findZarinpalPaymentSource(Order $order): ?Transaction
    {
        $orderTransaction = $this->findOrderPaymentTransaction($order);
        if (!$orderTransaction) {
            return null;
        }

        $details = $this->normalizeDetails($orderTransaction->details);
        $groupId = $details['group_transaction_id'] ?? null;

        if (!empty($groupId)) {
            $primary = Transaction::query()
                ->whereKey($groupId)
                ->where('status', Transaction::STATUS_SUCCESS)
                ->first();

            if ($primary && !empty($primary->payment_id)) {
                return $primary;
            }
        }

        if (!empty($orderTransaction->payment_id)) {
            return $orderTransaction;
        }

        return Transaction::query()
            ->where('transaction_method', 'order')
            ->where('status', Transaction::STATUS_SUCCESS)
            ->where('payment_id', $orderTransaction->payment_id)
            ->whereNotNull('payment_id')
            ->orderBy('id')
            ->first();
    }

    public function getPaidOrderAmount(Order $order): float
    {
        $transaction = $this->findOrderPaymentTransaction($order);

        if (!$transaction) {
            return (float) ($order->price ?? 0);
        }

        $details = $this->normalizeDetails($transaction->details);
        $orderAmounts = $details['order_amounts'] ?? [];

        if (is_object($orderAmounts)) {
            $orderAmounts = (array) $orderAmounts;
        }

        foreach ([(int) $order->id, (string) $order->id] as $orderId) {
            if (is_array($orderAmounts) && array_key_exists($orderId, $orderAmounts)) {
                return (float) $orderAmounts[$orderId];
            }
        }

        $orderIds = json_decode($transaction->order_ids, true);
        if (is_string($orderIds)) {
            $orderIds = json_decode($orderIds, true);
        }

        if (is_array($orderIds) && count($orderIds) > 1 && (float) ($order->price ?? 0) > 0) {
            return (float) $order->price;
        }

        return (float) ($transaction->totalAmount ?? $order->price ?? 0);
    }

    /**
     * Preview financial impact before delete/edit.
     */
    public function previewAdjustment(Order $order, float $newOrderAmount): array
    {
        $oldAmount = $this->getPaidOrderAmount($order);
        $feeRate = OrderServiceFeeResolver::rateForOrder($order);
        $comparison = OrderPaymentCalculator::compareAmounts($oldAmount, $newOrderAmount, $feeRate);
        $isOnlinePaid = $this->isOnlinePaidOrder($order);

        $action = 'none';
        if ($isOnlinePaid) {
            if ($comparison['customer_delta_toman'] < 0) {
                $action = 'refund';
            } elseif ($comparison['customer_delta_toman'] > 0) {
                $action = 'charge';
            }
        }

        return array_merge($comparison, [
            'is_online_paid' => $isOnlinePaid,
            'action' => $action,
            'refund_toman' => $action === 'refund' ? abs($comparison['customer_delta_toman']) : 0,
            'charge_toman' => $action === 'charge' ? $comparison['customer_delta_toman'] : 0,
            'charge_payable_toman' => $action === 'charge'
                ? OrderPaymentCalculator::gatewayPayableToman(max(0, $comparison['wallet_delta_toman']), $feeRate)
                : 0,
        ]);
    }

    /**
     * @return array{refund_toman: int, wallet_delta_toman: int}
     */
    public function processDeletionRefund(Order $order, ?string $ip = null): array
    {
        if (!$this->isOnlinePaidOrder($order)) {
            return ['refund_toman' => 0, 'wallet_delta_toman' => 0];
        }

        $paidAmount = $this->getPaidOrderAmount($order);
        $feeRate = OrderServiceFeeResolver::rateForOrder($order);
        $refundToman = OrderPaymentCalculator::gatewayPayableToman($paidAmount, $feeRate);
        $refundRial = OrderPaymentCalculator::tomanToRial($refundToman);

        return DB::transaction(function () use ($order, $paidAmount, $refundToman, $refundRial, $ip) {
            $orderTransaction = $this->findOrderPaymentTransaction($order);
            $paymentSource = $this->findZarinpalPaymentSource($order);

            if (!$orderTransaction || !$paymentSource) {
                throw new RuntimeException('تراکنش پرداخت آنلاین برای این سفارش یافت نشد.');
            }

            $this->assertRefundableAmount($paymentSource, $refundRial);

            $refundResult = $this->zarinpalRefundService->refund(
                $paymentSource,
                $refundRial,
                sprintf('لغو سفارش #%s', $order->id)
            );

            if (!$refundResult['success']) {
                throw new RuntimeException('استرداد زرین‌پال ناموفق بود: ' . $refundResult['message']);
            }

            $this->recordRefundTransaction(
                $order,
                $orderTransaction,
                $paymentSource,
                $refundToman,
                $paidAmount,
                $paidAmount,
                'order_deleted',
                $refundResult,
                $ip
            );

            $this->syncOrderPaymentTransactionAmount($order, 0);
            $this->adjustRestaurantWallet($order->restaurant, -$paidAmount);

            $this->sendSms(
                $order->phone_number,
                sprintf(
                    "سفارش #%s لغو شد.\nمبلغ %s تومان به حساب شما بازگردانده شد.",
                    $order->id,
                    number_format($refundToman)
                ),
                $order
            );

            return [
                'refund_toman' => $refundToman,
                'wallet_delta_toman' => -$paidAmount,
            ];
        });
    }

    /**
     * @return array{
     *     action: string,
     *     refund_toman?: int,
     *     charge_toman?: int,
     *     payment_url?: string,
     *     wallet_delta_toman?: int
     * }
     */
    public function processEditAdjustment(Order $order, float $oldAmount, float $newAmount, ?string $ip = null): array
    {
        if (!$this->isOnlinePaidOrder($order)) {
            return ['action' => 'none'];
        }

        $feeRate = OrderServiceFeeResolver::rateForOrder($order);
        $comparison = OrderPaymentCalculator::compareAmounts($oldAmount, $newAmount, $feeRate);
        $customerDelta = $comparison['customer_delta_toman'];

        if ($customerDelta === 0) {
            return ['action' => 'none'];
        }

        if ($customerDelta < 0) {
            return $this->processPartialRefund($order, $oldAmount, $newAmount, $comparison, $ip);
        }

        return $this->processAdditionalCharge($order, $oldAmount, $newAmount, $comparison, $ip);
    }

    /**
     * @param  array<string, mixed>  $comparison
     */
    protected function processPartialRefund(
        Order $order,
        float $oldAmount,
        float $newAmount,
        array $comparison,
        ?string $ip
    ): array {
        $refundToman = abs($comparison['customer_delta_toman']);
        $refundRial = OrderPaymentCalculator::tomanToRial($refundToman);
        $walletDelta = $comparison['wallet_delta_toman'];

        return DB::transaction(function () use ($order, $oldAmount, $newAmount, $comparison, $refundToman, $refundRial, $walletDelta, $ip) {
            $orderTransaction = $this->findOrderPaymentTransaction($order);
            $paymentSource = $this->findZarinpalPaymentSource($order);

            if (!$orderTransaction || !$paymentSource) {
                throw new RuntimeException('تراکنش پرداخت آنلاین برای این سفارش یافت نشد.');
            }

            $this->assertRefundableAmount($paymentSource, $refundRial);

            $refundResult = $this->zarinpalRefundService->refund(
                $paymentSource,
                $refundRial,
                sprintf('ویرایش سفارش #%s - کاهش مبلغ', $order->id)
            );

            if (!$refundResult['success']) {
                throw new RuntimeException('استرداد زرین‌پال ناموفق بود: ' . $refundResult['message']);
            }

            $this->recordRefundTransaction(
                $order,
                $orderTransaction,
                $paymentSource,
                $refundToman,
                $oldAmount,
                $newAmount,
                'order_edited_down',
                $refundResult,
                $ip
            );

            $this->syncOrderPaymentTransactionAmount($order, $comparison['new_order_amount']);

            if ($walletDelta !== 0) {
                $this->adjustRestaurantWallet($order->restaurant, $walletDelta);
            }

            $this->sendSms(
                $order->phone_number,
                sprintf(
                    "سفارش #%s ویرایش شد.\nمبلغ %s تومان به حساب شما بازگردانده شد.",
                    $order->id,
                    number_format($refundToman)
                ),
                $order
            );

            return [
                'action' => 'refund',
                'refund_toman' => $refundToman,
                'wallet_delta_toman' => $walletDelta,
                'fee_delta_toman' => $comparison['fee_delta_toman'],
            ];
        });
    }

    /**
     * @param  array<string, mixed>  $comparison
     */
    protected function processAdditionalCharge(
        Order $order,
        float $oldAmount,
        float $newAmount,
        array $comparison,
        ?string $ip
    ): array {
        $feeRate = OrderServiceFeeResolver::rateForOrder($order);
        $deltaBase = $comparison['wallet_delta_toman'];
        $chargePayable = OrderPaymentCalculator::gatewayPayableToman($deltaBase, $feeRate);
        $chargeFee = OrderPaymentCalculator::serviceFeeToman($deltaBase, $feeRate);

        $manualCharge = Transaction::create([
            'product_name' => sprintf('پرداخت در محل مابه‌التفاوت سفارش #%s', $order->id),
            'product_id' => $order->id,
            'product_main' => $order->id,
            'user_id' => $order->restaurant->user_id,
            'post_id' => $order->restaurant_id,
            'base_amount' => $deltaBase,
            'amount' => $deltaBase,
            'totalAmount' => $deltaBase,
            'currency_code' => post_options($order->restaurant_id, 'currency_code'),
            'transaction_method' => self::MANUAL_CHARGE_TRANSACTION_METHOD,
            'transaction_type' => self::MANUAL_CHARGE_TRANSACTION_METHOD,
            'transaction_ip' => $ip,
            'transaction_gatway' => 'cash',
            'transaction_description' => sprintf('پرداخت در محل مابه‌التفاوت ویرایش سفارش آنلاین #%s', $order->id),
            'order_ids' => json_encode([$order->id]),
            'details' => [
                'pay_via' => 'pay_on_counter',
                'collection_method' => 'pay_on_counter',
                'phone' => $order->phone_number,
                'customer_name' => $order->customer_name,
                'adjustment_type' => 'order_edit_increase',
                'old_order_amount' => $comparison['old_order_amount'],
                'new_order_amount' => $comparison['new_order_amount'],
                'delta_base_toman' => $deltaBase,
                'delta_payable_toman' => $chargePayable,
                'delta_fee_toman' => $chargeFee,
                'fee_rate' => $feeRate,
                'wallet_delta_toman' => 0,
                'original_pay_via' => 'pay_online',
            ],
            'status' => Transaction::STATUS_PENDING,
        ]);

        $smsSent = $this->sendSms(
            $order->phone_number,
            sprintf(
                "سفارش #%s ویرایش شد.\nمبلغ سفارش افزایش یافت.\nلطفاً %s تومان  را در محل پرداخت کنید.",
                $order->id,
                number_format($chargePayable)
            ),
            $order
        );

        return [
            'action' => 'manual_charge',
            'charge_toman' => $deltaBase,
            'charge_payable_toman' => $chargePayable,
            'charge_fee_toman' => $chargeFee,
            'old_order_amount' => $comparison['old_order_amount'],
            'new_order_amount' => $comparison['new_order_amount'],
            'manual_charge_transaction_id' => $manualCharge->id,
            'sms_sent' => $smsSent,
        ];
    }

    public function processAdjustmentPaymentSuccess(Transaction $adjustment): void
    {
        if ($adjustment->transaction_method !== self::ADJUSTMENT_TRANSACTION_METHOD) {
            return;
        }

        $details = $this->normalizeDetails($adjustment->details);
        $orderId = (int) ($adjustment->product_main ?? $adjustment->product_id ?? 0);
        $newAmount = (int) ($details['new_order_amount'] ?? 0);
        $deltaBase = (float) ($adjustment->totalAmount ?? 0);

        DB::transaction(function () use ($adjustment, $orderId, $newAmount, $deltaBase, $details) {
            $order = Order::find($orderId);
            if (!$order) {
                return;
            }

            $feeRate = OrderServiceFeeResolver::rateFromTransactionDetails($details)
                ?? OrderServiceFeeResolver::rateForOrder($order);

            $orderTransaction = $this->findOrderPaymentTransaction($order);
            if ($orderTransaction && $newAmount > 0) {
                $orderTransaction->base_amount = $newAmount;
                $orderTransaction->amount = $newAmount;
                $orderTransaction->totalAmount = $newAmount;
                $orderTransaction->save();
            }

            $this->adjustRestaurantWallet($order->restaurant, $deltaBase);

            $paidDelta = OrderPaymentCalculator::gatewayPayableToman($deltaBase, $feeRate);
            $this->sendSms(
                $order->phone_number,
                sprintf(
                    "پرداخت مابه‌التفاوت سفارش #%s با موفقیت انجام شد.\nمبلغ %s تومان دریافت شد.",
                    $order->id,
                    number_format($paidDelta)
                ),
                $order
            );
        });
    }

    protected function syncOrderPaymentTransactionAmount(Order $order, float $newOrderAmount): void
    {
        $transaction = $this->findOrderPaymentTransaction($order);

        if (!$transaction) {
            return;
        }

        $details = $this->normalizeDetails($transaction->details);
        $orderAmounts = $details['order_amounts'] ?? [];

        if (is_object($orderAmounts)) {
            $orderAmounts = (array) $orderAmounts;
        }

        if (!is_array($orderAmounts)) {
            $orderAmounts = [];
        }

        $oldOrderAmount = $this->getPaidOrderAmount($order);
        $newOrderAmount = max(0, (float) $newOrderAmount);
        $orderAmounts[(string) $order->id] = (int) round($newOrderAmount);
        $details['order_amounts'] = $orderAmounts;

        $orderIds = json_decode($transaction->order_ids, true);
        if (is_string($orderIds)) {
            $orderIds = json_decode($orderIds, true);
        }
        $orderIds = is_array($orderIds) ? $orderIds : [];

        if (count($orderIds) > 1) {
            $aggregateAmount = max(0, (float) ($transaction->totalAmount ?? 0) + ($newOrderAmount - $oldOrderAmount));
        } else {
            $aggregateAmount = $newOrderAmount;
        }

        $transaction->base_amount = $aggregateAmount;
        $transaction->amount = $aggregateAmount;
        $transaction->totalAmount = $aggregateAmount;
        $transaction->details = $details;
        $transaction->save();
    }

    protected function assertRefundableAmount(Transaction $paymentSource, int $refundRial): void
    {
        $details = $this->normalizeDetails($paymentSource->details);
        $paidRial = (int) ($details['request_amount_rial'] ?? 0);
        $alreadyRefundedRial = (int) ($details['refunded_amount_rial'] ?? 0);

        if ($paidRial <= 0) {
            throw new RuntimeException('مبلغ پرداخت‌شده برای محاسبه استرداد یافت نشد.');
        }

        if (($alreadyRefundedRial + $refundRial) > $paidRial) {
            throw new RuntimeException('مبلغ استرداد از مانده قابل بازگشت بیشتر است.');
        }

        if ($refundRial > 0 && $refundRial < 20000) {
            throw new RuntimeException('حداقل مبلغ استرداد زرین‌پال ۲٬۰۰۰ تومان است.');
        }
    }

    /**
     * @param  array<string, mixed>  $refundResult
     */
    protected function recordRefundTransaction(
        Order $order,
        Transaction $orderTransaction,
        Transaction $paymentSource,
        int $refundToman,
        float $oldAmount,
        float $newAmount,
        string $reason,
        array $refundResult,
        ?string $ip
    ): void {
        $refundRial = OrderPaymentCalculator::tomanToRial($refundToman);

        $sourceDetails = $this->normalizeDetails($paymentSource->details);
        $sourceDetails['refunded_amount_rial'] = ((int) ($sourceDetails['refunded_amount_rial'] ?? 0)) + $refundRial;
        $sourceDetails['refunds'] = array_values(array_merge(
            is_array($sourceDetails['refunds'] ?? null) ? $sourceDetails['refunds'] : [],
            [[
                'order_id' => $order->id,
                'amount_toman' => $refundToman,
                'amount_rial' => $refundRial,
                'reason' => $reason,
                'at' => now()->toIso8601String(),
            ]]
        ));
        $paymentSource->details = $sourceDetails;
        $paymentSource->save();

        if ((int) $sourceDetails['refunded_amount_rial'] >= (int) ($sourceDetails['request_amount_rial'] ?? 0)) {
            $orderTransaction->status = Transaction::STATUS_REFUNDED;
            $orderTransaction->save();
        }

        Transaction::create([
            'product_name' => sprintf('استرداد سفارش #%s', $order->id),
            'product_id' => $order->id,
            'product_main' => $order->id,
            'user_id' => $order->restaurant->user_id,
            'post_id' => $order->restaurant_id,
            'base_amount' => -$refundToman,
            'amount' => -$refundToman,
            'totalAmount' => -$refundToman,
            'currency_code' => post_options($order->restaurant_id, 'currency_code'),
            'transaction_method' => self::REFUND_TRANSACTION_TYPE,
            'transaction_type' => self::REFUND_TRANSACTION_TYPE,
            'transaction_ip' => $ip,
            'transaction_description' => sprintf('استرداد آنلاین سفارش #%s', $order->id),
            'order_ids' => json_encode([$order->id]),
            'payment_id' => $paymentSource->payment_id,
            'transaction_gatway' => 'zarinpal',
            'details' => [
                'reason' => $reason,
                'old_order_amount' => (int) round($oldAmount),
                'new_order_amount' => (int) round($newAmount),
                'refund_toman' => $refundToman,
                'refund_rial' => $refundRial,
                'fee_included' => true,
                'zarinpal' => $refundResult,
            ],
            'status' => Transaction::STATUS_SUCCESS,
        ]);
    }

    public function adjustRestaurantWallet(?Post $restaurant, float $deltaToman): void
    {
        if (!$restaurant || abs($deltaToman) < 1) {
            return;
        }

        DB::transaction(function () use ($restaurant, $deltaToman) {
            $locked = Post::whereKey($restaurant->id)->lockForUpdate()->first();
            if (!$locked) {
                return;
            }

            $locked->wallet = ((float) ($locked->wallet ?? 0)) + $deltaToman;
            $locked->save();

            if ($locked->wallet < 0) {
                Log::warning('Restaurant wallet went negative after order payment adjustment', [
                    'restaurant_id' => $locked->id,
                    'wallet' => $locked->wallet,
                    'delta' => $deltaToman,
                ]);
            }
        });
    }

    protected function sendSms(?string $mobile, string $message, ?Order $order = null): bool
    {
        if (empty($mobile) || empty($message)) {
            return false;
        }

        try {
            $restaurant = $order?->restaurant;
            if (!$restaurant && $order?->restaurant_id) {
                $restaurant = Post::find($order->restaurant_id);
            }
            $owner = app(SmsCreditService::class)->ownerForRestaurant($restaurant);

            return app(SmsCreditService::class)->sendBilled($owner, $mobile, $message, [
                'reason' => 'order_payment',
                'restaurant_id' => $restaurant?->id ?? $order?->restaurant_id,
            ]);
        } catch (\Throwable $exception) {
            Log::error('Order payment SMS failed: ' . $exception->getMessage(), [
                'mobile' => $mobile,
            ]);

            return false;
        }
    }

    /**
     * @param  mixed  $details
     */
    protected function normalizeDetails($details): array
    {
        if ($details instanceof \Illuminate\Support\Collection) {
            return $details->toArray();
        }

        if (is_object($details)) {
            return (array) $details;
        }

        return is_array($details) ? $details : [];
    }
}
