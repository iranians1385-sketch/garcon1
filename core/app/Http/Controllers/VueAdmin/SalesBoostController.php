<?php

namespace App\Http\Controllers\VueAdmin;

use App\Http\Controllers\Controller;
use App\Models\Option;
use App\Models\SalesBoostRequest;
use App\Services\SalesBoostPricingService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class SalesBoostController extends Controller
{
    public function __construct(private SalesBoostPricingService $pricing)
    {
    }

    public function requests(Request $request)
    {
        $status = $request->query('status');
        $rows = SalesBoostRequest::query()
            ->with(['user:id,name,phone_number', 'restaurant:id,title'])
            ->when(in_array($status, SalesBoostRequest::statuses(), true), fn ($query) => $query->where('status', $status))
            ->latest('id')
            ->limit(150)
            ->get()
            ->map(fn (SalesBoostRequest $row) => [
                'id' => (int) $row->id,
                'user_name' => optional($row->user)->name,
                'user_phone' => optional($row->user)->phone_number,
                'restaurant' => optional($row->restaurant)->title,
                'status' => $row->status,
                'goal' => $row->goal,
                'message_body' => $row->message_body,
                'include_link' => (bool) $row->include_link,
                'message_link' => $row->message_link,
                'link_surcharge' => (int) $row->link_surcharge,
                'preferred_send_at' => optional($row->preferred_send_at)->format('Y-m-d H:i'),
                'notes' => $row->notes,
                'filters' => $row->filters ?: [],
                'audience_count' => (int) $row->audience_count,
                'unit_price' => (int) $row->unit_price,
                'total_price' => (int) $row->total_price,
                'base_pool_size' => (int) $row->base_pool_size,
                'admin_note' => $row->admin_note,
                'created_at' => optional($row->created_at)->format('Y-m-d H:i'),
            ]);

        return Inertia::render('Admin/SalesBoost/Requests', [
            'requests' => $rows,
            'activeStatus' => in_array($status, SalesBoostRequest::statuses(), true) ? $status : 'all',
            'pendingRequests' => $this->pendingCount(),
        ]);
    }

    public function updateStatus(Request $request, SalesBoostRequest $salesBoostRequest)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(SalesBoostRequest::statuses())],
            'admin_note' => ['nullable', 'string', 'max:2000'],
        ]);

        $salesBoostRequest->update([
            'status' => $data['status'],
            'admin_note' => $data['admin_note'] ?? null,
        ]);

        return back()->with('success', 'وضعیت درخواست به‌روزرسانی شد.');
    }

    public function settings()
    {
        return Inertia::render('Admin/SalesBoost/Settings', [
            'settings' => $this->pricing->settings(),
            'pendingRequests' => $this->pendingCount(),
        ]);
    }

    public function updateSettings(Request $request)
    {
        $data = $request->validate([
            'enabled' => ['nullable', 'boolean'],
            'base_rate' => ['required', 'integer', 'min:0'],
            'broadcast_min' => ['required', 'integer', 'min:1'],
            'broadcast_max' => ['nullable', 'integer', 'gte:broadcast_min'],
            'targeted_min' => ['required', 'integer', 'min:1'],
            'targeted_max' => ['required', 'integer', 'gte:targeted_min'],
            'filter_gender' => ['required', 'integer', 'min:0'],
            'filter_venue_cafe' => ['required', 'integer', 'min:0'],
            'filter_venue_restaurant' => ['required', 'integer', 'min:0'],
            'filter_grade' => ['required', 'integer', 'min:0'],
            'filter_time_day' => ['required', 'integer', 'min:0'],
            'filter_time_night' => ['required', 'integer', 'min:0'],
            'filter_exclude_inactive' => ['required', 'integer', 'min:0'],
            'link_surcharge' => ['required', 'integer', 'min:0'],
            'global_pool_size' => ['required', 'integer', 'min:0'],
        ]);

        Option::updateOptions('sales_boost_enabled', $request->boolean('enabled') ? '1' : '0');
        foreach (array_keys(SalesBoostPricingService::DEFAULTS) as $key) {
            if ($key === 'enabled') {
                continue;
            }
            Option::updateOptions('sales_boost_'.$key, ($data[$key] ?? null) === null ? '' : (string) $data[$key]);
        }

        return back()->with('success', 'تنظیمات سرویس افزایش فروش ذخیره شد.');
    }

    protected function pendingCount(): int
    {
        return (int) SalesBoostRequest::query()
            ->where('status', SalesBoostRequest::STATUS_PENDING)
            ->count();
    }
}
