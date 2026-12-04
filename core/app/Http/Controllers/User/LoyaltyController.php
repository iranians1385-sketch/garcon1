<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Controllers\User\Concerns\InteractsWithLoyaltyRestaurants;
use App\Models\LoyaltyPointLedger;
use App\Models\LoyaltySetting;
use App\Models\LoyaltySmsLog;
use App\Models\LoyaltyTier;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\RestaurantCampaign;
use App\Models\RestaurantCoupon;
use App\Models\RestaurantCustomer;
use App\Services\GuestPhoneTrustService;
use App\Services\Loyalty\CampaignService;
use App\Services\Loyalty\CustomerService;
use App\Services\Loyalty\LoyaltyCheckoutService;
use App\Services\Loyalty\PointsService;
use App\Services\SmsCreditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class LoyaltyController extends Controller
{
    use InteractsWithLoyaltyRestaurants;

    public function __construct(
        private CustomerService $customerService,
        private PointsService $pointsService,
        private CampaignService $campaignService,
        private LoyaltyCheckoutService $checkoutService,
        private GuestPhoneTrustService $phoneTrust,
        private SmsCreditService $smsCredits,
    ) {
    }

    public function dashboard(Request $request)
    {
        $assistMode = $this->isAssistRequest($request);
        $restaurantId = $this->resolveRestaurantId($request->integer('restaurant_id') ?: null);
        $restaurants = $this->accessibleRestaurants();

        if (!$restaurantId) {
            return Inertia::render('User/Loyalty/Dashboard', [
                'assistMode' => $assistMode,
                'assistContext' => $this->assistContextProps($request),
                'restaurants' => $restaurants,
                'restaurantId' => null,
                'stats' => null,
                'setupHints' => null,
                'labels' => $this->labels(),
            ]);
        }

        if (!$assistMode) {
            $this->customerService->ensureDefaultSettings($restaurantId);
        }

        $stats = [
            'customers' => RestaurantCustomer::where('restaurant_id', $restaurantId)->count(),
            'active_30d' => RestaurantCustomer::where('restaurant_id', $restaurantId)
                ->where('last_order_at', '>=', now()->subDays(30))->count(),
            'points_issued' => (int) LoyaltyPointLedger::where('restaurant_id', $restaurantId)
                ->where('type', 'credit')->sum('points'),
            'points_redeemed' => (int) abs(LoyaltyPointLedger::where('restaurant_id', $restaurantId)
                ->where('type', 'debit')->sum('points')),
            'active_campaigns' => RestaurantCampaign::where('restaurant_id', $restaurantId)
                ->where('status', 'active')->count(),
            'active_coupons' => RestaurantCoupon::where('restaurant_id', $restaurantId)
                ->where('active', true)->count(),
            'returning_rate' => $this->returningRate($restaurantId),
        ];

        $settings = LoyaltySetting::where('restaurant_id', $restaurantId)->first();

        return Inertia::render('User/Loyalty/Dashboard', [
            'assistMode' => $assistMode,
            'assistContext' => $this->assistContextProps($request),
            'restaurants' => $restaurants,
            'restaurantId' => $restaurantId,
            'stats' => $stats,
            'setupHints' => $assistMode ? null : [
                'needs_settings' => !$settings || !$settings->enabled,
                'needs_backfill' => ($stats['customers'] ?? 0) === 0,
                'needs_coupon' => ($stats['active_coupons'] ?? 0) === 0,
            ],
            'labels' => $this->labels(),
        ]);
    }

    public function customers(Request $request)
    {
        $assistMode = $this->isAssistRequest($request);
        $restaurantId = $this->resolveRestaurantId($request->integer('restaurant_id') ?: null);
        $restaurants = $this->accessibleRestaurants();
        $customers = [];
        $tiers = [];

        if ($restaurantId) {
            if (!$assistMode) {
                $this->customerService->ensureDefaultSettings($restaurantId);
            }
            $query = RestaurantCustomer::where('restaurant_id', $restaurantId)->with('tier');

            if (!$assistMode && ($search = trim((string) $request->get('q')))) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('referral_code', 'like', "%{$search}%");
                });
            }

            if ($request->filled('tier_id')) {
                $query->where('tier_id', $request->integer('tier_id'));
            }

            $customers = $query->orderByDesc('last_order_at')->orderByDesc('id')
                ->paginate(20);

            if ($assistMode && $request->filled('tier_id')) {
                $customers->appends(['tier_id' => $request->integer('tier_id')]);
            } elseif (!$assistMode) {
                $customers->withQueryString();
            }

            $customers = $customers
                ->through(fn (RestaurantCustomer $c) => [
                    'id' => $c->id,
                    'name' => $assistMode ? 'عضو باشگاه' : $c->name,
                    'phone' => $assistMode ? '••••••••••' : $c->phone,
                    'points_balance' => $c->points_balance,
                    'lifetime_spend' => $assistMode ? null : $c->lifetime_spend,
                    'lifetime_orders' => $assistMode ? null : $c->lifetime_orders,
                    'tier' => $c->tier?->only(['id', 'name']),
                    'birthday' => $assistMode ? null : optional($c->birthday)->format('Y-m-d'),
                    'referral_code' => $assistMode ? null : $c->referral_code,
                    'last_order_at' => $assistMode ? null : optional($c->last_order_at)?->format('Y-m-d H:i'),
                ]);

            $tiers = LoyaltyTier::where('restaurant_id', $restaurantId)->orderBy('sort_order')->get(['id', 'name']);
        }

        return Inertia::render('User/Loyalty/Customers', [
            'assistMode' => $assistMode,
            'assistContext' => $this->assistContextProps($request),
            'restaurants' => $restaurants,
            'restaurantId' => $restaurantId,
            'customers' => $customers,
            'tiers' => $tiers,
            'filters' => [
                'q' => $assistMode ? '' : $request->get('q', ''),
                'tier_id' => $request->get('tier_id', ''),
            ],
            'labels' => $this->labels(),
        ]);
    }

    public function customerShow(Request $request, RestaurantCustomer $customer)
    {
        $assistMode = $this->isAssistRequest($request);
        abort_unless($this->findAccessibleRestaurant((int) $customer->restaurant_id), 403);

        $customer->load('tier');
        $ledgers = LoyaltyPointLedger::where('customer_id', $customer->id)
            ->latest('id')
            ->limit(50)
            ->get(['id', 'points', 'type', 'reason', 'note', 'created_at']);

        if ($assistMode) {
            $ledgers = $ledgers->map(fn (LoyaltyPointLedger $ledger) => [
                'id' => $ledger->id,
                'points' => $ledger->points,
                'type' => $ledger->type,
                'reason' => 'تغییر امتیاز',
                'note' => null,
                'created_at' => optional($ledger->created_at)->format('Y-m-d H:i'),
            ]);
        }

        return Inertia::render('User/Loyalty/CustomerShow', [
            'assistMode' => $assistMode,
            'assistContext' => $this->assistContextProps($request),
            'restaurants' => $this->accessibleRestaurants(),
            'restaurantId' => $customer->restaurant_id,
            'customer' => [
                'id' => $customer->id,
                'name' => $assistMode ? 'عضو باشگاه' : $customer->name,
                'phone' => $assistMode ? '••••••••••' : $customer->phone,
                'birthday' => $assistMode ? null : optional($customer->birthday)->format('Y-m-d'),
                'points_balance' => $customer->points_balance,
                'lifetime_spend' => $assistMode ? null : $customer->lifetime_spend,
                'lifetime_points' => (int) $customer->lifetime_points,
                'lifetime_orders' => $assistMode ? null : $customer->lifetime_orders,
                'referral_code' => $assistMode ? null : $customer->referral_code,
                'tier' => $customer->tier?->only($assistMode ? ['id', 'name'] : ['id', 'name', 'earn_multiplier']),
                'tier_id' => $customer->tier_id,
                'tier_locked' => $assistMode ? false : (bool) $customer->tier_locked,
                'last_order_at' => $assistMode ? null : optional($customer->last_order_at)?->format('Y-m-d H:i'),
            ],
            'tiers' => $assistMode ? [] : LoyaltyTier::where('restaurant_id', $customer->restaurant_id)
                ->orderBy('sort_order')
                ->get(['id', 'name', 'min_points']),
            'ledgers' => $ledgers,
            'labels' => $this->labels(),
        ]);
    }

    private function isAssistRequest(Request $request): bool
    {
        return $request->user()
            && $request->user()->isCommunityPartner()
            && $request->attributes->get('assist_restaurant') instanceof \App\Models\Post;
    }

    private function assistContextProps(Request $request): ?array
    {
        if (!$this->isAssistRequest($request)) {
            return null;
        }

        $restaurant = $request->attributes->get('assist_restaurant');
        $owner = $request->attributes->get('assist_owner');
        $session = $request->attributes->get('assist_session');
        $grant = $request->attributes->get('assist_grant');

        return [
            'cafe' => ['id' => $restaurant->id, 'title' => $restaurant->title],
            'ownerName' => $owner?->name ?? '',
            'prName' => $request->user()->name ?? '',
            'restaurantId' => $restaurant->id,
            'sessionExpiresAt' => $session?->expires_at?->toIso8601String(),
            'permissions' => $grant instanceof \App\Models\AssistGrant
                ? app(\App\Services\People\AssistPermissions::class)->effectivePermissions($grant)
                : [],
        ];
    }

    public function updateCustomer(Request $request, RestaurantCustomer $customer)
    {
        abort_unless($this->findAccessibleRestaurant((int) $customer->restaurant_id), 403);

        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
            'birthday' => ['nullable', 'date'],
            'tier_mode' => ['nullable', 'in:auto,manual'],
            'tier_id' => [
                'nullable',
                'required_if:tier_mode,manual',
                'integer',
                \Illuminate\Validation\Rule::exists('loyalty_tiers', 'id')
                    ->where('restaurant_id', $customer->restaurant_id),
            ],
        ], [
            'tier_id.required_if' => 'برای تعیین دستی، یک سطح عضویت انتخاب کنید.',
            'tier_id.exists' => 'سطح انتخاب‌شده متعلق به این رستوران نیست.',
        ]);

        $tierMode = $data['tier_mode'] ?? null;
        $tierId = $data['tier_id'] ?? null;
        unset($data['tier_mode'], $data['tier_id']);

        $customer->fill($data);

        if ($tierMode === 'manual') {
            $customer->tier_id = (int) $tierId;
            $customer->tier_locked = true;
        } elseif ($tierMode === 'auto') {
            $customer->tier_locked = false;
        }

        $customer->save();

        if ($tierMode === 'auto') {
            app(\App\Services\Loyalty\TierService::class)->recalculate($customer);
        }

        return back()->with('success', 'اطلاعات مشتری ذخیره شد.');
    }

    public function adjustPoints(Request $request, RestaurantCustomer $customer)
    {
        abort_unless($this->findAccessibleRestaurant((int) $customer->restaurant_id), 403);

        $data = $request->validate([
            'points' => ['required', 'integer', 'not_in:0'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $this->pointsService->adjustManual(
                $customer,
                (int) $data['points'],
                $data['note'] ?? 'تنظیم دستی',
                $request->user()->id
            );
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'امتیاز به‌روزرسانی شد.');
    }

    public function settings(Request $request)
    {
        $restaurantId = $this->resolveRestaurantId($request->integer('restaurant_id') ?: null);
        $restaurants = $this->accessibleRestaurants();
        $settings = null;
        $tiers = [];

        if ($restaurantId) {
            $settings = $this->customerService->ensureDefaultSettings($restaurantId);
            $tiers = LoyaltyTier::where('restaurant_id', $restaurantId)
                ->orderBy('sort_order')
                ->get();
        }

        return Inertia::render('User/Loyalty/Settings', [
            'restaurants' => $restaurants,
            'restaurantId' => $restaurantId,
            'settings' => $settings,
            'tiers' => $tiers,
            'labels' => $this->labels(),
        ]);
    }

    public function updateSettings(Request $request)
    {
        $data = $request->validate([
            'restaurant_id' => ['required', 'integer'],
            'enabled' => ['required', 'boolean'],
            'earn_amount' => ['required', 'integer', 'min:1'],
            'earn_points' => ['required', 'integer', 'min:1'],
            'redeem_points' => ['required', 'integer', 'min:1'],
            'redeem_amount' => ['required', 'integer', 'min:1'],
            'min_redeem_points' => ['required', 'integer', 'min:1'],
            'max_redeem_percent' => ['required', 'integer', 'min:1', 'max:100'],
            'birthday_bonus_points' => ['required', 'integer', 'min:0'],
            'birthday_enabled' => ['required', 'boolean'],
            'referral_bonus_points' => ['required', 'integer', 'min:0'],
            'referral_enabled' => ['required', 'boolean'],
            'discount_priority' => ['required', 'string', 'max:100'],
            'tiers' => ['nullable', 'array'],
            'tiers.*.id' => ['nullable', 'integer'],
            'tiers.*.name' => ['required_with:tiers', 'string', 'max:100'],
            'tiers.*.min_points' => ['required_with:tiers', 'integer', 'min:0'],
            'tiers.*.earn_multiplier' => ['required_with:tiers', 'numeric', 'min:0.1', 'max:10'],
            'tiers.*.sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        abort_unless($this->findAccessibleRestaurant((int) $data['restaurant_id']), 403);

        $settings = $this->customerService->ensureDefaultSettings((int) $data['restaurant_id']);
        $settings->fill(collect($data)->except(['restaurant_id', 'tiers'])->all())->save();

        if (!empty($data['tiers'])) {
            $keepIds = [];
            foreach ($data['tiers'] as $index => $tierData) {
                $tier = !empty($tierData['id'])
                    ? LoyaltyTier::where('restaurant_id', $data['restaurant_id'])->whereKey($tierData['id'])->first()
                    : new LoyaltyTier(['restaurant_id' => $data['restaurant_id']]);

                if (!$tier) {
                    continue;
                }

                $tier->fill([
                    'name' => $tierData['name'],
                    'min_points' => $tierData['min_points'],
                    'earn_multiplier' => $tierData['earn_multiplier'],
                    'sort_order' => $tierData['sort_order'] ?? ($index + 1),
                ])->save();
                $keepIds[] = $tier->id;
            }

            LoyaltyTier::where('restaurant_id', $data['restaurant_id'])
                ->whereNotIn('id', $keepIds)
                ->delete();
        }

        // Thresholds may have changed: re-place every non-locked customer of this venue.
        app(\App\Services\Loyalty\TierService::class)->recalculateAll((int) $data['restaurant_id'], false);

        return back()->with('success', 'تنظیمات باشگاه ذخیره شد.');
    }

    public function coupons(Request $request)
    {
        $restaurantId = $this->resolveRestaurantId($request->integer('restaurant_id') ?: null);
        $coupons = [];
        $tiers = [];
        $customers = [];
        $smsBalance = 0;
        $stats = [
            'total' => 0,
            'active' => 0,
            'used' => 0,
        ];

        if ($restaurantId) {
            $this->customerService->ensureDefaultSettings($restaurantId);
            $couponRows = RestaurantCoupon::where('restaurant_id', $restaurantId)
                ->latest('id')
                ->get();
            $coupons = $couponRows->map(function (RestaurantCoupon $coupon) {
                return [
                    'id' => $coupon->id,
                    'code' => $coupon->code,
                    'title' => $coupon->title,
                    'type' => $coupon->type,
                    'value' => $coupon->value,
                    'max_discount' => $coupon->max_discount,
                    'min_order' => $coupon->min_order,
                    'limit' => $coupon->limit,
                    'used' => $coupon->used,
                    'per_customer_limit' => $coupon->per_customer_limit,
                    'starts_at' => optional($coupon->starts_at)?->format('Y-m-d'),
                    'ends_at' => optional($coupon->ends_at)?->format('Y-m-d'),
                    'active' => (bool) $coupon->active,
                    'is_valid_now' => $coupon->isCurrentlyValid(),
                ];
            })->values();

            $stats = [
                'total' => $couponRows->count(),
                'active' => $couponRows->where('active', true)->filter(fn (RestaurantCoupon $c) => $c->isCurrentlyValid())->count(),
                'used' => (int) $couponRows->sum('used'),
            ];

            $tiers = LoyaltyTier::where('restaurant_id', $restaurantId)->orderBy('sort_order')->get(['id', 'name']);
            $customers = RestaurantCustomer::where('restaurant_id', $restaurantId)
                ->orderByDesc('last_order_at')
                ->limit(800)
                ->get(['id', 'name', 'phone', 'tier_id', 'points_balance', 'last_order_at'])
                ->map(fn (RestaurantCustomer $c) => [
                    'id' => $c->id,
                    'name' => $c->name,
                    'phone' => $c->phone,
                    'tier_id' => $c->tier_id,
                    'points_balance' => (int) $c->points_balance,
                    'last_order_at' => optional($c->last_order_at)?->toIso8601String(),
                    'label' => trim(($c->name ?: 'بدون نام') . ' — ' . $c->phone),
                ])
                ->values();

            $restaurant = $this->findAccessibleRestaurant($restaurantId);
            $owner = $this->smsCredits->ownerForRestaurant($restaurant);
            $smsBalance = $owner ? $this->smsCredits->balance($owner) : 0;
        }

        return Inertia::render('User/Loyalty/Coupons', [
            'restaurants' => $this->accessibleRestaurants(),
            'restaurantId' => $restaurantId,
            'coupons' => $coupons,
            'tiers' => $tiers,
            'customers' => $customers,
            'stats' => $stats,
            'smsBalance' => $smsBalance,
            'charsPerUnit' => $this->smsCredits->charsPerUnit(),
            'labels' => $this->labels(),
        ]);
    }

    public function storeCoupon(Request $request)
    {
        $data = $request->validate([
            'restaurant_id' => ['required', 'integer'],
            'code' => ['required', 'string', 'max:40'],
            'title' => ['nullable', 'string', 'max:120'],
            'type' => ['required', 'in:percent,fixed'],
            'value' => ['required', 'integer', 'min:1'],
            'max_discount' => ['nullable', 'integer', 'min:1'],
            'min_order' => ['nullable', 'integer', 'min:0'],
            'limit' => ['nullable', 'integer', 'min:1'],
            'per_customer_limit' => ['nullable', 'integer', 'min:1'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'active' => ['nullable', 'boolean'],
        ]);

        abort_unless($this->findAccessibleRestaurant((int) $data['restaurant_id']), 403);

        if ($data['type'] === 'percent' && (int) $data['value'] > 100) {
            throw ValidationException::withMessages([
                'value' => 'درصد تخفیف نمی‌تواند بیشتر از ۱۰۰ باشد.',
            ]);
        }

        $code = strtoupper(trim($data['code']));
        $exists = RestaurantCoupon::where('restaurant_id', $data['restaurant_id'])
            ->whereRaw('UPPER(code) = ?', [$code])
            ->exists();
        if ($exists) {
            throw ValidationException::withMessages([
                'code' => 'این کد قبلاً برای این مجموعه ثبت شده است.',
            ]);
        }

        RestaurantCoupon::create([
            'restaurant_id' => $data['restaurant_id'],
            'code' => $code,
            'title' => $data['title'] ?? null,
            'type' => $data['type'],
            'value' => $data['value'],
            'max_discount' => $data['type'] === 'percent' ? ($data['max_discount'] ?? null) : null,
            'min_order' => $data['min_order'] ?? 0,
            'limit' => $data['limit'] ?? null,
            'per_customer_limit' => $data['per_customer_limit'] ?? 1,
            'starts_at' => $data['starts_at'] ?? null,
            'ends_at' => $data['ends_at'] ?? null,
            'active' => $data['active'] ?? true,
        ]);

        return back()->with('success', 'کوپن ایجاد شد.');
    }

    public function updateCoupon(Request $request, RestaurantCoupon $coupon)
    {
        abort_unless($this->findAccessibleRestaurant((int) $coupon->restaurant_id), 403);

        $data = $request->validate([
            'code' => ['sometimes', 'string', 'max:40'],
            'title' => ['nullable', 'string', 'max:120'],
            'type' => ['required', 'in:percent,fixed'],
            'value' => ['required', 'integer', 'min:1'],
            'max_discount' => ['nullable', 'integer', 'min:1'],
            'min_order' => ['nullable', 'integer', 'min:0'],
            'limit' => ['nullable', 'integer', 'min:1'],
            'per_customer_limit' => ['nullable', 'integer', 'min:1'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'active' => ['required', 'boolean'],
        ]);

        if ($data['type'] === 'percent' && (int) $data['value'] > 100) {
            throw ValidationException::withMessages([
                'value' => 'درصد تخفیف نمی‌تواند بیشتر از ۱۰۰ باشد.',
            ]);
        }

        if (!empty($data['code'])) {
            $code = strtoupper(trim($data['code']));
            $exists = RestaurantCoupon::where('restaurant_id', $coupon->restaurant_id)
                ->where('id', '!=', $coupon->id)
                ->whereRaw('UPPER(code) = ?', [$code])
                ->exists();
            if ($exists) {
                throw ValidationException::withMessages([
                    'code' => 'این کد قبلاً برای این مجموعه ثبت شده است.',
                ]);
            }
            $data['code'] = $code;
        }

        $data['max_discount'] = $data['type'] === 'percent' ? ($data['max_discount'] ?? null) : null;
        $coupon->update($data);

        return back()->with('success', 'کوپن به‌روزرسانی شد.');
    }

    public function destroyCoupon(RestaurantCoupon $coupon)
    {
        abort_unless($this->findAccessibleRestaurant((int) $coupon->restaurant_id), 403);
        $coupon->delete();
        return back()->with('success', 'کوپن حذف شد.');
    }

    public function sendCouponSms(Request $request, RestaurantCoupon $coupon)
    {
        abort_unless($this->findAccessibleRestaurant((int) $coupon->restaurant_id), 403);

        $data = $request->validate([
            'sms_message' => ['required', 'string', 'max:500'],
            'audience' => ['required', 'in:all,tier,recent,inactive,selected'],
            'audience_rules' => ['nullable', 'array'],
            'audience_rules.tier_ids' => ['nullable', 'array'],
            'audience_rules.tier_ids.*' => ['integer'],
            'audience_rules.days' => ['nullable', 'integer', 'min:1', 'max:365'],
            'audience_rules.customer_ids' => ['nullable', 'array'],
            'audience_rules.customer_ids.*' => ['integer'],
        ]);

        $data['audience_rules'] = $this->normalizeAudienceRules(
            $data['audience'],
            $data['audience_rules'] ?? [],
            (int) $coupon->restaurant_id
        );

        $message = $data['sms_message'];
        if (!str_contains($message, '%code%') && !str_contains($message, $coupon->code)) {
            $message = rtrim($message) . "\nکد تخفیف شما: %code%";
        }

        $this->queueLoyaltySms([
            'restaurant_id' => (int) $coupon->restaurant_id,
            'title' => 'ارسال کد ' . $coupon->code,
            'sms_message' => $message,
            'audience' => $data['audience'],
            'audience_rules' => $data['audience_rules'],
            'rules' => ['coupon_code' => $coupon->code, 'coupon_id' => $coupon->id],
        ]);

        return back()->with('success', 'پیامک کد تخفیف در صف ارسال قرار گرفت.');
    }

    public function campaigns(Request $request)
    {
        $restaurantId = $this->resolveRestaurantId($request->integer('restaurant_id') ?: null);
        $campaigns = [];
        $tiers = [];
        if ($restaurantId) {
            $this->customerService->ensureDefaultSettings($restaurantId);
            $campaigns = RestaurantCampaign::where('restaurant_id', $restaurantId)->latest('id')->get();
            $tiers = LoyaltyTier::where('restaurant_id', $restaurantId)->orderBy('sort_order')->get(['id', 'name']);
        }

        return Inertia::render('User/Loyalty/Campaigns', [
            'restaurants' => $this->accessibleRestaurants(),
            'restaurantId' => $restaurantId,
            'campaigns' => $campaigns,
            'tiers' => $tiers,
            'labels' => $this->labels(),
        ]);
    }

    public function storeCampaign(Request $request)
    {
        $data = $request->validate([
            'restaurant_id' => ['required', 'integer'],
            'title' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:percent_off,fixed_off,buy_x_get_y,points_multiplier,sms_blast'],
            'rules' => ['nullable', 'array'],
            'audience' => ['required', 'in:all,tier,recent,inactive,selected'],
            'audience_rules' => ['nullable', 'array'],
            'audience_rules.tier_ids' => ['nullable', 'array'],
            'audience_rules.tier_ids.*' => ['integer'],
            'audience_rules.days' => ['nullable', 'integer', 'min:1', 'max:365'],
            'audience_rules.customer_ids' => ['nullable', 'array'],
            'audience_rules.customer_ids.*' => ['integer'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date'],
            'status' => ['required', 'in:draft,active,paused,ended'],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'sms_message' => ['nullable', 'string', 'max:500'],
        ]);

        abort_unless($this->findAccessibleRestaurant((int) $data['restaurant_id']), 403);
        $data['audience_rules'] = $this->normalizeAudienceRules(
            $data['audience'],
            $data['audience_rules'] ?? [],
            (int) $data['restaurant_id']
        );

        RestaurantCampaign::create($data);

        return back()->with('success', 'کمپین ایجاد شد.');
    }

    public function updateCampaign(Request $request, RestaurantCampaign $campaign)
    {
        abort_unless($this->findAccessibleRestaurant((int) $campaign->restaurant_id), 403);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:percent_off,fixed_off,buy_x_get_y,points_multiplier,sms_blast'],
            'rules' => ['nullable', 'array'],
            'audience' => ['required', 'in:all,tier,recent,inactive,selected'],
            'audience_rules' => ['nullable', 'array'],
            'audience_rules.tier_ids' => ['nullable', 'array'],
            'audience_rules.tier_ids.*' => ['integer'],
            'audience_rules.days' => ['nullable', 'integer', 'min:1', 'max:365'],
            'audience_rules.customer_ids' => ['nullable', 'array'],
            'audience_rules.customer_ids.*' => ['integer'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date'],
            'status' => ['required', 'in:draft,active,paused,ended'],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'sms_message' => ['nullable', 'string', 'max:500'],
        ]);

        $data['audience_rules'] = $this->normalizeAudienceRules(
            $data['audience'],
            $data['audience_rules'] ?? [],
            (int) $campaign->restaurant_id
        );
        $campaign->update($data);

        return back()->with('success', 'کمپین به‌روزرسانی شد.');
    }

    public function destroyCampaign(RestaurantCampaign $campaign)
    {
        abort_unless($this->findAccessibleRestaurant((int) $campaign->restaurant_id), 403);
        $campaign->delete();
        return back()->with('success', 'کمپین حذف شد.');
    }

    public function sms(Request $request)
    {
        $restaurantId = $this->resolveRestaurantId($request->integer('restaurant_id') ?: null);
        $logs = [];
        $campaigns = [];
        $tiers = [];
        $customers = [];
        $smsBalance = 0;
        $audienceCount = 0;
        $stats = [
            'members' => 0,
            'sent' => 0,
            'failed' => 0,
            'pending' => 0,
            'campaigns' => 0,
        ];

        if ($restaurantId) {
            $this->customerService->ensureDefaultSettings($restaurantId);

            $stats = [
                'members' => RestaurantCustomer::where('restaurant_id', $restaurantId)->count(),
                'sent' => LoyaltySmsLog::where('restaurant_id', $restaurantId)->where('status', 'sent')->count(),
                'failed' => LoyaltySmsLog::where('restaurant_id', $restaurantId)->where('status', 'failed')->count(),
                'pending' => LoyaltySmsLog::where('restaurant_id', $restaurantId)->whereIn('status', ['pending', 'queued'])->count(),
                'campaigns' => RestaurantCampaign::where('restaurant_id', $restaurantId)
                    ->where('type', RestaurantCampaign::TYPE_SMS)
                    ->count(),
            ];

            $logs = LoyaltySmsLog::where('restaurant_id', $restaurantId)
                ->latest('id')
                ->limit(80)
                ->get()
                ->map(fn (LoyaltySmsLog $log) => [
                    'id' => $log->id,
                    'phone' => $log->phone,
                    'message' => $log->message,
                    'status' => $log->status,
                    'error' => $log->error,
                    'campaign_id' => $log->campaign_id,
                    'created_at' => optional($log->created_at)?->timezone(config('app.timezone'))->format('Y/m/d H:i'),
                ])
                ->values();

            $campaigns = RestaurantCampaign::where('restaurant_id', $restaurantId)
                ->where('type', RestaurantCampaign::TYPE_SMS)
                ->latest('id')
                ->limit(12)
                ->get(['id', 'title', 'audience', 'audience_rules', 'status', 'sms_sent_at', 'created_at'])
                ->map(fn (RestaurantCampaign $c) => [
                    'id' => $c->id,
                    'title' => $c->title,
                    'audience' => $c->audience,
                    'status' => $c->status,
                    'sms_sent_at' => optional($c->sms_sent_at)?->format('Y/m/d H:i'),
                    'created_at' => optional($c->created_at)?->format('Y/m/d H:i'),
                ])
                ->values();

            $tiers = LoyaltyTier::where('restaurant_id', $restaurantId)->orderBy('sort_order')->get(['id', 'name']);
            $customers = RestaurantCustomer::where('restaurant_id', $restaurantId)
                ->orderByDesc('last_order_at')
                ->limit(800)
                ->get(['id', 'name', 'phone', 'tier_id', 'points_balance', 'last_order_at'])
                ->map(fn (RestaurantCustomer $c) => [
                    'id' => $c->id,
                    'name' => $c->name,
                    'phone' => $c->phone,
                    'tier_id' => $c->tier_id,
                    'points_balance' => (int) $c->points_balance,
                    'last_order_at' => optional($c->last_order_at)?->toIso8601String(),
                    'label' => trim(($c->name ?: 'بدون نام') . ' — ' . $c->phone),
                ])
                ->values();
            $audienceCount = $stats['members'];
            $restaurant = $this->findAccessibleRestaurant($restaurantId);
            $owner = $this->smsCredits->ownerForRestaurant($restaurant);
            $smsBalance = $owner ? $this->smsCredits->balance($owner) : 0;
        }

        return Inertia::render('User/Loyalty/Sms', [
            'restaurants' => $this->accessibleRestaurants(),
            'restaurantId' => $restaurantId,
            'logs' => $logs,
            'campaigns' => $campaigns,
            'tiers' => $tiers,
            'customers' => $customers,
            'stats' => $stats,
            'smsBalance' => $smsBalance,
            'charsPerUnit' => $this->smsCredits->charsPerUnit(),
            'audienceCount' => $audienceCount,
            'labels' => $this->labels(),
        ]);
    }

    public function sendSms(Request $request)
    {
        $data = $request->validate([
            'restaurant_id' => ['required', 'integer'],
            'title' => ['required', 'string', 'max:255'],
            'sms_message' => ['required', 'string', 'max:500'],
            'audience' => ['required', 'in:all,tier,recent,inactive,selected'],
            'audience_rules' => ['nullable', 'array'],
            'audience_rules.tier_ids' => ['nullable', 'array'],
            'audience_rules.tier_ids.*' => ['integer'],
            'audience_rules.days' => ['nullable', 'integer', 'min:1', 'max:365'],
            'audience_rules.customer_ids' => ['nullable', 'array'],
            'audience_rules.customer_ids.*' => ['integer'],
        ]);

        abort_unless($this->findAccessibleRestaurant((int) $data['restaurant_id']), 403);
        $data['audience_rules'] = $this->normalizeAudienceRules(
            $data['audience'],
            $data['audience_rules'] ?? [],
            (int) $data['restaurant_id']
        );

        $this->queueLoyaltySms([
            'restaurant_id' => (int) $data['restaurant_id'],
            'title' => $data['title'],
            'sms_message' => $data['sms_message'],
            'audience' => $data['audience'],
            'audience_rules' => $data['audience_rules'],
            'rules' => [],
        ]);

        return back()->with('success', 'پیامک‌ها در صف ارسال قرار گرفتند.');
    }

    public function backfill(Request $request)
    {
        $data = $request->validate([
            'restaurant_id' => ['required', 'integer'],
        ]);
        abort_unless($this->findAccessibleRestaurant((int) $data['restaurant_id']), 403);

        $count = $this->customerService->syncFromHistoricalOrders((int) $data['restaurant_id']);

        return back()->with('success', "{$count} ردیف سفارش همگام‌سازی شد.");
    }

    /* ---------- Public QR APIs ---------- */

    public function wallet(Request $request)
    {
        $data = $request->validate([
            'restaurant_id' => ['required', 'integer'],
            'phone' => ['required', 'string', 'max:20'],
        ]);

        $phone = normalize_iranian_mobile($data['phone']);
        if (!$phone) {
            return response()->json(['success' => false, 'message' => 'شماره موبایل نامعتبر است.'], 422);
        }

        if (!$this->isPhoneVerified($phone)) {
            return response()->json([
                'success' => false,
                'message' => 'ابتدا شماره را تایید کنید.',
                'require_otp' => true,
            ], 422);
        }

        $this->customerService->ensureDefaultSettings((int) $data['restaurant_id']);
        $restaurantId = (int) $data['restaurant_id'];
        $customer = $this->customerService->findByPhone($restaurantId, $phone);
        $settings = LoyaltySetting::where('restaurant_id', $restaurantId)->first();
        $enabled = (bool) ($settings?->enabled ?? false);

        $hasActiveCoupons = false;
        $hasActiveCampaign = false;
        if ($enabled) {
            $hasActiveCoupons = RestaurantCoupon::where('restaurant_id', $restaurantId)
                ->where('active', true)
                ->get()
                ->contains(fn (RestaurantCoupon $coupon) => $coupon->isCurrentlyValid());

            $hasActiveCampaign = $this->campaignService
                ->activeDiscountCampaigns($restaurantId)
                ->isNotEmpty();
        }

        $pointsBalance = (int) ($customer?->points_balance ?? 0);
        $minRedeem = (int) ($settings?->min_redeem_points ?? 100);
        $hasUsablePoints = $enabled && $pointsBalance >= $minRedeem && $pointsBalance > 0;

        return response()->json([
            'success' => true,
            'enabled' => $enabled,
            'is_member' => (bool) $customer,
            'has_active_coupons' => $hasActiveCoupons,
            'has_active_campaign' => $hasActiveCampaign,
            'has_usable_points' => $hasUsablePoints,
            'customer' => $customer ? [
                'name' => $customer->name,
                'points_balance' => $customer->points_balance,
                'referral_code' => $customer->referral_code,
                'tier' => $customer->tier?->only(['name', 'earn_multiplier']),
            ] : [
                'name' => null,
                'points_balance' => 0,
                'referral_code' => null,
                'tier' => null,
            ],
            'settings' => [
                'min_redeem_points' => $settings?->min_redeem_points ?? 100,
                'redeem_points' => $settings?->redeem_points ?? 100,
                'redeem_amount' => $settings?->redeem_amount ?? 10000,
                'max_redeem_percent' => $settings?->max_redeem_percent ?? 50,
                'earn_amount' => $settings?->earn_amount ?? 10000,
                'earn_points' => $settings?->earn_points ?? 1,
            ],
        ]);
    }

    public function profile(Request $request)
    {
        $data = $request->validate([
            'restaurant_id' => ['required', 'integer', 'exists:posts,id'],
            'phone' => ['required', 'string', 'max:20'],
        ]);

        $phone = normalize_iranian_mobile($data['phone']);
        if (!$phone) {
            return response()->json(['success' => false, 'message' => 'شماره موبایل نامعتبر است.'], 422);
        }

        if (!$this->isPhoneVerified($phone)) {
            return response()->json([
                'success' => false,
                'message' => 'برای مشاهده سوابق، ابتدا شماره موبایل را تأیید کنید.',
                'require_otp' => true,
            ], 422);
        }

        $restaurantId = (int) $data['restaurant_id'];
        $customer = $this->customerService->findByPhone($restaurantId, $phone);

        $orders = Order::query()
            ->where('restaurant_id', $restaurantId)
            ->where(function ($query) use ($phone, $customer) {
                $query->where('phone_number', $phone);
                if ($customer) {
                    $query->orWhere('customer_id', $customer->id);
                }
            })
            ->latest('created_at')
            ->limit(10)
            ->get([
                'id',
                'customer_id',
                'type',
                'status',
                'price',
                'points_earned',
                'points_redeemed',
                'created_at',
            ]);

        $itemsByOrder = OrderItem::query()
            ->whereIn('order_id', $orders->pluck('id'))
            ->with('menu:id,name')
            ->get(['order_id', 'item_id', 'quantity', 'variant_title'])
            ->groupBy('order_id');

        $pointHistory = $customer
            ? LoyaltyPointLedger::query()
                ->where('restaurant_id', $restaurantId)
                ->where('customer_id', $customer->id)
                ->latest('id')
                ->limit(10)
                ->get(['points', 'type', 'reason', 'note', 'order_id', 'created_at'])
                ->map(fn (LoyaltyPointLedger $entry) => [
                    'points' => (int) $entry->points,
                    'type' => $entry->type,
                    'reason' => $entry->reason,
                    'note' => $entry->note,
                    'order_id' => $entry->order_id ? (int) $entry->order_id : null,
                    'created_at' => $entry->created_at?->toIso8601String(),
                ])
                ->values()
            : collect();

        return response()->json([
            'success' => true,
            'customer' => $customer ? [
                'name' => $customer->name,
                'points_balance' => (int) $customer->points_balance,
                'lifetime_orders' => (int) $customer->lifetime_orders,
                'lifetime_spend' => (int) $customer->lifetime_spend,
                'tier' => $customer->tier?->only(['name']),
            ] : null,
            'orders' => $orders->map(fn (Order $order) => [
                'id' => $order->id,
                'type' => $order->type,
                'status' => $order->status,
                'price' => (int) round((float) $order->price),
                'points_earned' => (int) $order->points_earned,
                'points_redeemed' => (int) $order->points_redeemed,
                'created_at' => $order->created_at?->toIso8601String(),
                'items' => ($itemsByOrder->get($order->id) ?? collect())
                    ->map(fn (OrderItem $item) => [
                        'name' => $item->menu?->name ?? 'آیتم منو',
                        'quantity' => (int) $item->quantity,
                        'variant' => $item->variant_title,
                    ])
                    ->values(),
            ])->values(),
            'points_history' => $pointHistory,
        ]);
    }

    public function preview(Request $request)
    {
        $cartItems = $request->input('cart_items');
        if (is_string($cartItems)) {
            $decoded = json_decode($cartItems, true);
            $cartItems = is_array($decoded) ? $decoded : [];
            $request->merge(['cart_items' => $cartItems]);
        }

        $data = $request->validate([
            'restaurant_id' => ['required', 'integer'],
            'phone' => ['nullable', 'string', 'max:20'],
            'subtotal' => ['required', 'integer', 'min:0'],
            'coupon_code' => ['nullable', 'string', 'max:40'],
            'points_to_redeem' => ['nullable', 'integer', 'min:0'],
            'referral_code' => ['nullable', 'string', 'max:16'],
            'cart_items' => ['nullable', 'array'],
        ]);

        $phone = !empty($data['phone']) ? normalize_iranian_mobile($data['phone']) : null;

        try {
            $preview = $this->checkoutService->preview(
                (int) $data['restaurant_id'],
                (int) $data['subtotal'],
                $phone,
                [
                    'coupon_code' => $data['coupon_code'] ?? null,
                    'points_to_redeem' => (int) ($data['points_to_redeem'] ?? 0),
                    'referral_code' => $data['referral_code'] ?? null,
                    'cart_items' => $data['cart_items'] ?? [],
                ]
            );
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        unset($preview['customer']);

        return response()->json(['success' => true, 'preview' => $preview]);
    }

    private function queueLoyaltySms(array $payload): RestaurantCampaign
    {
        $restaurant = $this->findAccessibleRestaurant((int) $payload['restaurant_id']);
        $owner = $this->smsCredits->ownerForRestaurant($restaurant);
        if (!$owner || !$this->smsCredits->hasCredits($owner, 1)) {
            throw ValidationException::withMessages([
                'sms_message' => 'اعتبار پیامکی کافی نیست.',
            ]);
        }

        $preview = new RestaurantCampaign([
            'restaurant_id' => $payload['restaurant_id'],
            'audience' => $payload['audience'],
            'audience_rules' => $payload['audience_rules'],
        ]);
        $customers = $this->campaignService->audienceCustomers($preview);
        if ($customers->isEmpty()) {
            throw ValidationException::withMessages([
                'audience' => 'مخاطبی برای ارسال پیدا نشد.',
            ]);
        }

        $couponCode = (string) (($payload['rules']['coupon_code'] ?? '') ?: '');
        $need = 0;
        foreach ($customers as $customer) {
            $personalized = str_replace(
                ['%name%', '%points%', '%referral%', '%code%'],
                [
                    $customer->name ?: 'مشتری',
                    (string) $customer->points_balance,
                    (string) $customer->referral_code,
                    $couponCode,
                ],
                $payload['sms_message']
            );
            $need += $this->smsCredits->segmentsFor($personalized);
        }
        if ($need > 0 && !$this->smsCredits->hasCredits($owner, $need)) {
            throw ValidationException::withMessages([
                'sms_message' => 'اعتبار پیامکی برای این ارسال کافی نیست.',
            ]);
        }

        $campaign = RestaurantCampaign::create([
            'restaurant_id' => $payload['restaurant_id'],
            'title' => $payload['title'],
            'type' => RestaurantCampaign::TYPE_SMS,
            'rules' => $payload['rules'] ?? [],
            'audience' => $payload['audience'],
            'audience_rules' => $payload['audience_rules'],
            'status' => 'active',
            'sms_message' => $payload['sms_message'],
        ]);

        $this->campaignService->dispatchSms($campaign);

        return $campaign;
    }

    private function normalizeAudienceRules(string $audience, array $rules, ?int $restaurantId = null): array
    {
        if ($audience === 'tier') {
            $tierIds = collect($rules['tier_ids'] ?? [])
                ->map(fn ($id) => (int) $id)
                ->filter(fn ($id) => $id > 0)
                ->unique()
                ->values()
                ->all();

            if ($tierIds === []) {
                throw ValidationException::withMessages([
                    'audience_rules.tier_ids' => 'حداقل یک سطح را انتخاب کنید.',
                ]);
            }

            return ['tier_ids' => $tierIds];
        }

        if (in_array($audience, ['recent', 'inactive'], true)) {
            return ['days' => max(1, min(365, (int) ($rules['days'] ?? 30)))];
        }

        if ($audience === 'selected') {
            $customerIds = collect($rules['customer_ids'] ?? [])
                ->map(fn ($id) => (int) $id)
                ->filter(fn ($id) => $id > 0)
                ->unique()
                ->values()
                ->all();

            if ($customerIds === []) {
                throw ValidationException::withMessages([
                    'audience_rules.customer_ids' => 'حداقل یک مشتری را انتخاب کنید.',
                ]);
            }

            if ($restaurantId) {
                $validCount = RestaurantCustomer::where('restaurant_id', $restaurantId)
                    ->whereIn('id', $customerIds)
                    ->count();
                if ($validCount !== count($customerIds)) {
                    throw ValidationException::withMessages([
                        'audience_rules.customer_ids' => 'برخی مشتریان انتخاب‌شده معتبر نیستند.',
                    ]);
                }
            }

            return ['customer_ids' => $customerIds];
        }

        return [];
    }

    private function isPhoneVerified(string $phone): bool
    {
        return $this->phoneTrust->isVerifiedFor($phone);
    }

    private function returningRate(int $restaurantId): float
    {
        $total = RestaurantCustomer::where('restaurant_id', $restaurantId)->count();
        if ($total === 0) {
            return 0;
        }
        $returning = RestaurantCustomer::where('restaurant_id', $restaurantId)
            ->where('lifetime_orders', '>=', 2)
            ->count();

        return round(($returning / $total) * 100, 1);
    }

    private function labels(): array
    {
        return [
            'club' => 'باشگاه مشتریان',
            'dashboard' => 'داشبورد باشگاه',
            'customers' => 'مشتریان',
            'settings' => 'تنظیمات امتیاز و سطح',
            'coupons' => 'کدهای تخفیف',
            'campaigns' => 'کمپین‌های فروش',
            'sms' => 'پیامک گروهی',
            'restaurant' => 'مجموعه',
            'save' => 'ذخیره',
            'search' => 'جستجو',
            'points' => 'امتیاز',
            'create' => 'ایجاد',
            'delete' => 'حذف',
            'active' => 'فعال',
            'backfill' => 'همگام‌سازی از سفارش‌ها',
        ];
    }
}
