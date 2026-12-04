<?php

namespace App\Http\Controllers\People;

use App\Http\Controllers\Controller;
use App\Models\AssistGrant;
use App\Models\MenuCategory;
use App\Models\Order;
use App\Models\Post;
use App\Models\PostView;
use App\Models\RestaurantTable;
use App\Models\SeatingZone;
use App\Models\User;
use App\Services\People\AssistAccessService;
use App\Services\People\AssistPermissions;
use App\Services\People\PeoplePresenter;
use App\Services\Venue\VenueSetupProgressService;
use Carbon\Carbon;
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
            ->where('pr_user_id', $user->id)
            ->get()
            ->keyBy('restaurant_id');

        $cafes = Post::query()
            ->whereHas('user')
            ->with('user:id,name')
            ->orderBy('title')
            ->get()
            ->map(function (Post $restaurant) use ($request, $user, $grants) {
                $grant = $grants->get($restaurant->id);
                $presentationGrant = $grant ?: new AssistGrant([
                    'restaurant_id' => $restaurant->id,
                    'status' => AssistGrant::STATUS_ACTIVE,
                    'relationship_status' => 'new',
                    'permission_template' => 'standard',
                ]);
                $presentationGrant->setRelation('restaurant', $restaurant);
                $presentationGrant->setRelation('prUser', $user);

                $card = $this->presenter->assistCafeCard($presentationGrant);
                $card['permissions'] = $this->permissions->effectivePermissions($presentationGrant);
                $card['session_active'] = $grant?->isActive()
                    ? $this->access->currentSession($request, $user, $restaurant) !== null
                    : false;
                $card['can_assist'] = !$grant || $grant->isActive();
                $card['owner_name'] = $restaurant->user?->name;
                $card['owner_role_label'] = $restaurant->user ? 'مالک مجموعه' : 'مالک ثبت نشده';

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

        return redirect()->route('dashboard');
    }

    public function end(Request $request, Post $restaurant)
    {
        $this->access->endSession($request, $request->user(), $restaurant);

        return redirect()->route('people.assist.index')
            ->with('success', 'همراهی با این مجموعه تموم شد. مرسی که کارشون رو راحت‌تر کردی. ❤️');
    }

    public function dashboard(Request $request)
    {
        $user = $request->user();
        abort_unless($user && $user->isCommunityPartner(), 403);

        $session = $this->access->currentSessionForActor($request, $user);
        if (!$session) {
            return redirect()->route('people.assist.index')
                ->with('error', 'برای دیدن پنل مجموعه، اول همراهی را شروع کن.');
        }

        $grant = $session->grant;
        $restaurant = $session->restaurant;
        $owner = $restaurant?->user;
        abort_unless($grant && $restaurant && $owner instanceof User, 404);

        $this->access->audit(
            $request,
            $session,
            $grant,
            'assist.dashboard.viewed',
            'assist.cafe.profile.view',
            ['path' => $request->path()]
        );

        $rangeStart = Carbon::now()->subDays(14)->startOfDay();
        $rangeEnd = Carbon::now()->endOfDay();
        $dailyScans = PostView::query()
            ->where('post_id', $restaurant->id)
            ->whereBetween('date', [$rangeStart, $rangeEnd])
            ->selectRaw('DATE(date) as date_key, COUNT(1) as scans')
            ->groupBy('date_key')
            ->get()
            ->keyBy('date_key');

        $days = [];
        $scans = [];
        for ($date = $rangeStart->copy(); $date->lte($rangeEnd); $date->addDay()) {
            $days[] = \Morilog\Jalali\Jalalian::fromCarbon($date)->format('d M');
            $scans[] = (int) ($dailyScans->get($date->toDateString())->scans ?? 0);
        }

        return Inertia::render('User/Dashboard', [
            'assistMode' => true,
            'assistContext' => [
                'cafe' => $this->presenter->assistCafeCard($grant->loadMissing('restaurant')),
                'ownerName' => $owner->name,
                'prName' => $user->name,
                'restaurantId' => $restaurant->id,
                'sessionExpiresAt' => $session->expires_at?->toIso8601String(),
                'permissions' => $this->permissions->effectivePermissions($grant),
            ],
            'data' => [
                'labels' => $days,
                'series' => $scans,
                'themeColor' => $restaurant->color ?: '#22c55e',
            ],
            'labels' => [
                'monthLabel' => ___('Last 14 Days Scans'),
                'chartLabel' => ___('Scans'),
                'todayLabel' => ___('Today'),
            ],
        ]);
    }

    public function workspace(Request $request, Post $restaurant)
    {
        $grant = $request->attributes->get('assist_grant');
        $session = $request->attributes->get('assist_session');
        $owner = $request->attributes->get('assist_owner');
        abort_unless($owner instanceof User, 404);
        $permissions = $this->permissions->effectivePermissions($grant);
        $canViewMenu = $this->permissions->grantHas($grant, 'assist.menu.view');
        $canViewTables = $this->permissions->grantHas($grant, 'assist.tables.view');
        $canViewOrders = $this->permissions->grantHas($grant, 'assist.orders.view');
        $canViewSettings = $this->permissions->grantHas($grant, 'assist.settings.operational');

        $this->access->audit(
            $request,
            $session,
            $grant,
            'assist.workspace.viewed',
            'assist.cafe.profile.view',
            ['path' => $request->path()]
        );

        $categories = $canViewMenu ? MenuCategory::query()
            ->where('restaurant_id', $restaurant->id)
            ->whereNull('parent')
            ->with(['menus' => fn ($q) => $q->orderBy('position'), 'subcategories.menus'])
            ->orderBy('position')
            ->get()
            ->map(fn (MenuCategory $category) => $this->categoryPayload($category)) : collect();

        $tables = $canViewTables ? RestaurantTable::query()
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
            ]) : collect();

        $zones = $canViewTables ? SeatingZone::query()
            ->where('restaurant_id', $restaurant->id)
            ->orderBy('sort_order')
            ->get(['id', 'name']) : collect();

        $orders = $canViewOrders ? Order::query()
            ->where('restaurant_id', $restaurant->id)
            ->whereNotIn('status', ['cancelled', 'unpaid', 'awaiting_payment'])
            ->with(['items.menu:id,name', 'seatingTable:id,code'])
            ->latest('id')
            ->limit(30)
            ->get()
            ->map(fn (Order $order) => $this->orderPayload($order)) : collect();

        $todayOrders = $canViewOrders ? Order::query()
            ->where('restaurant_id', $restaurant->id)
            ->whereDate('created_at', now()->toDateString())
            ->whereIn('status', ['pending', 'confirmed', 'preparing', 'ready', 'completed'])
            ->count() : null;
        $activeOrders = $canViewOrders ? Order::query()
            ->where('restaurant_id', $restaurant->id)
            ->whereIn('status', ['pending', 'confirmed', 'preparing', 'ready'])
            ->count() : null;

        return Inertia::render('People/Assist/Workspace', [
            'cafe' => $this->presenter->assistCafeCard($grant->loadMissing(['restaurant', 'prUser:id,name'])),
            'ownerName' => $owner->name,
            'assistMode' => true,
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
                'menuItems' => $canViewMenu ? $categories->sum(fn ($c) => count($c['items'])) : null,
                'tablesCount' => $canViewTables ? $tables->count() : null,
            ],
            'settings' => $canViewSettings ? [
                'description' => $restaurant->description,
                'timing' => $restaurant->timing,
                'address' => $restaurant->address,
                'color' => $restaurant->color,
            ] : null,
            'journalTypes' => config('assist.journal_types'),
            'journalMoods' => config('assist.journal_moods'),
            'orderStatuses' => [
                'pending' => 'در انتظار تایید',
                'confirmed' => 'تایید شده',
                'preparing' => 'در حال آماده‌سازی',
                'ready' => 'آماده تحویل',
                'completed' => 'تکمیل شده',
            ],
        ]);
    }

    public function venues(Request $request, Post $restaurant)
    {
        $grant = $request->attributes->get('assist_grant');
        $session = $request->attributes->get('assist_session');
        $owner = $request->attributes->get('assist_owner');
        abort_unless($owner instanceof User, 404);

        $this->access->audit(
            $request,
            $session,
            $grant,
            'assist.venues.viewed',
            'assist.cafe.profile.view',
            ['path' => $request->path()]
        );

        $setupProgressService = app(VenueSetupProgressService::class);
        $mapped = collect([$restaurant])->map(function (Post $item) use ($setupProgressService, $grant) {
            $setupProgress = $setupProgressService->forVenueCard($item);
            if (is_array($setupProgress['next_step'] ?? null)) {
                $setupProgress['next_step']['href'] = null;
                $setupProgress['next_step']['locked'] = true;
            }

            return [
                'id' => $item->id,
                'title' => $item->title,
                'slug' => $item->slug,
                'logo' => !empty($item->main_image) && $item->main_image !== 'default.png'
                    ? asset('storage/restaurant/logo/'.$item->main_image)
                    : null,
                'created_at_human' => jdate($item->created_at)->format('d, M Y h:i A'),
                'scans_count' => (int) $item->views()->count(),
                'allow_seating_control' => $this->permissions->grantHas($grant, 'assist.tables.view')
                    && !empty(post_options($item->id)->allow_seating_control),
                'setup_progress' => $setupProgress,
            ];
        })->values();

        return Inertia::render('User/Restaurants', [
            'assistMode' => true,
            'assistContext' => [
                'cafe' => ['id' => $restaurant->id, 'title' => $restaurant->title],
                'ownerName' => $owner->name,
                'prName' => $request->user()->name,
                'restaurantId' => $restaurant->id,
                'sessionExpiresAt' => $session->expires_at?->toIso8601String(),
                'permissions' => $this->permissions->effectivePermissions($grant),
            ],
            'restaurants' => $mapped,
            'setup_focus' => null,
            'can_use_whatsapp' => false,
            'labels' => [
                'pageTitle' => 'مجموعه‌ها',
                'pageSubtitle' => 'نمای مجموعه‌ی در حال همراهی',
                'addRestaurant' => ___('Add Restaurant'),
                'emptyState' => ___('No restaurants available.'),
                'emptyAction' => ___('Add New'),
                'scans' => ___('Scans'),
                'created' => ___('Created'),
                'menus' => ___('Menus'),
                'qrCode' => ___('QR Code'),
                'publicView' => ___('Public View'),
                'edit' => ___('Edit'),
                'delete' => ___('Delete'),
                'whatsappOrdering' => ___('WhatsApp Ordering'),
                'orderWorkflow' => ___('Order Workflow'),
                'seating' => 'کنترل میز',
                'confirmDelete' => ___('Are you sure?'),
                'confirmDeleteTitle' => 'حذف مجموعه',
                'confirmDeleteMessage' => 'این مجموعه و دسترسی‌های مرتبط حذف می‌شود. این کار قابل بازگشت نیست.',
                'cancel' => ___('Cancel') ?: 'انصراف',
                'ready' => 'آماده',
                'setupInProgress' => 'در حال راه‌اندازی',
                'continueSetup' => 'ادامه راه‌اندازی',
                'nextStep' => 'گام بعدی',
                'viewGuide' => 'راهنمای کامل',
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
        ];
    }
}
