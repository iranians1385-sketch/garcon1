<?php

namespace App\Services\Loyalty;

use App\Models\CouponRedemption;
use App\Models\RestaurantCoupon;
use App\Models\RestaurantCustomer;
use RuntimeException;

class CouponService
{
    public function findValid(int $restaurantId, string $code): ?RestaurantCoupon
    {
        $coupon = RestaurantCoupon::where('restaurant_id', $restaurantId)
            ->whereRaw('UPPER(code) = ?', [strtoupper(trim($code))])
            ->first();

        if (!$coupon || !$coupon->isCurrentlyValid()) {
            return null;
        }

        return $coupon;
    }

    public function calculateDiscount(RestaurantCoupon $coupon, int $subtotal): int
    {
        if ($subtotal < (int) $coupon->min_order) {
            return 0;
        }

        if ($coupon->type === 'fixed') {
            return min($subtotal, (int) $coupon->value);
        }

        $discount = (int) floor($subtotal * ((int) $coupon->value) / 100);
        $maxDiscount = (int) ($coupon->max_discount ?? 0);
        if ($maxDiscount > 0) {
            $discount = min($discount, $maxDiscount);
        }

        return $discount;
    }

    public function assertUsable(RestaurantCoupon $coupon, ?RestaurantCustomer $customer, int $subtotal): int
    {
        if (!$coupon->isCurrentlyValid()) {
            throw new RuntimeException('کد تخفیف معتبر نیست یا منقضی شده است.');
        }

        if ($subtotal < (int) $coupon->min_order) {
            throw new RuntimeException('حداقل مبلغ سفارش برای این کد رعایت نشده است.');
        }

        if ($customer && $coupon->per_customer_limit) {
            $usedByCustomer = CouponRedemption::where('coupon_id', $coupon->id)
                ->where('customer_id', $customer->id)
                ->count();
            if ($usedByCustomer >= $coupon->per_customer_limit) {
                throw new RuntimeException('سقف استفاده از این کد برای شما تمام شده است.');
            }
        }

        $discount = $this->calculateDiscount($coupon, $subtotal);
        if ($discount <= 0) {
            throw new RuntimeException('این کد روی سبد فعلی قابل اعمال نیست.');
        }

        return $discount;
    }

    public function redeem(RestaurantCoupon $coupon, ?RestaurantCustomer $customer, ?int $orderId, int $discount): void
    {
        CouponRedemption::create([
            'coupon_id' => $coupon->id,
            'customer_id' => $customer?->id,
            'order_id' => $orderId,
            'discount_amount' => $discount,
        ]);
        $coupon->increment('used');
    }
}
