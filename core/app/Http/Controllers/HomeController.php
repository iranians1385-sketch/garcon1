<?php

namespace App\Http\Controllers;

use App;
use App\Models\Blog;
use App\Models\Faq;
use App\Models\Language;
use App\Models\Page;
use App\Models\Plan;
use App\Models\Testimonial;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;
use Session;
use Validator;

class HomeController extends Controller
{
    /**
     * Constructor
     */
    public function __construct()
    {
        $this->activeTheme = active_theme();
    }

    /**
     * Display the home page
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function index()
    {
        // Only redirect when the setting is explicitly enabled (1).
        if ((int) config('settings.disable_landing_page') === 1) {
            return redirect()->route('login');
        }
        /* Redirect to dashboard if user login */
        if (auth()->check()) {
            return redirect()->route('dashboard');
        }

        /* Whatsapp Ordering Plugin */
        if (is_plugin_enabled('quickorder') && config('settings.quickorder_homepage_enable')) {
            $testimonials = Testimonial::limit(10)->get();
            $blogArticles = Blog::with('user')->where('status', 'publish')->limit(3)->get();
            $faqs = Faq::where('active', 1)->where(
                function ($query) {
                    $query->where('translation_lang', get_lang())
                        ->orWhereNull('translation_lang');
                }
            )->limit(10)->get();

            $plans = Plan::where('status', 1)->get();
            $total_monthly = $plans->sum('monthly_price');
            $total_annual = $plans->sum('annual_price');
            $total_lifetime = $plans->sum('lifetime_price');

            $free_plan = config('settings.free_membership_plan');
            $trial_plan = config('settings.trial_membership_plan');

            return view('quickorder::home')->with(compact(
                'testimonials',
                'faqs',
                'blogArticles',
                'plans',
                'total_monthly',
                'total_annual',
                'total_lifetime',
                'free_plan',
                'trial_plan'));
        }

        $plans = Plan::where('status', 1)->orderBy('position')->get();
        $cheapestPlan = $plans->filter(fn ($plan) => (float) $plan->monthly_price > 0)->sortBy('monthly_price')->first();

        $landingBlogs = Blog::with(['user', 'categories'])
            ->where('status', 'publish')
            ->orderByDesc('id')
            ->limit(4)
            ->get();

