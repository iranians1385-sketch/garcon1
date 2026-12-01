<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Post;
use App\Models\RestaurantTable;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Carbon\Carbon;

class OrderStatusController extends Controller
{
    protected $activeTheme;

    public function __construct()
    {
        $this->activeTheme = active_theme();
    }

    public function show($uniqueCode)
    {
        $transaction = Transaction::where('unique_code', $uniqueCode)->firstOrFail();
        $orderIds = json_decode($transaction->order_ids, true) ?: [];
        $orders = Order::with(['items.menu.category', 'items.itemExtras.extra', 'restaurant'])
            ->whereIn('id', $orderIds)
            ->get();
        $post = Post::find($transaction->post_id);
        $orderIds = $orders->pluck('id')->filter()->values()->toArray();
        if (!empty($orderIds)) {
            $relatedTransactionIds = Transaction::whereIn('product_main', $orderIds)
                ->pluck('id')
                ->toArray();
        } else {
            $relatedTransactionIds = [];
        }
        $relatedTransactionIds[] = $transaction->id;
        $relatedTransactionIds = array_values(array_unique($relatedTransactionIds));
        sort($relatedTransactionIds);

        if (!$post) {
            $post = Post::where('slug', 'TalayeSefid')->first();
        }

        $postOptions = post_options($post->id);
        $theme = $postOptions->restaurant_template ?? 'classic';

        // determine payment mode from transaction details (for journey selection)
        $paymentMode = null;
        if ($transaction->details && isset($transaction->details->pay_via)) {
            $pv = $transaction->details->pay_via;
            if ($pv === 'pay_online') $paymentMode = 'gateway';
            elseif ($pv === 'pay_on_counter') $paymentMode = 'on_table';
        }

        $showCallWaiter = !empty($postOptions->allow_call_waiter)
            && $orders->contains(fn (Order $order) => !$order->isJourneyCompleted());

        $callWaiterSeatingTables = [];
        $callWaiterDefaultTableId = null;
        $callWaiterDefaultTable = null;

        if ($showCallWaiter && $post) {
            $orderWithTable = $orders->first(function (Order $order) {
                return !empty($order->table_id)
                    || ($order->table_number !== null && $order->table_number !== '');
            });

            $callWaiterDefaultTableId = $orderWithTable?->table_id
                ? (int) $orderWithTable->table_id
                : null;
            $callWaiterDefaultTable = $orderWithTable?->table_number;

            if (!empty($postOptions->allow_seating_control)) {
                $payload = app(SeatingController::class)->publicTables($post)->getData(true);
                $callWaiterSeatingTables = array_map(static function (array $table) {
                    // Customer may call waiter for the table their order is already on.
                    $table['selectable'] = true;
                    return $table;
                }, $payload['tables'] ?? []);

                if (!$callWaiterDefaultTableId && $callWaiterDefaultTable !== null && $callWaiterDefaultTable !== '') {
                    foreach ($callWaiterSeatingTables as $table) {
                        $code = (string) ($table['code'] ?? '');
                        if ($code === (string) $callWaiterDefaultTable
                            || $code === (string) (int) $callWaiterDefaultTable
                        ) {
                            $callWaiterDefaultTableId = (int) $table['id'];
                            break;
                        }
                    }
                }

                if ($callWaiterDefaultTableId) {
                    $hasDefault = collect($callWaiterSeatingTables)
                        ->contains(fn ($table) => (int) ($table['id'] ?? 0) === $callWaiterDefaultTableId);
                    if (!$hasDefault) {
                        $fallback = RestaurantTable::forRestaurant($post->id)
                            ->active()
                            ->find($callWaiterDefaultTableId);
                        if ($fallback) {
                            array_unshift($callWaiterSeatingTables, [
                                'id' => $fallback->id,
                                'code' => $fallback->code,
                                'label' => $fallback->code,
                                'selectable' => true,
                            ]);
                        }
                    }
                }
            }
        }

        return view('templates.classic.user.order_status', compact(
            'transaction',
            'orders',
            'post',
            'theme',
            'postOptions',
            'relatedTransactionIds',
            'paymentMode',
            'showCallWaiter',
            'callWaiterSeatingTables',
            'callWaiterDefaultTableId',
            'callWaiterDefaultTable'
        ));
    }

    public function checkStatus($uniqueCode)
    {
        try {
            $transaction = Transaction::where('unique_code', $uniqueCode)->firstOrFail();
            $orderIds = json_decode($transaction->order_ids, true) ?: [];
            $orders = Order::with(['items.menu', 'restaurant'])
                ->whereIn('id', $orderIds)
                ->get();

            $allCompleted = $orders->every(function ($order) {
                return $order->isJourneyCompleted();
            });

            $formattedOrders = $orders->map(function ($order) {
                return array_merge(
                    $this->formatOrderStatusForCustomer($order),
                    [
                        'items' => $order->items->map(function ($item) {
                            return [
                                'name' => $item->menu->name,
                                'quantity' => $item->quantity,
                            ];
                        })->values()->all(),
                    ]
                );
            });

            $postOptions = post_options($transaction->post_id);
            $showCallWaiter = !empty($postOptions->allow_call_waiter) && !$allCompleted;

            return response()->json([
                'status' => $allCompleted ? 'success' : 'pending',
                'orders' => $formattedOrders,
                'show_call_waiter' => $showCallWaiter,
                'last_updated' => Carbon::now()->format('H:i:s'),
            ]);

        } catch (\Exception $e) {
            \Log::error('Order status check error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'خطا در بررسی وضعیت سفارش',
            ], 500);
        }
    }

    protected function formatOrderStatusForCustomer(Order $order): array
    {
        $restaurant = $order->restaurant;
        $journeyType = $order->getJourneyType();
        $paymentMode = $order->resolvePaymentMode();
        $steps = $restaurant ? $restaurant->getOrderJourneySteps($journeyType, $paymentMode) : [];
        $stepKeys = array_column($steps, 'step_key');
        $currentIndex = array_search($order->status, $stepKeys, true);
        $progressPercent = 0;

        if ($currentIndex !== false && count($stepKeys) > 0) {
            $progressPercent = intval((($currentIndex + 1) / count($stepKeys)) * 100);
        }

        $statusLabel = $order->status === 'cancelled'
            ? 'لغو شده'
            : ($restaurant
                ? $restaurant->getOrderJourneyStepTitle($journeyType, $order->status, $paymentMode)
                : 'در انتظار تایید');

        $customerText = $order->status !== 'cancelled' && $restaurant
            ? $restaurant->getOrderJourneyStepCustomerText($journeyType, $order->status, $paymentMode)
            : '';

        return [
            'id' => $order->id,
            'status' => $order->status,
            'status_label' => $statusLabel,
            'progress_percent' => $progressPercent,
            'customer_text' => $customerText,
        ];
    }
}
