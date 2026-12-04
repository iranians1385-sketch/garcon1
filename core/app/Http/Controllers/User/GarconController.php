<?php

namespace App\Http\Controllers\User;

use App\Models\Order;
use App\Models\Post;
use App\Models\RestaurantTable;
use App\Models\SeatingZone;
use App\Models\WaiterCall;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Morilog\Jalali\Jalalian;

class GarconController extends PostController
{
    public function index(Request $request, Post $restaurant = null)
    {
        $user = $request->user();
        $assistRestaurant = $request->attributes->get('assist_restaurant');
        $assistMode = $assistRestaurant instanceof Post
            && (!$restaurant || (int) $restaurant->id === (int) $assistRestaurant->id);

        if ($assistMode) {
            $restaurant = $assistRestaurant;
            $accessibleRestaurants = collect([$assistRestaurant]);
        } else {
            $ownerRestaurantIds = Post::where('user_id', $user->id)->pluck('id')->toArray();
            $staffRestaurantIds = Post::whereJsonContains('user_ids', $user->id)->pluck('id')->toArray();
            $restaurantIds = array_values(array_unique(array_merge($ownerRestaurantIds, $staffRestaurantIds)));
            $accessibleRestaurants = Post::whereIn('id', $restaurantIds)->get();
        }

        if (!$restaurant && !$accessibleRestaurants->isEmpty()) {
            $restaurant = $accessibleRestaurants->first();

            return to_route('garcon.floor', $restaurant->id);
        }

        if (!$restaurant) {
            quick_alert_error(___('No restaurants available.'));

            if ($user->hasPermission(['restaurants.create', 'restaurants.manage'])) {
                return redirect()->route('venues.create');
            }

            return redirect()->route('settings')->with('error', 'هیچ مجموعه‌ای به این حساب اختصاص داده نشده است.');
        }

        $hasAccess = $assistMode || (int) $restaurant->user_id === (int) $user->id
            || (is_array(json_decode($restaurant->user_ids, true))
                && in_array((int) $user->id, array_map('intval', json_decode($restaurant->user_ids, true) ?: []), true));

        abort_unless($hasAccess, 404);
        abort_if(!$assistMode && !$user->hasPermission(['orders.view', 'orders.status.manage', 'orders.waiter_calls.manage']), 403);

        $postOptions = post_options($restaurant->id);

        config(['settings.currency_sign' => @$postOptions->currency_sign]);
        config(['settings.currency_pos' => @$postOptions->currency_pos]);
        config(['settings.currency_code' => @$postOptions->currency_code]);

        $orders = $this->activeOrdersForRestaurant($restaurant, $postOptions);
        $pendingWaiterCalls = !empty($postOptions->allow_call_waiter)
            ? $this->getPendingWaiterCallsForRestaurant($restaurant)
            : collect();

        $assistCanViewTables = $assistMode
            && app(\App\Services\People\AssistPermissions::class)->grantHas(
                $request->attributes->get('assist_grant'),
                'assist.tables.view'
            );
        $board = !$assistMode || $assistCanViewTables
            ? $this->buildGarconBoardPayload($restaurant)
            : [
                'zones' => [],
                'tables' => [],
                'summary' => ['zones' => 0, 'tables' => 0, 'free' => 0, 'partial' => 0, 'occupied' => 0, 'reserved' => 0, 'blocked' => 0, 'needs_attention' => 0],
            ];
        $activityFeed = $this->buildActivityFeed($restaurant, $orders, $pendingWaiterCalls);

        if ($request->ajax() && !$request->header('X-Inertia') && $request->expectsJson()) {
            return response()->json([
                'success' => true,
                'orders' => $orders->map(fn (Order $order) => $assistMode
                    ? $this->formatAssistOrderForFrontend($order, $restaurant, $postOptions)
                    : $this->formatOrderForFrontend($order, $restaurant, $postOptions))->values()->all(),
                'waiter_calls' => $assistMode ? [] : $pendingWaiterCalls
                    ->map(fn (WaiterCall $call) => $this->formatWaiterCallForFrontend($call, $restaurant))
                    ->values()
                    ->all(),
                'activity_feed' => $assistMode ? [] : $activityFeed,
                'tables' => $board['tables'],
                'zones' => $board['zones'],
                'summary' => $board['summary'],
            ]);
        }

        Order::query()
            ->whereIn('id', $orders->pluck('id')->toArray())
            ->update(['seen' => 1]);

        return Inertia::render('User/Garcon/Floor', [
            'restaurant' => [
                'id' => $restaurant->id,
                'title' => $restaurant->title,
                'slug' => $restaurant->slug,
                'address' => $assistMode ? null : $restaurant->address,
                'color' => $restaurant->color,
            ],
            'accessible_restaurants' => $accessibleRestaurants->map(fn (Post $item) => [
                'id' => $item->id,
                'title' => $item->title,
            ])->values()->all(),
            'order_journeys' => $assistMode ? [] : $restaurant->getOrderJourneyConfig(),
            'orders' => $orders->map(fn (Order $order) => $assistMode
                ? $this->formatAssistOrderForFrontend($order, $restaurant, $postOptions)
                : $this->formatOrderForFrontend($order, $restaurant, $postOptions))->values()->all(),
            'waiter_calls' => $assistMode ? [] : $pendingWaiterCalls
                ->map(fn (WaiterCall $call) => $this->formatWaiterCallForFrontend($call, $restaurant))
                ->values()
                ->all(),
            'activity_feed' => $assistMode ? [] : $activityFeed,
            'assistMode' => $assistMode,
            'assistCanUpdateStatus' => $assistMode
                && app(\App\Services\People\AssistPermissions::class)->grantHas(
                    $request->attributes->get('assist_grant'),
                    'assist.orders.status.update'
                ),
            'assistContext' => $assistMode ? $this->assistPageContext($request, $restaurant) : null,
            'allow_call_waiter' => !empty($postOptions->allow_call_waiter),
            'allow_seating_control' => $assistMode
                ? app(\App\Services\People\AssistPermissions::class)->grantHas(
                    $request->attributes->get('assist_grant'),
                    'assist.tables.view'
                ) && !empty($postOptions->allow_seating_control)
                : !empty($postOptions->allow_seating_control),
            'seating_tables' => !$assistMode || $assistCanViewTables
                ? $this->getSeatingTablesForOrderPanel($restaurant)
                : [],
            'zones' => $board['zones'],
            'tables' => $board['tables'],
            'summary' => $board['summary'],
            'menu_items' => $assistMode ? [] : $this->getRestaurantMenuItemsForOrderEdit($restaurant),
            'delivery_charge' => $assistMode ? 0 : (float) ($postOptions->restaurant_delivery_charge ?? 0),
            'postOptions' => [
                'currency_sign' => $assistMode ? '' : ($postOptions->currency_sign ?? config('settings.currency_sign')),
                'currency_pos' => $assistMode ? '' : ($postOptions->currency_pos ?? config('settings.currency_pos')),
                'service_fee_rate' => $assistMode ? 0 : \App\Services\OrderServiceFeeResolver::rateForUser((int) $restaurant->user_id),
            ],
            'shift' => [
                'label' => 'شیفت جاری',
                'started_at' => now()->startOfDay()->toIso8601String(),
                'started_at_formatted' => Jalalian::now()->format('d M'),
            ],
            'routes' => [
                'floor' => $assistMode ? route('people.assist.panel.garcon', $restaurant->id) : route('garcon.floor', $restaurant->id),
                'venues' => $assistMode ? route('people.assist.panel.venues', $restaurant->id) : route('venues.index'),
                'feed' => $assistMode ? route('people.assist.panel.garcon', $restaurant->id) : route('garcon.feed', $restaurant->id),
                'poll' => $assistMode ? route('people.assist.panel.garcon', $restaurant->id) : route('garcon.floor', $restaurant->id),
                'boardData' => $assistMode ? '' : route('venues.seating.boardData', $restaurant->id),
                'orders' => $assistMode ? route('people.assist.panel.orders', $restaurant->id) : route('venues.orders', $restaurant->id),
                'createOrder' => $assistMode ? '' : route('venues.createOrder', $restaurant->id),
                'orderMenuItems' => $assistMode ? '' : route('venues.orderMenuItems', $restaurant->id),
                'orderCustomerSuggest' => $assistMode ? '' : route('venues.orderCustomerSuggest', $restaurant->id),
            ],
        ]);
    }

