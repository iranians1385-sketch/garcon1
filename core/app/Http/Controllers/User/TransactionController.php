<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\Tax;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Post;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\MenuVariantOption;
use Str;
use App\Models\SettlementRequest;
use App\Services\OrderCounterPaymentService;


class TransactionController extends Controller
{
    /**
     * Constructor
     */
    public function __construct()
    {
        $this->activeTheme = active_theme();
    }

    /**
     * Display the page
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function index()
    {
        $user = auth()->user();

        // دریافت مجموعه‌های کاربر (هم برای صاحب و هم برای حسابدار)
        $ownerRestaurantIds = Post::where('user_id', $user->id)->pluck('id')->toArray();
        $accountantRestaurantIds = Post::whereJsonContains('user_ids', $user->id)->pluck('id')->toArray();
        $restaurantIds = array_merge($ownerRestaurantIds, $accountantRestaurantIds);

        $restaurants = Post::whereIn('id', $restaurantIds)->get();

        // اگر پارامتر restaurant_id در URL وجود داشت، فقط تراکنش‌های آن مجموعه را نمایش بده
        $restaurant_id = request()->get('restaurant_id');
        $current_restaurant = null;

        if ($restaurant_id) {
            $current_restaurant = Post::find($restaurant_id);
        } elseif ($restaurants->count() > 0) {
            $current_restaurant = $restaurants->first();
            $restaurant_id = $current_restaurant->id;
        }

        /** @var OrderCounterPaymentService $counterPaymentService */
        $counterPaymentService = app(OrderCounterPaymentService::class);
        $counterPaymentService->reconcileStalePayments($restaurantIds);

        // دریافت تراکنش‌ها
        $transactions = Transaction::whereIn('post_id', $restaurantIds)
            ->whereIn('status', [Transaction::STATUS_SUCCESS, Transaction::STATUS_PENDING]);

        $transactions = $counterPaymentService->scopeExcludeCancelledOrders($transactions, $restaurantIds);

        // حذف تراکنش‌های حقوق کارمندان
        $transactions = $transactions->where(function ($query) {
            $query->whereNull('transaction_type')
                ->orWhere('transaction_type', '!=', 'salary_payment');
        });
        // اگر مجموعه انتخاب شده باشد، فقط تراکنش‌های آن مجموعه را نمایش بده
        if ($restaurant_id) {
            $transactions = $transactions->where('post_id', $restaurant_id);
        }

        // اگر نوع تراکنش انتخاب شده باشد
        $transaction_type = request()->get('transaction_type');

        if ($transaction_type) {
            if ($transaction_type == 'sales') {
                // فقط تراکنش‌های دریافتی (فروش‌ها) که مربوط به حقوق نیستند
                $transactions = $transactions->where('amount', '>', 0)
                    ->where(function ($query) {
                        $query->whereNull('transaction_type')
                            ->orWhere('transaction_type', '!=', 'salary_payment');
                    });
            } elseif ($transaction_type == 'expenses') {
                // همه تراکنش‌های برداشت (شامل حقوق‌ها)
                $transactions = $transactions->where('amount', '<', 0); // فقط مبالغ منفی
            }
        }

        // محاسبه مجموع تراکنش‌ها قبل از صفحه‌بندی
        $totalSales = (clone $transactions)->where('amount', '>', 0)->sum('amount');
        $totalExpenses = abs((clone $transactions)->where('amount', '<', 0)->sum('amount'));
        $totalBalance = $totalSales - $totalExpenses;

        // اعمال صفحه‌بندی روی تراکنش‌ها
        $transactions = $transactions->orderByDesc('id')->paginate(30);

        $transactions->getCollection()->transform(function ($transaction) {
            $transaction->invoice_url = null;
            if (
                $transaction->status == Transaction::STATUS_SUCCESS
                && $transaction->amount > 0
                && $transaction->transaction_method === 'order'
            ) {
                $order = Order::find($transaction->product_id);
                if ($order) {
                    $transaction->invoice_url = route('invoice', $transaction->id);
                }
            }
            return $transaction;
        });

