<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Post;
use App\Models\RestaurantTable;
use App\Models\SeatingZone;
use App\Models\WaiterCall;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class SeatingController extends Controller
{
    private function userCanAccessRestaurant(Post $restaurant, string|array $permissions): bool
    {
        $user = Auth::user();
        if (!$user) {
            return false;
        }

        $allowedPermissions = array_values(array_unique(array_merge(
            ['restaurants.manage'],
            is_array($permissions) ? $permissions : [$permissions]
        )));
        $assignedUserIds = json_decode($restaurant->user_ids ?? '[]', true);
        $isAssigned = is_array($assignedUserIds)
            && in_array((int) $user->id, array_map('intval', $assignedUserIds), true);
        $ownsRestaurant = (int) $restaurant->user_id === (int) $user->id;

        return ($ownsRestaurant || $isAssigned) && $user->hasPermission($allowedPermissions);
    }

    private function ensureSeatingEnabled(Post $restaurant): bool
    {
        return !empty(post_options($restaurant->id)->allow_seating_control);
    }

    private function abortUnlessAccessible(Post $restaurant, string|array $permissions = ['restaurants.edit', 'orders.view'], bool $requireEnabled = true): void
    {
        if (!$this->userCanAccessRestaurant($restaurant, $permissions)) {
            abort(404);
        }

        if ($requireEnabled && !$this->ensureSeatingEnabled($restaurant)) {
            abort(404);
        }
    }

    private function canManage(Post $restaurant): bool
    {
        return $this->userCanAccessRestaurant($restaurant, ['restaurants.edit', 'restaurants.manage']);
    }

    public function index(Post $restaurant)
    {
        // Allow opening the page even before the service flag is on,
        // so managers can enable it from here instead of getting a 404.
        $this->abortUnlessAccessible($restaurant, ['restaurants.edit', 'orders.view', 'restaurants.manage'], false);

        $enabled = $this->ensureSeatingEnabled($restaurant);
        $board = $enabled
            ? $this->buildBoardPayload($restaurant)
            : ['zones' => [], 'tables' => [], 'summary' => ['zones' => 0, 'tables' => 0, 'free' => 0, 'occupied' => 0, 'reserved' => 0, 'blocked' => 0, 'needs_attention' => 0]];

        return Inertia::render('User/Seating/Index', [
            'restaurant' => [
                'id' => $restaurant->id,
                'title' => $restaurant->title,
                'slug' => $restaurant->slug,
                'color' => $restaurant->color,
            ],
            'enabled' => $enabled,
            'zones' => $board['zones'],
            'tables' => $board['tables'],
            'summary' => $board['summary'],
            'can_manage' => $this->canManage($restaurant),
            'routes' => [
                'boardData' => route('venues.seating.boardData', $restaurant->id),
                'storeTable' => route('venues.seating.tables.store', $restaurant->id),
                'enable' => route('venues.seating.enable', $restaurant->id),
                'orders' => route('venues.orders', $restaurant->id),
                'edit' => route('venues.edit', $restaurant->id),
            ],
            'labels' => [
                'title' => 'کنترل میز',
                'board' => 'وضعیت میزها',
                'manage' => 'مدیریت میزها',
                'addTable' => 'افزودن میز',
                'tableName' => 'نام میز',
                'tableNameHint' => 'مثلاً میز ۳، میز ۴، جلو در کافه',
                'capacity' => 'ظرفیت',
                'free' => 'آزاد',
                'occupied' => 'اشغال',
                'reserved' => 'رزرو',
                'blocked' => 'مسدود',
                'needsAttention' => 'نیاز به توجه',
                'save' => 'ذخیره',
                'cancel' => 'انصراف',
                'delete' => 'حذف',
                'qr' => 'QR میز',
                'openOrders' => 'سفارش‌ها',
                'back' => 'بازگشت به مجموعه‌ها',
                'enableTitle' => 'سرویس هنوز فعال نیست',
                'enableBody' => 'میزها را تعریف کنید، وضعیت اشغال را ببینید و برای هر میز QR بسازید.',
                'enableAction' => 'فعال‌سازی سرویس',
                'emptyTables' => 'هنوز میزی تعریف نشده. از تب مدیریت یک میز اضافه کنید.',
            ],
        ]);
    }

    public function enable(Request $request, Post $restaurant)
    {
        $this->abortUnlessAccessible($restaurant, ['restaurants.edit', 'restaurants.manage'], false);
        if (!$this->canManage($restaurant)) {
            abort(403);
        }

        \App\Models\PostOption::updatePostOption($restaurant->id, 'allow_seating_control', 1);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => true]);
        }

        return redirect()->route('venues.seating', $restaurant->id);
    }

    public function boardData(Post $restaurant): JsonResponse
    {
        $this->abortUnlessAccessible($restaurant, ['restaurants.edit', 'orders.view', 'restaurants.manage']);

        $board = $this->buildBoardPayload($restaurant);

        return response()->json([
            'success' => true,
            'zones' => $board['zones'],
            'tables' => $board['tables'],
            'summary' => $board['summary'],
        ]);
    }

    /**
     * Public list of tables for customer menu (occupied tables are not selectable).
     */
    public function publicTables(Post $restaurant): JsonResponse
    {
        if (empty(post_options($restaurant->id)->allow_seating_control)) {
            return response()->json([
                'success' => true,
                'enabled' => false,
                'tables' => [],
            ]);
        }

        $board = $this->buildBoardPayload($restaurant);
        $tables = collect($board['tables'])
            ->filter(fn ($table) => !empty($table['is_active']))
            ->map(function (array $table) {
                $mode = $table['occupancy_mode'] ?? RestaurantTable::MODE_EXCLUSIVE;
                $tracks = $mode !== RestaurantTable::MODE_ALWAYS_FREE;
                $status = $table['status'] ?? ($tracks ? 'free' : 'always_free');
                $seatsUsed = (int) ($table['seats_used'] ?? $table['open_orders_count'] ?? 0);
                $capacity = max(1, (int) ($table['capacity'] ?? 1));
                $seatsRemaining = max(0, $capacity - $seatsUsed);

                // always_free: always selectable
                // exclusive: block when occupied/reserved/blocked
                // shared: selectable while seats remain (partial still OK)
                if ($mode === RestaurantTable::MODE_ALWAYS_FREE) {
                    $selectable = true;
                } elseif ($mode === RestaurantTable::MODE_SHARED) {
                    $selectable = $seatsRemaining > 0
                        && !in_array($status, [
                            RestaurantTable::STATUS_RESERVED,
                            RestaurantTable::STATUS_BLOCKED,
                        ], true);
                } else {
                    $selectable = !in_array($status, [
                        RestaurantTable::STATUS_OCCUPIED,
                        RestaurantTable::STATUS_RESERVED,
                        RestaurantTable::STATUS_BLOCKED,
                    ], true);
                }

                return [
                    'id' => $table['id'],
                    'code' => $table['code'],
                    'label' => $table['code'],
                    'capacity' => $capacity,
                    'status' => $status,
                    'occupancy_mode' => $mode,
                    'tracks_occupancy' => $tracks,
                    'seats_used' => $seatsUsed,
                    'seats_remaining' => $seatsRemaining,
                    'selectable' => $selectable,
                ];
            })
            ->values()
            ->all();
        return response()->json([
            'success' => true,
            'enabled' => true,
            'tables' => $tables,
        ]);
    }

    public function storeZone(Request $request, Post $restaurant)
    {
        $this->abortUnlessAccessible($restaurant, ['restaurants.edit', 'restaurants.manage']);
        if (!$this->canManage($restaurant)) {
            abort(403);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'tracks_occupancy' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $maxSort = (int) SeatingZone::forRestaurant($restaurant->id)->max('sort_order');

        $zone = SeatingZone::create([
            'restaurant_id' => $restaurant->id,
            'name' => trim($data['name']),
            'tracks_occupancy' => array_key_exists('tracks_occupancy', $data)
                ? (bool) $data['tracks_occupancy']
                : true,
            'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : true,
            'sort_order' => $maxSort + 1,
        ]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'zone' => $this->mapZone($zone->load('tables')),
            ]);
        }

        return back();
    }

    public function updateZone(Request $request, Post $restaurant, SeatingZone $zone)
    {
        $this->abortUnlessAccessible($restaurant, ['restaurants.edit', 'restaurants.manage']);
        if (!$this->canManage($restaurant) || (int) $zone->restaurant_id !== (int) $restaurant->id) {
            abort(404);
        }

        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:120'],
            'tracks_occupancy' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        if (isset($data['name'])) {
            $zone->name = trim($data['name']);
        }
        if (array_key_exists('tracks_occupancy', $data)) {
            $zone->tracks_occupancy = (bool) $data['tracks_occupancy'];
        }
        if (array_key_exists('is_active', $data)) {
            $zone->is_active = (bool) $data['is_active'];
        }
        if (array_key_exists('sort_order', $data)) {
            $zone->sort_order = (int) $data['sort_order'];
        }
        $zone->save();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'zone' => $this->mapZone($zone->load('tables')),
            ]);
        }

        return back();
    }

    public function destroyZone(Request $request, Post $restaurant, SeatingZone $zone)
    {
        $this->abortUnlessAccessible($restaurant, ['restaurants.edit', 'restaurants.manage']);
        if (!$this->canManage($restaurant) || (int) $zone->restaurant_id !== (int) $restaurant->id) {
            abort(404);
        }

        $zone->delete();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => true]);
        }

        return back();
    }

    public function storeTable(Request $request, Post $restaurant)
    {
        $this->abortUnlessAccessible($restaurant, ['restaurants.edit', 'restaurants.manage']);
        if (!$this->canManage($restaurant)) {
            abort(403);
        }

        $data = $request->validate([
            'zone_id' => [
                'nullable',
                'integer',
                Rule::exists('seating_zones', 'id')->where(fn ($q) => $q->where('restaurant_id', $restaurant->id)),
            ],
            'code' => [
                'required',
                'string',
                'max:40',
                Rule::unique('restaurant_tables', 'code')->where(fn ($q) => $q->where('restaurant_id', $restaurant->id)),
            ],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:100'],
            'occupancy_mode' => ['nullable', 'string', Rule::in(RestaurantTable::OCCUPANCY_MODES)],
            'tracks_occupancy' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'manual_status' => ['nullable', 'string', Rule::in(array_merge([null, ''], RestaurantTable::MANUAL_STATUSES))],
        ]);

        $zone = !empty($data['zone_id'])
            ? SeatingZone::where('restaurant_id', $restaurant->id)->where('id', $data['zone_id'])->first()
            : $this->ensureDefaultZone($restaurant);

        if (!$zone) {
            return response()->json(['success' => false, 'message' => 'منطقه پیش‌فرض ساخته نشد.'], 422);
        }

        $maxSort = (int) RestaurantTable::forRestaurant($restaurant->id)->max('sort_order');

        $manualStatus = $data['manual_status'] ?? null;
        if ($manualStatus === '') {
            $manualStatus = null;
        }

        $mode = $this->resolveIncomingOccupancyMode($data);

        $table = RestaurantTable::create([
            'restaurant_id' => $restaurant->id,
            'zone_id' => (int) $zone->id,
            'code' => trim($data['code']),
            'capacity' => (int) ($data['capacity'] ?? 2),
            'occupancy_mode' => $mode,
            'tracks_occupancy' => $mode !== RestaurantTable::MODE_ALWAYS_FREE,
            'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : true,
            'manual_status' => $manualStatus,
            'sort_order' => $maxSort + 1,
        ]);
        $table->load(['zone', 'restaurant']);
        $orderCtx = $this->openOrderContext($restaurant);
        $callCtx = $this->pendingCallContext($restaurant);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'table' => $this->mapTable($table, $table->zone, $orderCtx, $callCtx),
            ]);
        }

        return back();
    }

    public function updateTable(Request $request, Post $restaurant, RestaurantTable $table)
    {
        $this->abortUnlessAccessible($restaurant, ['restaurants.edit', 'restaurants.manage']);
        if (!$this->canManage($restaurant) || (int) $table->restaurant_id !== (int) $restaurant->id) {
            abort(404);
        }

        $data = $request->validate([
            'zone_id' => [
                'sometimes',
                'required',
                'integer',
                Rule::exists('seating_zones', 'id')->where(fn ($q) => $q->where('restaurant_id', $restaurant->id)),
            ],
            'code' => [
                'sometimes',
                'required',
                'string',
                'max:40',
                Rule::unique('restaurant_tables', 'code')
                    ->where(fn ($q) => $q->where('restaurant_id', $restaurant->id))
                    ->ignore($table->id),
            ],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:100'],
            'occupancy_mode' => ['nullable', 'string', Rule::in(RestaurantTable::OCCUPANCY_MODES)],
            'tracks_occupancy' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'manual_status' => ['nullable', 'string', Rule::in(array_merge([''], RestaurantTable::MANUAL_STATUSES))],
        ]);

        if (isset($data['zone_id'])) {
            $table->zone_id = (int) $data['zone_id'];
        }
        if (isset($data['code'])) {
            $table->code = trim($data['code']);
        }
        if (array_key_exists('capacity', $data)) {
            $table->capacity = (int) ($data['capacity'] ?? 2);
        }
        if (array_key_exists('occupancy_mode', $data) || array_key_exists('tracks_occupancy', $data)) {
            $mode = $this->resolveIncomingOccupancyMode($data, $table);
            $table->occupancy_mode = $mode;
            $table->tracks_occupancy = $mode !== RestaurantTable::MODE_ALWAYS_FREE;
        }        if (array_key_exists('is_active', $data)) {
            $table->is_active = (bool) $data['is_active'];
        }
        if (array_key_exists('sort_order', $data)) {
            $table->sort_order = (int) $data['sort_order'];
        }
        if (array_key_exists('manual_status', $data)) {
            $table->manual_status = ($data['manual_status'] === '' || $data['manual_status'] === null)
                ? null
                : $data['manual_status'];
        }
        $table->save();
        $table->load(['zone', 'restaurant']);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'table' => $this->mapTable($table, $table->zone),
            ]);
        }

        return back();
    }

    public function updateTableStatus(Request $request, Post $restaurant, RestaurantTable $table)
    {
        $this->abortUnlessAccessible($restaurant, ['restaurants.edit', 'orders.view', 'restaurants.manage']);
        if ((int) $table->restaurant_id !== (int) $restaurant->id) {
            abort(404);
        }

        $data = $request->validate([
            'manual_status' => ['nullable', 'string', Rule::in(array_merge([''], RestaurantTable::MANUAL_STATUSES))],
        ]);

        $table->manual_status = ($data['manual_status'] === '' || $data['manual_status'] === null)
            ? null
            : $data['manual_status'];
        $table->save();
        $table->load(['zone', 'restaurant']);

        return response()->json([
            'success' => true,
            'table' => $this->mapTable($table, $table->zone, $this->openOrderContext($restaurant), $this->pendingCallContext($restaurant)),
        ]);
    }

    public function destroyTable(Request $request, Post $restaurant, RestaurantTable $table)
    {
        $this->abortUnlessAccessible($restaurant, ['restaurants.edit', 'restaurants.manage']);
        if (!$this->canManage($restaurant) || (int) $table->restaurant_id !== (int) $restaurant->id) {
            abort(404);
        }

        $table->delete();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => true]);
        }

        return back();
    }

    /**
     * Resolve a restaurant table from request payload (table_id or table code/number).
     */
    public static function resolveTableForRestaurant(Post $restaurant, $tableId = null, $tableCode = null): ?RestaurantTable
    {
        if (!empty(post_options($restaurant->id)->allow_seating_control)) {
            if (!empty($tableId)) {
                $table = RestaurantTable::query()
                    ->where('restaurant_id', $restaurant->id)
                    ->where('id', (int) $tableId)
                    ->where('is_active', true)
                    ->first();
                if ($table) {
                    return $table;
                }
            }

            if ($tableCode !== null && $tableCode !== '') {
                $table = RestaurantTable::query()
                    ->where('restaurant_id', $restaurant->id)
                    ->where('is_active', true)
                    ->where(function ($q) use ($tableCode) {
                        $q->where('code', (string) $tableCode);
                        if (is_numeric($tableCode)) {
                            $q->orWhere('code', (string) (int) $tableCode);
                        }
                    })
                    ->first();
                if ($table) {
                    return $table;
                }
            }
        }

        return null;
    }

    private function buildBoardPayload(Post $restaurant): array
    {
        $zones = SeatingZone::forRestaurant($restaurant->id)
            ->with(['tables' => fn ($q) => $q->orderBy('sort_order')->orderBy('id')])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $orderCtx = $this->openOrderContext($restaurant);
        $callCtx = $this->pendingCallContext($restaurant);

        $mappedZones = $zones->map(fn (SeatingZone $zone) => $this->mapZone($zone, $orderCtx, $callCtx))->values()->all();

        $flatTables = [];
        $summary = [
            'zones' => count($mappedZones),
            'tables' => 0,
            'free' => 0,
            'partial' => 0,
            'occupied' => 0,
            'reserved' => 0,
            'blocked' => 0,
            'needs_attention' => 0,
        ];

        foreach ($mappedZones as $zone) {
            foreach ($zone['tables'] as $table) {
                $flatTables[] = $table;
                $summary['tables']++;
                if (($table['occupancy_mode'] ?? null) === RestaurantTable::MODE_ALWAYS_FREE
                    || empty($table['tracks_occupancy'])
                ) {
                    continue;
                }
                $status = $table['status'] ?? null;
                if ($status && isset($summary[$status])) {
                    $summary[$status]++;
                }
                if (!empty($table['needs_attention'])) {
                    $summary['needs_attention']++;
                }
            }
        }

        usort($flatTables, function ($a, $b) {
            return ($a['sort_order'] ?? 0) <=> ($b['sort_order'] ?? 0)
                ?: ($a['id'] <=> $b['id']);
        });

        return [
            'zones' => $mappedZones,
            'tables' => $flatTables,
            'summary' => $summary,
        ];
    }

    private function ensureDefaultZone(Post $restaurant): SeatingZone
    {
        $zone = SeatingZone::forRestaurant($restaurant->id)->orderBy('id')->first();
        if ($zone) {
            return $zone;
        }

        return SeatingZone::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'سالن',
            'tracks_occupancy' => true,
            'is_active' => true,
            'sort_order' => 0,
        ]);
    }

    private function openOrderContext(Post $restaurant): array
    {
        $completedStatuses = $restaurant->getOrderJourneyCompletedStatusKeys();

        $query = Order::query()
            ->where('restaurant_id', $restaurant->id)
            ->where('type', 'on-table')
            ->whereNot('status', 'unpaid');

        if (!empty($completedStatuses)) {
            $query->whereNotIn('status', $completedStatuses);
        }

        $orders = $query->get(['id', 'table_id', 'table_number', 'status', 'customer_name', 'created_at']);

        $byTableId = [];
        $byTableNumber = [];

        foreach ($orders as $order) {
            if ($order->table_id) {
                $byTableId[(int) $order->table_id][] = $order;
            }
            if ($order->table_number !== null) {
                $byTableNumber[(int) $order->table_number][] = $order;
            }
        }

        return [
            'by_table_id' => $byTableId,
            'by_table_number' => $byTableNumber,
        ];
    }

    private function pendingCallContext(Post $restaurant): array
    {
        $calls = WaiterCall::query()
            ->where('restaurant_id', $restaurant->id)
            ->pending()
            ->get(['id', 'table_id', 'table_no', 'reason', 'created_at']);

        $byTableId = [];
        $byTableNo = [];

        foreach ($calls as $call) {
            if ($call->table_id) {
                $byTableId[(int) $call->table_id][] = $call;
            }
            if ($call->table_no !== null) {
                $byTableNo[(int) $call->table_no][] = $call;
            }
        }

        return [
            'by_table_id' => $byTableId,
            'by_table_no' => $byTableNo,
        ];
    }

    private function mapZone(SeatingZone $zone, ?array $orderCtx = null, ?array $callCtx = null): array
    {
        $tables = $zone->relationLoaded('tables')
            ? $zone->tables
            : $zone->tables()->get();

        return [
            'id' => $zone->id,
            'name' => $zone->name,
            'tracks_occupancy' => (bool) $zone->tracks_occupancy,
            'is_active' => (bool) $zone->is_active,
            'sort_order' => (int) $zone->sort_order,
            'tables' => $tables->map(fn (RestaurantTable $table) => $this->mapTable($table, $zone, $orderCtx, $callCtx))->values()->all(),
        ];
    }

    private function mapTable(
        RestaurantTable $table,
        ?SeatingZone $zone = null,
        ?array $orderCtx = null,
        ?array $callCtx = null
    ): array {
        $zone = $zone ?: $table->zone;
        $mode = $table->resolveOccupancyMode();
        $tracks = $mode !== RestaurantTable::MODE_ALWAYS_FREE;
        $capacity = max(1, (int) $table->capacity);

        $openOrders = [];
        $pendingCalls = [];

        if ($orderCtx) {
            $openOrders = $orderCtx['by_table_id'][(int) $table->id] ?? [];
            if (empty($openOrders) && $table->legacyNumber() !== null) {
                $openOrders = $orderCtx['by_table_number'][$table->legacyNumber()] ?? [];
            }
        }

        if ($callCtx) {
            $pendingCalls = $callCtx['by_table_id'][(int) $table->id] ?? [];
            if (empty($pendingCalls) && $table->legacyNumber() !== null) {
                $pendingCalls = $callCtx['by_table_no'][$table->legacyNumber()] ?? [];
            }
        }

        // Each open on-table order counts as one seat for shared tables.
        $seatsUsed = count($openOrders);
        $seatsRemaining = max(0, $capacity - $seatsUsed);
        $needsAttention = $tracks && count($pendingCalls) > 0;

        $status = null;
        if ($mode === RestaurantTable::MODE_ALWAYS_FREE) {
            $status = RestaurantTable::STATUS_ALWAYS_FREE;
        } elseif (in_array($table->manual_status, [RestaurantTable::STATUS_BLOCKED, RestaurantTable::STATUS_RESERVED], true)) {
            $status = $table->manual_status;
        } elseif ($table->manual_status === RestaurantTable::STATUS_OCCUPIED) {
            $status = RestaurantTable::STATUS_OCCUPIED;
        } elseif ($mode === RestaurantTable::MODE_SHARED) {
            if ($seatsUsed >= $capacity) {
                $status = RestaurantTable::STATUS_OCCUPIED;
            } elseif ($seatsUsed > 0) {
                $status = RestaurantTable::STATUS_PARTIAL;
            } else {
                $status = RestaurantTable::STATUS_FREE;
            }
        } elseif ($table->manual_status === RestaurantTable::STATUS_FREE && $seatsUsed === 0) {
            $status = RestaurantTable::STATUS_FREE;
        } elseif ($seatsUsed > 0) {
            $status = RestaurantTable::STATUS_OCCUPIED;
        } else {
            $status = RestaurantTable::STATUS_FREE;
        }

        if (!$table->relationLoaded('restaurant')) {
            $table->setRelation('restaurant', $zone?->restaurant ?? Post::find($table->restaurant_id));
        }

        return [
            'id' => $table->id,
            'zone_id' => $table->zone_id,
            'code' => $table->code,
            'capacity' => $capacity,
            'manual_status' => $table->manual_status,
            'is_active' => (bool) $table->is_active,
            'sort_order' => (int) $table->sort_order,
            'occupancy_mode' => $mode,
            'tracks_occupancy' => $tracks,
            'status' => $status,
            'needs_attention' => $needsAttention,
            'seats_used' => $seatsUsed,
            'seats_remaining' => $seatsRemaining,
            'open_orders_count' => $seatsUsed,
            'pending_calls_count' => count($pendingCalls),
            'qr_url' => $table->publicMenuUrl(),
            'orders_filter_url' => route('venues.orders', $table->restaurant_id) . '?table=' . urlencode($table->code) . '&table_id=' . $table->id,
        ];
    }

    /**
     * Prefer explicit occupancy_mode; fall back to legacy tracks_occupancy boolean.
     */
    private function resolveIncomingOccupancyMode(array $data, ?RestaurantTable $existing = null): string
    {
        if (!empty($data['occupancy_mode']) && in_array($data['occupancy_mode'], RestaurantTable::OCCUPANCY_MODES, true)) {
            return $data['occupancy_mode'];
        }

        if (array_key_exists('tracks_occupancy', $data)) {
            return ((bool) $data['tracks_occupancy'])
                ? RestaurantTable::MODE_EXCLUSIVE
                : RestaurantTable::MODE_ALWAYS_FREE;
        }

        return $existing?->resolveOccupancyMode() ?? RestaurantTable::MODE_EXCLUSIVE;
    }
}
