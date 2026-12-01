<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Transaction;

class OrderServiceFeeResolver
{
    public const DEFAULT_RATE_PERCENT = 0.0;

    public const DEFAULT_RATE = 0.0;

    public const USER_OPTION_KEY = 'order_service_fee_rate';

    public static function defaultRate(): float
    {
        return self::DEFAULT_RATE;
    }

    public static function rateForUser(?int $userId): float
    {
        if (empty($userId)) {
            return self::DEFAULT_RATE;
        }

        $stored = user_options($userId, self::USER_OPTION_KEY);

        if ($stored === false || $stored === null || $stored === '') {
            return self::DEFAULT_RATE;
        }

        return self::normalizeRate((float) $stored);
    }

    public static function percentForUser(?int $userId): float
    {
        return self::normalizePercentInput((float) (self::rateForUser($userId) * 100));
    }

    /**
     * Accept decimal (0.05) or percent (5) and clamp to 0–100%.
     */
    public static function normalizeRate(float $value): float
    {
        if ($value > 1) {
            $value = $value / 100;
        }

        return max(0, min(1, $value));
    }

    public static function normalizePercentInput(float $percent): float
    {
        return max(0, min(100, $percent));
    }

    public static function rateFromTransactionDetails(?array $details): ?float
    {
        if (!is_array($details) || !array_key_exists('fee_rate', $details)) {
            return null;
        }

        return self::normalizeRate((float) $details['fee_rate']);
    }

    public static function rateForOrder(Order $order): float
    {
        /** @var OrderOnlinePaymentService $onlinePaymentService */
        $onlinePaymentService = app(OrderOnlinePaymentService::class);
        $transaction = $onlinePaymentService->findOrderPaymentTransaction($order);

        if ($transaction) {
            $stored = self::rateFromTransactionDetails(self::normalizeDetails($transaction->details));
            if ($stored !== null) {
                return $stored;
            }
        }

        $feeTransaction = Transaction::query()
            ->where('transaction_type', 'restaurant_service_fee')
            ->where('product_id', $order->id)
            ->where('status', Transaction::STATUS_SUCCESS)
            ->latest('id')
            ->first();

        if ($feeTransaction) {
            $stored = self::rateFromTransactionDetails(self::normalizeDetails($feeTransaction->details));
            if ($stored !== null) {
                return $stored;
            }
        }

        return self::rateForUser($order->restaurant?->user_id);
    }

    /**
     * @return array<string, mixed>
     */
    protected static function normalizeDetails(mixed $details): array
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
