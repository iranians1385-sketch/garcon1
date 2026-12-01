<?php

namespace App\Http\Controllers\VueAdmin;

use App\Http\Controllers\Controller;
use App\Models\Option;
use App\Models\SmsChargeRequest;
use App\Models\SmsCreditPackage;
use App\Services\SmsCreditService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class SmsCreditController extends Controller
{
    public function packages()
    {
        $packages = SmsCreditPackage::query()
            ->orderBy('position')
            ->orderBy('id')
            ->get()
            ->map(fn (SmsCreditPackage $package) => $this->packagePayload($package));

        return Inertia::render('Admin/SmsCredit/Packages', [
            'packages' => $packages,
            'pendingRequests' => $this->pendingCount(),
        ]);
    }

    public function storePackage(Request $request)
    {
        $data = $this->validatePackage($request);

        SmsCreditPackage::create([
            ...$data,
            'position' => (int) SmsCreditPackage::max('position') + 1,
            'status' => $request->boolean('status', true),
        ]);

        return back()->with('success', 'پکیج اضافه شد.');
    }

    public function updatePackage(Request $request, SmsCreditPackage $package)
    {
        $data = $this->validatePackage($request);
        $package->update([
            ...$data,
            'status' => $request->boolean('status'),
        ]);

        return back()->with('success', 'پکیج به‌روزرسانی شد.');
    }

    public function destroyPackage(SmsCreditPackage $package)
    {
        $package->delete();

        return back()->with('success', 'پکیج حذف شد.');
    }

    public function requests()
    {
        $rows = SmsChargeRequest::query()
            ->with('user:id,name,phone_number')
            ->latest('id')
            ->limit(100)
            ->get()
            ->map(fn (SmsChargeRequest $row) => [
                'id' => $row->id,
                'user_name' => optional($row->user)->name,
                'user_phone' => optional($row->user)->phone_number,
                'package_name' => $row->package_name,
                'price' => (int) $row->price,
                'sms_count' => (int) $row->sms_count,
                'status' => $row->status,
                'user_note' => $row->user_note,
                'created_at' => optional($row->created_at)->format('Y-m-d H:i'),
            ]);

        return Inertia::render('Admin/SmsCredit/Requests', [
            'requests' => $rows,
            'pendingRequests' => $this->pendingCount(),
        ]);
    }

    public function approveRequest(SmsChargeRequest $smsChargeRequest, SmsCreditService $credits)
    {
        if (!$smsChargeRequest->isPending()) {
            return back()->with('error', 'این درخواست قبلاً بررسی شده است.');
        }

        $user = $smsChargeRequest->user;
        if (!$user) {
            return back()->with('error', 'کاربر یافت نشد.');
        }

        $credits->addCredits($user, (int) $smsChargeRequest->sms_count, 'charge_request', [
            'request_id' => $smsChargeRequest->id,
            'package_id' => $smsChargeRequest->package_id,
        ]);

        $smsChargeRequest->update(['status' => SmsChargeRequest::STATUS_APPROVED]);

        return back()->with('success', 'اعتبار افزوده شد.');
    }

    public function rejectRequest(SmsChargeRequest $smsChargeRequest)
    {
        if (!$smsChargeRequest->isPending()) {
            return back()->with('error', 'این درخواست قبلاً بررسی شده است.');
        }

        $smsChargeRequest->update(['status' => SmsChargeRequest::STATUS_REJECTED]);

        return back()->with('success', 'درخواست رد شد.');
    }

    public function settings()
    {
        return Inertia::render('Admin/SmsCredit/Settings', [
            'settings' => [
                'sms_otp_free' => (string) (config('settings.sms_otp_free') ?? '1') === '1',
                'sms_low_balance_threshold' => (int) (config('settings.sms_low_balance_threshold') ?: 400),
                'sms_chars_per_unit' => (int) (config('settings.sms_chars_per_unit') ?: 64),
                'sms_provider_notify_phone' => (string) (config('settings.sms_provider_notify_phone') ?: '09020479012'),
                'sms_charge_request_message' => (string) (config('settings.sms_charge_request_message') ?: ''),
                'sms_low_balance_message' => (string) (config('settings.sms_low_balance_message') ?: ''),
            ],
            'pendingRequests' => $this->pendingCount(),
        ]);
    }

    public function updateSettings(Request $request)
    {
        $data = $request->validate([
            'sms_otp_free' => ['nullable', 'boolean'],
            'sms_low_balance_threshold' => ['required', 'integer', 'min:1'],
            'sms_chars_per_unit' => ['required', 'integer', 'min:1'],
            'sms_provider_notify_phone' => ['required', 'string', 'max:20'],
            'sms_charge_request_message' => ['nullable', 'string'],
            'sms_low_balance_message' => ['nullable', 'string'],
        ]);

        Option::updateOptions('sms_otp_free', $request->boolean('sms_otp_free') ? '1' : '0');
        Option::updateOptions('sms_low_balance_threshold', (string) $data['sms_low_balance_threshold']);
        Option::updateOptions('sms_chars_per_unit', (string) $data['sms_chars_per_unit']);
        Option::updateOptions('sms_provider_notify_phone', $data['sms_provider_notify_phone']);
        Option::updateOptions('sms_charge_request_message', (string) ($data['sms_charge_request_message'] ?? ''));
        Option::updateOptions('sms_low_balance_message', (string) ($data['sms_low_balance_message'] ?? ''));

        return back()->with('success', 'تنظیمات ذخیره شد.');
    }

    protected function validatePackage(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'interval' => ['required', Rule::in(['monthly', 'annual'])],
            'price' => ['required', 'integer', 'min:0'],
            'sms_count' => ['required', 'integer', 'min:1'],
            'badge' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ]);
    }

    protected function packagePayload(SmsCreditPackage $package): array
    {
        return [
            'id' => $package->id,
            'name' => $package->name,
            'interval' => $package->interval,
            'price' => (int) $package->price,
            'sms_count' => (int) $package->sms_count,
            'badge' => $package->badge,
            'description' => $package->description,
            'status' => (bool) $package->status,
            'position' => (int) $package->position,
        ];
    }

    protected function pendingCount(): int
    {
        return (int) SmsChargeRequest::query()
            ->where('status', SmsChargeRequest::STATUS_PENDING)
            ->count();
    }
}
