<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Models\Post;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SalaryController extends Controller
{
    /**
     * نمایش لیست درخواست‌های حقوق در انتظار تایید
     */
    public function index()
    {
        // دریافت درخواست‌های حقوق در انتظار تایید
        $pendingTransactions = Transaction::where('transaction_type', 'salary_payment')
            ->where('status', 'pending')
            ->with(['user', 'post'])
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return view('admin.salary.index', compact('pendingTransactions'));
    }

    /**
     * تایید درخواست حقوق
     */
    public function approve(Transaction $transaction)
    {
        if ($transaction->transaction_type !== 'salary_payment' || $transaction->status !== 'pending') {
            return back()->with('error', ___('Invalid transaction'));
        }

        DB::beginTransaction();
        try {
            // تایید تراکنش حقوق
            $transaction->status = 'success';
            $transaction->save();

            // به‌روزرسانی موجودی کارمند
            $staff = User::find($transaction->user_id);
            $staff->balance = ($staff->balance ?? 0) + $transaction->amount;
            $staff->save();

            DB::commit();
            return back()->with('success', ___('Salary payment approved successfully'));

        } catch (\Exception $e) {
            DB::rollback();
            return back()->with('error', ___('An error occurred while approving the salary payment'));
        }
    }

    /**
     * رد درخواست حقوق
     */
    public function reject(Transaction $transaction)
    {
        if ($transaction->transaction_type !== 'salary_payment' || $transaction->status !== 'pending') {
            return back()->with('error', ___('Invalid transaction'));
        }

        DB::beginTransaction();
        try {
            // رد تراکنش حقوق
            $transaction->status = 'rejected';
            $transaction->save();

            // بازگرداندن مبلغ به موجودی مجموعه
            $restaurant = Post::find($transaction->post_id);
            $restaurant->wallet = ($restaurant->wallet ?? 0) + abs($transaction->amount);
            $restaurant->save();

            DB::commit();
            return back()->with('success', ___('Salary payment rejected successfully'));

        } catch (\Exception $e) {
            DB::rollback();
            return back()->with('error', ___('An error occurred while rejecting the salary payment'));
        }
    }

    /**
     * نمایش تاریخچه پرداخت‌های حقوق
     */
    public function history()
    {
        $transactions = Transaction::where('transaction_type', 'salary_payment')
            ->whereIn('status', ['success', 'rejected'])
            ->with(['user', 'post'])
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return view('admin.salary.history', compact('transactions'));
    }

    
}
