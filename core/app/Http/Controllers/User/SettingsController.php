<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Country;
use App\Models\Transaction;
use App\Models\User;
use App\Models\UserOption;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;
use Session;

class SettingsController extends Controller
{
    /**
     * Constructor
     */
    public function __construct()
    {
        $this->activeTheme = active_theme();
    }

    /**
     * Display the page
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function index()
    {
        $user = request()->user();
        $userOptions = user_options($user->id);
        $countries = Country::select('code', 'name')->orderBy('name')->get();

        return Inertia::render('User/Settings', [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'username' => $user->username,
                'email' => $user->email,
                'image' => $user->image,
                'image_url' => asset('storage/profile/' . $user->image),
            ],
            'user_options' => [
                'billing_details_type' => $userOptions->billing_details_type ?? 'personal',
                'billing_tax_id' => $userOptions->billing_tax_id ?? '',
                'billing_name' => $userOptions->billing_name ?? '',
                'billing_address' => $userOptions->billing_address ?? '',
                'billing_city' => $userOptions->billing_city ?? '',
                'billing_state' => $userOptions->billing_state ?? '',
                'billing_zipcode' => $userOptions->billing_zipcode ?? '',
                'billing_country' => $userOptions->billing_country ?? '',
            ],
            'countries' => $countries,
            'invoice_tax_label' => config('settings.invoice_admin_tax_type') ?: ___('Tax ID'),
            'labels' => [
                'title' => 'تنظیمات حساب کاربری',
                'subtitle' => 'اطلاعات حساب و جزئیات صورتحساب خود را مدیریت کنید.',
            ],
        ]);
    }

    /**
     * Edit user details
     *
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse|void
     */
    public function editProfile(Request $request)
    {
        // اعتبارسنجی داده‌ها
        Validator::make($request->all(), [
            'avatar' => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:2048'],
            'email' => ['required', 'string', 'email', 'max:100', 'unique:user,email,' . request()->user()->id],
            'current_password' => ['required', 'string'], // رمز عبور فعلی
            'confirm_password' => ['required'], // تأیید رمز عبور
        ])->validate();

        // بررسی صحت رمز عبور فعلی
        if (!Hash::check($request->current_password, $request->user()->password)) {
            return back()->withErrors([
                'current_password' => __('validation.current_password_error'), // پیام خطای رمز عبور
            ]);
        }

        // اگر تایید رمز عبور با رمز عبور فعلی برابر نباشد
        if ($request->current_password !== $request->confirm_password) {
            return back()->withErrors([
                'confirm_password' => __('validation.confirm_password_error'), // پیام خطای تایید رمز عبور
            ]);
        }

        // انجام تغییرات پروفایل و ذخیره تصویر پروفایل
        if ($request->hasFile('avatar')) {
            if (request()->user()->image == 'default_user.png') {
                $image = image_upload($request->file('avatar'), 'storage/profile/', '150x150');
                image_upload($request->file('avatar'), 'storage/profile/', '60x60', 'small_' . $image);
            } else {
                $image = image_upload($request->file('avatar'), 'storage/profile/', '150x150', null, request()->user()->image);
                $image = image_upload($request->file('avatar'), 'storage/profile/', '60x60', 'small_' . $image, 'small_' . request()->user()->image);
            }
        } else {
            $image = request()->user()->image;
        }

        // بررسی تغییر ایمیل
        $verify = request()->user()->email != $request->email;

        // ذخیره تغییرات ایمیل و تصویر پروفایل
        request()->user()->email = $request->email;
        request()->user()->image = $image;

        // ذخیره تغییرات
        $update = $request->user()->save();
        if ($update) {
            if ($verify) {
                // در صورتی که ایمیل تغییر کرده باشد، ایمیل باید تایید نشده باشد
                request()->user()->forceFill(['email_verified_at' => null])->save();
                request()->user()->sendEmailVerificationNotification();
            }

            quick_alert_success(__('validation.profile_updated_successfully')); // پیام موفقیت
            return back();
        }
    }

    /**
     * Edit billing details
     *
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse|void
     */
    public function editBilling(Request $request)
    {
        $request->validateWithBag('billing', [
            'billing_details_type' => ['required'],
            'billing_name' => ['required'],
            'billing_address' => ['required'],
            'billing_city' => ['required'],
            'billing_state' => ['required'],
            'billing_zipcode' => ['required'],
            'billing_country' => ['required', 'string', 'exists:countries,code'],
        ]);

        $requestData = $request->except('submit', '_token');
        foreach ($requestData as $key => $value) {
            UserOption::updateUserOption($request->user()->id, $key, $value);
        }
        $country = Country::where('code', $request->billing_country)->first();
        $request->user()->update([
            'country_code' => $request->billing_country,
            'country' => $country->name,
        ]);

        quick_alert_success(___('Updated Successfully'));
        return back();
    }
}
