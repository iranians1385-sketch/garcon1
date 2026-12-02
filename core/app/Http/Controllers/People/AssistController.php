<?php

namespace App\Http\Controllers\People;

use App\Http\Controllers\Controller;
use App\Models\AssistGrant;
use App\Models\MenuCategory;
use App\Models\Order;
use App\Models\Post;
use App\Models\RestaurantTable;
use App\Models\SeatingZone;
use App\Services\People\AssistAccessService;
use App\Services\People\AssistPermissions;
use App\Services\People\PeoplePresenter;
use Illuminate\Http\Request;
use Inertia\Inertia;

class AssistController extends Controller
{
    public function __construct(
        private AssistPermissions $permissions,
        private AssistAccessService $access,
        private PeoplePresenter $presenter
    ) {
    }

    public function index(Request $request)
    {
        $user = $request->user();

        $grants = AssistGrant::query()
            ->active()
            ->where('pr_user_id', $user->id)
            ->with(['restaurant', 'prUser:id,name'])
            ->orderByDesc('last_interaction_at')
            ->get();

        $cafes = $grants->map(function (AssistGrant $grant) use ($request, $user) {
            $card = $this->presenter->cafeCard($grant);
            $card['permissions'] = $this->permissions->effectivePermissions($grant);
            $card['session_active'] = $this->access->currentSession($request, $user, $grant->restaurant) !== null;

            return $card;
        });

        return Inertia::render('People/Assist/Index', [
            'cafes' => $cafes,
            'permissionLabels' => array_merge(config('assist.allowed'), config('assist.restricted')),
        ]);
    }

    public function start(Request $request, Post $restaurant)
    {
        $this->access->startSession($request, $request->user(), $restaurant);

        return redirect()->route('people.assist.workspace', $restaurant->id);
    }

    public function end(Request $request, Post $restaurant)
    {
        $this->access->endSession($request, $request->user(), $restaurant);

        return redirect()->route('people.assist.index')
            ->with('success', 'کمک به این کافه تموم شد. مرسی که روزشون رو راحت‌تر کردی. ❤️');
    }

