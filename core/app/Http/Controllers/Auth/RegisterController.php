<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mails\UserDetails;
use App\Models\User;
use App\Providers\RouteServiceProvider;
use Illuminate\Auth\Events\Registered;
use Illuminate\Foundation\Auth\RegistersUsers;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use App\Services\SmsCreditService;
use App\Services\SmsService;
use Illuminate\Validation\ValidationException;

class RegisterController extends Controller
{
    use RegistersUsers;

    protected $redirectTo = RouteServiceProvider::USER;

    public function __construct()
    {
        $this->middleware('guest');
        $this->activeTheme = active_theme();
    }

    public function showRegistrationForm(Request $request)
    {
        return view($this->activeTheme . 'auth.register');
    }

    /**
     * Step 1: validate username and phone, store in session.
     */
    public function step1(Request $request): JsonResponse
    {
        $data = $request->validate([
            'username' => ['required', 'alpha_dash', 'min:2', 'max:16', 'unique:user'],
            'phone' => ['required', 'string', 'max:20'],
        ]);

        $phone = normalize_iranian_mobile($data['phone']);
        if (!$phone) {
            return response()->json([
                'errors' => ['phone' => [___('Phone number must be a valid Iranian mobile number.')]],
            ], 422);
        }

        if (User::where('phone_number', $phone)->exists()) {
            return response()->json([
                'errors' => ['phone' => [___('The phone has already been taken.')]],
            ], 422);
        }

        session(['register_data' => [
            'username' => $data['username'],
            'phone' => $phone,
        ]]);

        return response()->json(['success' => true, 'step' => 2]);
    }

    /**
     * Step 2: validate password, send OTP to phone.
     */
    public function step2(Request $request): JsonResponse
    {
        if (!session('register_data')) {
            return response()->json(['message' => ___('Session expired. Please start again.')], 422);
        }

        $request->validate([
            'password' => ['required', 'string', 'min:6', 'max:20', 'confirmed'],
        ]);

        $registerData = session('register_data');
        $registerData['password'] = $request->password;
        session(['register_data' => $registerData]);

        $otp = $this->sendRegisterOtp($registerData['phone']);

        $response = [
            'success' => true,
            'step' => 3,
            'phone' => $registerData['phone'],
        ];

        if (config('app.debug')) {
            $response['dev_otp'] = $otp;
        }

        return response()->json($response);
    }

    /**
     * Resend OTP during registration.
     */
    public function resendOtp(Request $request): JsonResponse
    {
        $registerData = session('register_data');

        if (!$registerData || empty($registerData['phone']) || empty($registerData['password'])) {
            return response()->json(['message' => ___('Session expired. Please start again.')], 422);
        }

        $otp = $this->sendRegisterOtp($registerData['phone']);

        $response = ['success' => true];

        if (config('app.debug')) {
            $response['dev_otp'] = $otp;
        }

        return response()->json($response);
    }

    /**
     * Step 3: verify OTP and create the user account.
     */
    public function verifyOtpAndRegister(Request $request): JsonResponse
    {
        $registerData = session('register_data');

        if (!$registerData || empty($registerData['phone']) || empty($registerData['password'])) {
            return response()->json(['message' => ___('Session expired. Please start again.')], 422);
        }

        $request->validate([
            'otp_code' => ['required', 'string', 'size:6'],
        ]);

        $phone = $registerData['phone'];
        $cachedOtp = Cache::get('register_otp_' . $phone);

        if (!$cachedOtp || $cachedOtp != $request->otp_code) {
            return response()->json([
                'errors' => ['otp_code' => [___('Verification code is invalid or expired.')]],
            ], 422);
        }

        Cache::forget('register_otp_' . $phone);

        $user = $this->createUserFromSession($registerData);

        session()->forget('register_data');

        event(new Registered($user));
        $this->guard()->login($user);

        return response()->json([
            'success' => true,
            'step' => 4,
            'redirect' => $this->redirectPath(),
        ]);
    }

