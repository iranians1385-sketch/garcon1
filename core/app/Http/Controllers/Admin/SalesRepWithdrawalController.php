<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SalesRepWithdrawal;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SalesRepWithdrawalController extends Controller
{
    public function index()
    {
        $pendingWithdrawals = SalesRepWithdrawal::query()
            ->where('status', SalesRepWithdrawal::STATUS_PENDING)
            ->with('salesRep:id,name,phone_number,email')
            ->orderByDesc('created_at')
            ->paginate(20);

        return view('admin.sales-rep-withdrawals.index', compact('pendingWithdrawals'));
    }

    public function approve(SalesRepWithdrawal $withdrawal)
    {
        if ($withdrawal->status !== SalesRepWithdrawal::STATUS_PENDING) {
            return back()->with('error', ___('Invalid withdrawal request'));
        }

        $withdrawal->status = SalesRepWithdrawal::STATUS_APPROVED;
        $withdrawal->processed_at = now();
        $withdrawal->save();

        return back()->with('success', ___('Withdrawal request approved successfully'));
    }

    public function reject(Request $request, SalesRepWithdrawal $withdrawal)
    {
        if ($withdrawal->status !== SalesRepWithdrawal::STATUS_PENDING) {
            return back()->with('error', ___('Invalid withdrawal request'));
        }

        DB::transaction(function () use ($request, $withdrawal) {
            $withdrawal->status = SalesRepWithdrawal::STATUS_REJECTED;
            $withdrawal->admin_response = $request->input('admin_response');
            $withdrawal->processed_at = now();
            $withdrawal->save();

            $salesRep = User::whereKey($withdrawal->sales_rep_id)->lockForUpdate()->first();
            if ($salesRep) {
                $salesRep->commission_balance = ((int) ($salesRep->commission_balance ?? 0)) + (int) $withdrawal->amount;
                $salesRep->save();
            }
        });

        return back()->with('success', ___('Withdrawal request rejected and balance refunded'));
    }
}
