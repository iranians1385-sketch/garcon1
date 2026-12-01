<?php

namespace App\Http\Controllers\SalesRep;

use App\Http\Controllers\Controller;
use App\Models\SalesRepWithdrawal;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class WithdrawalController extends Controller
{
    public function index()
    {
        $user = request()->user();

        $withdrawals = SalesRepWithdrawal::query()
            ->where('sales_rep_id', $user->id)
            ->orderByDesc('created_at')
            ->paginate(20)
            ->through(fn (SalesRepWithdrawal $withdrawal) => [
                'id' => $withdrawal->id,
                'amount' => (int) $withdrawal->amount,
                'status' => $withdrawal->status,
                'bank_info' => $withdrawal->bank_info,
                'admin_response' => $withdrawal->admin_response,
                'created_at' => $withdrawal->created_at?->toIso8601String(),
                'processed_at' => $withdrawal->processed_at?->toIso8601String(),
            ]);

        $hasPendingRequest = SalesRepWithdrawal::query()
            ->where('sales_rep_id', $user->id)
            ->where('status', SalesRepWithdrawal::STATUS_PENDING)
            ->exists();

        return Inertia::render('SalesRep/Withdrawals', [
            'balance' => (int) ($user->commission_balance ?? 0),
            'withdrawals' => $withdrawals,
            'hasPendingRequest' => $hasPendingRequest,
            'minAmount' => 10000,
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        $balance = (int) ($user->commission_balance ?? 0);

        $request->validate([
            'amount' => 'required|numeric|min:10000|max:' . max(10000, $balance),
            'bank_info' => 'required|string|max:500',
        ], [
            'amount.min' => ___('Minimum withdrawal amount is 10,000 Toman'),
            'amount.max' => ___('Insufficient commission balance'),
        ]);

        $hasPendingRequest = SalesRepWithdrawal::query()
            ->where('sales_rep_id', $user->id)
            ->where('status', SalesRepWithdrawal::STATUS_PENDING)
            ->exists();

        if ($hasPendingRequest) {
            return back()->withErrors([
                'amount' => ___('You already have a pending withdrawal request'),
            ]);
        }

        DB::transaction(function () use ($user, $request) {
            $lockedUser = User::whereKey($user->id)->lockForUpdate()->first();
            if (!$lockedUser || (int) $lockedUser->commission_balance < (int) $request->amount) {
                throw new \RuntimeException(___('Insufficient commission balance'));
            }

            SalesRepWithdrawal::create([
                'sales_rep_id' => $lockedUser->id,
                'amount' => (int) $request->amount,
                'status' => SalesRepWithdrawal::STATUS_PENDING,
                'bank_info' => $request->bank_info,
            ]);

            $lockedUser->commission_balance = ((int) $lockedUser->commission_balance) - (int) $request->amount;
            $lockedUser->save();
        });

        return redirect()
            ->route('sales-rep.withdrawals')
            ->with('success', ___('Withdrawal request submitted successfully'));
    }

    public function destroy(SalesRepWithdrawal $withdrawal)
    {
        $user = request()->user();

        if ($withdrawal->sales_rep_id !== $user->id) {
            abort(403);
        }

        if ($withdrawal->status !== SalesRepWithdrawal::STATUS_PENDING) {
            return back()->withErrors([
                'withdrawal' => ___('You can only cancel pending withdrawal requests'),
            ]);
        }

        DB::transaction(function () use ($withdrawal, $user) {
            $lockedUser = User::whereKey($user->id)->lockForUpdate()->first();
            if ($lockedUser) {
                $lockedUser->commission_balance = ((int) ($lockedUser->commission_balance ?? 0)) + (int) $withdrawal->amount;
                $lockedUser->save();
            }

            $withdrawal->delete();
        });

        return back()->with('success', ___('Withdrawal request cancelled and balance refunded'));
    }
}
