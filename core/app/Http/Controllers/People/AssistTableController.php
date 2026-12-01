<?php

namespace App\Http\Controllers\People;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Models\RestaurantTable;
use App\Models\SeatingZone;
use App\Services\People\AssistAccessService;
use App\Services\People\AssistPermissions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AssistTableController extends Controller
{
    public function __construct(
        private AssistPermissions $permissions,
        private AssistAccessService $access
    ) {
    }

    public function store(Request $request, Post $restaurant)
    {
        $data = $request->validate([
            'code' => [
                'required',
                'string',
                'max:40',
                Rule::unique('restaurant_tables', 'code')
                    ->where(fn ($q) => $q->where('restaurant_id', $restaurant->id)),
            ],
            'zone_id' => [
                'nullable',
                'integer',
                Rule::exists('seating_zones', 'id')
                    ->where(fn ($q) => $q->where('restaurant_id', $restaurant->id)),
            ],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:100'],
            'occupancy_mode' => ['nullable', Rule::in(RestaurantTable::OCCUPANCY_MODES)],
        ]);

        DB::transaction(function () use ($request, $restaurant, $data) {
            $zone = !empty($data['zone_id'])
                ? SeatingZone::where('restaurant_id', $restaurant->id)->where('id', $data['zone_id'])->first()
                : $this->ensureDefaultZone($restaurant);

            $mode = $data['occupancy_mode'] ?? RestaurantTable::MODE_EXCLUSIVE;

            $table = RestaurantTable::create([
                'restaurant_id' => $restaurant->id,
                'zone_id' => (int) $zone->id,
                'code' => trim($data['code']),
                'capacity' => (int) ($data['capacity'] ?? 2),
                'occupancy_mode' => $mode,
                'tracks_occupancy' => $mode !== RestaurantTable::MODE_ALWAYS_FREE,
                'manual_status' => null,
                'is_active' => true,
                'sort_order' => (int) RestaurantTable::where('restaurant_id', $restaurant->id)->max('sort_order') + 1,
            ]);

            $this->audit($request, 'assist.table.created', $table->id, ['code' => $table->code]);
        });

        return back()->with('success', 'میز تازه آماده شد.');
    }

    public function update(Request $request, Post $restaurant, RestaurantTable $table)
    {
        $this->permissions->assertTenant($table, $restaurant);

        $data = $request->validate([
            'code' => [
                'required',
                'string',
                'max:40',
                Rule::unique('restaurant_tables', 'code')
                    ->where(fn ($q) => $q->where('restaurant_id', $restaurant->id))
                    ->ignore($table->id),
            ],
            'zone_id' => [
                'sometimes',
                'required',
                'integer',
                Rule::exists('seating_zones', 'id')
                    ->where(fn ($q) => $q->where('restaurant_id', $restaurant->id)),
            ],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:100'],
            'manual_status' => ['nullable', Rule::in(RestaurantTable::MANUAL_STATUSES)],
            'is_active' => ['nullable', 'boolean'],
            'occupancy_mode' => ['nullable', Rule::in(RestaurantTable::OCCUPANCY_MODES)],
        ]);

        DB::transaction(function () use ($request, $table, $data) {
            $mode = $data['occupancy_mode'] ?? $table->resolveOccupancyMode();

            $table->forceFill([
                'code' => trim($data['code']),
                'zone_id' => array_key_exists('zone_id', $data) ? (int) $data['zone_id'] : $table->zone_id,
                'capacity' => (int) ($data['capacity'] ?? $table->capacity),
                'manual_status' => array_key_exists('manual_status', $data) ? $data['manual_status'] : $table->manual_status,
                'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : $table->is_active,
                'occupancy_mode' => $mode,
                'tracks_occupancy' => $mode !== RestaurantTable::MODE_ALWAYS_FREE,
            ])->save();

            $this->audit($request, 'assist.table.updated', $table->id, ['code' => $table->code, 'manual_status' => $table->manual_status]);
        });

        return back()->with('success', 'میز به‌روز شد.');
    }

    private function ensureDefaultZone(Post $restaurant): SeatingZone
    {
        $zone = SeatingZone::where('restaurant_id', $restaurant->id)->orderBy('id')->first();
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

    private function audit(Request $request, string $action, int $entityId, array $metadata): void
    {
        $this->access->audit(
            $request,
            $request->attributes->get('assist_session'),
            $request->attributes->get('assist_grant'),
            $action,
            'assist.tables.manage',
            $metadata,
            RestaurantTable::class,
            $entityId
        );
    }
}
