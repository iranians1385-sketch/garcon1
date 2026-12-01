<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="rtl" data-bs-theme="dark">
<head>
    @php
        $garconDefaultTitle = 'گارسون | نرم‌افزار مدیریت رستوران و منوی دیجیتال';
        $garconDefaultDescription = 'گارسون — نرم‌افزار یکپارچه مدیریت کافه و رستوران با منوی دیجیتال، سفارش‌گیری، کنترل میز، حسابداری و مدیریت کارکنان.';
        $pageTitle = trim($__env->yieldContent('title'))
            ?: $garconDefaultTitle;
        $pageDescription = trim($__env->yieldContent('description'))
            ?: (trim((string) ($settings->meta_description ?? '')) ?: $garconDefaultDescription);
        $pageKeywords = trim($__env->yieldContent('keywords'))
            ?: trim((string) ($settings->meta_keywords ?? ''));
        $siteName = 'گارسون';
        $pageRobots = trim($__env->yieldContent('robots')) ?: 'index, follow';
        $ogType = trim($__env->yieldContent('og_type')) ?: 'website';
        $canonicalUrl = trim($__env->yieldContent('canonical')) ?: url()->current();

        $ogImageFallback = asset('landing/garcon/assets/imgs/pages/bg-img-2.webp');
        $ogImage = trim($__env->yieldContent('og_image')) ?: (
            storage_logo_url($settings->social_share_image ?? null, $ogImageFallback) ?: $ogImageFallback
        );
        $contactPhone = trim((string) (@$settings->contact_phone ?: ''));
        $contactEmail = trim((string) (@$settings->contact_email ?: ''));
        $contactPhoneHref = $contactPhone !== '' ? preg_replace('/[^\d+]/', '', $contactPhone) : '';
        $favicon = garcon_brand_favicon_url(96);
        // Organization logo must stay square for Google; do not use non-square site_logo here.
        $logoUrl = garcon_brand_favicon_url(512);
        $garconUseSlimCss = request()->boolean('garcon_slim_css');
        $garconMainCss = $garconUseSlimCss
            ? 'landing/garcon/assets/css/main-garcon.css'
            : 'landing/garcon/assets/css/main.css';
        $garconMainCssVer = '20260808b';
        $defaultLocale = config('app.locale', 'fa');
    @endphp

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta http-equiv="x-ua-compatible" content="ie=edge">
    <meta name="description" content="{{ $pageDescription }}">
    @if($pageKeywords !== '')
    <meta name="keywords" content="{{ $pageKeywords }}">
    @endif
    <meta name="robots" content="{{ $pageRobots }}">
    <meta name="language" content="{{ app()->getLocale() }}">
    <meta name="author" content="{{ $siteName }}">
    <meta name="theme-color" content="#0b0b0c" media="(prefers-color-scheme: dark)">
    <meta name="theme-color" content="#fefefe" media="(prefers-color-scheme: light)">
    <title>{{ $pageTitle }}</title>
    <link rel="canonical" href="{{ $canonicalUrl }}">

    <link rel="alternate" hreflang="x-default" href="{{ lang_url($defaultLocale) }}">
    @if(!empty($languages) && config('settings.include_language_code'))
        @foreach ($languages as $language)
            <link rel="alternate" hreflang="{{ $language->code }}" href="{{ lang_url($language->code) }}">
        @endforeach
    @endif

    <meta property="og:type" content="{{ $ogType }}">
    <meta property="og:locale" content="{{ str_replace('-', '_', app()->getLocale()) === 'fa' ? 'fa_IR' : str_replace('-', '_', app()->getLocale()) }}">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ $pageDescription }}">
    <meta property="og:image" content="{{ $ogImage }}">
    <meta property="og:image:alt" content="{{ $siteName }} — نرم‌افزار مدیریت رستوران و منوی دیجیتال">
    <meta property="og:url" content="{{ $canonicalUrl }}">
    <meta property="og:site_name" content="{{ $siteName }}">
    @stack('og_extra')

    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $pageTitle }}">
    <meta name="twitter:description" content="{{ $pageDescription }}">
    <meta name="twitter:image" content="{{ $ogImage }}">
    <meta name="twitter:image:alt" content="{{ $siteName }} — نرم‌افزار مدیریت رستوران و منوی دیجیتال">

    @if (!empty($settings->external_code))
    {!! trim($settings->external_code) !!}
    @endif

    @include('landing.garcon.partials.favicon')

    @include('landing.garcon.partials.theme-boot')

    <link rel="preload" href="{{ asset('landing/garcon/assets/fonts/bbc-reight-qalam/normal/bbc-reight-qalam-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ asset('landing/garcon/assets/fonts/bbc-reight-qalam/bold/bbc-reight-qalam-bold.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ asset('landing/garcon/assets/fonts/iran-sans/normal/iran-sans-normal.woff2') }}" as="font" type="font/woff2" crossorigin>

    <link rel="stylesheet" href="{{ asset('landing/garcon/assets/css/vendors/bootstrap.rtl.min.css') }}">
    <link rel="stylesheet" href="{{ asset('landing/garcon/assets/css/vendors/spacing.css') }}">
    <link rel="stylesheet" href="{{ asset($garconMainCss) }}?v={{ $garconMainCssVer }}">
    <link rel="stylesheet" href="{{ asset('landing/garcon/assets/css/persian-fonts.css') }}?v=20260808a">
    <link rel="stylesheet" href="{{ asset('landing/garcon/assets/css/custom-rtl.css') }}?v=20260914b">
    <link rel="stylesheet" href="{{ asset('landing/garcon/assets/css/garcon-brand.css') }}?v=20260910a">
    <link rel="stylesheet" href="{{ asset('landing/garcon/assets/css/garcon-legal.css') }}?v=20260914c">
    <link rel="stylesheet" href="{{ asset('landing/garcon/assets/css/garcon-contact.css') }}?v=20260914c">

    @stack('head')
    
    <script type="application/ld+json">
        {!! json_encode([
            '@context' => 'https://schema.org',
            '@graph' => array_values(array_filter([
                [
                    '@type' => 'Organization',
                    'name' => $siteName,
                    'url' => url('/'),
                    'logo' => [
                        '@type' => 'ImageObject',
                        'url' => $logoUrl,
                        'width' => 512,
                        'height' => 512,
                    ],
                    'description' => $pageDescription,
                ],
                [
                    '@type' => 'WebPage',
                    '@id' => $canonicalUrl . '#webpage',
                    'url' => $canonicalUrl,
                    'name' => $pageTitle,
                    'description' => $pageDescription,
                    'inLanguage' => app()->getLocale(),
                    'isPartOf' => [
                        '@type' => 'WebSite',
                        'name' => $siteName,
                        'url' => url('/'),
                    ],
                ],
            ])),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}
    </script>

    <style>
      .garcon-skip-link{position:absolute;inset-inline-start:1rem;top:1rem;z-index:100000;padding:.75rem 1rem;border-radius:.5rem;background:#111;color:#fff;text-decoration:none;transform:translateY(-160%);transition:transform .2s ease}
      .garcon-skip-link:focus,.garcon-skip-link:focus-visible{transform:translateY(0);outline:2px solid #fff;outline-offset:2px}
    </style>
    @stack('jsonld')
</head>
<body class="garcon-page-body">
    <a class="garcon-skip-link" href="#garcon-page-content">رفتن به محتوای اصلی</a>
    <div class="garcon-page-shell">
        <div class="garcon-page-glow" aria-hidden="true"></div>


        @include('landing.garcon.partials.header', ['garconHeaderContext' => 'page'])

        <div class="at-offcanvas-area">
            <div class="at-offcanvas" id="garcon-offcanvas-panel" role="dialog" aria-modal="true" aria-label="منوی گارسون">
                <div class="at-offcanvas-top d-flex align-items-center justify-content-between">
                    <div class="at-offcanvas-logo">
                        <a href="{{ route('home') }}">
                            @include('landing.garcon.partials.brand-logo')
                            <p class="h6 fw-700 fz-24 mb-0">گارسون</p>
                        </a>
                    </div>
                    <div class="at-offcanvas-close-btn permium">
                        <button class="close-btn" type="button" aria-label="بستن منو">
                            <svg width="37" height="38" viewBox="0 0 37 38" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                <path d="M9.19141 9.80762L27.5762 28.1924" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                <path d="M9.19141 28.1924L27.5762 9.80761" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                        </button>
                    </div>
                </div>
                <div class="at-offcanvas-menu d-xl-none pb-50">
                    <nav></nav>
                </div>
                <div class="at-offcanvas-contact">
                    <p class="h5 at-offcanvas-title sm mb-0">تماس با ما</p>
                    <ul>
                        @if($contactPhone !== '')
                            <li><a class="fz-font-lg" href="tel:{{ $contactPhoneHref }}" dir="ltr">{{ $contactPhone }}</a></li>
                        @endif
                        @if($contactEmail !== '')
                            <li><a class="fz-font-lg" href="mailto:{{ $contactEmail }}">{{ $contactEmail }}</a></li>
                        @endif
                        <li>
                            <a class="fz-font-lg" href="{{ route('login') }}">ورود به گارسون</a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
        <div class="body-overlay"></div>

        <main id="garcon-page-content" class="garcon-page-main" tabindex="-1">
            @yield('content')
        </main>

        <footer class="garcon-page-footer">
            <div class="container">
                <div class="garcon-page-footer__inner">
                    <span>© {{ jdate()->format('Y') }} {{ $siteName }}</span>
                                <ul class="garcon-page-footer__links">
                        <li>
                            <a href="{{ route('digital-menu') }}" @class(['is-active' => request()->routeIs('digital-menu')])>
                                منوی دیجیتال
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('online-ordering') }}" @class(['is-active' => request()->routeIs('online-ordering')])>
                                سفارش آنلاین
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('pricing') }}" @class(['is-active' => request()->routeIs('pricing')])>
                                تعرفه
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('privacy.policy') }}" @class(['is-active' => request()->routeIs('privacy.policy')])>
                                حریم خصوصی
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('cookie.policy') }}" @class(['is-active' => request()->routeIs('cookie.policy')])>
                                سیاست کوکی‌ها
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('contact') }}">تماس با ما</a>
                        </li>
                        <li>
                            <a href="{{ route('home') }}">خانه</a>
                        </li>
                    </ul>
                </div>
            </div>
        </footer>
    </div>

    <style>
      .garcon-skip-link{position:absolute;inset-inline-start:1rem;top:1rem;z-index:100000;padding:.75rem 1rem;border-radius:.5rem;background:#111;color:#fff;text-decoration:none;transform:translateY(-160%);transition:transform .2s ease}
      .garcon-skip-link:focus,.garcon-skip-link:focus-visible{transform:translateY(0);outline:2px solid #fff;outline-offset:2px}
    </style>

    <script defer src="{{ asset('landing/garcon/assets/js/vendors/color-modes.js') }}?v=20260914a"></script>
    <script defer src="{{ asset('landing/garcon/assets/js/vendors/jquery-3.7.1.min.js') }}"></script>
    <script defer src="{{ asset('landing/garcon/assets/js/vendors/bootstrap.min.js') }}"></script>
    <script defer src="{{ asset('landing/garcon/assets/js/main.js') }}?v=20260910a"></script>
    <script defer src="{{ asset('landing/garcon/assets/js/garcon-legal.js') }}?v=20260914c"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (document.querySelector('.at-offcanvas-2-area')) {
                return;
            }

            document.querySelectorAll('.hamburger-open-btn').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    document.querySelector('.at-offcanvas')?.classList.add('opened');
                    document.querySelector('.body-overlay')?.classList.add('apply');
                    btn.setAttribute('aria-expanded', 'true');
                });
            });
        });
    </script>

    <div id="landing-toast-root" class="landing-toast-root" aria-live="polite" aria-atomic="true"></div>
    <style>
      .landing-toast-root{position:fixed;inset-inline-end:1rem;bottom:1rem;z-index:99999;display:flex;flex-direction:column;gap:.75rem;pointer-events:none}
      .landing-toast{pointer-events:auto;min-width:260px;max-width:360px;padding:0;border-radius:14px;background:rgba(20,20,22,.92);color:#fff;backdrop-filter:blur(12px);box-shadow:0 12px 40px rgba(0,0,0,.35);opacity:0;transform:translateY(10px);transition:opacity .25s,transform .25s;border:1px solid rgba(255,255,255,.08);overflow:hidden}
      .landing-toast.is-visible{opacity:1;transform:translateY(0)}
      .landing-toast.is-closing{opacity:0;transform:translateY(8px)}
      .landing-toast__body{display:flex;align-items:flex-start;gap:.75rem;padding:14px 16px}
      .landing-toast__icon{flex:0 0 auto;opacity:.9;margin-top:1px}
      .landing-toast__content{flex:1 1 auto;min-width:0}
      .landing-toast__title{display:block;font-size:.85rem;font-weight:700;margin:0 0 4px}
      .landing-toast__message{font-size:.8rem;margin:0;opacity:.9;line-height:1.5}
      .landing-toast__close{flex:0 0 auto;background:transparent;border:0;color:inherit;opacity:.7;padding:2px;cursor:pointer}
      .landing-toast__close:hover,.landing-toast__close:focus-visible{opacity:1}
      .landing-toast__progress{height:3px;background:rgba(255,255,255,.12)}
      .landing-toast__progress span{display:block;height:100%;width:100%;background:rgba(255,255,255,.55);transform-origin:right center;animation:landing-toast-progress linear forwards}
      .landing-toast--error{border-color:rgba(255,90,90,.35)}
      .landing-toast--error .landing-toast__progress span{background:rgba(255,120,120,.75)}
      @keyframes landing-toast-progress{from{transform:scaleX(1)}to{transform:scaleX(0)}}
    </style>
    @vite(['resources/js/landing-toast.js'])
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

    @stack('scripts')
</body>
</html>
