<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Foundation\Auth\ResetsPasswords;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

class ResetPasswordController extends Controller
{
    use ResetsPasswords;

    /**
     * Where to redirect users after resetting their password.
     */
    public function redirectTo(): string
    {
        $user = auth()->user();

        if ($user->isSalesRep()) {
            return route('sales-rep.dashboard');
        }
        if ($user->isAdmin()) {
            return route('admin.dashboard');
        }

        return route('dashboard');
    }

    /**
     * Constructor
     */
    public function __construct()
    {
        $this->activeTheme = active_theme();
    }

    /**
     * Display the password reset view.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\View\View
     */
    public function showResetForm(Request $request)
    {
        if (!session('password_reset_verified') || !session('password_reset_phone')) {
            return redirect()->route('password.request');
        }

        return view($this->activeTheme.'auth.passwords.reset', [
            'phone' => session('password_reset_phone'),
        ]);
    }

    /**
     * Reset the given user's password using phone-based OTP verification.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function reset(Request $request)
    {
        $request->validate([
            'phone' => 'required|string|max:20',
            'password' => ['required', 'confirmed', 'string', 'min:6', 'max:20'],
        ] + validate_recaptcha());

        $phone = $request->phone;
        if ($phone !== session('password_reset_phone') || !session('password_reset_verified')) {
            return redirect()->route('password.request');
        }

        $user = User::where('phone_number', $phone)->first();
        if (!$user) {
            return back()->withErrors(['phone' => ___('Unable to find user with this phone number.')]);
        }

        $user->password = Hash::make($request->password);
        $user->save();

        Cache::forget('password_reset_' . $phone);
        session()->forget(['password_reset_phone', 'password_reset_verified']);

        auth()->login($user);

        if ($request->wantsJson()) {
            return response()->json(['redirect' => $this->redirectPath()]);
        }

        return redirect($this->redirectPath())->with('status', ___('Your password has been reset successfully.'));
    }
}
