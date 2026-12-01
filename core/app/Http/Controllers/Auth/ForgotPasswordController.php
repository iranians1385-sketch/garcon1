<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\SmsService;
use Illuminate\Foundation\Auth\SendsPasswordResetEmails;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Validator;

class ForgotPasswordController extends Controller
{
    use SendsPasswordResetEmails;

    /**
     * Constructor
     */
    public function __construct()
    {
        $this->activeTheme = active_theme();
    }

    /**
     * Display the form to request a password reset by phone.
     *
     * @return \Illuminate\View\View
     */
    public function showPhoneRequestForm()
    {
        return view($this->activeTheme.'auth.passwords.email');
    }

    /**
     * Validate the phone for the given request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return void
     */
    protected function validatePhone(Request $request)
    {
        $request->validate(['phone' => 'required|string|max:20'] + validate_recaptcha());

        $phone = normalize_iranian_mobile($request->phone);
        if (!$phone) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'phone' => [___('Phone number must be a valid Iranian mobile number.')],
            ]);
        }

        $request->merge(['phone' => $phone]);
    }

    /**
     * Send OTP code to the user phone for password reset.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function sendResetCode(Request $request)
    {
        $this->validatePhone($request);

        $phone = $request->phone;
        $user = User::where('phone_number', $phone)->first();

        if (!$user) {
            if ($request->wantsJson()) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'phone' => [___('This phone number is not registered.')],
                ]);
            }

            return back()->withErrors(['phone' => ___('This phone number is not registered.')])->withInput();
        }

        $otp = mt_rand(100000, 999999);
        Cache::put('password_reset_' . $phone, $otp, now()->addMinutes(5));
        session(['password_reset_phone' => $phone]);

        $smsSent = app(SmsService::class)->sendOtp(
            $phone,
            (string) $otp,
            "کد بازیابی رمز عبور شما: $otp"
        );

        if (!$smsSent) {
            Cache::forget('password_reset_' . $phone);
            session()->forget('password_reset_phone');

            $message = ___('Failed to send verification SMS. Please try again.');

            if ($request->wantsJson()) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'phone' => [$message],
                ]);
            }

            return back()->withErrors(['phone' => $message])->withInput();
        }

        if ($request->wantsJson()) {
            return response()->json(['redirect' => route('password.otp')]);
        }

        return redirect()->route('password.otp')
            ->with('status', ___('A verification code has been sent to :phone', ['phone' => $phone]));
    }

    /**
     * Display OTP verification form.
     *
     * @return \Illuminate\View\View|\Illuminate\Http\RedirectResponse
     */
    public function showOtpForm()
    {
        if (!session('password_reset_phone')) {
            return redirect()->route('password.request');
        }

        return view($this->activeTheme.'auth.passwords.otp', [
            'phone' => session('password_reset_phone'),
        ]);
    }

    /**
     * Verify OTP code and allow password reset.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function verifyOtp(Request $request)
    {
        $request->validate([
            'otp_code' => 'required|string|size:6',
        ] + validate_recaptcha());

        $phone = session('password_reset_phone');
        if (!$phone) {
            return redirect()->route('password.request');
        }

        $cachedOtp = Cache::get('password_reset_' . $phone);
        if (!$cachedOtp || $cachedOtp != $request->otp_code) {
            if ($request->wantsJson()) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'otp_code' => [___('Verification code is invalid or expired.')],
                ]);
            }

            return back()->withErrors(['otp_code' => ___('Verification code is invalid or expired.')]);
        }

        session(['password_reset_verified' => true]);

        if ($request->wantsJson()) {
            return response()->json(['redirect' => route('password.reset')]);
        }

        return redirect()->route('password.reset');
    }
}
