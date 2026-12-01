<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SmsChargeRequest;
use App\Services\SmsCreditService;
use Illuminate\Http\Request;

class SmsChargeRequestController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $columns = ['id', 'user_id', 'package_name', 'price', 'sms_count', 'status', 'created_at'];
            $query = SmsChargeRequest::query()->with('user:id,name,phone_number');

            if (!empty($request->input('search.value'))) {
                $q = $request->input('search.value');
                $query->where(function ($builder) use ($q) {
                    $builder->where('package_name', 'like', "%{$q}%")
                        ->orWhereHas('user', function ($userQuery) use ($q) {
                            $userQuery->where('name', 'like', "%{$q}%")
                                ->orWhere('phone_number', 'like', "%{$q}%");
                        });
                });
            }

            $totalRecords = SmsChargeRequest::count();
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
                    SmsChargeRequest::STATUS_APPROVED => '<span class="badge bg-label-success">تأیید شده</span>',
                    SmsChargeRequest::STATUS_REJECTED => '<span class="badge bg-label-danger">رد شده</span>',
                    default => '<span class="badge bg-label-warning">در انتظار</span>',
                };

                $actions = '<div class="d-flex gap-1">';
                if ($row->isPending()) {
                    $actions .= '<button type="button" class="btn btn-default btn-icon" title="تأیید و افزایش اعتبار" data-tippy-placement="top" onclick="smsChargeApprove('.$row->id.')"><i class="icon-feather-check"></i></button>';
                    $actions .= '<button type="button" class="btn btn-default btn-icon" title="رد درخواست" data-tippy-placement="top" onclick="smsChargeReject('.$row->id.')"><i class="icon-feather-x"></i></button>';
                }
                $actions .= '<button type="button" class="btn btn-default btn-icon text-danger" title="حذف" data-tippy-placement="top" onclick="smsChargeDelete('.$row->id.')"><i class="icon-feather-trash-2"></i></button>';
                $actions .= '</div>';

                $userName = e(optional($row->user)->name ?: '—');
                $userPhone = e(optional($row->user)->phone_number ?: '—');

                $data[] = [
                    '<td>'.$row->id.'</td>',
                    '<td>'.$userName.'<div class="text-muted small" dir="ltr">'.$userPhone.'</div></td>',
                    '<td>'.e($row->package_name ?: '—')
                        .($row->user_note ? '<div class="text-muted small mt-1"><i class="icon-feather-file-text"></i> '.e($row->user_note).'</div>' : '')
                        .'</td>',
                    '<td>'.number_format((int) $row->price).'</td>',
                    '<td>'.number_format((int) $row->sms_count).'</td>',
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

        return view('admin.sms-charge-requests.index');
    }

    public function approve(SmsChargeRequest $smsChargeRequest, SmsCreditService $credits)
    {
        if (!$smsChargeRequest->isPending()) {
            return response()->json([
                'success' => false,
                'message' => 'این درخواست قبلاً بررسی شده است.',
            ]);
        }

        $user = $smsChargeRequest->user;
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'کاربر یافت نشد.',
            ]);
        }

        $credits->addCredits($user, (int) $smsChargeRequest->sms_count, 'charge_request', [
            'request_id' => $smsChargeRequest->id,
            'package_id' => $smsChargeRequest->package_id,
        ]);

        $smsChargeRequest->update(['status' => SmsChargeRequest::STATUS_APPROVED]);

        return response()->json([
            'success' => true,
            'message' => 'اعتبار پیامکی افزوده شد.',
        ]);
    }

    public function reject(SmsChargeRequest $smsChargeRequest)
    {
        if (!$smsChargeRequest->isPending()) {
            return response()->json([
                'success' => false,
                'message' => 'این درخواست قبلاً بررسی شده است.',
            ]);
        }

        $smsChargeRequest->update(['status' => SmsChargeRequest::STATUS_REJECTED]);

        return response()->json([
            'success' => true,
            'message' => 'درخواست رد شد.',
        ]);
    }

    public function destroy(SmsChargeRequest $smsChargeRequest)
    {
        $smsChargeRequest->delete();

        return response()->json([
            'success' => true,
            'message' => 'درخواست حذف شد.',
        ]);
    }
}
