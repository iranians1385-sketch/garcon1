<?php

namespace App\Services\Loyalty;

use App\Models\Order;
use App\Models\RestaurantCampaign;
use App\Models\RestaurantCoupon;
use App\Models\RestaurantCustomer;
use RuntimeException;

class LoyaltyCheckoutService
{
    public function __construct(
        private CustomerService $customerService,
        private PointsService $pointsService,
        private CouponService $couponService,
        private CampaignService $campaignService,
    ) {
    }

    /**
     * @param  array{coupon_code?:string|null, points_to_redeem?:int, referral_code?:string|null, cart_items?:array}  $options
     * @return array{
     *   subtotal:int,
     *   campaign_discount:int,
     *   coupon_discount:int,
     *   points_discount:int,
     *   points_to_redeem:int,
     *   total_discount:int,
     *   payable:int,
     *   campaign_id:?int,
     *   campaign_title:?string,
     *   coupon_code:?string,
     *   customer:?RestaurantCustomer,
     *   settings_enabled:bool,
     *   points_balance:int,
     *   points_multiplier:float
     * }
     */
    public function preview(int $restaurantId, int $subtotal, ?string $phone, array $options = []): array
    {
        $settings = $this->customerService->ensureDefaultSettings($restaurantId);
        $customer = $phone ? $this->customerService->findByPhone($restaurantId, $phone) : null;
        if (!$customer && $phone && normalize_iranian_mobile($phone)) {
            // preview-only soft customer lookup; do not create yet
            $customer = null;
        }

        $priority = $settings->priorityList() ?: ['campaign', 'coupon', 'points'];
        $remaining = max(0, $subtotal);
        $campaignDiscount = 0;
        $couponDiscount = 0;
        $pointsDiscount = 0;
        $pointsToRedeem = 0;
        $campaignId = null;
        $campaignTitle = null;
        $couponCode = null;
        $cartItems = $options['cart_items'] ?? [];

        foreach ($priority as $step) {
            if ($remaining <= 0) {
                break;
            }

            if ($step === 'campaign') {
                $best = $this->campaignService->bestCartDiscount($restaurantId, $remaining, $cartItems, $customer);
                if ($best['discount'] > 0) {
                    $campaignDiscount = min($remaining, (int) $best['discount']);
                    $campaignId = $best['campaign_id'];
                    $campaignTitle = $best['title'];
                    $remaining -= $campaignDiscount;
                }
            }

            if ($step === 'coupon' && !empty($options['coupon_code'])) {
                $coupon = $this->couponService->findValid($restaurantId, (string) $options['coupon_code']);
                if (!$coupon) {
                    throw new RuntimeException('کد تخفیف معتبر نیست.');
                }
                $couponDiscount = min($remaining, $this->couponService->assertUsable($coupon, $customer, $subtotal));
                $couponCode = $coupon->code;
                $remaining -= $couponDiscount;
            }

            if ($step === 'points' && $settings->enabled && $customer) {
                $requested = max(0, (int) ($options['points_to_redeem'] ?? 0));
                if ($requested > 0) {
                    if ($requested < $settings->min_redeem_points) {
                        throw new RuntimeException('حداقل امتیاز قابل خرج رعایت نشده است.');
                    }
                    if ($requested > $customer->points_balance) {
                        throw new RuntimeException('امتیاز کافی ندارید.');
                    }
                    $maxMoney = (int) floor($subtotal * $settings->max_redeem_percent / 100);
                    $maxMoney = min($maxMoney, $remaining);
                    $maxPoints = $this->pointsService->moneyToPoints($maxMoney, $settings);
                    $pointsToRedeem = min($requested, $maxPoints);
                    $pointsDiscount = min($remaining, $this->pointsService->pointsToMoney($pointsToRedeem, $settings));
                    $remaining -= $pointsDiscount;
                }
            }
        }

        $totalDiscount = $campaignDiscount + $couponDiscount + $pointsDiscount;

        return [
            'subtotal' => $subtotal,
            'campaign_discount' => $campaignDiscount,
            'coupon_discount' => $couponDiscount,
            'points_discount' => $pointsDiscount,
            'points_to_redeem' => $pointsToRedeem,
            'total_discount' => $totalDiscount,
            'payable' => max(0, $subtotal - $totalDiscount),
            'campaign_id' => $campaignId,
            'campaign_title' => $campaignTitle,
            'coupon_code' => $couponCode,
            'customer' => $customer,
            'settings_enabled' => (bool) $settings->enabled,
            'points_balance' => (int) ($customer?->points_balance ?? 0),
            'points_multiplier' => $this->campaignService->activePointsMultiplier($restaurantId),
            'tier' => $customer?->tier ? [
                'id' => $customer->tier->id,
                'name' => $customer->tier->name,
                'earn_multiplier' => $customer->tier->earn_multiplier,
            ] : null,
            'referral_code' => $customer?->referral_code,
        ];
    }

    /**
     * Apply loyalty discounts onto a persisted order and finalize redemptions.
     *
     * @param  array{coupon_code?:string|null, points_to_redeem?:int, referral_code?:string|null, cart_items?:array, birthday?:string|null}  $options
     */
    public function applyToOrder(Order $order, int $subtotal, array $options = []): array
    {
        $preview = $this->preview(
            (int) $order->restaurant_id,
            $subtotal,
            $order->phone_number,
            $options
        );

        $customer = $this->customerService->upsertFromOrder(
            $order,
            $options['referral_code'] ?? null,
            $options['birthday'] ?? null
        );
        $preview['customer'] = $customer;

        $order->customer_id = $customer?->id;
        $order->coupon_code = $preview['coupon_code'];
        $order->discount_amount = (int) $preview['total_discount'];
        $order->points_redeemed = (int) $preview['points_to_redeem'];
        $order->campaign_id = $preview['campaign_id'];
        $order->price = max(0, $subtotal - (int) $preview['total_discount']);
        $order->save();

        if ($preview['coupon_code'] && $preview['coupon_discount'] > 0) {
            $coupon = RestaurantCoupon::where('restaurant_id', $order->restaurant_id)
                ->whereRaw('UPPER(code) = ?', [strtoupper($preview['coupon_code'])])
                ->first();
            if ($coupon) {
                $this->couponService->redeem($coupon, $customer, $order->id, (int) $preview['coupon_discount']);
            }
        }

        if ($preview['campaign_id'] && $preview['campaign_discount'] > 0) {
            $campaign = RestaurantCampaign::find($preview['campaign_id']);
            if ($campaign) {
                $this->campaignService->redeem($campaign, $customer, $order->id, (int) $preview['campaign_discount']);
            }
        }

        if ($customer && $preview['points_to_redeem'] > 0) {
            $this->pointsService->debit(
                $customer,
                (int) $preview['points_to_redeem'],
                'redeem',
                $order->id,
                'خرج امتیاز در سفارش'
            );
        }

        return $preview;
    }

    public function finalizeEarn(Order $order): int
    {
        if (in_array($order->status, ['cancelled'], true)) {
            return 0;
        }

        $multiplier = $this->campaignService->activePointsMultiplier((int) $order->restaurant_id);
        return $this->pointsService->earnForOrder($order, $multiplier);
    }
}
