<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class OtpController extends Controller
{
    protected $activeTheme;

    public function __construct()
    {
        $this->activeTheme = active_theme();
    }

    /**
     * نمایش فرم ورود شماره تلفن
     */
    public function showPhoneForm()
    {
        $user = auth()->user();
        return view($this->activeTheme . '.user.otp.phone', compact('user'));
    }

    /**
     * ارسال کد OTP به شماره تلفن
     */
    public function sendOtp(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'phone_number' => [
                'required',
                'string',
                'regex:/^09[0-9]{9}$/', // فرمت شماره موبایل ایرانی (شروع با 09 و دقیقاً 11 رقم)
            ],
        ], [
            'phone_number.required' => 'وارد کردن شماره تلفن الزامی است.',
            'phone_number.regex' => 'شماره تلفن باید یک شماره موبایل ایرانی معتبر باشد (مثال: 09123456789).',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        // تولید کد OTP تصادفی 6 رقمی
        $otp = mt_rand(100000, 999999);

        // ذخیره OTP در کش به مدت 5 دقیقه
        Cache::put('otp_' . $request->phone_number, $otp, now()->addMinutes(5));

        // ذخیره شماره تلفن در سشن برای استفاده در مرحله بعد
        session(['temp_phone_number' => $request->phone_number]);

        // در محیط واقعی، اینجا باید کد ارسال پیامک قرار گیرد
        // برای مثال:
        // SMSService::send($request->phone_number, "کد تایید شما: $otp");

        // در محیط توسعه کد را نمایش می‌دهیم
        session(['dev_otp' => $otp]);

        return redirect()->route('user.otp.verify')
            ->with('success', "کد تایید به شماره {$request->phone_number} ارسال شد.");
    }

    /**
     * نمایش فرم تایید OTP
     */
    public function showVerifyForm()
    {
        if (!session('temp_phone_number')) {
            return redirect()->route('user.otp.phone')
                ->with('error', 'ابتدا شماره تلفن خود را وارد کنید.');
        }

        return view($this->activeTheme . '.user.otp.verify', [
            'phone_number' => session('temp_phone_number'),
            'dev_otp' => session('dev_otp')  // فقط برای محیط توسعه
        ]);
    }

    /**
     * بررسی و تایید کد OTP
     */
    public function verifyOtp(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'otp_code' => 'required|string|size:6',
        ], [
            'otp_code.required' => 'وارد کردن کد تایید الزامی است.',
            'otp_code.size' => 'کد تایید باید 6 رقمی باشد.',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $phone_number = session('temp_phone_number');

        if (!$phone_number) {
            return redirect()->route('user.otp.phone')
                ->with('error', 'جلسه شما منقضی شده است. لطفا دوباره تلاش کنید.');
        }

        // بررسی صحت کد OTP
        $cachedOtp = Cache::get('otp_' . $phone_number);

        if (!$cachedOtp || $cachedOtp != $request->otp_code) {
            return redirect()->back()
                ->with('error', 'کد تایید نامعتبر است یا منقضی شده است.');
        }

        // کد OTP صحیح است، ذخیره شماره تلفن برای کاربر
        $user = auth()->user();
        $user->phone_number = $phone_number;
        $user->save();

        // پاک کردن کد OTP و شماره تلفن موقت
        Cache::forget('otp_' . $phone_number);
        session()->forget(['temp_phone_number', 'dev_otp']);

        return redirect()->route('dashboard')
            ->with('success', 'شماره تلفن شما با موفقیت ثبت شد.');
    }

    /**
     * ارسال مجدد کد OTP
     */
    public function resendOtp()
    {
        $phone_number = session('temp_phone_number');

        if (!$phone_number) {
            return redirect()->route('user.otp.phone')
                ->with('error', 'شماره تلفن یافت نشد. لطفا دوباره تلاش کنید.');
        }

        // تولید کد OTP جدید
        $otp = mt_rand(100000, 999999);

        // ذخیره OTP در کش به مدت 5 دقیقه
        Cache::put('otp_' . $phone_number, $otp, now()->addMinutes(5));

        // در محیط واقعی، اینجا باید کد ارسال پیامک قرار گیرد
        // برای مثال:
        // SMSService::send($phone_number, "کد تایید جدید شما: $otp");

        // در محیط توسعه کد را نمایش می‌دهیم
        session(['dev_otp' => $otp]);

        return redirect()->route('user.otp.verify')
            ->with('success', "کد تایید جدید به شماره {$phone_number} ارسال شد.");
    }
}