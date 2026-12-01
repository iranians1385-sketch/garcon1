<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Controllers\User\Concerns\InteractsWithLoyaltyRestaurants;
use App\Models\OrderPayment;
use App\Models\RestaurantCustomer;
use App\Services\OpenAccountService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Morilog\Jalali\Jalalian;

class OpenAccountController extends Controller
{
    use InteractsWithLoyaltyRestaurants;

    public function __construct(
        private OpenAccountService $openAccounts
    ) {
    }

    public function index(Request $request)
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('open_account_charges')) {
            return Inertia::render('User/OpenAccounts/Index', [
                'restaurants' => $this->accessibleRestaurants(),
                'restaurantId' => null,
                'summary' => null,
                'customers' => [],
                'selectedCustomer' => null,
                'detail' => null,
                'search' => '',
                'settlementMethods' => $this->settlementMethods(),
                'labels' => array_merge($this->labels(), [
                    'empty' => 'جداول حساب باز هنوز ساخته نشده‌اند. لطفاً migrate را اجرا کنید.',
                ]),
                'setupRequired' => true,
            ]);
        }

        $restaurantId = $this->resolveRestaurantId($request->integer('restaurant_id') ?: null);
        $restaurants = $this->accessibleRestaurants();

        if (!$restaurantId) {
            return Inertia::render('User/OpenAccounts/Index', [
                'restaurants' => $restaurants,
                'restaurantId' => null,
                'summary' => null,
                'customers' => [],
                'selectedCustomer' => null,
                'detail' => null,
                'search' => '',
                'settlementMethods' => $this->settlementMethods(),
                'labels' => $this->labels(),
            ]);
        }

        $summary = $this->openAccounts->restaurantSummary($restaurantId);
        $customers = $this->openAccounts->customersWithBalance($restaurantId, null)
            ->map(function (array $row) {
                $row['last_charge_at_formatted'] = $this->formatJalali($row['last_charge_at'] ?? null);
                $row['balance_formatted'] = price_format($row['balance']);

                return $row;
            })->all();

        $selectedCustomerId = $request->integer('customer_id') ?: null;
        $detail = null;
        $selectedCustomer = null;

        if ($selectedCustomerId) {
            $belongs = RestaurantCustomer::query()
                ->where('restaurant_id', $restaurantId)
                ->whereKey($selectedCustomerId)
                ->exists();

            if ($belongs) {
                $detail = $this->openAccounts->customerDetail($restaurantId, $selectedCustomerId);
                $detail['charges'] = array_map(function (array $charge) {
                    $charge['created_at_formatted'] = $this->formatJalali($charge['created_at'] ?? null);
                    $charge['amount_formatted'] = price_format($charge['amount']);
                    $charge['settled_amount_formatted'] = price_format($charge['settled_amount']);
                    $charge['remaining_formatted'] = price_format($charge['remaining']);

                    return $charge;
                }, $detail['charges']);
                $detail['settlements'] = array_map(function (array $settlement) {
                    $settlement['created_at_formatted'] = $this->formatJalali($settlement['created_at'] ?? null);
                    $settlement['amount_formatted'] = price_format($settlement['amount']);

                    return $settlement;
                }, $detail['settlements']);
                $detail['customer']['balance_formatted'] = price_format($detail['customer']['balance']);
                $selectedCustomer = $detail['customer'];
            }
        }

        return Inertia::render('User/OpenAccounts/Index', [
            'restaurants' => $restaurants,
            'restaurantId' => $restaurantId,
            'summary' => [
                'total_balance' => $summary['total_balance'],
                'total_balance_formatted' => price_format($summary['total_balance']),
                'debtor_customers' => $summary['debtor_customers'],
                'open_orders' => $summary['open_orders'],
            ],
            'customers' => $customers,
            'selectedCustomer' => $selectedCustomer,
            'detail' => $detail,
            'search' => '',
            'settlementMethods' => $this->settlementMethods(),
            'labels' => $this->labels(),
        ]);
    }

    public function lookup(Request $request)
    {
        $restaurantId = (int) $request->input('restaurant_id');
        $phone = (string) $request->input('phone', '');

        if (!$restaurantId || !$this->findAccessibleRestaurant($restaurantId)) {
            return response()->json(['found' => false, 'customer' => null], 403);
        }

        return response()->json($this->openAccounts->lookupByPhone($restaurantId, $phone));
    }

    public function settle(Request $request, RestaurantCustomer $customer)
    {
        $restaurant = $this->findAccessibleRestaurant((int) $customer->restaurant_id);
        if (!$restaurant) {
            return response()->json(['success' => false, 'message' => 'دسترسی ندارید.'], 403);
        }

        $data = $request->validate([
            'amount' => ['required', 'integer', 'min:1'],
            'method' => ['required', 'string', 'in:'.implode(',', OpenAccountService::SETTLEMENT_METHODS)],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $settlement = $this->openAccounts->settle(
                (int) $customer->restaurant_id,
                (int) $customer->id,
                (int) $data['amount'],
                (string) $data['method'],
                (int) $request->user()->id,
                $data['note'] ?? null
            );
        } catch (\InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        $balance = $this->openAccounts->customerBalance((int) $customer->restaurant_id, (int) $customer->id);

        return response()->json([
            'success' => true,
            'message' => 'تسویه با موفقیت ثبت شد.',
            'settlement' => [
                'id' => $settlement->id,
                'amount' => (int) $settlement->amount,
                'method' => $settlement->method,
                'method_label' => OrderPayment::label($settlement->method),
            ],
            'balance' => $balance,
            'balance_formatted' => price_format($balance),
        ]);
    }

    /**
     * @return array<int, array{key: string, label: string}>
     */
    private function settlementMethods(): array
    {
        return [
            ['key' => OrderPayment::METHOD_CASH, 'label' => OrderPayment::label(OrderPayment::METHOD_CASH)],
            ['key' => OrderPayment::METHOD_CARD_TRANSFER, 'label' => OrderPayment::label(OrderPayment::METHOD_CARD_TRANSFER)],
            ['key' => OrderPayment::METHOD_POS, 'label' => OrderPayment::label(OrderPayment::METHOD_POS)],
        ];
    }

    private function labels(): array
    {
        return [
            'title' => 'حساب‌های باز',
            'subtitle' => 'بدهی مشتریان و تسویه بعدی',
            'restaurant' => 'مجموعه',
            'search' => 'جستجو',
            'searchPlaceholder' => 'نام یا موبایل',
            'totalBalance' => 'جمع مانده',
            'debtors' => 'مشتری بدهکار',
            'openOrders' => 'سفارش باز',
            'customers' => 'مشتریان بدهکار',
            'empty' => 'مانده حساب بازی وجود ندارد.',
            'settle' => 'ثبت تسویه',
            'amount' => 'مبلغ',
            'method' => 'روش دریافت',
            'note' => 'یادداشت (اختیاری)',
            'charges' => 'بدهی‌ها',
            'settlements' => 'تسویه‌ها',
            'balance' => 'مانده',
            'order' => 'سفارش',
        ];
    }

    private function formatJalali(?string $iso): ?string
    {
        if (!$iso) {
            return null;
        }

        try {
            return Jalalian::fromDateTime($iso)->format('Y/m/d H:i');
        } catch (\Throwable) {
            return $iso;
        }
    }
}