    public function feed(Request $request, Post $restaurant): JsonResponse
    {
        $user = $request->user();
        $this->assertGarconAccess($user, $restaurant);

        $postOptions = post_options($restaurant->id);
        $orders = $this->activeOrdersForRestaurant($restaurant, $postOptions);
        $pendingWaiterCalls = !empty($postOptions->allow_call_waiter)
            ? $this->getPendingWaiterCallsForRestaurant($restaurant)
            : collect();

        return response()->json([
            'success' => true,
            'activity_feed' => $this->buildActivityFeed($restaurant, $orders, $pendingWaiterCalls),
        ]);
    }

    protected function assertGarconAccess($user, Post $restaurant): void
    {
        $hasAccess = (int) $restaurant->user_id === (int) $user->id
            || (is_array(json_decode($restaurant->user_ids, true))
                && in_array((int) $user->id, array_map('intval', json_decode($restaurant->user_ids, true) ?: []), true));

        abort_unless($hasAccess, 404);
        abort_unless($user->hasPermission(['orders.view', 'orders.status.manage', 'orders.waiter_calls.manage']), 403);
    }

    protected function activeOrdersForRestaurant(Post $restaurant, $postOptions)
    {
        $completedStatuses = $restaurant->getOrderJourneyCompletedStatusKeys();

        $relations = ['items.menu', 'items.variant', 'items.itemExtras.extra', 'seatingTable'];
        if (!request()->attributes->has('assist_restaurant')) {
            $relations[] = 'payments';
        }

        $orders = Order::query()
            ->with($relations)
            ->where('restaurant_id', $restaurant->id)
            ->whereNot('status', 'unpaid')
            ->when(!empty($completedStatuses), fn ($q) => $q->whereNotIn('status', $completedStatuses))
            ->orderBy('created_at', 'asc')
            ->get();

        foreach ($orders as $key => $order) {
            $storedPrice = (float) ($order->getAttributes()['price'] ?? $order->price ?? 0);
            $recalculated = 0.0;
            $hasSnapshot = false;

            if ($order->items) {
                foreach ($order->items as $item) {
                    if (!$item->menu) {
                        continue;
                    }

                    if ($item->hasStoredUnitPrice()) {
                        $hasSnapshot = true;
                    }

                    $item->variant_title = $this->resolveOrderItemVariantTitle($item);
                    $recalculated += $item->resolveLineTotal();
                }
            }

            if ($recalculated == 0 && $storedPrice <= 0) {
                $orders->forget($key);
                continue;
            }

            $price = $recalculated;
            if ($order->type == 'delivery') {
                $price += (float) ($postOptions->restaurant_delivery_charge ?? 0);
            }

            // Legacy additive rows without unit_price snapshots often under-count;
            // keep the checkout-stored order total when it is higher.
            if (!$hasSnapshot && $storedPrice > $price) {
                $price = $storedPrice;
            } elseif ($recalculated == 0 && $storedPrice > 0) {
                $price = $storedPrice;
            }

            $order->price = $price;
        }

        return $orders->values();
    }

