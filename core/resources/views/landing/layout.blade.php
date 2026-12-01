{{--
    Landing layout — light premium SaaS canvas (Linear / Raycast inspired)
--}}
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">

    @php
        $pageTitle = trim($__env->yieldContent('title'))
            ?: (trim((string) ($settings->site_title ?? '')) ?: 'گارسون | پلتفرم مدیریت عملیات مجموعه');
        $pageDescription = trim($__env->yieldContent('description'))
            ?: (trim((string) ($settings->meta_description ?? '')) ?: 'مدیریت یکپارچه سفارش، تراکنش، تسویه و گزارش‌گیری برای مجموعه‌ها و رستوران‌ها.');
        $pageKeywords = trim((string) ($settings->meta_keywords ?? ''));
        $ogImageFallback = asset('landing/garcon/assets/imgs/pages/bg-img-2.webp');
        $ogImage = trim($__env->yieldContent('og_image')) ?: (
            storage_logo_url($settings->social_share_image ?? null, $ogImageFallback) ?: $ogImageFallback
        );
    @endphp

    <title>{{ $pageTitle }}</title>
    <meta name="description" content="{{ $pageDescription }}">
    @if($pageKeywords !== '')
    <meta name="keywords" content="{{ $pageKeywords }}">
    @endif
    <meta name="robots" content="index, follow">
    <meta name="language" content="fa">
    <meta name="theme-color" content="#f8fafc">

    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ $pageDescription }}">
    <meta property="og:image" content="{{ $ogImage }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:site_name" content="{{ $settings->site_title ?? 'Garcon' }}">

    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $pageTitle }}">
    <meta name="twitter:description" content="{{ $pageDescription }}">
    <meta name="twitter:image" content="{{ $ogImage }}">

    <link rel="canonical" href="{{ url()->current() }}">
    @include('landing.garcon.partials.favicon')
    <link rel="stylesheet" href="{{ asset('assets/global/css/font.css') }}">

    @vite(['resources/css/landing.css', 'resources/js/landing-toast.js', 'resources/js/landing-footer-form.js'])

    @stack('head')