        return view('landing.garcon', compact('plans', 'cheapestPlan', 'landingBlogs'));
    }

    /**
     * Display the pricing page
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function pricing()
    {
        $plans = Plan::where('status', 1)->orderBy('position')->get();
        $free_plan = config('settings.free_membership_plan');
        $trial_plan = config('settings.trial_membership_plan');

        return view('landing.pricing', compact('plans', 'free_plan', 'trial_plan'));
    }

    /**
     * Digital menu money page (SSR / SEO)
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function digitalMenu()
    {
        return view('landing.digital-menu');
    }

    /**
     * Online ordering money page (SSR / SEO)
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function onlineOrdering()
    {
        return view('landing.online-ordering');
    }

    /**
     * Display the faq page
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function faqs()
    {
        abort_if(!config('settings.enable_faqs'), 404);

        $faqs = Faq::where('active', 1)->where(
            function ($query) {
                $query->where('translation_lang', get_lang())
                    ->orWhereNull('translation_lang');
            }
        )->paginate(20);
        return view($this->activeTheme.'.home.faqs', compact('faqs'));
    }

    /**
     * Display the testimonials page
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function testimonials()
    {
        abort_if(!config('settings.testimonials_enable'), 404);

        $testimonials = Testimonial::paginate(21);
        return view($this->activeTheme.'.home.testimonials', compact('testimonials'));
    }

    /**
     * Display the static page
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function page($slug)
    {
        $page = Page::where('slug', $slug)
            ->where('active', 1)
            ->where(
                function ($query) {
                    $query->where('translation_lang', get_lang())
                        ->orWhereNull('translation_lang');
                }
            )->firstOrFail();

        abort_if($page->type == 1 && !auth()->check(), 404);

        return view($this->activeTheme.'.home.page', compact('page'));
    }

    /**
     * Display the contact page
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function contact()
    {
        return view('landing.contact');
    }

    /**
     * Display the cookie policy page
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function cookiePolicy()
    {
        return view('landing.cookie-policy');
    }

    /**
     * Display the privacy policy page
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function privacyPolicy()
    {
        return view('landing.privacy-policy');
    }

    /**
     * Handle contact / demo consultation requests
     */
    public function contactSend(Request $request)
    {
        $request->merge([
            'phone' => to_english_digits($request->input('phone')),
            'name' => trim((string) $request->input('name', '')),
            'subject' => trim((string) $request->input('subject', '')),
            'message' => trim((string) $request->input('message', '')),
        ]);

        $request->validate([
                'name' => ['nullable', 'string', 'max:255'],
                'phone' => [
                    'required',
                    'string',
                    'max:20',
                    function ($attribute, $value, $fail) {
                        if (!is_valid_iranian_mobile($value)) {
                            $fail(___('phone_number_must_be_a_valid_iranian_mobile_number'));
                        }
                    },
                ],
                'subject' => ['required', 'string', 'max:255'],
                'message' => ['nullable', 'string'],
                'plan_id' => ['nullable', 'integer', 'exists:plans,id'],
                'plan_name' => ['nullable', 'string', 'max:255'],
                'source' => ['nullable', 'string', 'max:50', Rule::in(App\Models\DemoRequest::allowedSources())],
            ] + validate_recaptcha());

        try {
            $phone = normalize_iranian_mobile($request->phone);
            $name = $request->name !== '' ? $request->name : 'مهمان';
            $requestKey = 'landing_demo_request:'.sha1($phone);

            if (Cache::has($requestKey)) {
                $message = 'با این شماره قبلاً درخواست ثبت شده است. هر شماره فقط هر ۷ روز یک‌بار می‌تواند درخواست دمو ثبت کند.';

                if ($request->expectsJson()) {
                    return response()->json([
                        'message' => $message,
                    ], 429);
                }

                quick_alert_error($message);
                return back();
            }

            $plan = null;
            if ($request->filled('plan_id')) {
                $plan = Plan::where('status', 1)->find($request->plan_id);
            }

            $planName = $plan
                ? (!empty($plan->translations->{get_lang()}->name) ? $plan->translations->{get_lang()}->name : $plan->name)
                : ($request->plan_name ?: null);

            $messageBody = $request->message !== ''
                ? $request->message
                : ('درخواست تماس — موضوع: '.$request->subject);
            if ($planName && !str_contains($messageBody, $planName)) {
                $messageBody .= "\n\nپلن انتخابی: {$planName}";
            }

            $source = $request->input('source', App\Models\DemoRequest::SOURCE_LANDING);
            if (! in_array($source, App\Models\DemoRequest::allowedSources(), true)) {
                $source = App\Models\DemoRequest::SOURCE_LANDING;
            }

            App\Models\DemoRequest::create([
                'name' => $name,
                'phone' => $phone,
                'subject' => $request->subject,
                'message' => $messageBody,
                'plan_id' => $plan?->id,
                'plan_name' => $planName,
                'source' => $source,
                'status' => App\Models\DemoRequest::STATUS_NEW,
                'ip' => $request->ip(),
            ]);

            if (config('settings.contact_email')) {
                $short_codes = [
                    '{SITE_TITLE}' => config('settings.site_title'),
                    '{SITE_URL}' => route('home'),
                    '{NAME}' => $name,
                    '{PHONE}' => $phone,
                    '{EMAIL}' => $phone,
                    '{CONTACT_SUBJECT}' => $request->subject.($planName ? " — پلن {$planName}" : ''),
                    '{MESSAGE}' => nl2br($messageBody),
                ];

                $subject = str_replace(array_keys($short_codes), array_values($short_codes),
                    config('settings.email_sub_contact'));
                $msg = str_replace(array_keys($short_codes), array_values($short_codes),
                    config('settings.email_message_contact'));

                try {
                    \Mail::send([], [], function ($message) use ($msg, $subject) {
                        $message->to(config('settings.contact_email'))
                            ->from(env('MAIL_FROM_ADDRESS'), env('MAIL_FROM_NAME'))
                            ->subject($subject)
                            ->html($msg);
                    });
                } catch (\Exception $mailException) {
                    report($mailException);
                }
            }

            quick_alert_success(___('Thank you for contacting us.'));
            Cache::put($requestKey, true, Carbon::now()->addWeek());

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'درخواست شما ثبت شد؛ به‌زودی برای دمو و مشاوره با شما تماس می‌گیریم.',
                ]);
            }

            return back();

        } catch (\Exception $e) {
            report($e);

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'ارسال درخواست انجام نشد. لطفاً چند لحظه دیگر دوباره تلاش کنید.',
                ], 500);
            }

            quick_alert_error(___('Email sending failed, please try again.'));
            return back();
        }
    }

    /**
     * Display the feedback page
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function feedback()
    {
        return view($this->activeTheme.'.home.feedback');
    }

    /**
     * Handle contact requests
     */
    public function feedbackSend(Request $request)
    {
        if (!config('settings.contact_email')) {
            quick_alert_error(___('Email sending is disabled.'));
            return back();
        }

        $request->validate([
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'max:255'],
                'subject' => ['required', 'string', 'max:255'],
                'message' => ['required', 'string'],
            ] + validate_recaptcha());

        try {
            $name = $request->name;
            $email = $request->email;
            $phone = $request->phone;

            $short_codes = [
                '{SITE_TITLE}' => config('settings.site_title'),
                '{SITE_URL}' => route('home'),
                '{NAME}' => $name,
                '{EMAIL}' => $email,
                '{PHONE}' => $phone,
                '{FEEDBACK_SUBJECT}' => $request->subject,
                '{MESSAGE}' => nl2br($request->message),
            ];

            $subject = str_replace(array_keys($short_codes), array_values($short_codes),
                config('settings.email_sub_feedback'));
            $msg = str_replace(array_keys($short_codes), array_values($short_codes),
                config('settings.email_message_feedback'));

            \Mail::send([], [], function ($message) use ($msg, $email, $subject, $name) {
                $message->to(config('settings.contact_email'))
                    ->from(env('MAIL_FROM_ADDRESS'), env('MAIL_FROM_NAME'))
                    ->replyTo($email)
                    ->subject($subject)
                    ->html($msg);
            });

            quick_alert_success(___('Thank you for your feedback.'));
            return back();

        } catch (\Exception$e) {
            quick_alert_error(___('Email sending failed, please try again.'));
            return back();
        }
    }

    /**
     * Handle newsletter requests
     */
    public function newsletter(Request $request)
    {
        $request->validate([
            'email' => ['required', 'email', 'max:255', 'unique:subscriber']
        ]);

        App\Models\Subscriber::create([
            'email' => $request->email,
            'joined' => Carbon::now()
        ]);

        $result = array(
            'success' => true
        );
        return response()->json($result, 200);
    }

    /**
     * Change the language
     *
     * @param $code
     * @return \Illuminate\Http\RedirectResponse
     */
    public function localize($code)
    {
        $language = Language::where('code', $code)->firstOrFail();
        App::setLocale($language->code);
        Session::forget('locale');
        Session::put('locale', $language->code);

        return redirect()->back();
    }

    /**
     * Refresh CSRF token
     * Used to get a fresh CSRF token when session expires
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function refreshCsrfToken(Request $request)
    {
        // grokbot9: keep token – regenerating here invalidated the token of every other open tab (419 ping-pong).
        // Reading the session also slides its expiry, so this endpoint doubles as a keep-alive.
        $request->session()->token() ?: $request->session()->regenerateToken();
        
        return response()->json([
            'success' => true,
            'csrf_token' => csrf_token(),
            'message' => 'CSRF token refreshed successfully'
        ]);
    }
}