    protected function buildActivityFeed(Post $restaurant, $orders, $waiterCalls): array
    {
        $events = [];

        foreach ($orders as $order) {
            $createdAt = Carbon::parse($order->created_at);
            $table = $order->seatingTable?->displayLabel()
                ?? ($order->table_number !== null ? 'میز '.$order->table_number : 'سفارش');

            $events[] = [
                'id' => 'order-'.$order->id,
                'type' => 'order',
                'at' => $createdAt->toIso8601String(),
                'time' => $createdAt->format('H:i'),
                'title' => $table.' سفارش داد',
                'detail' => $order->customer_name ?: ($order->status_label ?? $order->status),
                'tone' => 'accent',
            ];

            if (in_array($order->status, ['preparing', 'confirmed'], true)) {
                $events[] = [
                    'id' => 'kitchen-'.$order->id,
                    'type' => 'kitchen',
                    'at' => $createdAt->copy()->addMinutes(2)->toIso8601String(),
                    'time' => $createdAt->copy()->addMinutes(2)->format('H:i'),
                    'title' => 'آشپزخانه شروع کرد',
                    'detail' => $table,
                    'tone' => 'blue',
                ];
            }

            if ($order->status === 'ready') {
                $events[] = [
                    'id' => 'ready-'.$order->id,
                    'type' => 'ready',
                    'at' => ($order->updated_at ? Carbon::parse($order->updated_at) : $createdAt)->toIso8601String(),
                    'time' => ($order->updated_at ? Carbon::parse($order->updated_at) : $createdAt)->format('H:i'),
                    'title' => 'سفارش آماده شد',
                    'detail' => $table,
                    'tone' => 'green',
                ];
            }

            if (!empty($order->is_paid)) {
                $events[] = [
                    'id' => 'paid-'.$order->id,
                    'type' => 'payment',
                    'at' => ($order->updated_at ? Carbon::parse($order->updated_at) : $createdAt)->toIso8601String(),
                    'time' => ($order->updated_at ? Carbon::parse($order->updated_at) : $createdAt)->format('H:i'),
                    'title' => 'پرداخت تکمیل شد',
                    'detail' => $table,
                    'tone' => 'green',
                ];
            }
        }

        foreach ($waiterCalls as $call) {
            $createdAt = $call->created_at ? Carbon::parse($call->created_at) : now();
            $events[] = [
                'id' => 'call-'.$call->id,
                'type' => 'call',
                'at' => $createdAt->toIso8601String(),
                'time' => $createdAt->format('H:i'),
                'title' => 'درخواست گارسون',
                'detail' => trim(($call->table_no ? 'میز '.$call->table_no.' · ' : '').WaiterCall::reasonLabel($call->reason)),
                'tone' => 'red',
            ];
        }

        usort($events, fn ($a, $b) => strcmp($b['at'] ?? '', $a['at'] ?? ''));

        return array_slice($events, 0, 40);
    }

