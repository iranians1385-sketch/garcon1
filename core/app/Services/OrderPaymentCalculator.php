<?php

namespace App\Services;

class OrderPaymentCalculator
{
    public const DEFAULT_FEE_RATE = 0.0;

    /** @deprecated Use DEFAULT_FEE_RATE or OrderServiceFeeResolver */
    public const FEE_RATE = self::DEFAULT_FEE_RATE;

    protected static function resolveRate(?float $feeRate): float
    {
        if ($feeRate === null) {
            return self::DEFAULT_FEE_RATE;
        }

        return OrderServiceFeeResolver::normalizeRate($feeRate);
    }

    /**
     * Total amount the customer pays online (order amount + service fee, rounded up).
     */
    public static function gatewayPayableToman(float $orderAmount, ?float $feeRate = null): int
    {
        if ($orderAmount <= 0) {
            return 0;
        }

        $rate = self::resolveRate($feeRate);

        return (int) ceil($orderAmount * (1 + $rate));
    }

    /**
     * Platform service fee portion included in the gateway payable amount.
     */
    public static function serviceFeeToman(float $orderAmount, ?float $feeRate = null): int
    {
        if ($orderAmount <= 0) {
            return 0;
        }

        return self::gatewayPayableToman($orderAmount, $feeRate) - (int) round($orderAmount);
    }

    public static function tomanToRial(int $toman): int
    {
        return (int) round($toman * 10);
    }

    public static function rialToToman(int $rial): int
    {
        return (int) round($rial / 10);
    }

    /**
     * Compare two order amounts and return customer/wallet/fee deltas.
     *
     * @return array{
     *     old_order_amount: int,
     *     new_order_amount: int,
     *     old_payable_toman: int,
     *     new_payable_toman: int,
     *     old_fee_toman: int,
     *     new_fee_toman: int,
     *     customer_delta_toman: int,
     *     wallet_delta_toman: int,
     *     fee_delta_toman: int
     * }
     */
    public static function compareAmounts(float $oldOrderAmount, float $newOrderAmount, ?float $feeRate = null): array
    {
        $oldOrder = (int) round($oldOrderAmount);
        $newOrder = (int) round($newOrderAmount);
        $oldPayable = self::gatewayPayableToman($oldOrderAmount, $feeRate);
        $newPayable = self::gatewayPayableToman($newOrderAmount, $feeRate);

        return [
            'old_order_amount' => $oldOrder,
            'new_order_amount' => $newOrder,
            'old_payable_toman' => $oldPayable,
            'new_payable_toman' => $newPayable,
            'old_fee_toman' => self::serviceFeeToman($oldOrderAmount, $feeRate),
            'new_fee_toman' => self::serviceFeeToman($newOrderAmount, $feeRate),
            'customer_delta_toman' => $newPayable - $oldPayable,
            'wallet_delta_toman' => $newOrder - $oldOrder,
            'fee_delta_toman' => self::serviceFeeToman($newOrderAmount, $feeRate) - self::serviceFeeToman($oldOrderAmount, $feeRate),
        ];
    }
}
