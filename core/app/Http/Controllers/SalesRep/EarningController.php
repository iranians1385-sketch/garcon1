<?php

namespace App\Http\Controllers\SalesRep;

use App\Http\Controllers\Controller;
use App\Models\SalesRepEarning;
use Inertia\Inertia;

class EarningController extends Controller
{
    public function index()
    {
        $user = request()->user();

        $earnings = SalesRepEarning::query()
            ->where('sales_rep_id', $user->id)
            ->with(['post:id,title', 'businessOwner:id,name'])
            ->orderByDesc('created_at')
            ->paginate(20)
            ->through(fn (SalesRepEarning $earning) => [
                'id' => $earning->id,
                'commission_toman' => (int) $earning->commission_toman,
                'platform_fee_toman' => (int) $earning->platform_fee_toman,
                'commission_rate' => (float) $earning->commission_rate,
                'source' => $earning->source,
                'order_id' => $earning->order_id,
                'restaurant_title' => $earning->post?->title,
                'owner_name' => $earning->businessOwner?->name,
                'created_at' => $earning->created_at?->toIso8601String(),
            ]);

        return Inertia::render('SalesRep/Earnings', [
            'earnings' => $earnings,
            'balance' => (int) ($user->commission_balance ?? 0),
        ]);
    }
}