</head>
<body class="min-h-screen bg-slate-50 font-sans text-slate-900 antialiased">

    <a href="#main-content"
       class="sr-only focus:not-sr-only focus:absolute focus:start-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-brand-600 focus:px-4 focus:py-2 focus:text-white">
        رفتن به محتوای اصلی
    </a>

    {{-- Fixed premium ambient background (Linear / Raycast style) --}}
    <div class="landing-ambient pointer-events-none fixed inset-0 z-0 overflow-hidden bg-slate-50"
         aria-hidden="true">
        <div class="landing-ambient__grid absolute inset-0"></div>
        <div class="landing-ambient__orb landing-ambient__orb--hero"></div>
        <div class="landing-ambient__orb landing-ambient__orb--edge"></div>
        <div class="landing-ambient__orb landing-ambient__orb--accent"></div>
        <div class="landing-ambient__vignette absolute inset-0"></div>
    </div>

    <div class="landing-shell relative z-[1] flex min-h-screen flex-col">

        <header class="landing-header fixed inset-x-0 top-0 z-50">
            <div class="landing-header__inner">
                <div class="landing-header__start">
                    <a href="{{ route('home') }}" class="landing-header__brand">
                        <img
                            src="{{ asset('storage/logo/'.$settings->site_logo) }}"
                            alt="گارسون"
                            class="landing-header__logo"
                        />
                    </a>

                    <nav class="landing-header__nav" aria-label="ناوبری">
                        <a href="{{ route('home') }}" class="landing-header__link{{ request()->routeIs('home') ? ' landing-header__link--active' : '' }}">خانه</a>
                        <a href="{{ route('blog.index') }}" class="landing-header__link{{ request()->routeIs('blog.*') ? ' landing-header__link--active' : '' }}">مجله</a>
                        <a href="{{ route('contact') }}" class="landing-header__link{{ request()->routeIs('contact') ? ' landing-header__link--active' : '' }}">ارتباط با ما</a>
                    </nav>
                </div>

                <a href="{{ route('login') }}" class="landing-header__cta">
                    <span>ورود به حساب</span>
                    <svg class="landing-header__cta-icon" width="14" height="14" viewBox="0 0 14 14" fill="none" aria-hidden="true">
                        <path d="M8.5 3.5 5 7 8.5 10.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </a>
            </div>
        </header>

        <main id="main-content" class="flex-1">
            @yield('content')
        </main>

        <footer class="landing-footer">
            <div class="landing-footer__inner">
                <div class="landing-footer__box">
                    <div class="landing-footer__grid">
                        <div class="landing-footer__story">
                            <span class="landing-footer__eyebrow">
                                <span class="landing-footer__eyebrow-dot" aria-hidden="true"></span>
                                درخواست دمو یا مشاوره
                            </span>

                            <h2 class="landing-footer__title">
                                تاثیر ما را روی فرآیند واقعی مجموعه‌تان ببینید
                            </h2>

                            <p class="landing-footer__text">
                                شماره تماس: <span dir="ltr">{{ $settings->contact_phone ?? '---' }}</span>
                            </p>

                            <div class="landing-footer__free-badge">
                                <span class="landing-footer__free-icon" aria-hidden="true">
                                    <svg width="18" height="18" viewBox="0 0 18 18" fill="none">
                                        <path d="M9 2.5 14.5 5.5v4.1c0 3.1-2.3 5.4-5.5 5.9-3.2-.5-5.5-2.8-5.5-5.9V5.5L9 2.5z" stroke="currentColor" stroke-width="1.35" stroke-linejoin="round"/>
                                        <path d="M6.4 9.1 8.1 10.8 11.8 7.2" stroke="currentColor" stroke-width="1.45" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                </span>
                                نصب، راه‌اندازی و استقرار اولیه مثل دمو رایگان است.
                            </div>
                        </div>

                        <form class="landing-footer__form-card"
                              method="post"
                              action="{{ route('contact.send') }}"
                              data-footer-demo-form>
                            @csrf
                            <input type="hidden" name="subject" value="درخواست دمو و مشاوره" data-footer-demo-subject>
                            <input type="hidden" name="plan_id" value="" data-footer-demo-plan-id>
                            <input type="hidden" name="plan_name" value="" data-footer-demo-plan-name>

                            <div class="landing-footer__form-head">
                                <span class="landing-footer__form-icon" aria-hidden="true">
                                    <svg width="20" height="20" viewBox="0 0 20 20" fill="none">
                                        <path d="M4 5.5h12v9H4z" stroke="currentColor" stroke-width="1.35" stroke-linejoin="round"/>
                                        <path d="M6.5 8.3 10 10.7l3.5-2.4" stroke="currentColor" stroke-width="1.35" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                </span>
                                <div>
                                    <h3 class="landing-footer__form-title">شروع گفت‌وگو</h3>
                                    <p class="landing-footer__form-desc">اطلاعات را بفرستید؛ ما با شما هماهنگ می‌شیم.</p>
                                    <p class="landing-footer__form-desc" data-footer-demo-plan-hint hidden></p>
                                </div>
                            </div>

                            <div class="landing-footer__fields">
                                <input type="hidden" name="message" value="درخواست تماس برای دمو و مشاوره" data-footer-demo-message>

                                <div class="landing-footer__field">
                                    <label for="footer-demo-name" class="landing-footer__label">نام و نام خانوادگی</label>
                                    <input id="footer-demo-name"
                                           name="name"
                                           type="text"
                                           class="landing-footer__input @error('name') landing-footer__input--error @enderror"
                                           value="{{ old('name') }}"
                                           placeholder="مثلاً علی رضایی"
                                           autocomplete="name"
                                           required
                                           data-footer-demo-name>
                                    @error('name')
                                        <span class="landing-footer__error">{{ $message }}</span>
                                    @enderror
                                </div>

                                <div class="landing-footer__field">
                                    <label for="footer-demo-phone" class="landing-footer__label">شماره همراه</label>
                                    <input id="footer-demo-phone"
                                           name="phone"
                                           type="tel"
                                           class="landing-footer__input @error('phone') landing-footer__input--error @enderror"
                                           value="{{ old('phone') }}"
                                           placeholder="09123456789"
                                           dir="ltr"
                                           inputmode="numeric"
                                           autocomplete="tel"
                                           pattern="(?:\+98|0098|98|0)?9\d{9}"
                                           title="شماره همراه را معتبر وارد کنید."
                                           required
                                           data-footer-demo-phone>
                                    @error('phone')
                                        <span class="landing-footer__error">{{ $message }}</span>
                                    @enderror
                                </div>

                                <div class="landing-footer__field landing-footer__field--full">
                                    {!! display_captcha() !!}
                                    @error('message')
                                        <span class="landing-footer__error">{{ $message }}</span>
                                    @enderror
                                    @error('g-recaptcha-response')
                                        <span class="landing-footer__error">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>

                            <button type="submit" class="landing-footer__submit" data-footer-demo-submit>
                                <span>ثبت درخواست تماس</span>
                                <svg width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                                    <path d="M13.5 8H2.5M7 4.5 3.5 8 7 11.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            </button>
                        </form>
                    </div>
                </div>

                <div class="landing-footer__copyright">
                    <span>© {{ jdate()->format('Y') }} {{ $settings->site_title ?? 'گارسون' }}</span>
                    <span class="landing-footer__copyright-sep" aria-hidden="true">·</span>
                    <a href="{{ route('privacy.policy') }}">حریم خصوصی</a>
                    <span class="landing-footer__copyright-sep" aria-hidden="true">·</span>
                    <a href="{{ route('cookie.policy') }}">سیاست کوکی‌ها</a>
                    <span class="landing-footer__copyright-sep" aria-hidden="true">·</span>
                    <a href="{{ route('contact') }}">تماس با ما</a>
                </div>
            </div>
        </footer>
    </div>

    <div id="landing-toast-root" class="landing-toast-root" aria-live="polite" aria-atomic="true"></div>

    @stack('scripts')
    {!! google_captcha() !!}

    @if(session('quick_alert_message'))
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                window.landingToast?.show(
                    @json(session('quick_alert_message')),
                    @json(session('quick_alert_type', 'success'))
                );
            });
        </script>
    @endif
</body>
</html>
