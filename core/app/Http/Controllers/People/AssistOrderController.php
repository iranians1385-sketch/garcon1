<?php

namespace App\Http\Controllers\People;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Post;
use App\Services\People\AssistAccessService;
use App\Services\People\AssistPermissions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AssistOrderController extends Controller
{
    /**
     * Operational transitions a Community Partner may perform.
     * Cancellation, deletion and payment manipulation are deliberately
     * absent — there is no Assist route or transition for them.
     *
     * Payment-state orders (awaiting_payment, unpaid) are also absent:
     * leaving awaiting_payment is how the café counter records the
     * received payment (OrderCounterPaymentService::confirmPayment with
     * tenders), and unpaid means online payment never completed.
     * Confirming either from Assist would move the order forward without
     * that payment record, so both stay with the café's own flow.
     */
    private const ALLOWED_TRANSITIONS = [
        'pending' => ['confirmed'],
        'confirmed' => ['preparing', 'completed'],
        'preparing' => ['ready', 'completed'],
        'ready' => ['completed'],
    ];

    public function __construct(
        private AssistPermissions $permissions,
        private AssistAccessService $access
    ) {
    }

    public function updateStatus(Request $request, Post $restaurant, Order $order)
    {
        $this->permissions->assertTenant($order, $restaurant);

        $data = $request->validate([
            'status' => ['required', Rule::in(['confirmed', 'preparing', 'ready', 'completed'])],
        ]);

        $allowed = self::ALLOWED_TRANSITIONS[$order->status] ?? [];
        abort_unless(
            in_array($data['status'], $allowed, true),
            422,
            'این تغییر وضعیت در Assist مجاز نیست.'
        );

        DB::transaction(function () use ($request, $order, $data) {
            $before = $order->status;
            $order->forceFill(['status' => $data['status']])->save();

            $this->access->audit(
                $request,
                $request->attributes->get('assist_session'),
                $request->attributes->get('assist_grant'),
                'assist.order.status.updated',
                'assist.orders.status.update',
                ['before' => $before, 'after' => $data['status']],
                Order::class,
                $order->id
            );
        });

        return back()->with('success', 'وضعیت سفارش به‌روز شد.');
    }
}
