<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SmsCreditPackage;
use Illuminate\Http\Request;
use Validator;

class SmsCreditPackageController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $columns = ['position', 'name', 'interval', 'price', 'sms_count', 'status'];
            $query = SmsCreditPackage::query();

            if (!empty($request->input('search.value'))) {
                $q = $request->input('search.value');
                $query->where(function ($builder) use ($q) {
                    $builder->where('name', 'like', "%{$q}%")
                        ->orWhere('badge', 'like', "%{$q}%");
                });
            }

            $totalRecords = SmsCreditPackage::count();
            $filtered = (clone $query)->count();
            $orderColumn = $columns[$request->input('order.0.column', 0)] ?? 'position';
            $orderDir = $request->input('order.0.dir', 'asc') === 'desc' ? 'desc' : 'asc';

            $rows = $query->orderBy($orderColumn, $orderDir)
                ->limit((int) $request->input('length', 10))
                ->offset((int) $request->input('start', 0))
                ->get();

            $data = [];
            foreach ($rows as $row) {
                $interval = $row->interval === 'annual' ? 'سالانه' : 'ماهانه';
                $status = $row->status
                    ? '<span class="badge bg-label-success">فعال</span>'
                    : '<span class="badge bg-label-secondary">غیرفعال</span>';

                $data[] = [
                    '<td><i class="icon-feather-menu quick-reorder-icon" title="'.___('Reorder').'"></i> <span class="d-none">'.$row->id.'</span></td>',
                    '<td>'.e($row->name).($row->badge ? '<div class="text-muted small">'.e($row->badge).'</div>' : '').'</td>',
                    '<td>'.$interval.'</td>',
                    '<td>'.number_format((int) $row->price).'</td>',
                    '<td>'.number_format((int) $row->sms_count).'</td>',
                    '<td>'.$status.'</td>',
                    '<td>
                        <div class="d-flex">
                            <a href="#" data-url="'.route('admin.sms-credit-packages.edit', $row->id).'" data-toggle="slidePanel" title="'.___('Edit').'" class="btn btn-icon btn-default" data-tippy-placement="top"><i class="icon-feather-edit"></i></a>
                        </div>
                    </td>',
                    '<td>
                        <div class="checkbox">
                            <input type="checkbox" id="check_'.$row->id.'" value="'.$row->id.'" class="quick-check">
                            <label for="check_'.$row->id.'"><span class="checkbox-icon"></span></label>
                        </div>
                    </td>',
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

        return view('admin.sms-credit-packages.index');
    }

    public function create()
    {
        return view('admin.sms-credit-packages.create');
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255'],
            'interval' => ['required', 'in:monthly,annual'],
            'price' => ['required', 'numeric', 'min:0'],
            'sms_count' => ['required', 'integer', 'min:1'],
            'badge' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => implode('<br>', $validator->errors()->all()),
            ]);
        }

        SmsCreditPackage::create([
            'name' => $request->name,
            'interval' => $request->interval,
            'price' => (int) $request->price,
            'sms_count' => (int) $request->sms_count,
            'badge' => $request->badge,
            'description' => $request->description,
            'position' => (int) SmsCreditPackage::max('position') + 1,
            'status' => $request->has('status') ? $request->boolean('status') : true,
        ]);

        return response()->json([
            'success' => true,
            'message' => ___('Created Successfully'),
        ]);
    }

    public function edit(SmsCreditPackage $smsCreditPackage)
    {
        return view('admin.sms-credit-packages.edit', ['package' => $smsCreditPackage]);
    }

    public function update(Request $request, SmsCreditPackage $smsCreditPackage)
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255'],
            'interval' => ['required', 'in:monthly,annual'],
            'price' => ['required', 'numeric', 'min:0'],
            'sms_count' => ['required', 'integer', 'min:1'],
            'badge' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => implode('<br>', $validator->errors()->all()),
            ]);
        }

        $smsCreditPackage->update([
            'name' => $request->name,
            'interval' => $request->interval,
            'price' => (int) $request->price,
            'sms_count' => (int) $request->sms_count,
            'badge' => $request->badge,
            'description' => $request->description,
            'status' => $request->boolean('status'),
        ]);

        return response()->json([
            'success' => true,
            'message' => ___('Updated Successfully'),
        ]);
    }

    public function reorder(Request $request)
    {
        $position = $request->position;
        if (is_array($position)) {
            $count = 0;
            foreach ($position as $id) {
                SmsCreditPackage::where('id', $id)->update(['position' => $count]);
                $count++;
            }
        }

        return response()->json([
            'success' => true,
            'message' => ___('Updated Successfully'),
        ]);
    }

    public function delete(Request $request)
    {
        $ids = explode(',', (string) $request->ids);
        SmsCreditPackage::whereIn('id', $ids)->delete();

        return response()->json([
            'success' => true,
            'message' => ___('Deleted Successfully'),
        ]);
    }
}