    protected function buildGarconBoardPayload(Post $restaurant): array
    {
        if (empty(post_options($restaurant->id)->allow_seating_control)) {
            return [
                'zones' => [],
                'tables' => [],
                'summary' => [
                    'zones' => 0,
                    'tables' => 0,
                    'free' => 0,
                    'partial' => 0,
                    'occupied' => 0,
                    'reserved' => 0,
                    'blocked' => 0,
                    'needs_attention' => 0,
                ],
            ];
        }

        $zones = SeatingZone::forRestaurant($restaurant->id)
            ->with(['tables' => fn ($q) => $q->orderBy('sort_order')->orderBy('id')])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $completedStatuses = $restaurant->getOrderJourneyCompletedStatusKeys();
        $openOrders = Order::query()
            ->where('restaurant_id', $restaurant->id)
            ->whereNot('status', 'unpaid')
            ->when(!empty($completedStatuses), fn ($q) => $q->whereNotIn('status', $completedStatuses))
            ->get(['id', 'table_id', 'table_number', 'status', 'customer_name']);

        $ordersByTable = $openOrders->groupBy(fn ($o) => (string) ($o->table_id ?: 'n-'.$o->table_number));

        $pendingCalls = WaiterCall::query()
            ->where('restaurant_id', $restaurant->id)
            ->pending()
            ->get(['id', 'table_id', 'table_no']);

        $callsByTable = $pendingCalls->groupBy(fn ($c) => (string) ($c->table_id ?: 'n-'.$c->table_no));

        $mappedZones = [];
        $flatTables = [];
        $summary = [
            'zones' => 0,
            'tables' => 0,
            'free' => 0,
            'partial' => 0,
            'occupied' => 0,
            'reserved' => 0,
            'blocked' => 0,
            'needs_attention' => 0,
        ];

        foreach ($zones as $zone) {
            $zoneTables = [];
            foreach ($zone->tables as $table) {
                /** @var RestaurantTable $table */
                $key = (string) $table->id;
                $tableOrders = $ordersByTable->get($key, collect());
                $tableCalls = $callsByTable->get($key, collect());
                $mode = $table->resolveOccupancyMode();
                $seatsUsed = $tableOrders->count();
                $capacity = max(1, (int) ($table->capacity ?? 1));
                $manual = $table->manual_status ?? RestaurantTable::STATUS_FREE;

                if ($mode === RestaurantTable::MODE_ALWAYS_FREE) {
                    $status = RestaurantTable::STATUS_ALWAYS_FREE;
                } elseif (in_array($manual, [RestaurantTable::STATUS_BLOCKED, RestaurantTable::STATUS_RESERVED], true)) {
                    $status = $manual;
                } elseif ($manual === RestaurantTable::STATUS_OCCUPIED) {
                    $status = RestaurantTable::STATUS_OCCUPIED;
                } elseif ($mode === RestaurantTable::MODE_SHARED) {
                    $status = $seatsUsed >= $capacity
                        ? RestaurantTable::STATUS_OCCUPIED
                        : ($seatsUsed > 0 ? RestaurantTable::STATUS_PARTIAL : RestaurantTable::STATUS_FREE);
                } elseif ($seatsUsed > 0) {
                    $status = RestaurantTable::STATUS_OCCUPIED;
                } else {
                    $status = RestaurantTable::STATUS_FREE;
                }

                $needsAttention = $tableCalls->isNotEmpty()
                    || $tableOrders->contains(fn ($o) => in_array($o->status, ['ready', 'pending'], true));

                $row = [
                    'id' => $table->id,
                    'name' => $table->code ?: ('میز '.$table->id),
                    'label' => method_exists($table, 'displayLabel') ? $table->displayLabel() : ($table->code ?: 'میز '.$table->id),
                    'capacity' => $capacity,
                    'status' => $status,
                    'zone_id' => $zone->id,
                    'zone_name' => $zone->name,
                    'open_orders_count' => $seatsUsed,
                    'pending_calls_count' => $tableCalls->count(),
                    'needs_attention' => $needsAttention,
                    'sort_order' => (int) ($table->sort_order ?? 0),
                    'is_active' => (bool) ($table->is_active ?? true),
                ];
                $zoneTables[] = $row;
                $flatTables[] = $row;
                $summary['tables']++;
                if (isset($summary[$status])) {
                    $summary[$status]++;
                }
                if ($needsAttention) {
                    $summary['needs_attention']++;
                }
            }
            $mappedZones[] = [
                'id' => $zone->id,
                'name' => $zone->name,
                'tables' => $zoneTables,
            ];
            $summary['zones']++;
        }

        return [
            'zones' => $mappedZones,
            'tables' => $flatTables,
            'summary' => $summary,
        ];
    }
}
