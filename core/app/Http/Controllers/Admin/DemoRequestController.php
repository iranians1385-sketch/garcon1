<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DemoRequest;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DemoRequestController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $status = $request->query('status');
            $columns = [
                'id',
                'name',
                'phone',
                'subject',
                'source',
                'status',
                'created_at',
            ];

            $query = DemoRequest::query()
                ->when(in_array($status, DemoRequest::statuses(), true), fn ($builder) => $builder->where('status', $status));

            if (! empty($request->input('search.value'))) {
                $q = $request->input('search.value');
                $query->where(function ($builder) use ($q) {
                    $builder->where('name', 'like', "%{$q}%")
                        ->orWhere('phone', 'like', "%{$q}%")
                        ->orWhere('plan_name', 'like', "%{$q}%")
                        ->orWhere('subject', 'like', "%{$q}%")
                        ->orWhere('message', 'like', "%{$q}%")
                        ->orWhere('admin_note', 'like', "%{$q}%");
                });
            }

            $totalRecords = DemoRequest::count();
            $filtered = (clone $query)->count();

            $orderColumn = $columns[$request->input('order.0.column', 0)] ?? 'id';
            $orderDir = $request->input('order.0.dir', 'desc') === 'asc' ? 'asc' : 'desc';

            $rows = $query->orderBy($orderColumn, $orderDir)
                ->limit((int) $request->input('length', 10))
                ->offset((int) $request->input('start', 0))
                ->get();

            $data = [];
            foreach ($rows as $row) {
                $subject = e($row->subject ?: '—');
                if ($row->plan_name) {
                    $subject .= '<div class="text-muted small">پلن: '.e($row->plan_name).'</div>';
                }

                $phone = e($row->phone);
                $actions = '<div class="d-flex gap-1">'
                    .'<button type="button" class="btn btn-default btn-icon" title="مشاهده و پیگیری" data-tippy-placement="top" onclick="contactRequestOpen('.$row->id.')"><i class="icon-feather-eye"></i></button>'
                    .'<a class="btn btn-default btn-icon" title="تماس" data-tippy-placement="top" href="tel:'.$phone.'"><i class="icon-feather-phone"></i></a>'
                    .'<button type="button" class="btn btn-default btn-icon text-danger" title="حذف" data-tippy-placement="top" onclick="contactRequestDelete('.$row->id.')"><i class="icon-feather-trash-2"></i></button>'
                    .'</div>';

                $data[] = [
                    '<td>'.$row->id.'</td>',
                    '<td>'.e($row->name ?: '—').'</td>',
                    '<td dir="ltr"><a href="tel:'.$phone.'">'.$phone.'</a></td>',
                    '<td>'.$subject.'</td>',
                    '<td><span class="badge bg-label-primary">'.e(DemoRequest::sourceLabel($row->source)).'</span></td>',
                    '<td>'.DemoRequest::statusBadge($row->status).'</td>',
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

        $activeStatus = in_array($request->query('status'), DemoRequest::statuses(), true)
            ? $request->query('status')
            : 'all';

        $statusCounts = [
            'all' => DemoRequest::count(),
            DemoRequest::STATUS_NEW => DemoRequest::where('status', DemoRequest::STATUS_NEW)->count(),
            DemoRequest::STATUS_CONTACTED => DemoRequest::where('status', DemoRequest::STATUS_CONTACTED)->count(),
            DemoRequest::STATUS_DONE => DemoRequest::where('status', DemoRequest::STATUS_DONE)->count(),
            DemoRequest::STATUS_CLOSED => DemoRequest::where('status', DemoRequest::STATUS_CLOSED)->count(),
        ];

        return view('admin.demo-requests.index', [
            'activeStatus' => $activeStatus,
            'statusCounts' => $statusCounts,
            'newCount' => $statusCounts[DemoRequest::STATUS_NEW],
        ]);
    }

    public function show(DemoRequest $demoRequest)
    {
        return response()->json([
            'id' => (int) $demoRequest->id,
            'name' => $demoRequest->name,
            'phone' => $demoRequest->phone,
            'subject' => $demoRequest->subject,
            'message' => $demoRequest->message,
            'plan_name' => $demoRequest->plan_name,
            'source' => $demoRequest->source,
            'source_label' => DemoRequest::sourceLabel($demoRequest->source),
            'status' => $demoRequest->status,
            'status_label' => DemoRequest::statusLabel($demoRequest->status),
            'admin_note' => $demoRequest->admin_note,
            'ip' => $demoRequest->ip,
            'created_at' => optional($demoRequest->created_at)->format('Y-m-d H:i'),
            'contacted_at' => optional($demoRequest->contacted_at)->format('Y-m-d H:i'),
            'done_at' => optional($demoRequest->done_at)->format('Y-m-d H:i'),
        ]);
    }

    public function updateStatus(Request $request, DemoRequest $demoRequest)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(DemoRequest::statuses())],
            'admin_note' => ['nullable', 'string', 'max:2000'],
        ]);

        $payload = [
            'status' => $data['status'],
            'admin_note' => $data['admin_note'] ?? null,
        ];

        if ($data['status'] === DemoRequest::STATUS_CONTACTED && ! $demoRequest->contacted_at) {
            $payload['contacted_at'] = now();
        }

        if (in_array($data['status'], [DemoRequest::STATUS_DONE, DemoRequest::STATUS_CLOSED], true) && ! $demoRequest->done_at) {
            $payload['done_at'] = now();
            if (! $demoRequest->contacted_at) {
                $payload['contacted_at'] = now();
            }
        }

        $demoRequest->update($payload);

        return response()->json([
            'success' => true,
            'message' => 'وضعیت پیگیری به‌روزرسانی شد.',
        ]);
    }

    public function markDone(DemoRequest $demoRequest)
    {
        $demoRequest->update([
            'status' => DemoRequest::STATUS_DONE,
            'done_at' => $demoRequest->done_at ?: now(),
            'contacted_at' => $demoRequest->contacted_at ?: now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'وضعیت درخواست به‌روز شد.',
        ]);
    }

    public function destroy(DemoRequest $demoRequest)
    {
        $demoRequest->delete();

        return response()->json([
            'success' => true,
            'message' => 'درخواست حذف شد.',
        ]);
    }
}
