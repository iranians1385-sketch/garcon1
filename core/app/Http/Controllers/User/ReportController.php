<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\MenuCategory;
use App\Models\Order;
use App\Models\OrderPayment;
use App\Models\Post;
use App\Models\Transaction;
use App\Services\Venue\VenueBusinessTypeService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Morilog\Jalali\Jalalian;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    private $activeTheme;

    public function __construct()
    {
        $this->activeTheme = active_theme();
    }

    private function convertPersianToEnglish($string)
    {
        $persian = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        $arabic = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
        $english = range(0, 9);

        $string = str_replace($persian, $english, (string) $string);
        $string = str_replace($arabic, $english, $string);

        return $string;
    }

    private function jalaliToGregorian($jalaliDate)
    {
        if (empty($jalaliDate)) {
            return null;
        }

        try {
            $jalaliDate = trim($this->convertPersianToEnglish($jalaliDate));
            $dateParts = preg_split('/[-\/]/', $jalaliDate);

            if (count($dateParts) !== 3) {
                return null;
            }

            $dateParts = array_map('trim', $dateParts);
            $year = (int) $dateParts[0];
            $month = (int) $dateParts[1];
            $day = (int) $dateParts[2];

            if ($year < 1300 || $year > 1500 || $month < 1 || $month > 12 || $day < 1 || $day > 31) {
                return null;
            }

            return (new Jalalian($year, $month, $day))->toCarbon()->format('Y-m-d');
        } catch (\Exception $e) {
            Log::error('Error in jalaliToGregorian:', [
                'input' => $jalaliDate,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    private function gregorianToJalali($gregorianDate)
    {
        if (empty($gregorianDate)) {
            return null;
        }

        try {
            return Jalalian::fromCarbon(Carbon::parse($gregorianDate))->format('Y/m/d');
        } catch (\Exception $e) {
            Log::error('Error converting Gregorian to Jalali:', [
                'input' => $gregorianDate,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Resolve category to its main (parent) category.
     */
    private function resolveMainCategory(MenuCategory $category, $categoryMap): MenuCategory
    {
        if (!empty($category->parent)) {
            $parent = $categoryMap->get((int) $category->parent);
            if ($parent) {
                return $parent;
            }
        }

        return $category;
    }

    /**
     * Cafe / restaurant / cafe_restaurant menus hide the root counter and expose
     * subcategories as the real "categories". Food courts keep root (پیشخوان) grouping.
     */
    private function shouldUseSubcategoryBasis(?string $businessType): bool
    {
        return app(VenueBusinessTypeService::class)->isSimpleBusinessType($businessType);
    }

    /**
     * Group key for category analytics (id or "uncategorized").
     */
    private function resolveCategoryGroupKey(
        $item,
        Collection $categoryMap,
        array $restaurantTypeMap
    ): string|int {
        if (!$item->menu || empty($item->menu->category_id)) {
            return 'uncategorized';
        }

        $category = $categoryMap->get((int) $item->menu->category_id);
        if (!$category) {
            return 'uncategorized';
        }

        $restaurantId = (int) (
            $item->getAttribute('_report_restaurant_id')
            ?? $item->menu->restaurant_id
            ?? $category->restaurant_id
            ?? 0
        );
        $businessType = $restaurantTypeMap[$restaurantId] ?? null;

        if ($this->shouldUseSubcategoryBasis($businessType)) {
            return (int) $category->id;
        }

        return (int) $this->resolveMainCategory($category, $categoryMap)->id;
    }

    private function buildRestaurantBusinessTypeMap(Collection $restaurants): array
    {
        $service = app(VenueBusinessTypeService::class);
        $map = [];

        foreach ($restaurants as $restaurant) {
            $map[(int) $restaurant->id] = $service->resolve($restaurant);
        }

        return $map;
    }

    private function buildCategoryMap($orderItems)
    {
        $categoryIds = $orderItems
            ->map(fn ($item) => $item->menu?->category_id)
            ->filter()
            ->unique()
            ->values();

        if ($categoryIds->isEmpty()) {
            return collect();
        }

        $categories = MenuCategory::whereIn('id', $categoryIds)->get()->keyBy('id');

        $parentIds = $categories
            ->pluck('parent')
            ->filter()
            ->unique()
            ->diff($categories->keys());

        if ($parentIds->isNotEmpty()) {
            $parents = MenuCategory::whereIn('id', $parentIds)->get()->keyBy('id');
            $categories = $categories->merge($parents);
        }

        return $categories;
    }

    /**
     * @return array{0: string, 1: string, start_jalali: string|null, end_jalali: string|null, preset: string}
     */
    private function resolveReportDateRange(Request $request, array $restaurantIds): array
    {
        $jalaliStartDate = $request->input('start_date');
        $jalaliEndDate = $request->input('end_date');
        $preset = $request->input('preset');

        if ($preset && in_array($preset, ['7d', '14d', 'this_month'], true)) {
            $now = Carbon::now();
            if ($preset === '7d') {
                $start = $now->copy()->subDays(6)->format('Y-m-d');
            } elseif ($preset === '14d') {
                $start = $now->copy()->subDays(13)->format('Y-m-d');
            } else {
                $jalaliNow = Jalalian::fromCarbon($now);
                $start = (new Jalalian($jalaliNow->getYear(), $jalaliNow->getMonth(), 1))
                    ->toCarbon()
                    ->format('Y-m-d');
            }
            $end = $now->format('Y-m-d');

            return [
                $start,
                $end,
                'start_jalali' => $this->gregorianToJalali($start),
                'end_jalali' => $this->gregorianToJalali($end),
                'preset' => $preset,
            ];
        }

        if ($jalaliStartDate && $jalaliEndDate) {
            $start = $this->jalaliToGregorian($jalaliStartDate);
            $end = $this->jalaliToGregorian($jalaliEndDate);

            if (!$start || !$end) {
                throw new \Exception('تاریخ‌های وارد شده نامعتبر هستند. لطفاً تاریخ را به صورت YYYY/MM/DD وارد کنید.');
            }

            return [
                $start,
                $end,
                'start_jalali' => $this->convertPersianToEnglish(trim((string) $jalaliStartDate)),
                'end_jalali' => $this->convertPersianToEnglish(trim((string) $jalaliEndDate)),
                'preset' => '',
            ];
        }

        $firstRestaurant = !empty($restaurantIds)
            ? Post::whereIn('id', $restaurantIds)->orderBy('created_at', 'asc')->first()
            : null;

        $start = $firstRestaurant
            ? $firstRestaurant->created_at->format('Y-m-d')
            : Carbon::now()->subMonth()->format('Y-m-d');
        $end = Carbon::now()->format('Y-m-d');

        return [
            $start,
            $end,
            'start_jalali' => $this->gregorianToJalali($start),
            'end_jalali' => $this->gregorianToJalali($end),
            'preset' => '',
        ];
    }

    private function accessibleRestaurantIds($user): array
    {
        $ownerRestaurantIds = Post::where('user_id', $user->id)->pluck('id')->toArray();
        $staffRestaurantIds = Post::whereJsonContains('user_ids', $user->id)->pluck('id')->toArray();

        return array_values(array_unique(array_merge($ownerRestaurantIds, $staffRestaurantIds)));
    }

    private function loadReportOrders(array $restaurantIds, string $startDate, string $endDate): Collection
    {
        if (empty($restaurantIds)) {
            return collect();
        }

        return Order::whereIn('restaurant_id', $restaurantIds)
            ->whereDate('created_at', '>=', $startDate)
            ->whereDate('created_at', '<=', $endDate)
            ->with([
                'restaurant',
                'items.menu',
                'items.variant',
                'items.itemExtras.extra',
                'payments',
            ])
            ->orderBy('created_at')
            ->get();
    }

    private function itemUnitPrice($item): float
    {
        return (float) $item->resolveUnitPrice();
    }

    private function itemLineTotal($item): float
    {
        return (float) $item->resolveLineTotal();
    }

    /**
     * Map order_id => latest related transaction (for payment method).
     *
     * @return array<int, Transaction>
     */
    private function mapTransactionsByOrderId(Collection $orders): array
    {
        $orderIds = $orders->pluck('id')->map(fn ($id) => (int) $id)->unique()->values()->all();
        if (empty($orderIds)) {
            return [];
        }

        $restaurantIds = $orders->pluck('restaurant_id')->filter()->unique()->values()->all();

        $transactions = Transaction::query()
            ->where(function ($query) use ($restaurantIds, $orderIds) {
                if (!empty($restaurantIds)) {
                    $query->whereIn('post_id', $restaurantIds);
                }
                $query->orWhereIn('product_main', $orderIds)
                    ->orWhereIn('product_id', $orderIds);
            })
            ->orderByDesc('id')
            ->get();

        $map = [];
        $orderIdLookup = array_fill_keys($orderIds, true);

        foreach ($transactions as $transaction) {
            $linkedIds = [];

            if (!empty($transaction->order_ids)) {
                $decoded = is_string($transaction->order_ids)
                    ? json_decode($transaction->order_ids, true)
                    : $transaction->order_ids;
                if (is_array($decoded)) {
                    $linkedIds = array_merge($linkedIds, $decoded);
                }
            }

            if (!empty($transaction->product_main)) {
                $linkedIds[] = $transaction->product_main;
            }
            if (!empty($transaction->product_id)) {
                $linkedIds[] = $transaction->product_id;
            }

            foreach ($linkedIds as $linkedId) {
                $oid = (int) $linkedId;
                if (isset($orderIdLookup[$oid]) && !isset($map[$oid])) {
                    $map[$oid] = $transaction;
                }
            }
        }

        return $map;
    }

    private function extractPayVia(?Transaction $transaction): ?string
    {
        if (!$transaction || empty($transaction->details)) {
            return null;
        }

        $details = $transaction->details;
        if (is_object($details) && !empty($details->pay_via)) {
            return (string) $details->pay_via;
        }
        if (is_array($details) && !empty($details['pay_via'])) {
            return (string) $details['pay_via'];
        }

        return null;
    }

    private function paymentMethodLabel(Order $order, ?Transaction $transaction = null): string
    {
        $payVia = $this->extractPayVia($transaction);

        if ($payVia === 'pay_online') {
            return 'پرداخت آنلاین';
        }
        if ($payVia === 'pay_on_counter') {
            return 'پرداخت در محل';
        }
        if ($payVia === 'free') {
            return 'رایگان';
        }

        $gateway = strtolower((string) (
            $order->payment_gateway
            ?: ($transaction->transaction_gatway ?? '')
        ));

        if ($gateway !== '' && !in_array($gateway, ['cash', 'counter', 'manual'], true)) {
            return 'پرداخت آنلاین';
        }

        if (in_array($gateway, ['cash', 'counter'], true)) {
            return 'پرداخت در محل';
        }

        if (in_array($order->type, ['on-table', 'takeaway'], true)) {
            return 'پرداخت در محل';
        }

        return 'نامشخص';
    }

    private function paymentGatewayLabel(Order $order, ?Transaction $transaction = null): string
    {
        if (!$order->relationLoaded('payments')) {
            $order->load('payments');
        }

        if ($order->payments->isNotEmpty()) {
            return OrderPayment::summaryLabel($order->payments->map(fn (OrderPayment $payment) => [
                'method' => $payment->method,
                'amount' => (int) $payment->amount,
            ])->all());
        }

        $gateway = $order->payment_gateway
            ?: ($transaction->transaction_gatway ?? null);

        if (empty($gateway)) {
            return '-';
        }

        $map = [
            'zarinpal' => 'زرین‌پال',
            'cash' => 'ثبت نشده',
            'counter' => 'ثبت نشده',
            'open_account' => 'حساب باز',
            'stripe' => 'Stripe',
            'paypal' => 'PayPal',
        ];

        $key = strtolower((string) $gateway);

        return $map[$key] ?? (string) $gateway;
    }

    private function orderTypeLabel(?string $type): string
    {
        return match ($type) {
            'on-table' => 'میز',
            'takeaway' => 'بیرون‌بر',
            'delivery' => 'ارسال',
            default => $type ?: 'نامشخص',
        };
    }

    private function orderStatusLabel(Order $order): string
    {
        return match ($order->status) {
            'pending' => 'در انتظار',
            'confirmed' => 'تأیید شده',
            'preparing' => 'در حال آماده‌سازی',
            'ready' => 'آماده',
            'completed' => 'تکمیل شده',
            'unpaid' => 'پرداخت‌نشده',
            'cancelled' => 'لغو شده',
            'awaiting_payment' => 'در انتظار پرداخت',
            default => (string) ($order->status ?: 'نامشخص'),
        };
    }

    private function itemExtrasLabel($item): string
    {
        if (!$item->relationLoaded('itemExtras')) {
            return '';
        }

        return $item->itemExtras
            ->map(fn ($itemExtra) => $itemExtra->extra->name ?? null)
            ->filter()
            ->implode('، ');
    }

    private function paidStatusLabel(Order $order): string
    {
        if (app(\App\Services\OpenAccountService::class)->orderHasOpenBalance($order)) {
            return 'حساب باز';
        }

        return ((bool) $order->is_paid) ? 'پرداخت شده' : 'پرداخت نشده';
    }

    /**
     * Display sales reports page
     */
    public function salesReport(Request $request)
    {
        try {
            $user = request()->user();
            $restaurantIds = $this->accessibleRestaurantIds($user);
            $restaurants = Post::whereIn('id', $restaurantIds)->get();

            $selectedRestaurantId = $request->input('restaurant_id');
            if ($selectedRestaurantId && in_array((int) $selectedRestaurantId, array_map('intval', $restaurantIds), true)) {
                $restaurantIds = [(int) $selectedRestaurantId];
            }

            $dateRange = $this->resolveReportDateRange($request, $restaurantIds);
            $jalaliStartDate = $dateRange['start_jalali'];
            $jalaliEndDate = $dateRange['end_jalali'];
            $preset = $dateRange['preset'];

            $orders = $this->loadReportOrders($restaurantIds, $dateRange[0], $dateRange[1]);

            $totalSales = 0;
            $totalRevenue = 0;
            $orderCount = $orders->count();
            $orderItems = collect();

            foreach ($orders as $order) {
                    foreach ($order->items as $item) {
                        $quantity = intval($item->quantity ?? 0);
                        $itemTotal = $this->itemLineTotal($item);

                        $totalSales += $quantity;
                        $totalRevenue += $itemTotal;
                        $item->setAttribute('_report_restaurant_id', (int) $order->restaurant_id);
                        $orderItems->push($item);
                    }
            }

            $startDate = Carbon::parse($dateRange[0]);
            $endDate = Carbon::parse($dateRange[1]);
            $days = [];
            $salesData = [];
            $revenueData = [];

            for ($date = $startDate->copy(); $date->lte($endDate); $date->addDay()) {
                $currentDate = $date->format('Y-m-d');
                $jalaliDate = $this->gregorianToJalali($currentDate);

                $dailyOrders = $orders->filter(function ($order) use ($currentDate) {
                    return $order->created_at && $order->created_at->format('Y-m-d') === $currentDate;
                });

                $dailySales = 0;
                $dailyRevenue = 0;

                foreach ($dailyOrders as $order) {
                    foreach ($order->items as $item) {
                        $dailySales += intval($item->quantity ?? 0);
                        $dailyRevenue += $this->itemLineTotal($item);
                    }
                }

                $days[] = $jalaliDate;
                $salesData[] = $dailySales;
                $revenueData[] = (int) round($dailyRevenue);
            }

            $popularItems = $orderItems->groupBy('item_id')
                ->map(function ($items) {
                    $firstItem = $items->first();
                    if (!$firstItem || !$firstItem->menu) {
                        return null;
                    }

                    return [
                        'menu' => $firstItem->menu,
                        'count' => $items->sum(fn ($item) => intval($item->quantity ?? 0)),
                        'revenue' => $items->sum(fn ($item) => $this->itemLineTotal($item)),
                    ];
                })
                ->filter()
                ->sortByDesc('count')
                ->take(5);

            $categoryMap = $this->buildCategoryMap($orderItems);
            $restaurantTypeMap = $this->buildRestaurantBusinessTypeMap($restaurants);
            $usesSubcategoryBasis = collect($restaurantIds)
                ->map(fn ($id) => $restaurantTypeMap[(int) $id] ?? null)
                ->contains(fn ($type) => $this->shouldUseSubcategoryBasis($type));

            $popularCategories = $orderItems
                ->filter(fn ($item) => $item->menu && isset($item->menu->category_id))
                ->groupBy(fn ($item) => $this->resolveCategoryGroupKey($item, $categoryMap, $restaurantTypeMap))
                ->map(function ($items, $categoryId) use ($categoryMap) {
                    if ($categoryId === 'uncategorized') {
                        $categoryName = 'دسته‌بندی نشده';
                    } else {
                        $resolved = $categoryMap->get((int) $categoryId);
                        $categoryName = $resolved ? $resolved->name : 'دسته‌بندی نشده';
                    }

                    return [
                        'category' => $categoryName,
                        'count' => $items->sum(fn ($item) => intval($item->quantity ?? 0)),
                        'revenue' => $items->sum(fn ($item) => $this->itemLineTotal($item)),
                    ];
                })
                ->sortByDesc('count')
                ->take(5);

            $dayCount = max(count($days), 1);
            $avgDailyRevenue = (int) round($totalRevenue / $dayCount);
            $avgItemPrice = $totalSales > 0 ? (int) round($totalRevenue / $totalSales) : 0;

            $peakDayIndex = null;
            $peakDayRevenue = 0;
            foreach ($revenueData as $index => $value) {
                if ($value > $peakDayRevenue) {
                    $peakDayRevenue = $value;
                    $peakDayIndex = $index;
                }
            }
            $peakDay = $peakDayIndex !== null ? ($days[$peakDayIndex] ?? null) : null;

            $popularItemsPayload = $popularItems->map(function ($item) {
                $menu = $item['menu'] ?? null;
                $imageUrl = null;

                if ($menu && $menu->image) {
                    $imagePath = resolve_storage_path('storage/menu/' . $menu->image);
                    if (is_file($imagePath)) {
                        $imageUrl = asset('storage/menu/' . $menu->image);
                    }
                }

                return [
                    'id' => $menu?->id,
                    'name' => $menu?->name ?? ___('محصول حذف شده'),
                    'image_url' => $imageUrl,
                    'count' => (int) $item['count'],
                    'revenue' => (int) round($item['revenue']),
                ];
            })->values();

            $popularCategoriesPayload = $popularCategories->map(function ($category) {
                return [
                    'category' => $category['category'],
                    'count' => (int) $category['count'],
                    'revenue' => (int) round($category['revenue']),
                ];
            })->values();

            return Inertia::render('User/Sales', [
                'filters' => [
                    'restaurant_id' => $selectedRestaurantId ? (string) $selectedRestaurantId : '',
                    'start_date' => $jalaliStartDate,
                    'end_date' => $jalaliEndDate,
                    'preset' => in_array($preset, ['7d', '14d', 'this_month'], true) ? $preset : '',
                ],
                'restaurants' => $restaurants->map(fn ($restaurant) => [
                    'id' => $restaurant->id,
                    'title' => $restaurant->title,
                ])->values(),
                'summary' => [
                    'totalSales' => (int) $totalSales,
                    'totalRevenue' => (int) round($totalRevenue),
                    'orderCount' => (int) $orderCount,
                    'avgDailyRevenue' => $avgDailyRevenue,
                    'avgItemPrice' => $avgItemPrice,
                    'peakDay' => $peakDay,
                    'peakDayRevenue' => (int) $peakDayRevenue,
                    'dayCount' => $dayCount,
                ],
                'chart' => [
                    'labels' => $days,
                    'sales' => $salesData,
                    'revenue' => $revenueData,
                ],
                'popularItems' => $popularItemsPayload,
                'popularCategories' => $popularCategoriesPayload,
                'categoryBasis' => $usesSubcategoryBasis ? 'subcategory' : 'main',
                'labels' => [
                    'title' => ___('گزارش فروش'),
                    'subtitle' => ___('تحلیل تمامی اطلاعات فروش محصولات شما'),
                    'filterReport' => ___('فیلتر گزارش'),
                    'restaurant' => ___('مجموعه'),
                    'allRestaurants' => ___('همه مجموعه‌ها'),
                    'dateRange' => ___('بازه زمانی'),
                    'start' => ___('شروع'),
                    'end' => ___('پایان'),
                    'show' => ___('نمایش'),
                    'clearFilter' => ___('پاک کردن فیلتر'),
                    'export' => ___('دانلود گزارش'),
                    'salesSummary' => ___('خلاصه فروش'),
                    'totalRevenue' => ___('درآمد کل'),
                    'salesCount' => ___('تعداد فروش'),
                    'revenueToman' => ___('درآمد (تومان)'),
                    'salesTrend' => ___('روند فروش'),
                    'popularItems' => ___('محبوب‌ترین غذاها'),
                    'popularCategories' => $usesSubcategoryBasis
                        ? ___('دسته‌بندی‌های محبوب')
                        : ___('دسته‌بندی‌های اصلی محبوب'),
                    'itemName' => ___('نام غذا'),
                    'category' => ___('دسته‌بندی'),
                    'noData' => ___('داده‌ای برای نمایش وجود ندارد'),
                    'deletedProduct' => ___('محصول حذف شده'),
                    'orderCount' => ___('تعداد سفارش'),
                    'avgDailyRevenue' => ___('میانگین درآمد روزانه'),
                    'avgItemPrice' => ___('میانگین قیمت آیتم'),
                    'peakDay' => ___('پربازده‌ترین روز'),
                    'last7Days' => ___('۷ روز اخیر'),
                    'last14Days' => ___('۱۴ روز اخیر'),
                    'thisMonth' => ___('ماه جاری'),
                    'categoryShare' => $usesSubcategoryBasis
                        ? ___('سهم دسته‌بندی‌ها')
                        : ___('سهم دسته‌بندی‌های اصلی'),
                    'topItemsChart' => ___('پرفروش‌ترین آیتم‌ها'),
                    'revenue' => ___('درآمد'),
                    'loading' => ___('در حال بارگذاری...'),
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('Error in sales report: ' . $e->getMessage());
            Log::error($e->getTraceAsString());

            return redirect()->back()->with('error', 'خطا در دریافت گزارش: ' . $e->getMessage());
        }
    }

    /**
     * Export sales report to CSV with full order/payment details.
     */
    public function exportSalesReport(Request $request): StreamedResponse|\Illuminate\Http\RedirectResponse
    {
        try {
            $user = request()->user();
            $restaurantIds = $this->accessibleRestaurantIds($user);

            $selectedRestaurantId = $request->input('restaurant_id');
            if ($selectedRestaurantId && in_array((int) $selectedRestaurantId, array_map('intval', $restaurantIds), true)) {
                $restaurantIds = [(int) $selectedRestaurantId];
            }

            $dateRange = $this->resolveReportDateRange($request, $restaurantIds);
            $orders = $this->loadReportOrders($restaurantIds, $dateRange[0], $dateRange[1]);
            $transactionMap = $this->mapTransactionsByOrderId($orders);

            $filename = 'sales_report_' . date('Y_m_d_His') . '.csv';

            return response()->streamDownload(function () use ($orders, $transactionMap) {
                $handle = fopen('php://output', 'w');

                // UTF-8 BOM for Excel Persian support
                fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

                fputcsv($handle, [
                    'شماره سفارش',
                    'تاریخ سفارش',
                    'ساعت سفارش',
                    'نام مجموعه',
                    'نوع سفارش',
                    'وضعیت سفارش',
                    'شماره میز',
                    'نام مشتری',
                    'تلفن مشتری',
                    'نام محصول',
                    'تنوع',
                    'افزودنی‌ها',
                    'تعداد',
                    'قیمت واحد (تومان)',
                    'مبلغ آیتم (تومان)',
                    'مبلغ کل سفارش (تومان)',
                    'نحوه پرداخت',
                    'وضعیت پرداخت',
                    'درگاه پرداخت',
                ]);

                foreach ($orders as $order) {
                    $transaction = $transactionMap[(int) $order->id] ?? null;
                    $jalaliDate = $order->created_at
                        ? $this->gregorianToJalali($order->created_at->format('Y-m-d'))
                        : '';
                    $time = $order->created_at ? $order->created_at->format('H:i') : '';
                    $paymentMethod = $this->paymentMethodLabel($order, $transaction);
                    $paidStatus = $this->paidStatusLabel($order);
                    $gatewayLabel = $this->paymentGatewayLabel($order, $transaction);
                    $orderTotal = is_numeric($order->price) ? (float) $order->price : 0.0;

                    if ($order->items->isEmpty()) {
                        fputcsv($handle, [
                            $order->id,
                            $jalaliDate,
                            $time,
                            $order->restaurant?->title ?? 'نامشخص',
                            $this->orderTypeLabel($order->type),
                            $this->orderStatusLabel($order),
                            $order->table_number ?? '-',
                            $order->customer_name ?? '-',
                            $order->phone_number ?? '-',
                            '-',
                            '-',
                            '-',
                            0,
                            0,
                            0,
                            number_format($orderTotal, 0, '.', ''),
                            $paymentMethod,
                            $paidStatus,
                            $gatewayLabel,
                        ]);
                        continue;
                    }

                    foreach ($order->items as $item) {
                        $unitPrice = $this->itemUnitPrice($item);
                        $lineTotal = $this->itemLineTotal($item);
                        $quantity = (int) ($item->quantity ?? 0);

                        $variantTitle = trim((string) ($item->variant_title ?? ''));

                        fputcsv($handle, [
                            $order->id,
                            $jalaliDate,
                            $time,
                            $order->restaurant?->title ?? 'نامشخص',
                            $this->orderTypeLabel($order->type),
                            $this->orderStatusLabel($order),
                            $order->table_number ?? '-',
                            $order->customer_name ?? '-',
                            $order->phone_number ?? '-',
                            $item->menu?->name ?? 'محصول حذف شده',
                            $variantTitle ?: '-',
                            $this->itemExtrasLabel($item) ?: '-',
                            $quantity,
                            number_format($unitPrice, 0, '.', ''),
                            number_format($lineTotal, 0, '.', ''),
                            number_format($orderTotal, 0, '.', ''),
                            $paymentMethod,
                            $paidStatus,
                            $gatewayLabel,
                        ]);
                    }
                }

                fclose($handle);
            }, $filename, [
                'Content-Type' => 'text/csv; charset=UTF-8',
            ]);
        } catch (\Exception $e) {
            Log::error('Error exporting sales report: ' . $e->getMessage());

            return redirect()->back()->with('error', 'خطا در خروجی گرفتن از گزارش: ' . $e->getMessage());
        }
    }
}
