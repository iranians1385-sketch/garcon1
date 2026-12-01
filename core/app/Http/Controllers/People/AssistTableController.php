<?php

namespace App\Http\Controllers\People;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Models\RestaurantTable;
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
            'name' => ['required', 'string', 'max:80'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:50'],
            'occupancy_mode' => ['nullable', Rule::in(RestaurantTable::OCCUPANCY_MODES)],
        ]);

        DB::transaction(function () use ($request, $restaurant, $data) {
            $table = RestaurantTable::create([
                'restaurant_id' => $restaurant->id,
                'name' => $data['name'],
                'capacity' => $data['capacity'] ?? 4,
                'occupancy_mode' => $data['occupancy_mode'] ?? RestaurantTable::MODE_EXCLUSIVE,
                'tracks_occupancy' => ($data['occupancy_mode'] ?? RestaurantTable::MODE_EXCLUSIVE) !== RestaurantTable::MODE_ALWAYS_FREE,
                'status' => RestaurantTable::STATUS_FREE,
                'is_active' => true,
                'sort_order' => (int) RestaurantTable::where('restaurant_id', $restaurant->id)->max('sort_order') + 1,
            ]);

            $this->audit($request, 'assist.table.created', $table->id, ['name' => $table->name]);
        });

        return back()->with('success', 'میز تازه آماده شد.');
    }

    public function update(Request $request, Post $restaurant, RestaurantTable $table)
    {
        $this->permissions->assertTenant($table, $restaurant);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:50'],
            'status' => ['nullable', Rule::in(RestaurantTable::MANUAL_STATUSES)],
            'is_active' => ['nullable', 'boolean'],
            'occupancy_mode' => ['nullable', Rule::in(RestaurantTable::OCCUPANCY_MODES)],
        ]);

        DB::transaction(function () use ($request, $table, $data) {
            $table->forceFill([
                'name' => $data['name'],
                'capacity' => $data['capacity'] ?? $table->capacity,
                'status' => $data['status'] ?? $table->status,
                'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : $table->is_active,
                'occupancy_mode' => $data['occupancy_mode'] ?? $table->occupancy_mode,
            ])->save();

            $this->audit($request, 'assist.table.updated', $table->id, ['name' => $table->name, 'status' => $table->status]);
        });

        return back()->with('success', 'میز به‌روز شد.');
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
