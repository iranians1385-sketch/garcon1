<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\SmsChargeRequest;
use App\Models\SmsCreditLedger;
use App\Models\SmsCreditPackage;
use App\Services\SmsCreditService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class SmsCreditController extends Controller
{
    public function __construct(private SmsCreditService $credits)
    {
    }

    public function index()
    {
        $user = request()->user();

        $packages = SmsCreditPackage::query()
            ->active()
            ->orderBy('position')
            ->orderBy('id')
            ->get()
            ->map(fn (SmsCreditPackage $package) => [
                'id' => $package->id,
                'name' => $package->name,
                'interval' => $package->interval,
                'price' => (int) $package->price,
                'sms_count' => (int) $package->sms_count,
                'badge' => $package->badge,
                'description' => $package->description,
            ]);

        $requests = SmsChargeRequest::query()
            ->where('user_id', $user->id)
            ->latest('id')
            ->limit(20)
            ->get()
            ->map(fn (SmsChargeRequest $row) => [
                'id' => $row->id,
                'package_id' => $row->package_id ? (int) $row->package_id : null,
                'package_name' => $row->package_name,
                'price' => (int) $row->price,
                'sms_count' => (int) $row->sms_count,
                'status' => $row->status,
                'created_at' => optional($row->created_at)->format('Y-m-d H:i'),
            ]);

        $ledger = SmsCreditLedger::query()
            ->where('user_id', $user->id)
            ->latest('id')
            ->limit(20)
            ->get()
            ->map(fn (SmsCreditLedger $row) => [
                'id' => $row->id,
                'delta' => (int) $row->delta,
                'balance_after' => (int) $row->balance_after,
                'segments' => (int) $row->segments,
                'chars' => (int) $row->chars,
                'reason' => $row->reason,
                'created_at' => optional($row->created_at)->format('Y-m-d H:i'),
            ]);

        return Inertia::render('User/SmsCreditRedesign', [
            'balance' => $this->credits->balance($user),
            'charsPerUnit' => $this->credits->charsPerUnit(),
            'threshold' => $this->credits->lowBalanceThreshold(),
            'packages' => $packages,
            'requests' => $requests,
            'ledger' => $ledger,
        ]);
    }

    public function requestCharge(Request $request)
    {
        $data = $request->validate([
            'package_id' => ['required', 'integer', 'exists:sms_credit_packages,id'],
            'user_note' => ['nullable', 'string', 'max:500'],
        ]);

        $user = $request->user();
        $package = SmsCreditPackage::query()
            ->active()
            ->findOrFail($data['package_id']);

        $alreadyPending = SmsChargeRequest::query()
            ->where('user_id', $user->id)
            ->where('package_id', $package->id)
            ->where('status', SmsChargeRequest::STATUS_PENDING)
            ->exists();

        if ($alreadyPending) {
            throw ValidationException::withMessages([
                'package_id' => 'برای این پلن یک درخواست در انتظار بررسی دارید.',
            ]);
        }

        $chargeRequest = SmsChargeRequest::create([
            'user_id' => $user->id,
            'package_id' => $package->id,
            'package_name' => $package->name.($package->interval === 'annual' ? ' (سالیانه)' : ' (ماهانه)'),
            'price' => (int) $package->price,
            'sms_count' => (int) $package->sms_count,
            'status' => SmsChargeRequest::STATUS_PENDING,
            'user_note' => $data['user_note'] ?? null,
            'ip' => $request->ip(),
        ]);

        $template = (string) (config('settings.sms_charge_request_message') ?: '');
        $message = $this->credits->renderTemplate($template, [
            'name' => $user->name ?: '',
            'phone' => $user->phone_number ?: '',
            'package' => $chargeRequest->package_name,
            'count' => number_format((int) $package->sms_count),
            'price' => number_format((int) $package->price),
        ]);
        $this->credits->notifyProvider($message);

        return back()->with('success', 'درخواست شارژ ثبت شد. پس از بررسی، اعتبار به حساب شما اضافه می‌شود.');
    }
}
