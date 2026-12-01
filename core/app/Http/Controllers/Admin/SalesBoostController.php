<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Option;
use App\Models\SalesBoostRequest;
use App\Services\SalesBoostPricingService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SalesBoostController extends Controller
{
    public function __construct(private SalesBoostPricingService $pricing)
    {
    }

    public function requests(Request $request)
    {
        if ($request->ajax()) {
            $status = $request->query('status');
            $columns = ['id', 'user_id', 'post_id', 'solution_type', 'goal', 'audience_count', 'total_price', 'status', 'created_at'];
            $query = SalesBoostRequest::query()
                ->with(['user:id,name,phone_number', 'restaurant:id,title'])
                ->when(in_array($status, SalesBoostRequest::statuses(), true), fn ($builder) => $builder->where('status', $status));

            if (! empty($request->input('search.value'))) {
                $q = $request->input('search.value');
                $query->where(function ($builder) use ($q) {
                    $builder->where('goal', 'like', "%{$q}%")
                        ->orWhere('message_body', 'like', "%{$q}%")
                        ->orWhereHas('user', function ($userQuery) use ($q) {
                            $userQuery->where('name', 'like', "%{$q}%")
                                ->orWhere('phone_number', 'like', "%{$q}%");
                        })
                        ->orWhereHas('restaurant', function ($restaurantQuery) use ($q) {
                            $restaurantQuery->where('title', 'like', "%{$q}%");
                        });
                });
            }

            $totalRecords = SalesBoostRequest::count();
            $filtered = (clone $query)->count();
            $orderColumn = $columns[$request->input('order.0.column', 0)] ?? 'id';
            $orderDir = $request->input('order.0.dir', 'desc') === 'asc' ? 'asc' : 'desc';

            $rows = $query->orderBy($orderColumn, $orderDir)
                ->limit((int) $request->input('length', 10))
                ->offset((int) $request->input('start', 0))
                ->get();

            $data = [];
            foreach ($rows as $row) {
                $statusBadge = match ($row->status) {
                    SalesBoostRequest::STATUS_CONTACTED => '<span class="badge bg-label-info">تماس گرفته شد</span>',
                    SalesBoostRequest::STATUS_APPROVED => '<span class="badge bg-label-success">تأیید شده</span>',
                    SalesBoostRequest::STATUS_REJECTED => '<span class="badge bg-label-danger">رد شده</span>',
                    default => '<span class="badge bg-label-warning">در انتظار</span>',
                };

                $isContent = $row->solution_type === SalesBoostRequest::TYPE_CONTENT;
                $solutionBadge = $isContent
                    ? '<span class="badge bg-label-secondary">تولید محتوا</span>'
                    : '<span class="badge bg-label-primary">کمپین پیامکی</span>';

                $owner = e(optional($row->user)->name ?: '—');
                $phone = e(optional($row->user)->phone_number ?: '');
                $restaurant = e(optional($row->restaurant)->title ?: '—');
                $goal = e(\Illuminate\Support\Str::limit($row->goal ?: '—', 48));

                $actions = '<button type="button" class="btn btn-default btn-icon" title="مشاهده و بررسی" data-tippy-placement="top" onclick="salesBoostOpen('.$row->id.')"><i class="icon-feather-eye"></i></button>';

                $data[] = [
                    '<td>'.$row->id.'</td>',
                    '<td>'.$owner.'<div class="text-muted small" dir="ltr">'.$phone.'</div></td>',
                    '<td>'.$restaurant.'</td>',
                    '<td>'.$solutionBadge.'</td>',
                    '<td>'.$goal.'</td>',
                    '<td>'.($isContent ? '—' : number_format((int) $row->audience_count)).'</td>',
                    '<td>'.($isContent ? '—' : number_format((int) $row->total_price)).'</td>',
                    '<td>'.$statusBadge.'</td>',
                    '<td>'.e(optional($row->created_at)->format('Y-m-d H:i')).'</td>',
                    '<td>'.$actions.'</td>',
                    'DT_RowId' => $row->id,
                ];
            }

            return response()->json([
                'draw' => (int) $request->input('draw'),
                'recordsTotal' => $totalRecords,
                'recordsFiltered' => $filtered,
                'data' => $data,
            ]);
        }

        $activeStatus = in_array($request->query('status'), SalesBoostRequest::statuses(), true)
            ? $request->query('status')
            : 'all';

        return view('admin.sales-boost.requests.index', [
            'activeStatus' => $activeStatus,
            'pendingCount' => $this->pendingCount(),
        ]);
    }

    public function show(SalesBoostRequest $salesBoostRequest)
    {
        $salesBoostRequest->load(['user:id,name,phone_number', 'restaurant:id,title']);
        $filters = $salesBoostRequest->filters ?: [];

        return response()->json([
            'id' => (int) $salesBoostRequest->id,
            'user_name' => optional($salesBoostRequest->user)->name,
            'user_phone' => optional($salesBoostRequest->user)->phone_number,
            'restaurant' => optional($salesBoostRequest->restaurant)->title,
            'status' => $salesBoostRequest->status,
            'solution_type' => $salesBoostRequest->solution_type ?: SalesBoostRequest::TYPE_SMS,
            'solution_label' => SalesBoostRequest::solutionLabel($salesBoostRequest->solution_type),
            'goal' => $salesBoostRequest->goal,
            'message_body' => $salesBoostRequest->message_body,
            'include_link' => (bool) $salesBoostRequest->include_link,
            'message_link' => $salesBoostRequest->message_link,
            'link_surcharge' => (int) $salesBoostRequest->link_surcharge,
            'preferred_send_at' => optional($salesBoostRequest->preferred_send_at)->format('Y-m-d H:i'),
            'notes' => $salesBoostRequest->notes,
            'filters' => $this->filterLabels($filters),
            'audience_count' => (int) $salesBoostRequest->audience_count,
            'unit_price' => (int) $salesBoostRequest->unit_price,
            'total_price' => (int) $salesBoostRequest->total_price,
            'admin_note' => $salesBoostRequest->admin_note,
            'created_at' => optional($salesBoostRequest->created_at)->format('Y-m-d H:i'),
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

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'وضعیت درخواست به‌روزرسانی شد.',
            ]);
        }

        return back()->with('success', 'وضعیت درخواست به‌روزرسانی شد.');
    }

    public function settings()
    {
        return view('admin.sales-boost.settings.index', [
            'salesBoostSettings' => $this->pricing->settings(),
            'pendingCount' => $this->pendingCount(),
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

    protected function filterLabels(array $filters): array
    {
        $labels = [];
        if (! empty($filters['gender'])) {
            $labels[] = $filters['gender'] === 'male' ? 'آقایان' : 'بانوان';
        }
        if (! empty($filters['venue'])) {
            $labels[] = $filters['venue'] === 'cafe' ? 'علاقه‌مند به کافه' : 'علاقه‌مند به رستوران';
        }
        if (! empty($filters['grade'])) {
            $labels[] = $filters['grade'] === 'high' ? 'مشتری پرخرج' : 'مشتری کم‌خرج';
        }
        if (! empty($filters['time'])) {
            $labels[] = $filters['time'] === 'day' ? 'صبح تا عصر' : 'عصر تا شب';
        }
        if (! empty($filters['exclude_inactive'])) {
            $labels[] = 'حذف مشتری خاموش';
        }

        return $labels;
    }
}