    public function workspace(Request $request, Post $restaurant)
    {
        $grant = $request->attributes->get('assist_grant');
        $session = $request->attributes->get('assist_session');
        $permissions = $this->permissions->effectivePermissions($grant);

        // Each payload section is built only when the grant carries that
        // section's own view permission. The workspace route itself needs
        // just assist.cafe.profile.view, so without this gating a narrow
        // grant (e.g. menu_helper) would still receive orders, settings
        // and counts in the Inertia payload and only the UI would hide
        // them. Data the grant may not see is never sent.
        $canViewMenu = $this->permissions->grantHas($grant, 'assist.menu.view');
        $canViewTables = $this->permissions->grantHas($grant, 'assist.tables.view');
        $canViewOrders = $this->permissions->grantHas($grant, 'assist.orders.view');
        $canViewReports = $this->permissions->grantHas($grant, 'assist.reports.operational.view');
        $canViewSettings = $this->permissions->grantHas($grant, 'assist.settings.operational');

        $categories = $canViewMenu
            ? MenuCategory::query()
                ->where('restaurant_id', $restaurant->id)
                ->whereNull('parent')
                ->with(['menus' => fn ($q) => $q->orderBy('position'), 'subcategories.menus'])
                ->orderBy('position')
                ->get()
                ->map(fn (MenuCategory $category) => $this->categoryPayload($category))
            : collect();

        $tables = $canViewTables
            ? RestaurantTable::query()
                ->where('restaurant_id', $restaurant->id)
                ->with('zone:id,name')
                ->orderBy('sort_order')
                ->get()
                ->map(fn (RestaurantTable $table) => [
                    'id' => $table->id,
                    'code' => $table->code,
                    'zone_id' => $table->zone_id,
                    'zone_name' => $table->zone?->name,
                    'capacity' => $table->capacity,
                    'manual_status' => $table->manual_status,
                    'is_active' => (bool) $table->is_active,
                    'occupancy_mode' => $table->resolveOccupancyMode(),
                ])
            : collect();

        $zones = $canViewTables
            ? SeatingZone::query()
                ->where('restaurant_id', $restaurant->id)
                ->orderBy('sort_order')
                ->get(['id', 'name'])
            : collect();

        $orders = $canViewOrders
            ? Order::query()
                ->where('restaurant_id', $restaurant->id)
                ->whereNotIn('status', ['cancelled'])
                ->with(['items.menu:id,name', 'seatingTable:id,code'])
                ->latest('id')
                ->limit(30)
                ->get()
                ->map(fn (Order $order) => $this->orderPayload($order))
            : collect();

        $todayOrders = $canViewReports
            ? Order::query()
                ->where('restaurant_id', $restaurant->id)
                ->whereDate('created_at', now()->toDateString())
                ->count()
            : 0;
        $activeOrders = $canViewReports
            ? Order::query()
                ->where('restaurant_id', $restaurant->id)
                ->whereIn('status', ['pending', 'awaiting_payment', 'unpaid', 'confirmed', 'preparing', 'ready'])
                ->count()
            : 0;

        return Inertia::render('People/Assist/Workspace', [
            'cafe' => $this->presenter->cafeCard($grant->loadMissing(['restaurant', 'prUser:id,name'])),
            'prName' => $request->user()->name,
            'sessionExpiresAt' => $session->expires_at?->toIso8601String(),
            'permissions' => $permissions,
            'permissionLabels' => array_merge(config('assist.allowed'), config('assist.restricted')),
            'categories' => $categories,
            'tables' => $tables,
            'zones' => $zones,
            'orders' => $orders,
            'operational' => [
                'todayOrders' => $todayOrders,
                'activeOrders' => $activeOrders,
                'menuItems' => $canViewMenu ? $categories->sum(fn ($c) => count($c['items'])) : 0,
                'tablesCount' => $canViewTables ? $tables->count() : 0,
            ],
            'settings' => $canViewSettings ? [
                'description' => $restaurant->description,
                'timing' => $restaurant->timing,
                'address' => $restaurant->address,
                'color' => $restaurant->color,
            ] : [
                'description' => null,
                'timing' => null,
                'address' => null,
                'color' => null,
            ],
            'journalTypes' => config('assist.journal_types'),
            'journalMoods' => config('assist.journal_moods'),
            'orderStatuses' => [
                'awaiting_payment' => 'در انتظار پرداخت',
                'unpaid' => 'پرداخت‌نشده',
                'pending' => 'در انتظار تایید',
                'confirmed' => 'تایید شده',
                'preparing' => 'در حال آماده‌سازی',
                'ready' => 'آماده تحویل',
                'completed' => 'تکمیل شده',
                'cancelled' => 'لغو شده',
            ],
        ]);
    }

    private function categoryPayload(MenuCategory $category): array
    {
        return [
            'id' => $category->id,
            'name' => $category->name,
            'items' => $category->menus->map(fn ($item) => [
                'id' => $item->id,
                'name' => $item->name,
                'description' => $item->description,
                'price' => (float) $item->price,
                'active' => (string) $item->active === '1' || $item->active === true,
                'suggested' => (bool) $item->suggested,
                'image_url' => $item->image ? asset('storage/menu/'.$item->image) : null,
                'category_id' => $item->category_id,
            ])->values(),
        ];
    }

    private function orderPayload(Order $order): array
    {
        return [
            'id' => $order->id,
            'type' => $order->type,
            'status' => $order->status,
            'table_name' => $order->seatingTable?->code,
            'created_at' => $order->created_at?->toIso8601String(),
            'items' => $order->items->map(fn ($item) => [
                'name' => $item->menu?->name ?? 'آیتم',
                'quantity' => (int) $item->quantity,
            ])->values(),
            // Operational total only — no payment method, gateway or customer data.
            'total' => (float) ($order->price ?? 0),
        ];
    }
}