    /**
     * Legacy single-step registration (kept for backwards compatibility).
     */
    public function register(Request $request)
    {
        $phone = normalize_iranian_mobile($request->phone);
        if (!$phone) {
            throw ValidationException::withMessages([
                'phone' => [___('Phone number must be a valid Iranian mobile number.')],
            ]);
        }

        $request->merge(['phone_number' => $phone]);

        Validator::make($request->all(), [
            'username' => ['required', 'alpha_dash', 'min:2', 'max:16', 'unique:user'],
            'phone_number' => ['required', 'string', 'max:20', 'unique:user,phone_number'],
            'password' => ['required', 'string', 'min:6', 'max:20', 'confirmed'],
        ] + validate_recaptcha())
            ->validate();

        $ipInfo = user_ip_info();

        $user = User::create([
            'name' => $request->username,
            'username' => $request->username,
            'phone_number' => $phone,
            'email' => null,
            'password' => Hash::make($request->password),
            'group_id' => config('settings.default_user_plan'),
            'country' => $ipInfo->location->country,
            'country_code' => $ipInfo->location->country_code,
            'permission' => 'owner',
        ]);

        $this->notifyNewUser($user);
        app(SmsCreditService::class)->grantSignupCredits($user);

        event(new Registered($user));
        $this->guard()->login($user);

        if ($request->wantsJson()) {
            return response()->json(['redirect' => $this->redirectPath()]);
        }

        return $this->registered($request, $user) ?: redirect($this->redirectPath());
    }

    public function checkAvailability(Request $request)
    {
        $validator = null;

        if ($request->has('username')) {
            $validator = Validator::make($request->all(), [
                'username' => ['required', 'alpha_dash', 'min:2', 'max:16', 'unique:user'],
            ]);
        }

        if ($request->has('phone')) {
            $phone = normalize_iranian_mobile($request->phone);
            if (!$phone) {
                echo "<span class='status-not-available'>" . ___('Phone number must be a valid Iranian mobile number.') . "</span>";
                return;
            }

            $validator = Validator::make(['phone_number' => $phone], [
                'phone_number' => ['required', 'string', 'max:20', 'unique:user,phone_number'],
            ]);
        }

        if ($request->has('password')) {
            $validator = Validator::make($request->all(), [
                'password' => ['required', 'string', 'min:6'],
            ]);
        }

        if (!$validator) {
            return response('', 400);
        }

        if ($validator->fails()) {
            return response("<span class='status-not-available'> " . $validator->errors()->first() . "</span>");
        }

        return response("<span class='status-available'>" . __('Success') . "</span>");
    }

    protected function sendRegisterOtp(string $phone): int
    {
        $otp = mt_rand(100000, 999999);
        Cache::put('register_otp_' . $phone, $otp, now()->addMinutes(5));

        if (extension_loaded('curl')) {
            try {
                app(SmsService::class)->sendOtp($phone, (string) $otp, "کد تایید ثبت‌نام: $otp");
            } catch (\Throwable $e) {
                // Allow dev environments to proceed without SMS
            }
        }

        return $otp;
    }

    protected function createUserFromSession(array $registerData): User
    {
        $ipInfo = user_ip_info();

        $user = User::create([
            'name' => $registerData['username'],
            'username' => $registerData['username'],
            'phone_number' => $registerData['phone'],
            'email' => null,
            'password' => Hash::make($registerData['password']),
            'group_id' => config('settings.default_user_plan'),
            'country' => $ipInfo->location->country,
            'country_code' => $ipInfo->location->country_code,
            'permission' => 'owner',
        ]);

        $this->notifyNewUser($user);
        app(SmsCreditService::class)->grantSignupCredits($user);

        return $user;
    }

    protected function notifyNewUser(User $user): void
    {
        if ($user->email) {
            $user->sendMail(new UserDetails($user));
        }

        $title = ___(':user_name has registered', ['user_name' => $user->name]);
        create_notification($title, 'new_user', route('admin.users.edit', $user->id));
    }
}
