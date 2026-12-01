<?php

namespace App\Http\Controllers\SalesRep;

use App\Http\Controllers\Controller;
use App\Models\SalesRepEarning;
use App\Models\SalesRepWithdrawal;
use App\Models\User;
use App\Services\SalesRepCommissionService;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index()
    {
        $user = request()->user();

        $totalEarnings = (int) SalesRepEarning::query()
            ->where('sales_rep_id', $user->id)
            ->where('commission_toman', '>', 0)
            ->sum('commission_toman');

        $referredOwnersCount = User::query()
            ->where('sales_rep_id', $user->id)
            ->count();

        $pendingWithdrawalAmount = (int) SalesRepWithdrawal::query()
            ->where('sales_rep_id', $user->id)
            ->where('status', SalesRepWithdrawal::STATUS_PENDING)
            ->sum('amount');

        $commissionRate = SalesRepCommissionService::commissionRateForRep($user->id);

        $recentEarnings = SalesRepEarning::query()
            ->where('sales_rep_id', $user->id)
            ->with(['post:id,title', 'businessOwner:id,name'])
            ->orderByDesc('created_at')
            ->limit(10)
            ->get()
            ->map(fn (SalesRepEarning $earning) => [
                'id' => $earning->id,
                'commission_toman' => (int) $earning->commission_toman,
                'platform_fee_toman' => (int) $earning->platform_fee_toman,
                'commission_rate' => (float) $earning->commission_rate,
                'source' => $earning->source,
                'restaurant_title' => $earning->post?->title,
                'owner_name' => $earning->businessOwner?->name,
                'created_at' => $earning->created_at?->toIso8601String(),
            ]);

        return Inertia::render('SalesRep/Dashboard', [
            'balance' => (int) ($user->commission_balance ?? 0),
            'totalEarnings' => $totalEarnings,
            'referredOwnersCount' => $referredOwnersCount,
            'pendingWithdrawalAmount' => $pendingWithdrawalAmount,
            'commissionRate' => $commissionRate,
            'recentEarnings' => $recentEarnings,
        ]);
    }
}