        // دریافت اطلاعات مجموعه‌ها برای نمایش در جدول
        $transactionRestaurantIds = $transactions->pluck('post_id')->filter()->unique()->toArray();
        $restaurantNames = [];

        if (!empty($transactionRestaurantIds)) {
            $restaurantData = Post::whereIn('id', $transactionRestaurantIds)->pluck('title', 'id')->toArray();
            foreach ($transactionRestaurantIds as $id) {
                $restaurantNames[$id] = $restaurantData[$id] ?? 'نامشخص';
            }
        }

        return Inertia::render('User/Transactions', [
            'transactions' => $transactions,
            'restaurants' => $restaurants,
            'current_restaurant' => $current_restaurant,
            'restaurantNames' => $restaurantNames,
            'transaction_type' => $transaction_type,
            'totalSales' => $totalSales,
            'totalExpenses' => $totalExpenses,
            'totalBalance' => $totalBalance,
        ]);
    }

    /**
     * Display the invoice
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function invoice(Transaction $transaction)
    {
        abort_if($transaction->status != Transaction::STATUS_SUCCESS || $transaction->amount == 0, 404);

        if (request()->user()->user_type != 'admin') {
            $restaurant = Post::where('id', $transaction->post_id)
                ->where(function ($query) {
                    $query->where('user_id', request()->user()->id)
                        ->orWhereJsonContains('user_ids', request()->user()->id);
                })
                ->first();

            if (!$restaurant) {
                abort(404);
            }
        }
        $title = $transaction->transaction_description;
        $plan = Plan::find($transaction->product_id);
        if ($plan) {
            $title = !empty($plan->translations->{get_lang()}->name)
                ? $plan->translations->{get_lang()}->name
                : $plan->name;
            $title .= ' (' . plan_interval_text($transaction->frequency) . ')';
        }

        $item_price = $transaction['base_amount'] ?? $transaction['amount'];
        $applied_taxes = [];
        /* calculate tax */
        if (!empty($transaction->taxes_ids)) {
            $taxes = Tax::whereIn('id', explode(',', $transaction->taxes_ids))->get();

            $inclusive_tax = $exclusive_tax = 0;

            foreach ($taxes as $key => $tax) {
                $applied_taxes[$key] = $tax;

                /* calculate inclusive taxes */
                if ($tax['type'] == 'inclusive') {
                    $value = $tax['value_type'] == 'perce   ntage' ? $item_price * ($tax['value'] / 100) : $tax['value'];
                    $inclusive_tax += $value;
                    $applied_taxes[$key]['value'] = $value;
                }
            }

            $price_without_inclusive = $item_price - $inclusive_tax;

            /* calculate exclusive taxes */
            foreach ($taxes as $key => $tax) {
                if ($tax['type'] == 'exclusive') {
                    $value = $tax['value_type'] == 'percentage' ? $price_without_inclusive * ($tax['value'] / 100) : $tax['value'];
                    $exclusive_tax += $value;
                    $applied_taxes[$key]['value'] = $value;
                }
            }
        }

        if ($transaction->status != 'success') {
            return redirect()->back()->with('error', ___('Transaction not completed'));
        }

        $user = request()->user();
        if ($user->user_type != 'admin') {
            $restaurant = Post::where('id', $transaction->post_id)
                ->where(function ($query) use ($user) {
                    $query->where('user_id', $user->id)
                        ->orWhereJsonContains('user_ids', $user->id);
                })
                ->first();

            if (!$restaurant) {
                return redirect()->back()->with('error', ___('Access denied'));
            }
        }

        // دریافت اطلاعات سفارش
        $order = Order::with('restaurant')->find($transaction->product_id);
        if (!$order) {
            return redirect()->back()->with('error', ___('Order not found'));
        }

        $restaurant = $order->restaurant ?? Post::find($order->restaurant_id);

        if ($restaurant) {
            $postOptions = post_options($restaurant->id);
            config(['settings.currency_sign' => @$postOptions->currency_sign]);
            config(['settings.currency_pos' => @$postOptions->currency_pos]);
            config(['settings.currency_code' => @$postOptions->currency_code]);
        }

        // دریافت آیتم‌های سفارش با روابط
        $orderItems = OrderItem::where('order_id', $order->id)
            ->with(['menu', 'variant', 'itemExtras.extra'])
            ->get();

        foreach ($orderItems as $item) {
            if (!$item->menu) {
                continue;
            }

            $variantTitleParts = [];
            if ($item->variant) {
                foreach ($item->variant->options as $optionId => $optionKey) {
                    $variantOption = MenuVariantOption::find($optionId);
                    if ($variantOption && isset($variantOption['options'][$optionKey])) {
                        $variantTitleParts[] = $variantOption['options'][$optionKey];
                    }
                }
            }

            $storedTitle = trim((string) ($item->variant_title ?? ''));
            $item->variant_title = $storedTitle !== ''
                ? $storedTitle
                : (!empty($variantTitleParts) ? implode('، ', $variantTitleParts) : '');
            $item->unit_price = $item->resolveUnitPrice();
            $item->line_total = $item->resolveLineTotal();
        }

        // محاسبه مالیات
        $applied_taxes = [];
        if ($transaction->taxes) {
            $taxes = json_decode($transaction->taxes);
            foreach ($taxes as $tax) {
                $applied_taxes[] = (object)[
                    'name' => $tax->name,
                    'type' => $tax->type,
                    'description' => $tax->description,
                    'value' => $tax->value
                ];
            }
        }

        $invoiceNumber = (config('settings.invoice_nr_prefix') ?? 'INV-') . $transaction->id;

        $paymentLabel = null;
        if (!empty($transaction->transaction_gatway)) {
            $gatewayLabel = match ($transaction->transaction_gatway) {
                'cash' => 'محل',
                'zarinpal' => 'زرین‌پال',
                default => ucfirst($transaction->transaction_gatway),
            };
            $paymentLabel = ___('Paid via') . ' ' . $gatewayLabel;
        }

        $orderTypeLabel = match ($order->type) {
            'on-table' => 'میز',
            'takeaway' => 'بیرون‌بر',
            'delivery' => 'ارسال',
            default => ucfirst((string) $order->type),
        };

        $title = $transaction->product_name;
        $title_id = $transaction->product_id;

        return view('admin.transactions.invoice', compact(
            'transaction',
            'title',
            'title_id',
            'applied_taxes',
            'order',
            'orderItems',
            'restaurant',
            'invoiceNumber',
            'paymentLabel',
            'orderTypeLabel',
        ));
    }
    /**
     * نمایش لیست درخواست‌های تسویه‌حساب
     */
    public function settlements()
    {
        $user = auth()->user();

        // دریافت مجموعه‌های کاربر (هم برای صاحب و هم برای حسابدار)
        $ownerRestaurantIds = Post::where('user_id', $user->id)->pluck('id')->toArray();
        $accountantRestaurantIds = Post::whereJsonContains('user_ids', $user->id)->pluck('id')->toArray();
        $restaurantIds = array_merge($ownerRestaurantIds, $accountantRestaurantIds);

        $restaurants = Post::whereIn('id', $restaurantIds)->get();

        // اگر پارامتر restaurant_id در URL وجود داشت، فقط تسویه‌حساب‌های آن مجموعه را نمایش بده
        $restaurant_id = request()->get('restaurant_id');
        $current_restaurant = null;

        if ($restaurant_id) {
            $current_restaurant = Post::find($restaurant_id);
        } elseif ($restaurants->count() > 0) {
            $current_restaurant = $restaurants->first();
            $restaurant_id = $current_restaurant->id;
        }

        // دریافت درخواست‌های تسویه حساب
        if (request()->user()->user_type == 'admin') {
            $settlements = SettlementRequest::orderBy('created_at', 'desc');
        } else {
            $settlements = SettlementRequest::whereIn('post_id', $restaurantIds);

            // اگر مجموعه انتخاب شده باشد، فقط درخواست‌های آن مجموعه را نمایش بده
            if ($restaurant_id) {
                $settlements = $settlements->where('post_id', $restaurant_id);
            }
        }

        $settlements = $settlements->latest()->paginate(20);

        // محاسبه مبلغ در انتظار تایید - مجموع همه درخواست‌های در انتظار برای مجموعه‌های مرتبط
        $pendingAmount = SettlementRequest::whereIn('post_id', $restaurantIds)
            ->where('status', 'pending')
            ->sum('amount');

        // دریافت موجودی کیف پول
        $walletAmount = 0;
        if ($current_restaurant) {
            // برای هر دو نوع کاربر (صاحب و حسابدار)، فقط موجودی مجموعه انتخاب شده
            $walletAmount = $current_restaurant->wallet ?? 0;
        }

        // دریافت اطلاعات مجموعه‌ها برای نمایش در جدول
        $restaurantIds = $settlements->pluck('post_id')->filter()->unique()->toArray();
        $restaurantNames = [];

        if (!empty($restaurantIds)) {
            $restaurantData = Post::whereIn('id', $restaurantIds)->pluck('title', 'id')->toArray();
            foreach ($restaurantIds as $id) {
                $restaurantNames[$id] = $restaurantData[$id] ?? 'نامشخص';
            }
        }

        $settlements->appends(request()->query());

        return Inertia::render('User/Settlements', [
            'settlements' => $settlements,
            'walletAmount' => $walletAmount,
            'pendingAmount' => $pendingAmount,
            'restaurants' => $restaurants,
            'current_restaurant' => $current_restaurant,
            'restaurantNames' => $restaurantNames,
        ]);
    }

    /**
     * نمایش جزئیات یک درخواست تسویه‌حساب
     */
    public function settlementShow(SettlementRequest $settlement)
    {
        $user = request()->user();

        if ($user->user_type == 'admin') {
            return view($this->activeTheme . '.user.settlement_show', compact('settlement'));
        }

        // پیدا کردن مجموعه و بررسی دسترسی
        $restaurant = Post::where('id', $settlement->post_id)
            ->where(function ($query) use ($user) {
                $query->where('user_id', $user->id)
                    ->orWhereJsonContains('user_ids', $user->id);
            })
            ->first();

        if (!$restaurant) {
            abort(403, 'شما مجاز به مشاهده این درخواست نیستید.');
        }

        return view($this->activeTheme . '.user.settlement_show', compact('settlement'));
    }

    public function createSettlement()
    {
        $user = auth()->user();

        // دریافت مجموعه‌های کاربر (هم برای صاحب و هم برای حسابدار)
        $ownerRestaurantIds = Post::where('user_id', $user->id)->pluck('id')->toArray();
        $accountantRestaurantIds = Post::whereJsonContains('user_ids', $user->id)->pluck('id')->toArray();
        $restaurantIds = array_merge($ownerRestaurantIds, $accountantRestaurantIds);

        $restaurants = Post::whereIn('id', $restaurantIds)->get();

        // اگر مجموعه در پارامترها مشخص شده باشد، آن را انتخاب کن
        $restaurant_id = request()->get('restaurant_id');
        $current_restaurant = null;

        if ($restaurant_id) {
            $current_restaurant = Post::find($restaurant_id);
        } elseif ($restaurants->count() > 0) {
            $current_restaurant = $restaurants->first();
        }

        return Inertia::render('User/SettlementsCreate', [
            'restaurants' => $restaurants,
            'current_restaurant' => $current_restaurant,
        ]);
    }

    public function storeSettlement(Request $request)
    {
        $request->validate([
            'amount' => 'required|numeric|min:10000', // مثلا حداقل ۱۰ هزار تومان
            'restaurant_id' => 'required|exists:posts,id', // اعتبارسنجی برای مجموعه
        ]);

        $user = $request->user();

        // بررسی دسترسی کاربر به مجموعه (هم به عنوان صاحب و هم به عنوان حسابدار)
        $restaurant = Post::where('id', $request->restaurant_id)
            ->where(function ($query) use ($user) {
                $query->where('user_id', $user->id)
                    ->orWhereJsonContains('user_ids', $user->id);
            })
            ->first();

        if (!$restaurant) {
            return back()->withErrors([
                'restaurant_id' => 'شما به این مجموعه دسترسی ندارید.',
            ]);
        }

        if ($restaurant->wallet < $request->amount) {
            return back()->withErrors([
                'amount' => 'موجودی کیف پول مجموعه انتخاب شده کافی نیست.',
            ]);
        }

        // جلوگیری از ثبت درخواست جدید در صورتی که درخواست در حال انتظار دارد
        $existingRequest = SettlementRequest::where('post_id', $restaurant->id)
            ->where('status', 'pending')
            ->exists();

        if ($existingRequest) {
            return back()->withErrors([
                'amount' => 'برای این مجموعه یک درخواست تسویه در حال انتظار وجود دارد.',
            ]);
        }

        // کسر مبلغ از کیف پول مجموعه
        $restaurant->wallet -= $request->amount;
        $restaurant->save();

        // ثبت درخواست تسویه
        SettlementRequest::create([
            'user_id' => $user->id,
            'post_id' => $restaurant->id,
            'amount' => $request->amount,
            'status' => 'pending',
        ]);

        return redirect()
            ->route('settlements', ['restaurant_id' => $restaurant->id])
            ->with('success', 'درخواست تسویه‌حساب شما ثبت شد.');
    }

    public function destroySettlement(SettlementRequest $settlement)
    {
        if ($settlement->status !== 'pending') {
            return back()->withErrors([
                'settlement' => 'شما فقط می‌توانید درخواست‌های در انتظار را حذف کنید.',
            ]);
        }

        $user = auth()->user();

        // پیدا کردن مجموعه مربوط به درخواست تسویه با استفاده از post_id درخواست
        $restaurant = Post::where('id', $settlement->post_id)->first();

        if (!$restaurant) {
            return back()->withErrors([
                'settlement' => 'مجموعه مورد نظر یافت نشد.',
            ]);
        }

        // بررسی دسترسی کاربر به مجموعه
        $hasAccess = $restaurant->user_id == $user->id ||
            (is_array(json_decode($restaurant->user_ids)) && in_array($user->id, json_decode($restaurant->user_ids)));

        if (!$hasAccess) {
            return back()->withErrors([
                'settlement' => 'شما اجازه حذف این درخواست را ندارید.',
            ]);
        }

        try {
            // بازگرداندن مبلغ به کیف پول مجموعه
            $currentWallet = $restaurant->wallet ?? 0;
            $newWallet = $currentWallet + $settlement->amount;

            // ذخیره مقدار جدید در دیتابیس
            $restaurant->wallet = $newWallet;
            $restaurant->save();

            // حذف درخواست تسویه
            $settlement->delete();

            return back()->with('success', sprintf(
                'درخواست تسویه‌حساب با موفقیت حذف شد و مبلغ %s به کیف پول مجموعه %s بازگشت.',
                number_format($settlement->amount),
                $restaurant->title
            ));
        } catch (\Exception $e) {
            \Log::error('خطا در بازگرداندن مبلغ به کیف پول: ' . $e->getMessage());
            return back()->withErrors([
                'settlement' => 'خطا در بازگرداندن مبلغ به کیف پول. لطفا با پشتیبانی تماس بگیرید.',
            ]);
        }
    }
}
