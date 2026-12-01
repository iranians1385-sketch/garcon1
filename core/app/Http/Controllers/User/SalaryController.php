<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Models\User;
use App\Models\Transaction;
use App\Models\SalaryPayment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class SalaryController extends Controller
{
    protected $activeTheme;

    public function __construct()
    {
        $this->activeTheme = active_theme();
    }

    /**
     * نمایش صفحه مدیریت حقوق کارمندان
     */
    public function index()
    {
        $user = request()->user();

        // دریافت مجموعه‌های کاربر
        $restaurants = Post::where('user_id', $user->id)->get();

        // دریافت مجموعه انتخاب شده
        $selectedRestaurant = null;
        if (request('restaurant_id')) {
            $selectedRestaurant = $restaurants->firstWhere('id', request('restaurant_id'));
        } elseif ($restaurants->count() > 0) {
            // اگر مجموعهی انتخاب نشده، اولین مجموعه رو انتخاب کن
            $selectedRestaurant = $restaurants->first();
        }

        // دریافت کارمندان مجموعه انتخاب شده
        $staff = collect([]);
        if ($selectedRestaurant) {
            $staffIds = json_decode($selectedRestaurant->user_ids) ?? [];
            $staff = User::whereIn('id', $staffIds)->get();
        }

        $salaryHistoryQuery = SalaryPayment::query()
            ->with(['user:id,name'])
            ->orderBy('created_at', 'desc');

        if ($selectedRestaurant) {
            $salaryHistoryQuery->where('restaurant_id', $selectedRestaurant->id);
        } elseif ($restaurants->count() > 0) {
            $salaryHistoryQuery->whereIn('restaurant_id', $restaurants->pluck('id'));
        } else {
            $salaryHistoryQuery->whereRaw('1 = 0');
        }

        $salaryHistory = $salaryHistoryQuery
            ->paginate(10)
            ->appends(request()->query());

        $restaurantBalance = $selectedRestaurant
            ? $this->getRestaurantBalance($selectedRestaurant->id)
            : 0;

        return Inertia::render('User/Salary', [
            'restaurants' => $restaurants->map(fn ($restaurant) => [
                'id' => $restaurant->id,
                'title' => $restaurant->title,
            ])->values(),
            'selectedRestaurant' => $selectedRestaurant ? [
                'id' => $selectedRestaurant->id,
                'title' => $selectedRestaurant->title,
            ] : null,
            'staff' => $staff->map(fn ($member) => [
                'id' => $member->id,
                'name' => $member->name,
            ])->values(),
            'salaryHistory' => $salaryHistory,
            'restaurantBalance' => $restaurantBalance,
        ]);
    }

    public function pay(Request $request)
    {
        $request->validate([
            'restaurant_id' => 'required|integer',
            'user_id' => 'required|integer',
            'amount' => 'required|numeric|min:1',
            'description' => 'nullable|string|max:255',
        ]);

        $user = request()->user();
        $restaurant = Post::findOrFail($request->restaurant_id);

        // فقط مالک مجموعه می‌تواند حقوق بدهد
        if ($restaurant->user_id != $user->id) {
            return redirect()->back()->with('error', ___('You do not have permission to manage salaries for this restaurant'));
        }

        // بررسی اینکه آیا کاربر انتخاب شده جزو کارمندان مجموعه هست
        $staffIds = json_decode($restaurant->user_ids) ?? [];
        if (!in_array($request->user_id, $staffIds)) {
            return redirect()->back()->with('error', ___('Selected user is not a staff member of this restaurant'));
        }

        // دریافت موجودی مجموعه
        $restaurantBalance = $this->getRestaurantBalance($restaurant->id);

        // بررسی کافی بودن موجودی
        if ($restaurantBalance < $request->amount) {
            return redirect()->back()->with('error', ___('Insufficient restaurant balance'));
        }

        // شروع تراکنش دیتابیس
        DB::beginTransaction();

        try {
            // ابتدا کارمند رو دریافت کنیم
            $staff = User::find($request->user_id);

            // ایجاد تراکنش برداشت از موجودی مجموعه
            $withdrawTransaction = new Transaction();
            $withdrawTransaction->user_id = $user->id; // مالک مجموعه
            $withdrawTransaction->post_id = $restaurant->id;
            $withdrawTransaction->amount = -$request->amount; // مقدار منفی (برداشت)
            $withdrawTransaction->currency_code = config('settings.currency_code');
            $withdrawTransaction->transaction_method = 'internal';
            $withdrawTransaction->transaction_ip = request()->ip();
            $withdrawTransaction->status = 'success';
            $withdrawTransaction->transaction_description = ___('Salary payment withdrawal for') . ' ' . $staff->name;
            $withdrawTransaction->save();

            // ایجاد تراکنش واریز به حساب کارمند
            $depositTransaction = new Transaction();
            $depositTransaction->user_id = $request->user_id; // کارمند
            $depositTransaction->post_id = $restaurant->id;
            $depositTransaction->amount = $request->amount; // مقدار مثبت (واریز)
            $depositTransaction->currency_code = config('settings.currency_code');
            $depositTransaction->transaction_method = 'internal';
            $depositTransaction->transaction_ip = request()->ip();
            $depositTransaction->status = 'success';
            $depositTransaction->transaction_description = ___('Salary payment received from') . ' ' . $restaurant->title;
            $depositTransaction->transaction_type = 'salary_payment';
            $depositTransaction->save();

            SalaryPayment::create([
                'restaurant_id' => $restaurant->id,
                'owner_id' => $user->id,
                'user_id' => $request->user_id,
                'amount' => $request->amount,
                'description' => $request->description,
                'withdraw_transaction_id' => $withdrawTransaction->id,
                'deposit_transaction_id' => $depositTransaction->id
            ]);

            // به‌روزرسانی موجودی کارمند
            $staff->balance = ($staff->balance ?? 0) + $request->amount;
            $staff->save();
            $restaurant->wallet = $restaurant->wallet - $request->amount;
            $restaurant->save();
            DB::commit();

            return redirect()
                ->route('salary.index', ['restaurant_id' => $restaurant->id])
                ->with('success', ___('Salary payment was successful'));
        } catch (\Exception $e) {
            DB::rollback();
            return redirect()->back()->with('error', ___('An error occurred during the payment process') . ': ' . $e->getMessage());
        }
    }

    /**
     * محاسبه موجودی مجموعه
     */

    private function getRestaurantBalance($restaurantId)
    {
        $restaurant = Post::find($restaurantId);
        return $restaurant->wallet ?? 0;
    }


    /**
     * نمایش صفحه حقوق برای کارمندان
     */
    public function employee()
    {
        $user = auth()->user();

        if ($this->isEmployee($user)) {
            return redirect()->route('dashboard')->with('error', ___('Access denied'));
        }

        // بررسی آیا درخواست در انتظار تسویه دارد (فقط برای نمایش هشدار)
        $pendingRequest = Transaction::where('user_id', $user->id)
            ->where('transaction_type', 'salary_payment')
            ->where('status', 'pending')
            ->where('amount', '<', 0) // مبلغ منفی یعنی برداشت/تسویه
            ->orderBy('created_at', 'desc')
            ->first();

        // دریافت تمام درخواست‌های تسویه (در انتظار، تایید شده و رد شده)
        $settlementRequests = Transaction::where('user_id', $user->id)
            ->where('transaction_type', 'salary_payment')
            ->where('amount', '<', 0) // مبلغ منفی یعنی برداشت/تسویه
            ->orderBy('created_at', 'desc')
            ->get();

        // دریافت تمام پرداخت‌های حقوق کارمند
        $query = SalaryPayment::where('user_id', $user->id)
            ->with(['restaurant', 'withdrawTransaction']);

        // اعمال فیلتر ماه
        if (request('month')) {
            $query->whereMonth('created_at', request('month'));
        }

        // اعمال فیلتر سال
        if (request('year')) {
            $query->whereYear('created_at', request('year'));
        }

        $salaryPayments = $query->orderBy('created_at', 'desc')
            ->paginate(10);

        // محاسبه آمار
        $statsQuery = SalaryPayment::where('user_id', $user->id);

        // اعمال فیلتر ماه و سال برای آمار در صورت وجود
        if (request('month')) {
            $statsQuery->whereMonth('created_at', request('month'));
        }

        if (request('year')) {
            $statsQuery->whereYear('created_at', request('year'));
        }

        $stats = [
            'current_balance' => $user->balance ?? 0,
            'total_received' => $statsQuery->whereHas('withdrawTransaction', function($query) {
                $query->where('status', 'success');
            })->sum('amount'),
            'pending_amount' => abs(Transaction::where('user_id', $user->id)
                ->where('transaction_type', 'salary_payment')
                ->where('status', 'pending')
                ->where('amount', '<', 0)
                ->sum('amount'))
        ];

        return view($this->activeTheme . '.user.salary.employee', compact('salaryPayments', 'stats', 'pendingRequest', 'settlementRequests'));
    }

    /**
     * ثبت درخواست تسویه حقوق توسط کارمند
     */
    public function requestSettlement(Request $request)
    {
        $user = auth()->user();

        if ($this->isEmployee($user)) {
            return redirect()->back()->with('error', ___('Access denied'));
        }

        // بررسی اینکه آیا درخواست قبلی در انتظار تایید دارد
        $hasPendingRequest = Transaction::where('user_id', $user->id)
            ->where('transaction_type', 'salary_payment')
            ->where('status', 'pending')
            ->where('amount', '<', 0) // مبلغ منفی یعنی برداشت/تسویه
            ->exists();

        if ($hasPendingRequest) {
            return redirect()->back()->with('error', ___('You already have a pending settlement request. Please wait for admin approval.'));
        }

        $request->validate([
            'amount' => 'required|numeric|min:1|max:' . ($user->balance ?? 0),
            'bank_info' => 'required|string|max:500'
        ]);

        DB::beginTransaction();
        try {
            // ایجاد تراکنش برداشت از موجودی کارمند
            $transaction = new Transaction();
            $transaction->user_id = $user->id;
            $transaction->amount = -$request->amount; // مقدار منفی برای برداشت
            $transaction->currency_code = config('settings.currency_code');
            $transaction->transaction_method = 'internal';
            $transaction->transaction_type = 'salary_payment';
            $transaction->transaction_ip = request()->ip();
            $transaction->status = 'pending';
            $transaction->transaction_description = ___('Salary settlement request') . ' - ' . $request->bank_info;
            $transaction->save();

            // به‌روزرسانی موجودی کارمند
            User::where('id', $user->id)->update([
                'balance' => DB::raw('balance - ' . $request->amount)
            ]);

            DB::commit();
            return redirect()->back()->with('success', ___('Settlement request submitted successfully'));
        } catch (\Exception $e) {
            DB::rollback();
            return redirect()->back()->with('error', ___('An error occurred while submitting your request') . ': ' . $e->getMessage());
        }
    }

    /**
     * بررسی اینکه آیا کاربر کارمند است
     */
    private function isEmployee($user)
    {
        return Post::whereJsonContains('user_ids', (string)$user->id)->exists();
    }
}
