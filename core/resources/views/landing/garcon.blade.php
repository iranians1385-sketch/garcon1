<!doctype html>
<html lang="fa" dir="rtl" data-bs-theme="dark">

<head>
    <!-- prettier-ignore -->
    @php
        $garconDefaultTitle = 'گارسون | نرم‌افزار مدیریت رستوران و منوی دیجیتال';
        $garconDefaultDescription = 'گارسون — نرم‌افزار یکپارچه مدیریت کافه و رستوران با منوی دیجیتال، سفارش‌گیری، کنترل میز، حسابداری و مدیریت کارکنان.';
        // Brand-first homepage title: do not let a keyword-led site_title override the brand entity.
        $pageTitle = $garconDefaultTitle;
        $pageDescription = trim((string) ($settings->meta_description ?? '')) ?: $garconDefaultDescription;
        $pageKeywords = trim((string) ($settings->meta_keywords ?? ''));
        $siteName = 'گارسون';
        $defaultLocale = config('app.locale', 'fa');

        $canonicalUrl = localized_route('home');
        $ogImageFallback = asset('landing/garcon/assets/imgs/pages/bg-img-2.webp');
        $ogImage = storage_logo_url($settings->social_share_image ?? null, $ogImageFallback) ?: $ogImageFallback;
        $contactPhone = trim((string) (@$settings->contact_phone ?: ''));
        $contactEmail = trim((string) (@$settings->contact_email ?: ''));
        $contactPhoneHref = $contactPhone !== '' ? preg_replace('/[^\d+]/', '', $contactPhone) : '';
        // Always use square brand mark for Organization logo (Google logo guidelines).
        $logoUrl = garcon_brand_favicon_url(512);
        $socialLinks = array_filter([
            'instagram' => trim((string) (@$settings->instagram_link ?: '')),
            'linkedin' => trim((string) (@$settings->linkedin_link ?: '')),
            'twitter' => trim((string) (@$settings->twitter_link ?: '')),
            'youtube' => trim((string) (@$settings->youtube_link ?: '')),
            'facebook' => trim((string) (@$settings->facebook_link ?: '')),
        ], fn ($url) => $url !== '' && $url !== '#');
        $sameAs = array_values($socialLinks);
        $softwareApp = [
            '@type' => 'SoftwareApplication',
            'name' => $siteName,
            'applicationCategory' => 'BusinessApplication',
            'operatingSystem' => 'Web',
            'description' => $pageDescription,
            'url' => $canonicalUrl,
            'inLanguage' => 'fa',
            'image' => $ogImage,
            'brand' => [
                '@type' => 'Brand',
                'name' => $siteName,
            ],
        ];
        if (!empty($cheapestPlan) && (float) $cheapestPlan->monthly_price > 0) {
            $softwareApp['offers'] = [
                '@type' => 'Offer',
                'price' => (string) (int) round((float) $cheapestPlan->monthly_price),
                'priceCurrency' => 'IRR',
                'availability' => 'https://schema.org/InStock',
            ];
        }
        $organization = [
            '@type' => 'Organization',
            'name' => $siteName,
            'url' => $canonicalUrl,
            'logo' => [
                '@type' => 'ImageObject',
                'url' => $logoUrl,
                'width' => 512,
                'height' => 512,
            ],
            'description' => $pageDescription,
        ];
        if ($contactEmail !== '') {
            $organization['email'] = $contactEmail;
        }
        if ($contactPhone !== '') {
            $organization['telephone'] = $contactPhone;
            $organization['contactPoint'] = [
                '@type' => 'ContactPoint',
                'telephone' => $contactPhone,
                'contactType' => 'sales',
                'availableLanguage' => ['fa', 'Persian'],
            ];
        }
        if (!empty($sameAs)) {
            $organization['sameAs'] = $sameAs;
        }
        $webSite = [
            '@type' => 'WebSite',
            'name' => $siteName,
            'url' => $canonicalUrl,
            'description' => $pageDescription,
            'inLanguage' => 'fa',
            'publisher' => [
                '@type' => 'Organization',
                'name' => $siteName,
                'url' => $canonicalUrl,
            ],
        ];
        $landingBlogs = $landingBlogs ?? collect();
        $faqFeaturesAnswer = 'منوی دیجیتال و QR، سفارش‌گیری، کنترل میز، حسابداری، مدیریت کارکنان، باشگاه مشتریان، پنل سالن گارسون، گزارش‌ها و آموزش استقرار — همه در یک سامانه یکپارچه.';
    @endphp
    <meta charset="UTF-8">
    @include('landing.garcon.partials.theme-boot')
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="enamad" content="41123370" />
    <link rel="canonical" href="{{ $canonicalUrl }}">
    <link rel="alternate" hreflang="x-default" href="{{ lang_url($defaultLocale) }}">
    @if(!empty($languages) && config('settings.include_language_code'))
        @foreach ($languages as $language)
            <link rel="alternate" hreflang="{{ $language->code }}" href="{{ lang_url($language->code) }}">
        @endforeach
    @endif
    <meta http-equiv="x-ua-compatible" content="ie=edge">
    <meta name="description" content="{{ $pageDescription }}">
    @if($pageKeywords !== '')
    <meta name="keywords" content="{{ $pageKeywords }}">
    @endif
    <meta name="robots" content="index, follow">
    <meta name="language" content="fa">
    <meta name="author" content="{{ $siteName }}">
    <meta name="theme-color" content="#0b0b0c" media="(prefers-color-scheme: dark)">
    <meta name="theme-color" content="#fefefe" media="(prefers-color-scheme: light)">
    <title>{{ $pageTitle }}</title>

    <meta property="og:type" content="website">
    <meta property="og:locale" content="fa_IR">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ $pageDescription }}">
    <meta property="og:image" content="{{ $ogImage }}">
    <meta property="og:image:alt" content="{{ $siteName }} — نرم‌افزار مدیریت رستوران و منوی دیجیتال">
    <meta property="og:url" content="{{ $canonicalUrl }}">
    <meta property="og:site_name" content="{{ $siteName }}">

    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $pageTitle }}">
    <meta name="twitter:description" content="{{ $pageDescription }}">
    <meta name="twitter:image" content="{{ $ogImage }}">
    <meta name="twitter:image:alt" content="{{ $siteName }} — نرم‌افزار مدیریت رستوران و منوی دیجیتال">

    @if (!empty($settings->external_code))
    {!! trim($settings->external_code) !!}
    @endif

    @include('landing.garcon.partials.favicon')

    <!-- Preload critical Persian fonts -->
    <link rel="preload" href="{{ asset('landing/garcon/assets/fonts/iran-sans/normal/iran-sans-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ asset('landing/garcon/assets/fonts/bbc-reight-qalam/normal/bbc-reight-qalam-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ asset('landing/garcon/assets/fonts/bbc-reight-qalam/bold/bbc-reight-qalam-bold.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ asset('landing/garcon/assets/fonts/yekan/normal/yekan-normal.woff2') }}" as="font" type="font/woff2" crossorigin>

    <!-- Libs CSS -->
    <link rel="stylesheet" href="{{ asset('landing/garcon/assets/css/vendors/bootstrap.rtl.min.css') }}">
    <link rel="stylesheet" href="{{ asset('landing/garcon/assets/css/vendors/swiper-bundle.min.css') }}" media="print" onload="this.media='all'">
    <noscript><link rel="stylesheet" href="{{ asset('landing/garcon/assets/css/vendors/swiper-bundle.min.css') }}"></noscript>
    <link rel="stylesheet" href="{{ asset('landing/garcon/assets/css/vendors/magnific-popup.css') }}" media="print" onload="this.media='all'">
    <noscript><link rel="stylesheet" href="{{ asset('landing/garcon/assets/css/vendors/magnific-popup.css') }}"></noscript>
    <link rel="stylesheet" href="{{ asset('landing/garcon/assets/css/vendors/spacing.css') }}">

    <!-- Main CSS -->
    @php
        // Slim extract can miss critical theme tokens (e.g. [data-bs-theme=dark] vars).
        // Default to full main.css; opt into slim with ?garcon_slim_css=1 after visual QA.
        $garconUseSlimCss = request()->boolean('garcon_slim_css');
        $garconMainCss = $garconUseSlimCss
            ? 'landing/garcon/assets/css/main-garcon.css'
            : 'landing/garcon/assets/css/main.css';
        $garconMainCssVer = $garconUseSlimCss ? '20260808b' : '20260808b';
    @endphp
    <link rel="stylesheet" href="{{ asset($garconMainCss) }}?v={{ $garconMainCssVer }}">
    <link rel="stylesheet" href="{{ asset('landing/garcon/assets/css/persian-fonts.css') }}?v=20260808a">
    <link rel="stylesheet" href="{{ asset('landing/garcon/assets/css/custom-rtl.css') }}?v=20260914b">
    <link rel="stylesheet" href="{{ asset('landing/garcon/assets/css/garcon-brand.css') }}?v=20260910a">

    <script type="application/ld+json">
        {!! json_encode([
            '@context' => 'https://schema.org',
            '@graph' => [
                $organization,
                $webSite,
                $softwareApp,
                [
                    '@type' => 'WebPage',
                    '@id' => $canonicalUrl . '#webpage',
                    'url' => $canonicalUrl,
                    'name' => $pageTitle,
                    'description' => $pageDescription,
                    'inLanguage' => 'fa',
                    'isPartOf' => [
                        '@type' => 'WebSite',
                        'name' => $siteName,
                        'url' => $canonicalUrl,
                    ],
                    'about' => ['@type' => 'SoftwareApplication', 'name' => $siteName],
                    'primaryImageOfPage' => $ogImage,
                ],
                [
                    '@type' => 'FAQPage',
                    'mainEntity' => [
                        [
                            '@type' => 'Question',
                            'name' => 'راه‌اندازی گارسون چقدر طول می‌کشد؟',
                            'acceptedAnswer' => [
                                '@type' => 'Answer',
                                'text' => 'معمولاً در کمتر از ۴۸ ساعت آماده استفاده می‌شوید. برای مجموعه‌های چندشعبه‌ای یا منوی پیچیده‌تر، زمان‌بندی شفاف از همان ابتدا اعلام می‌شود.',
                            ],
                        ],
                        [
                            '@type' => 'Question',
                            'name' => 'فرآیند استقرار و آموزش چگونه است؟',
                            'acceptedAnswer' => [
                                '@type' => 'Answer',
                                'text' => 'با یک جلسه کوتاه شروع می‌کنیم، منو و میزها را تنظیم می‌کنیم، سپس تیم سالن و مطبخ را آموزش می‌دهیم تا همه با مسیر سفارش آشنا شوند.',
                            ],
                        ],
                        [
                            '@type' => 'Question',
                            'name' => 'پشتیبانی و پاسخگویی چگونه انجام می‌شود؟',
                            'acceptedAnswer' => [
                                '@type' => 'Answer',
                                'text' => 'یک کانال مستقیم پشتیبانی دارید؛ در ساعات کاری سریع پاسخ می‌گیرید و برای مسائل فوری، اولویت رسیدگی مشخص است.',
                            ],
                        ],
                        [
                            '@type' => 'Question',
                            'name' => 'آیا با سخت‌افزار و درگاه پرداخت فعلی‌مان سازگار است؟',
                            'acceptedAnswer' => [
                                '@type' => 'Answer',
                                'text' => 'بله. گارسون روی تبلت، موبایل و سیستم‌های رایج سالن کار می‌کند و به درگاه‌های پرداخت متداول متصل می‌شود.',
                            ],
                        ],
                        [
                            '@type' => 'Question',
                            'name' => 'چه امکاناتی در نسخه نهایی دریافت می‌کنم؟',
                            'acceptedAnswer' => [
                                '@type' => 'Answer',
                                'text' => $faqFeaturesAnswer,
                            ],
                        ],
                        [
                            '@type' => 'Question',
                            'name' => 'با رشد مجموعه می‌توان مقیاس را افزایش داد؟',
                            'acceptedAnswer' => [
                                '@type' => 'Answer',
                                'text' => 'بله. از یک کافه کوچک تا چند شعبه، ساختار گارسون برای توسعه طراحی شده و مسیر ارتقا مشخص است.',
                            ],
                        ],
                        [
                            '@type' => 'Question',
                            'name' => 'روی چه پلتفرم‌ها و دستگاه‌هایی کار می‌کند؟',
                            'acceptedAnswer' => [
                                '@type' => 'Answer',
                                'text' => 'وب‌اپلیکیشن واکنش‌گرا؛ روی موبایل مشتری، تبلت سالن و دسکتاپ مدیر بدون نصب پیچیده در دسترس است.',
                            ],
                        ],
                        [
                            '@type' => 'Question',
                            'name' => 'چطور درخواست دمو بدهم؟',
                            'acceptedAnswer' => [
                                '@type' => 'Answer',
                                'text' => 'از دکمه «درخواست دمو» اقدام کنید؛ معمولاً ظرف دو روز کاری برای هماهنگی تماس می‌گیریم.',
                            ],
                        ],
                    ],
                ],
            ],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}
    </script>
    <style>
      .garcon-skip-link{position:absolute;inset-inline-start:1rem;top:1rem;z-index:100000;padding:.75rem 1rem;border-radius:.5rem;background:#111;color:#fff;text-decoration:none;transform:translateY(-160%);transition:transform .2s ease}
      .garcon-skip-link:focus,.garcon-skip-link:focus-visible{transform:translateY(0);outline:2px solid #fff;outline-offset:2px}
    </style>
</head>

<body class="at-magic-cursor">
        <a class="garcon-skip-link" href="#garcon-main-content">رفتن به محتوای اصلی</a>
<!-- prettier-ignore -->
    @include('landing.garcon.partials.header', ['garconHeaderContext' => 'landing'])
    <!-- at-offcanvus-area-start -->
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
            <div class="at-offcanvas-content d-none d-xl-block">
                <p class="at-offcanvas-title h3 mb-0">سلام!</p>
                <p class="fz-font-lg">از اسکن منو تا تحویل؛ گارسون مسیر سفارش، پرداخت و هماهنگی سالن و مطبخ را در یک سامانه یکپارچه کنار هم می‌آورد.</p>
            </div>
            <div class="at-offcanvas-menu d-xl-none pb-50">
                <nav></nav>
            </div>
            <div class="at-offcanvas-gallery d-none d-xl-block">
                <div class="sec-2-home-5__avatars-row d-flex gap-2" aria-hidden="true">
                    <div class="sec-2-home-5__avatar-sm at-offcanvas-gallery-img" aria-hidden="true">
                        <img class="img-cover" src="{{ asset('landing/garcon/assets/imgs/template/avatar/avatar-10.webp') }}" alt="" loading="lazy" decoding="async" width="48" height="48">
                    </div>
                    <div class="sec-2-home-5__avatar-sm at-offcanvas-gallery-img" aria-hidden="true">
                        <img class="img-cover" src="{{ asset('landing/garcon/assets/imgs/template/avatar/avatar-11.webp') }}" alt="" loading="lazy" decoding="async" width="48" height="48">
                    </div>
                    <div class="sec-2-home-5__avatar-sm at-offcanvas-gallery-img" aria-hidden="true">
                        <img class="img-cover" src="{{ asset('landing/garcon/assets/imgs/template/avatar/avatar-12.webp') }}" alt="" loading="lazy" decoding="async" width="48" height="48">
                    </div>
                    <div class="sec-2-home-5__avatar-sm at-offcanvas-gallery-img" aria-hidden="true">
                        <img class="img-cover" src="{{ asset('landing/garcon/assets/imgs/template/avatar/avatar-13.webp') }}" alt="" loading="lazy" decoding="async" width="48" height="48">
                    </div>
                    <div class="sec-2-home-5__avatar-sm at-offcanvas-gallery-img" aria-hidden="true">
                        <img class="img-cover" src="{{ asset('landing/garcon/assets/imgs/template/avatar/avatar-14.webp') }}" alt="" loading="lazy" decoding="async" width="48" height="48">
                    </div>
                </div>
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
                        <a class="fz-font-lg" href="#contact">
                            تهران، ایران<br>
                            مشاوره رایگان برای کافه و رستوران
                        </a>
                    </li>
                </ul>
            </div>
            @if(!empty($socialLinks))
            <div class="at-offcanvas-social">
                <p class="at-offcanvas-title sm h3 mb-0">ما را دنبال کنید</p>
                <ul class="at-offcanvas-social__grid">
                    @if(!empty($socialLinks['twitter']))
                    <li>
                        <a href="{{ $socialLinks['twitter'] }}" class="at-offcanvas-social__link" aria-label="توییتر" rel="noopener noreferrer" target="_blank">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 16 15" fill="none" aria-hidden="true">
                                <path fill-rule="evenodd" clip-rule="evenodd" d="M0 0H5.25L8.98421 5.21053L13.5 0H15.5L9.8895 6.47368L16 15H10.75L7.01579 9.7895L2.5 15H0.5L6.11053 8.52632L0 0ZM11.5204 13.5L2.92043 1.5H4.47957L13.0796 13.5H11.5204Z" fill="currentColor" />
                            </svg>
                            <span>توییتر</span>
                        </a>
                    </li>
                    @endif
                    @if(!empty($socialLinks['facebook']))
                    <li>
                        <a href="{{ $socialLinks['facebook'] }}" class="at-offcanvas-social__link" aria-label="فیسبوک" rel="noopener noreferrer" target="_blank">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 18 18" fill="none" aria-hidden="true">
                                <path d="M12.4024 18V11.0344H14.7347L15.0838 8.3265H12.4024V6.59765C12.4024 5.81364 12.62 5.27934 13.7443 5.27934L15.1783 5.27867V2.85676C14.9302 2.82382 14.0791 2.75006 13.0888 2.75006C11.0213 2.75006 9.606 4.01198 9.606 6.32952V8.3265H7.2677V11.0344H9.606V18H1C0.44772 18 0 17.5523 0 17V1C0 0.44772 0.44772 0 1 0H17C17.5523 0 18 0.44772 18 1V17C18 17.5523 17.5523 18 17 18H12.4024Z" fill="currentColor" />
                            </svg>
                            <span>فیسبوک</span>
                        </a>
                    </li>
                    @endif
                    @if(!empty($socialLinks['linkedin']))
                    <li>
                        <a href="{{ $socialLinks['linkedin'] }}" class="at-offcanvas-social__link" aria-label="لینکدین" rel="noopener noreferrer" target="_blank">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 18 18" fill="none" aria-hidden="true">
                                <path d="M15.3352 15.339H12.6697V11.1622C12.6697 10.1662 12.6495 8.8845 11.2807 8.8845C9.89102 8.8845 9.67872 9.9683 9.67872 11.0887V15.339H7.01322V6.75H9.57372V7.9207H9.60822C9.96602 7.2457 10.836 6.53325 12.1357 6.53325C14.8365 6.53325 15.336 8.3108 15.336 10.6245L15.3352 15.339ZM4.00275 5.57475C3.14475 5.57475 2.4555 4.88025 2.4555 4.026C2.4555 3.1725 3.1455 2.47875 4.00275 2.47875C4.85775 2.47875 5.55075 3.1725 5.55075 4.026C5.55075 4.88025 4.857 5.57475 4.00275 5.57475ZM5.33925 15.339H2.66625V6.75H5.33925V15.339ZM16.6687 0H1.32825C0.594 0 0 0.5805 0 1.29675V16.7033C0 17.4202 0.594 18 1.32825 18H16.6665C17.4 18 18 17.4202 18 16.7033V1.29675C18 0.5805 17.4 0 16.6665 0H16.6687Z" fill="currentColor" />
                            </svg>
                            <span>لینکدین</span>
                        </a>
                    </li>
                    @endif
                    @if(!empty($socialLinks['instagram']))
                    <li>
                        <a href="{{ $socialLinks['instagram'] }}" class="at-offcanvas-social__link" aria-label="اینستاگرام" rel="noopener noreferrer" target="_blank">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 18 18" fill="none" aria-hidden="true">
                                <path d="M9.92475 0C10.9376 0.00167406 11.4509 0.00703828 11.8945 0.0202418L12.0692 0.025948C12.2709 0.0331213 12.47 0.0421215 12.7101 0.0533719C13.6678 0.0976265 14.3211 0.249129 14.8949 0.471887C15.4881 0.700648 15.9892 1.00966 16.4894 1.50993C16.9889 2.0102 17.298 2.51271 17.5275 3.10448C17.7494 3.67751 17.901 4.33153 17.946 5.28931C17.9567 5.52933 17.9653 5.72841 17.9725 5.93024L17.9781 6.10492C17.9913 6.5484 17.9973 7.06177 17.9992 8.07471L17.9999 8.74577C18 8.82777 18 8.91237 18 8.99967L17.9999 9.25357L17.9994 9.92472C17.9977 10.9376 17.9923 11.451 17.9791 11.8944L17.9734 12.0691C17.9662 12.271 17.9572 12.4701 17.946 12.7101C17.9017 13.6679 17.7494 14.3211 17.5275 14.8949C17.2987 15.4882 16.9889 15.9892 16.4894 16.4895C15.9892 16.989 15.4859 17.298 14.8949 17.5275C14.3211 17.7495 13.6678 17.901 12.7101 17.946C12.47 17.9567 12.2709 17.9654 12.0692 17.9725L11.8945 17.9781C11.4509 17.9914 10.9376 17.9973 9.92475 17.9993L9.25359 18C9.1716 18 9.087 18 8.99969 18H8.7458L8.07464 17.9994C7.06175 17.9977 6.54839 17.9924 6.1049 17.9791L5.93022 17.9734C5.72839 17.9662 5.5293 17.9572 5.2893 17.946C4.33151 17.9018 3.67899 17.7495 3.10448 17.5275C2.51195 17.2988 2.01018 16.989 1.50992 16.4895C1.00965 15.9892 0.701394 15.4859 0.471886 14.8949C0.249129 14.3211 0.0983735 13.6679 0.053372 12.7101C0.0426796 12.4701 0.0339582 12.271 0.026893 12.0691L0.0212318 11.8944C0.00806435 11.451 0.00206123 10.9376 0.000117163 9.92472L0 8.07471C0.00167406 7.06177 0.00702925 6.5484 0.0202327 6.10492L0.0259479 5.93024C0.0331212 5.72841 0.0421216 5.52933 0.053372 5.28931C0.0976175 4.33078 0.249129 3.67825 0.471886 3.10448C0.700638 2.51196 1.00965 2.0102 1.50992 1.50993C2.01018 1.00966 2.51271 0.701396 3.10448 0.471887C3.67825 0.249129 4.33077 0.0983735 5.2893 0.0533719C5.5293 0.0426885 5.72839 0.0339673 5.93022 0.026902L6.1049 0.0212407C6.54839 0.00806417 7.06175 0.00206102 8.07464 0.000116949L9.92475 0ZM8.99969 4.49953C6.51298 4.49953 4.49952 6.51518 4.49952 8.99967C4.49952 11.4864 6.51517 13.4998 8.99969 13.4998C11.4864 13.4998 13.4998 11.4842 13.4998 8.99967C13.4998 6.513 11.4841 4.49953 8.99969 4.49953ZM8.99969 6.2996C10.491 6.2996 11.6998 7.50805 11.6998 8.99967C11.6998 10.4909 10.4913 11.6998 8.99969 11.6998C7.50843 11.6998 6.29958 10.4914 6.29958 8.99967C6.29958 7.50841 7.50798 6.2996 8.99969 6.2996ZM13.7249 3.14949C13.1045 3.14949 12.5998 3.65342 12.5998 4.27376C12.5998 4.89411 13.1037 5.39882 13.7249 5.39882C14.3452 5.39882 14.8499 4.89489 14.8499 4.27376C14.8499 3.65342 14.3443 3.14871 13.7249 3.14949Z" fill="currentColor" />
                            </svg>
                            <span>اینستاگرام</span>
                        </a>
                    </li>
                    @endif
                    @if(!empty($socialLinks['youtube']))
                    <li>
                        <a href="{{ $socialLinks['youtube'] }}" class="at-offcanvas-social__link" aria-label="یوتیوب" rel="noopener noreferrer" target="_blank">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="13" viewBox="0 0 18 13" fill="none" aria-hidden="true">
                                <path fill-rule="evenodd" clip-rule="evenodd" d="M16.0322 0.388283C16.8071 0.602295 17.4162 1.23059 17.6237 2.03009C17.9985 3.47775 18 6.49997 18 6.49997C18 6.49997 18 9.52214 17.6237 10.9698C17.4162 11.7694 16.8071 12.3977 16.0322 12.6116C14.6291 13 8.99997 13 8.99997 13C8.99997 13 3.37092 13 1.96772 12.6116C1.1928 12.3977 0.583804 11.7694 0.376354 10.9698C-3.83173e-08 9.52214 0 6.49997 0 6.49997C0 6.49997 -3.83173e-08 3.47775 0.376354 2.03009C0.583804 1.23059 1.1928 0.602295 1.96772 0.388283C3.37092 1.18595e-07 8.99997 0 8.99997 0C8.99997 0 14.6291 1.18595e-07 16.0322 0.388283ZM11.8751 6.50027L7.19879 9.2855V3.71499L11.8751 6.50027Z" fill="currentColor" />
                            </svg>
                            <span>یوتیوب</span>
                        </a>
                    </li>
                    @endif
                </ul>
            </div>
            @endif
        </div>
    </div>
    <div class="body-overlay"></div>
    <!-- at-offcanvus-area-end -->

    <!-- offcanvas 2 start -->
    <div class="at-offcanvas-2-area">
        <div class="offcanvas-bg"></div>
        <div class="at-offcanvas-2-wrapper offcanvas-menu">
            <div class="at-offcanvas-2-left">
                <div class="at-header-logo d-flex justify-content-between align-items-center mb-50">
                    <a href="{{ route('home') }}">
                        <img class="dark-mode-invert" data-width="30" src="{{ asset('landing/garcon/assets/imgs/template/logo/favicon.svg') }}" alt="گارسون">
                    </a>
                    <span class="hamburger-close-btn">
                        <svg width="37" height="38" viewBox="0 0 37 38" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M9.19141 9.80762L27.5762 28.1924" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                            <path d="M9.19141 28.1924L27.5762 9.80761" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </span>
                </div>
                <div class="at-offcanvas-menu counter-row">
                    <nav></nav>
                </div>
                
                <span class="hamburger-close-btn hamburger-mobile-close-btn d-md-none">بستن</span>
            </div>
        </div>
    </div>
    <!-- offcanvas 2 end -->
    <div class="px-blur-bottom"></div>
    <!-- Begin magic cursor -->
    <div id="magic-cursor" class="cursor-black-bg">
        <div id="ball"></div>
    </div>
    <!-- End magic cursor -->
    <div id="smooth-wrapper">
        <div id="smooth-content" class="z-index-3">
            <main id="garcon-main-content" class="bg-neutral-0" tabindex="-1">
                <!-- prettier-ignore -->
                <!-- Home 12 / Section 1 — Hero (content only, no strip; RTL, Persian — گارسون) -->
                <section class="sec-1-home-12 pt-110" dir="rtl" lang="fa" aria-label="گارسون — نرم‌افزار مدیریت کافه و رستوران">
                    <!-- Throwable labels — full hero scene -->
                    <div class="sec-6-home-15__throw sec-1-home-12__throw" aria-hidden="true">
                        <div class="client-capsule-wrapper-box" data-t-throwable-scene="true">
                            <div class="client-capsule-wrapper">
                                @foreach ([
                                    ['text' => 'پیجر', 'tone' => 'brand'],
                                    ['text' => 'ویتر', 'tone' => 'brand'],
                                    ['text' => 'صف', 'tone' => 'neutral'],
                                    ['text' => 'وقت', 'tone' => 'brand'],
                                    ['text' => 'رفت و آمد', 'tone' => 'neutral'],
                                    ['text' => 'صندوق', 'tone' => 'brand'],
                                    ['text' => 'سوالات', 'tone' => 'neutral'],
                                    ['text' => 'حسابداری', 'tone' => 'brand'],
                                ] as $chip)
                                    <p data-t-throwable-el="">
                                        <span class="client-box {{ $chip['tone'] === 'brand' ? 'client-box--brand-h15' : 'bg-neutral-500' }}">
                                            <span class="client-box__label">{{ $chip['text'] }}</span>
                                        </span>
                                    </p>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div class="sec-1-home-12__hero">
                        <div class="container">
                            <div class="sec-1-home-12__hero-inner d-flex flex-column align-items-center text-center">

                                <!-- Headline -->
                                <h1 class="sec-1-home-12__title mb-0 at-rise-animation">
                                    <span class="d-block main-title">گارسون</span>
                                    <span class="d-block">امروز بهتر از دیروز</span>
                                </h1>

                                <!-- Subline -->
                                <p class="sec-1-home-12__sub mb-0 at_fade_anim" data-fade-from="bottom" data-delay=".2">
                                    منوی دیجیتال، سفارش‌گیری، کنترل میز، حسابداری و گزارش‌گیری — همه در یک پنل.
                                </p>

                                <!-- CTAs -->
                                <div class="sec-1-home-12__ctas at_fade_anim" data-fade-from="bottom" data-delay=".3">
                                    
                                    <a class="sec-1-home-12__btn-secondary" href="{{ route('login') }}">
                                        <span>ورود به گارسون</span>
                                    </a>
                                    <a class="sec-1-home-12__btn-primary" href="#contact">
                                        <span class="sec-1-home-12__btn-primary-label">درخواست دمو</span>
                                        <span class="sec-1-home-12__btn-primary-icon" aria-hidden="true">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none">
                                                <path d="M7 17L17 7M17 7H8M17 7V16" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                                            </svg>
                                        </span>
                                    </a>
                                </div>

                            </div>
                        </div>
                    </div>
                </section>

                <!--Custom Section 2 — Garson features / about-->
                <div class="sec-2-home-2 container-2200" id="features">
                    <div class="mx-4 pt-20 pb-20">
                        <div class="d-flex align-items-center justify-content-between">
                            <svg xmlns="http://www.w3.org/2000/svg" width="40" height="40" viewBox="0 0 40 40" fill="none">
                                <path d="M20 0C20.3015 10.9184 29.0816 19.6985 40 20C29.0816 20.3015 20.3015 29.0816 20 40C19.6985 29.0816 10.9184 20.3015 0 20C10.9184 19.6985 19.6985 10.9184 20 0Z" fill="#B7B7B7" />
                            </svg><svg xmlns="http://www.w3.org/2000/svg" width="40" height="40" viewBox="0 0 40 40" fill="none">
                                <path d="M20 0C20.3015 10.9184 29.0816 19.6985 40 20C29.0816 20.3015 20.3015 29.0816 20 40C19.6985 29.0816 10.9184 20.3015 0 20C10.9184 19.6985 19.6985 10.9184 20 0Z" fill="#B7B7B7" />
                            </svg><svg xmlns="http://www.w3.org/2000/svg" width="40" height="40" viewBox="0 0 40 40" fill="none">
                                <path d="M20 0C20.3015 10.9184 29.0816 19.6985 40 20C29.0816 20.3015 20.3015 29.0816 20 40C19.6985 29.0816 10.9184 20.3015 0 20C10.9184 19.6985 19.6985 10.9184 20 0Z" fill="#B7B7B7" />
                            </svg>
                        </div>
                    </div>
                    <div class="bg-coating point-waves-wrap rounded-5 overflow-hidden mx-lg-3 mx-2">
                        <canvas id="point-waves" class="point-waves-canvas" aria-hidden="true"></canvas>
                        <div class="container pb-100 p-relative z-index-2">
                            <div class="row garson-feature-tabs" role="tablist" aria-label="امکانات گارسون">
                                <div class="col-lg-3 col-md-6 col-12 text-center">
                                    <div class="at-btn at-btn-border-white ps-2 pt-20 pb-20 pe-2 common-black bg-transparent rounded-0 border-top-0 border-start-0 border-end-0 w-100 is-active" role="tab" tabindex="0" data-feature-tab="ordering" aria-selected="true" aria-controls="feature-panel-ordering" id="feature-tab-ordering">
                                        <span>
                                            <span class="text-1">سفارش‌گیری</span>
                                            <span class="text-2">سفارش‌گیری</span>
                                        </span>
                                        <i>
                                            <svg width="11" height="11" viewBox="0 0 11 11" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M0.21967 9.40717C-0.0732232 9.70006 -0.0732232 10.1749 0.21967 10.4678C0.512563 10.7607 0.987437 10.7607 1.28033 10.4678L0.21967 9.40717ZM10.6875 0.75C10.6875 0.335786 10.3517 2.97145e-09 9.9375 1.50485e-07L3.1875 -2.70983e-07C2.77329 -2.70983e-07 2.4375 0.335786 2.4375 0.75C2.4375 1.16421 2.77329 1.5 3.1875 1.5H9.1875V7.5C9.1875 7.91421 9.52329 8.25 9.9375 8.25C10.3517 8.25 10.6875 7.91421 10.6875 7.5L10.6875 0.75ZM0.75 9.9375L1.28033 10.4678L10.4678 1.28033L9.9375 0.75L9.40717 0.21967L0.21967 9.40717L0.75 9.9375Z" fill="currentColor" /></svg>
                                            <svg width="11" height="11" viewBox="0 0 11 11" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M0.21967 9.40717C-0.0732232 9.70006 -0.0732232 10.1749 0.21967 10.4678C0.512563 10.7607 0.987437 10.7607 1.28033 10.4678L0.21967 9.40717ZM10.6875 0.75C10.6875 0.335786 10.3517 2.97145e-09 9.9375 1.50485e-07L3.1875 -2.70983e-07C2.77329 -2.70983e-07 2.4375 0.335786 2.4375 0.75C2.4375 1.16421 2.77329 1.5 3.1875 1.5H9.1875V7.5C9.1875 7.91421 9.52329 8.25 9.9375 8.25C10.3517 8.25 10.6875 7.91421 10.6875 7.5L10.6875 0.75ZM0.75 9.9375L1.28033 10.4678L10.4678 1.28033L9.9375 0.75L9.40717 0.21967L0.21967 9.40717L0.75 9.9375Z" fill="currentColor" /></svg>
                                        </i>
                                    </div>
                                </div>
                                <div class="col-lg-3 col-md-6 col-12 text-center">
                                    <div class="at-btn at-btn-border-white ps-2 pt-20 pb-20 pe-2 common-black bg-transparent rounded-0 border-top-0 border-start-0 border-end-0 w-100" role="tab" tabindex="-1" data-feature-tab="tables" aria-selected="false" aria-controls="feature-panel-tables" id="feature-tab-tables">
                                        <span>
                                            <span class="text-1">کنترل میز</span>
                                            <span class="text-2">کنترل میز</span>
                                        </span>
                                        <i>
                                            <svg width="11" height="11" viewBox="0 0 11 11" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M0.21967 9.40717C-0.0732232 9.70006 -0.0732232 10.1749 0.21967 10.4678C0.512563 10.7607 0.987437 10.7607 1.28033 10.4678L0.21967 9.40717ZM10.6875 0.75C10.6875 0.335786 10.3517 2.97145e-09 9.9375 1.50485e-07L3.1875 -2.70983e-07C2.77329 -2.70983e-07 2.4375 0.335786 2.4375 0.75C2.4375 1.16421 2.77329 1.5 3.1875 1.5H9.1875V7.5C9.1875 7.91421 9.52329 8.25 9.9375 8.25C10.3517 8.25 10.6875 7.91421 10.6875 7.5L10.6875 0.75ZM0.75 9.9375L1.28033 10.4678L10.4678 1.28033L9.9375 0.75L9.40717 0.21967L0.21967 9.40717L0.75 9.9375Z" fill="currentColor" /></svg>
                                            <svg width="11" height="11" viewBox="0 0 11 11" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M0.21967 9.40717C-0.0732232 9.70006 -0.0732232 10.1749 0.21967 10.4678C0.512563 10.7607 0.987437 10.7607 1.28033 10.4678L0.21967 9.40717ZM10.6875 0.75C10.6875 0.335786 10.3517 2.97145e-09 9.9375 1.50485e-07L3.1875 -2.70983e-07C2.77329 -2.70983e-07 2.4375 0.335786 2.4375 0.75C2.4375 1.16421 2.77329 1.5 3.1875 1.5H9.1875V7.5C9.1875 7.91421 9.52329 8.25 9.9375 8.25C10.3517 8.25 10.6875 7.91421 10.6875 7.5L10.6875 0.75ZM0.75 9.9375L1.28033 10.4678L10.4678 1.28033L9.9375 0.75L9.40717 0.21967L0.21967 9.40717L0.75 9.9375Z" fill="currentColor" /></svg>
                                        </i>
                                    </div>
                                </div>
                                <div class="col-lg-3 col-md-6 col-12 text-center">
                                    <div class="at-btn at-btn-border-white ps-2 pt-20 pb-20 pe-2 common-black bg-transparent rounded-0 border-top-0 border-start-0 border-end-0 w-100" role="tab" tabindex="-1" data-feature-tab="accounting" aria-selected="false" aria-controls="feature-panel-accounting" id="feature-tab-accounting">
                                        <span>
                                            <span class="text-1">حسابداری</span>
                                            <span class="text-2">حسابداری</span>
                                        </span>
                                        <i>
                                            <svg width="11" height="11" viewBox="0 0 11 11" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M0.21967 9.40717C-0.0732232 9.70006 -0.0732232 10.1749 0.21967 10.4678C0.512563 10.7607 0.987437 10.7607 1.28033 10.4678L0.21967 9.40717ZM10.6875 0.75C10.6875 0.335786 10.3517 2.97145e-09 9.9375 1.50485e-07L3.1875 -2.70983e-07C2.77329 -2.70983e-07 2.4375 0.335786 2.4375 0.75C2.4375 1.16421 2.77329 1.5 3.1875 1.5H9.1875V7.5C9.1875 7.91421 9.52329 8.25 9.9375 8.25C10.3517 8.25 10.6875 7.91421 10.6875 7.5L10.6875 0.75ZM0.75 9.9375L1.28033 10.4678L10.4678 1.28033L9.9375 0.75L9.40717 0.21967L0.21967 9.40717L0.75 9.9375Z" fill="currentColor" /></svg>
                                            <svg width="11" height="11" viewBox="0 0 11 11" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M0.21967 9.40717C-0.0732232 9.70006 -0.0732232 10.1749 0.21967 10.4678C0.512563 10.7607 0.987437 10.7607 1.28033 10.4678L0.21967 9.40717ZM10.6875 0.75C10.6875 0.335786 10.3517 2.97145e-09 9.9375 1.50485e-07L3.1875 -2.70983e-07C2.77329 -2.70983e-07 2.4375 0.335786 2.4375 0.75C2.4375 1.16421 2.77329 1.5 3.1875 1.5H9.1875V7.5C9.1875 7.91421 9.52329 8.25 9.9375 8.25C10.3517 8.25 10.6875 7.91421 10.6875 7.5L10.6875 0.75ZM0.75 9.9375L1.28033 10.4678L10.4678 1.28033L9.9375 0.75L9.40717 0.21967L0.21967 9.40717L0.75 9.9375Z" fill="currentColor" /></svg>
                                        </i>
                                    </div>
                                </div>
                                <div class="col-lg-3 col-md-6 col-12 text-center">
                                    <div class="at-btn at-btn-border-white ps-2 pt-20 pb-20 pe-2 common-black bg-transparent rounded-0 border-top-0 border-start-0 border-end-0 w-100" role="tab" tabindex="-1" data-feature-tab="staff" aria-selected="false" aria-controls="feature-panel-staff" id="feature-tab-staff">
                                        <span>
                                            <span class="text-1">مدیریت کارکنان</span>
                                            <span class="text-2">مدیریت کارکنان</span>
                                        </span>
                                        <i>
                                            <svg width="11" height="11" viewBox="0 0 11 11" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M0.21967 9.40717C-0.0732232 9.70006 -0.0732232 10.1749 0.21967 10.4678C0.512563 10.7607 0.987437 10.7607 1.28033 10.4678L0.21967 9.40717ZM10.6875 0.75C10.6875 0.335786 10.3517 2.97145e-09 9.9375 1.50485e-07L3.1875 -2.70983e-07C2.77329 -2.70983e-07 2.4375 0.335786 2.4375 0.75C2.4375 1.16421 2.77329 1.5 3.1875 1.5H9.1875V7.5C9.1875 7.91421 9.52329 8.25 9.9375 8.25C10.3517 8.25 10.6875 7.91421 10.6875 7.5L10.6875 0.75ZM0.75 9.9375L1.28033 10.4678L10.4678 1.28033L9.9375 0.75L9.40717 0.21967L0.21967 9.40717L0.75 9.9375Z" fill="currentColor" /></svg>
                                            <svg width="11" height="11" viewBox="0 0 11 11" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M0.21967 9.40717C-0.0732232 9.70006 -0.0732232 10.1749 0.21967 10.4678C0.512563 10.7607 0.987437 10.7607 1.28033 10.4678L0.21967 9.40717ZM10.6875 0.75C10.6875 0.335786 10.3517 2.97145e-09 9.9375 1.50485e-07L3.1875 -2.70983e-07C2.77329 -2.70983e-07 2.4375 0.335786 2.4375 0.75C2.4375 1.16421 2.77329 1.5 3.1875 1.5H9.1875V7.5C9.1875 7.91421 9.52329 8.25 9.9375 8.25C10.3517 8.25 10.6875 7.91421 10.6875 7.5L10.6875 0.75ZM0.75 9.9375L1.28033 10.4678L10.4678 1.28033L9.9375 0.75L9.40717 0.21967L0.21967 9.40717L0.75 9.9375Z" fill="currentColor" /></svg>
                                        </i>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="container pb-100 p-relative z-index-2" id="about">
                            <div class="garson-feature-panels">
                                <div class="row g-4 justify-content-lg-between justify-content-center align-items-end garson-feature-panel is-active" role="tabpanel" id="feature-panel-ordering" data-feature-panel="ordering" aria-labelledby="feature-tab-ordering">
                                    <div class="col-lg-5 col-12">
                                        <div class="at-about-title-wrap">
                                            <span class="at-btn common-black bg-transparent mb-10 rounded-0 p-0">
                                                <span>
                                                    <span class="text-1 permium">سفارش‌گیری</span>
                                                    <span class="text-2">سفارش‌گیری</span>
                                                </span>
                                                <i class="permium">
                                                    <svg width="11" height="11" viewBox="0 0 11 11" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M0.21967 9.40717C-0.0732232 9.70006 -0.0732232 10.1749 0.21967 10.4678C0.512563 10.7607 0.987437 10.7607 1.28033 10.4678L0.21967 9.40717ZM10.6875 0.75C10.6875 0.335786 10.3517 2.97145e-09 9.9375 1.50485e-07L3.1875 -2.70983e-07C2.77329 -2.70983e-07 2.4375 0.335786 2.4375 0.75C2.4375 1.16421 2.77329 1.5 3.1875 1.5H9.1875V7.5C9.1875 7.91421 9.52329 8.25 9.9375 8.25C10.3517 8.25 10.6875 7.91421 10.6875 7.5L10.6875 0.75ZM0.75 9.9375L1.28033 10.4678L10.4678 1.28033L9.9375 0.75L9.40717 0.21967L0.21967 9.40717L0.75 9.9375Z" fill="currentColor" /></svg>
                                                    <svg width="11" height="11" viewBox="0 0 11 11" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M0.21967 9.40717C-0.0732232 9.70006 -0.0732232 10.1749 0.21967 10.4678C0.512563 10.7607 0.987437 10.7607 1.28033 10.4678L0.21967 9.40717ZM10.6875 0.75C10.6875 0.335786 10.3517 2.97145e-09 9.9375 1.50485e-07L3.1875 -2.70983e-07C2.77329 -2.70983e-07 2.4375 0.335786 2.4375 0.75C2.4375 1.16421 2.77329 1.5 3.1875 1.5H9.1875V7.5C9.1875 7.91421 9.52329 8.25 9.9375 8.25C10.3517 8.25 10.6875 7.91421 10.6875 7.5L10.6875 0.75ZM0.75 9.9375L1.28033 10.4678L10.4678 1.28033L9.9375 0.75L9.40717 0.21967L0.21967 9.40717L0.75 9.9375Z" fill="currentColor" /></svg>
                                                </i>
                                            </span>
                                            <h2 class="at-section-title reveal-text-fa common-black mb-40 mt-20 yekan">ثبت سفارش سریع از منو تا آشپزخانه</h2>
                                            <p class="common-black mb-0">سفارش‌ها را بدون کاغذ و خطا ثبت کنید و مستقیم به مطبخ بفرستید</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="row g-4 justify-content-lg-between justify-content-center align-items-end garson-feature-panel" role="tabpanel" id="feature-panel-tables" data-feature-panel="tables" aria-labelledby="feature-tab-tables" hidden>
                                    <div class="col-lg-5 col-12">
                                        <div class="at-about-title-wrap">
                                            <span class="at-btn common-black bg-transparent mb-10 rounded-0 p-0">
                                                <span>
                                                    <span class="text-1 permium">کنترل میز</span>
                                                    <span class="text-2">کنترل میز</span>
                                                </span>
                                                <i class="permium">
                                                    <svg width="11" height="11" viewBox="0 0 11 11" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M0.21967 9.40717C-0.0732232 9.70006 -0.0732232 10.1749 0.21967 10.4678C0.512563 10.7607 0.987437 10.7607 1.28033 10.4678L0.21967 9.40717ZM10.6875 0.75C10.6875 0.335786 10.3517 2.97145e-09 9.9375 1.50485e-07L3.1875 -2.70983e-07C2.77329 -2.70983e-07 2.4375 0.335786 2.4375 0.75C2.4375 1.16421 2.77329 1.5 3.1875 1.5H9.1875V7.5C9.1875 7.91421 9.52329 8.25 9.9375 8.25C10.3517 8.25 10.6875 7.91421 10.6875 7.5L10.6875 0.75ZM0.75 9.9375L1.28033 10.4678L10.4678 1.28033L9.9375 0.75L9.40717 0.21967L0.21967 9.40717L0.75 9.9375Z" fill="currentColor" /></svg>
                                                    <svg width="11" height="11" viewBox="0 0 11 11" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M0.21967 9.40717C-0.0732232 9.70006 -0.0732232 10.1749 0.21967 10.4678C0.512563 10.7607 0.987437 10.7607 1.28033 10.4678L0.21967 9.40717ZM10.6875 0.75C10.6875 0.335786 10.3517 2.97145e-09 9.9375 1.50485e-07L3.1875 -2.70983e-07C2.77329 -2.70983e-07 2.4375 0.335786 2.4375 0.75C2.4375 1.16421 2.77329 1.5 3.1875 1.5H9.1875V7.5C9.1875 7.91421 9.52329 8.25 9.9375 8.25C10.3517 8.25 10.6875 7.91421 10.6875 7.5L10.6875 0.75ZM0.75 9.9375L1.28033 10.4678L10.4678 1.28033L9.9375 0.75L9.40717 0.21967L0.21967 9.40717L0.75 9.9375Z" fill="currentColor" /></svg>
                                                </i>
                                            </span>
                                            <h2 class="at-section-title common-black mb-40 mt-20 yekan">وضعیت هر میز، در یک نگاه</h2>
                                            <p class="common-black mb-0">اشغال، آزاد، رزرو و سفارش‌های باز هر میز را لحظه‌ای مدیریت کنید</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="row g-4 justify-content-lg-between justify-content-center align-items-end garson-feature-panel" role="tabpanel" id="feature-panel-accounting" data-feature-panel="accounting" aria-labelledby="feature-tab-accounting" hidden>
                                    <div class="col-lg-5 col-12">
                                        <div class="at-about-title-wrap">
                                            <span class="at-btn common-black bg-transparent mb-10 rounded-0 p-0">
                                                <span>
                                                    <span class="text-1 permium">حسابداری</span>
                                                    <span class="text-2">حسابداری</span>
                                                </span>
                                                <i class="permium">
                                                    <svg width="11" height="11" viewBox="0 0 11 11" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M0.21967 9.40717C-0.0732232 9.70006 -0.0732232 10.1749 0.21967 10.4678C0.512563 10.7607 0.987437 10.7607 1.28033 10.4678L0.21967 9.40717ZM10.6875 0.75C10.6875 0.335786 10.3517 2.97145e-09 9.9375 1.50485e-07L3.1875 -2.70983e-07C2.77329 -2.70983e-07 2.4375 0.335786 2.4375 0.75C2.4375 1.16421 2.77329 1.5 3.1875 1.5H9.1875V7.5C9.1875 7.91421 9.52329 8.25 9.9375 8.25C10.3517 8.25 10.6875 7.91421 10.6875 7.5L10.6875 0.75ZM0.75 9.9375L1.28033 10.4678L10.4678 1.28033L9.9375 0.75L9.40717 0.21967L0.21967 9.40717L0.75 9.9375Z" fill="currentColor" /></svg>
                                                    <svg width="11" height="11" viewBox="0 0 11 11" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M0.21967 9.40717C-0.0732232 9.70006 -0.0732232 10.1749 0.21967 10.4678C0.512563 10.7607 0.987437 10.7607 1.28033 10.4678L0.21967 9.40717ZM10.6875 0.75C10.6875 0.335786 10.3517 2.97145e-09 9.9375 1.50485e-07L3.1875 -2.70983e-07C2.77329 -2.70983e-07 2.4375 0.335786 2.4375 0.75C2.4375 1.16421 2.77329 1.5 3.1875 1.5H9.1875V7.5C9.1875 7.91421 9.52329 8.25 9.9375 8.25C10.3517 8.25 10.6875 7.91421 10.6875 7.5L10.6875 0.75ZM0.75 9.9375L1.28033 10.4678L10.4678 1.28033L9.9375 0.75L9.40717 0.21967L0.21967 9.40717L0.75 9.9375Z" fill="currentColor" /></svg>
                                                </i>
                                            </span>
                                            <h2 class="at-section-title common-black mb-40 mt-20 yekan">گزارش مالی دقیق، بدون دردسر</h2>
                                            <p class="common-black mb-0">فروش روزانه، تسویه و گزارش‌ها را شفاف و یکجا ببینید</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="row g-4 justify-content-lg-between justify-content-center align-items-end garson-feature-panel" role="tabpanel" id="feature-panel-staff" data-feature-panel="staff" aria-labelledby="feature-tab-staff" hidden>
                                    <div class="col-lg-5 col-12">
                                        <div class="at-about-title-wrap">
                                            <span class="at-btn common-black bg-transparent mb-10 rounded-0 p-0">
                                                <span>
                                                    <span class="text-1 permium">مدیریت کارکنان</span>
                                                    <span class="text-2">مدیریت کارکنان</span>
                                                </span>
                                                <i class="permium">
                                                    <svg width="11" height="11" viewBox="0 0 11 11" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M0.21967 9.40717C-0.0732232 9.70006 -0.0732232 10.1749 0.21967 10.4678C0.512563 10.7607 0.987437 10.7607 1.28033 10.4678L0.21967 9.40717ZM10.6875 0.75C10.6875 0.335786 10.3517 2.97145e-09 9.9375 1.50485e-07L3.1875 -2.70983e-07C2.77329 -2.70983e-07 2.4375 0.335786 2.4375 0.75C2.4375 1.16421 2.77329 1.5 3.1875 1.5H9.1875V7.5C9.1875 7.91421 9.52329 8.25 9.9375 8.25C10.3517 8.25 10.6875 7.91421 10.6875 7.5L10.6875 0.75ZM0.75 9.9375L1.28033 10.4678L10.4678 1.28033L9.9375 0.75L9.40717 0.21967L0.21967 9.40717L0.75 9.9375Z" fill="currentColor" /></svg>
                                                    <svg width="11" height="11" viewBox="0 0 11 11" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M0.21967 9.40717C-0.0732232 9.70006 -0.0732232 10.1749 0.21967 10.4678C0.512563 10.7607 0.987437 10.7607 1.28033 10.4678L0.21967 9.40717ZM10.6875 0.75C10.6875 0.335786 10.3517 2.97145e-09 9.9375 1.50485e-07L3.1875 -2.70983e-07C2.77329 -2.70983e-07 2.4375 0.335786 2.4375 0.75C2.4375 1.16421 2.77329 1.5 3.1875 1.5H9.1875V7.5C9.1875 7.91421 9.52329 8.25 9.9375 8.25C10.3517 8.25 10.6875 7.91421 10.6875 7.5L10.6875 0.75ZM0.75 9.9375L1.28033 10.4678L10.4678 1.28033L9.9375 0.75L9.40717 0.21967L0.21967 9.40717L0.75 9.9375Z" fill="currentColor" /></svg>
                                                </i>
                                            </span>
                                            <h2 class="at-section-title common-black mb-40 mt-20 yekan">شیفت، نقش و عملکرد تیم</h2>
                                            <p class="common-black mb-0">دسترسی‌ها، شیفت‌ها و عملکرد کارکنان را ساده کنترل کنید</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!--Home 3 Section 11-->
                <div class="home-3-section-11 overflow-hidden pb-100" dir="rtl" lang="fa">
                    <div class="container section-fix">
                        <div class="row g-4 section-title-pin align-items-center">
                            <div class="col-xxl-6 col-lg-5">
                                <span class="at-btn common-black bg-transparent mb-10 rounded-0 p-0 text-start">
                                    <span>
                                        <span class="text-1">مسیر سفارش</span>
                                        <span class="text-2">مسیر سفارش</span>
                                    </span>
                                    <i>
                                        <svg width="11" height="11" viewBox="0 0 11 11" fill="none" xmlns="http://www.w3.org/2000/svg">
                                            <path d="M0.21967 9.40717C-0.0732232 9.70006 -0.0732232 10.1749 0.21967 10.4678C0.512563 10.7607 0.987437 10.7607 1.28033 10.4678L0.21967 9.40717ZM10.6875 0.75C10.6875 0.335786 10.3517 2.97145e-09 9.9375 1.50485e-07L3.1875 -2.70983e-07C2.77329 -2.70983e-07 2.4375 0.335786 2.4375 0.75C2.4375 1.16421 2.77329 1.5 3.1875 1.5H9.1875V7.5C9.1875 7.91421 9.52329 8.25 9.9375 8.25C10.3517 8.25 10.6875 7.91421 10.6875 7.5L10.6875 0.75ZM0.75 9.9375L1.28033 10.4678L10.4678 1.28033L9.9375 0.75L9.40717 0.21967L0.21967 9.40717L0.75 9.9375Z" fill="currentColor" />
                                        </svg>
                                        <svg width="11" height="11" viewBox="0 0 11 11" fill="none" xmlns="http://www.w3.org/2000/svg">
                                            <path d="M0.21967 9.40717C-0.0732232 9.70006 -0.0732232 10.1749 0.21967 10.4678C0.512563 10.7607 0.987437 10.7607 1.28033 10.4678L0.21967 9.40717ZM10.6875 0.75C10.6875 0.335786 10.3517 2.97145e-09 9.9375 1.50485e-07L3.1875 -2.70983e-07C2.77329 -2.70983e-07 2.4375 0.335786 2.4375 0.75C2.4375 1.16421 2.77329 1.5 3.1875 1.5H9.1875V7.5C9.1875 7.91421 9.52329 8.25 9.9375 8.25C10.3517 8.25 10.6875 7.91421 10.6875 7.5L10.6875 0.75ZM0.75 9.9375L1.28033 10.4678L10.4678 1.28033L9.9375 0.75L9.40717 0.21967L0.21967 9.40717L0.75 9.9375Z" fill="currentColor" />
                                        </svg>
                                    </i>
                                </span>
                                <h2 class="reveal-text-fa fz-ds-1 mb-30 fw-500 lh-1 yekan">چهار مرحله ساده؛ یک تجربه کامل.</h2>
                            </div>
                            <div class="col-xxl-6 col-lg-7 p-relative">
                                <div class="scroll-section vertical-section section">
                                    <div class="wrapper">
                                        <div role="list" class="list">
                                            <div class="item">
                                                <article class="blog-card-2 bg-neutral-0 py-5">
                                                    <div class="blog-card-2__left flex-grow-1">
                                                        <span class="blog-card-2__category">01</span>
                                                        <h3 class="h6 blog-card-2__title">
                                                            <span class="blog-card-2__title-link">اسکن منوی دیجیتال</span>
                                                        </h3>
                                                        <p class="blog-card-2__meta">
                                                            <span class="blog-card-2__meta-text">منوی QR بدون کاغذ و مراجعه به پیشخوان</span>
                                                        </p>
                                                    </div>
                                                    <div class="blog-card-2__thumb hover-effect-1">
                                                        <span class="blog-card-2__img-link">
                                                            <img src="{{ asset('landing/order-flow-scan.png') }}" class="blog-card-2__img" alt="اسکن منو" loading="lazy" decoding="async" width="640" height="400">
                                                        </span>
                                                    </div>
                                                </article>
                                            </div>
                                            <div class="item">
                                                <article class="blog-card-2 bg-neutral-0 py-5">
                                                    <div class="blog-card-2__left flex-grow-1">
                                                        <span class="blog-card-2__category">02</span>
                                                        <h3 class="h6 blog-card-2__title">
                                                            <span class="blog-card-2__title-link">ثبت سفارش</span>
                                                        </h3>
                                                        <p class="blog-card-2__meta">
                                                            <span class="blog-card-2__meta-text">با عکس غذا و امکان سفارش مجدد، میانگین سبد خرید معمولاً بالاتر می‌رود.</span>
                                                        </p>
                                                    </div>
                                                    <div class="blog-card-2__thumb hover-effect-1">
                                                        <span class="blog-card-2__img-link">
                                                            <img src="{{ asset('landing/order-flow-order.png') }}" class="blog-card-2__img" alt="ثبت سفارش" loading="lazy" decoding="async" width="640" height="400">
                                                        </span>
                                                    </div>
                                                </article>
                                            </div>
                                            <div class="item">
                                                <article class="blog-card-2 bg-neutral-0 py-5">
                                                    <div class="blog-card-2__left flex-grow-1">
                                                        <span class="blog-card-2__category">03</span>
                                                        <h3 class="h6 blog-card-2__title">
                                                            <span class="blog-card-2__title-link">پرداخت</span>
                                                        </h3>
                                                        <p class="blog-card-2__meta">
                                                            <span class="blog-card-2__meta-text">پرداخت با ثبت نام و شماره مشتری و اتصال به درگاه‌های پرداخت رایج.</span>
                                                        </p>
                                                    </div>
                                                    <div class="blog-card-2__thumb hover-effect-1">
                                                        <span class="blog-card-2__img-link">
                                                            <img src="{{ asset('landing/order-flow-payment.png') }}" class="blog-card-2__img" alt="پرداخت" loading="lazy" decoding="async" width="640" height="400">
                                                        </span>
                                                    </div>
                                                </article>
                                            </div>
                                            <div class="item">
                                                <article class="blog-card-2 bg-neutral-0 py-5">
                                                    <div class="blog-card-2__left flex-grow-1">
                                                        <span class="blog-card-2__category">04</span>
                                                        <h3 class="h6 blog-card-2__title">
                                                            <span class="blog-card-2__title-link">رهگیری و تحویل</span>
                                                        </h3>
                                                        <p class="blog-card-2__meta">
                                                            <span class="blog-card-2__meta-text">رهگیری وضعیت سفارش در مطبخ و میز مشتری و مدیر مجموعه.</span>
                                                        </p>
                                                    </div>
                                                    <div class="blog-card-2__thumb hover-effect-1">
                                                        <span class="blog-card-2__img-link">
                                                            <img src="{{ asset('landing/order-flow-delivery.png') }}" class="blog-card-2__img" alt="رهگیری و تحویل" loading="lazy" decoding="async" width="640" height="400">
                                                        </span>
                                                    </div>
                                                </article>
                                            </div>
                                            <div class="item">
                                                <article class="blog-card-2 blog-card-2--premium py-5">
                                                    <div class="blog-card-2__left flex-grow-1">
                                                        <span class="blog-card-2__category">در نهایت</span>
                                                        <h3 class="h5 blog-card-2__title">
                                                            <span class="blog-card-2__title-link permium">همش تو گارسون</span>
                                                        </h3>
                                                        <p class="blog-card-2__meta">
                                                            <span class="blog-card-2__meta-text">از اسکن منو تا تحویل، همه چیز در یک تجربه واحد و یکپارچه کنار هم قرار می‌گیرد.</span>
                                                        </p>
                                                    </div>
                                                </article>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Home 14 / Section 5 — Plans (RTL, Persian — گارسون) -->
                @php
                    $landingPlans = ($plans ?? collect())->values();
                    $planIconFiles = [
                        'sec-5-icon-1.webp',
                        'sec-5-icon-2.webp',
                        'sec-5-icon-3.webp',
                        'sec-5-icon-4.webp',
                    ];
                    $plansCount = $landingPlans->count();
                    $plansEyebrowMeta = $plansCount
                        ? ('— مشاوره رایگان · بدون پرداخت آنلاین')
                        : '— به‌زودی';
                @endphp
                <section class="sec-5-home-14 changeless" id="plans" dir="rtl" lang="fa" aria-label="پلن‌های گارسون">
                    <div class="sec-5-home-14__inner">

                        <div class="sec-5-home-14__head">
                            <div class="sec-5-home-14__head-left">
                                <div class="sec-5-home-14__eyebrow at_fade_anim" data-fade-from="bottom" data-delay=".1">
                                    <span class="sec-5-home-14__eyebrow-dot" aria-hidden="true"></span>
                                    <span class="sec-5-home-14__eyebrow-key">پلن‌ها</span>
                                    <span class="sec-5-home-14__eyebrow-meta">{!! $plansEyebrowMeta !!}</span>
                                </div>
                                <h2 class="sec-5-home-14__title reveal-text-fa mb-0 yekan">
                                    مقیاس مجموعه را<br>انتخاب کنید.
                                </h2>
                            </div>
                            <div class="sec-5-home-14__head-right at_fade_anim" data-fade-from="bottom" data-delay=".2">
                                <p class="sec-5-home-14__head-copy mb-0">
                                    از کافه کوچک تا چند شعبه؛ پلن مناسب را بزنید،<br>
                                    شماره بگذارید — خودمان تماس می‌گیریم. بدون پرداخت آنلاین.
                                </p>
                                <div class="at-btn-group at_fade_anim" data-delay=".4" data-fade-from="bottom" data-ease="bounce">
                                    <button type="button" class="at-btn-circle" data-plan-lead-open aria-label="درخواست تماس مشاوره">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="15" viewBox="0 0 16 15" fill="none" aria-hidden="true">
                                            <path d="M0.0001297 8.99993L0 3.00407e-05L2 0L2.0001 6.99993L12.1719 7.00003L8.22224 3.05027L9.63644 1.63606L16.0003 8.00003L9.63644 14.364L8.22224 12.9497L12.1719 9.00003L0.0001297 8.99993Z" fill="currentColor" />
                                        </svg>
                                    </button>
                                    <button type="button" class="at-btn z-index-1" data-plan-lead-open>درخواست تماس</button>
                                    <button type="button" class="at-btn-circle" data-plan-lead-open aria-label="باز کردن فرم درخواست تماس">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="15" viewBox="0 0 16 15" fill="none" aria-hidden="true">
                                            <path d="M0.0001297 8.99993L0 3.00407e-05L2 0L2.0001 6.99993L12.1719 7.00003L8.22224 3.05027L9.63644 1.63606L16.0003 8.00003L9.63644 14.364L8.22224 12.9497L12.1719 9.00003L0.0001297 8.99993Z" fill="currentColor" />
                                        </svg>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <ul class="sec-5-home-14__list list-unstyled mb-0">
                            @forelse ($landingPlans as $index => $plan)
                                @php
                                    $planName = !empty($plan->translations->{get_lang()}->name)
                                        ? $plan->translations->{get_lang()}->name
                                        : $plan->name;
                                    $planDesc = !empty($plan->translations->{get_lang()}->description)
                                        ? $plan->translations->{get_lang()}->description
                                        : ($plan->description ?: '');
                                    $rowNum = str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT);
                                    $iconFile = $planIconFiles[$index % count($planIconFiles)];
                                    $rotate = $index % 2 === 0 ? '9deg' : 'positive-9deg';
                                    $monthly = (float) $plan->monthly_price;
                                    $priceLabel = $monthly > 0
                                        ? 'از '.price_format($monthly).' تومان / ماه'
                                        : 'قیمت توافقی';
                                    $ctaLabel = 'درخواست تماس';
                                @endphp
                                <li class="sec-5-home-14__row at_fade_anim {{ $plan->recommended === 'yes' ? 'is-recommended' : '' }}"
                                    data-fade-from="bottom"
                                    data-delay=".{{ min($index + 1, 4) }}"
                                    data-img-award="assets/imgs/pages/home-14/{{ $iconFile }}"
                                    data-rotate="{{ $rotate }}">
                                    <button type="button"
                                       class="sec-5-home-14__row-link"
                                       data-plan-lead-open
                                       data-plan-id="{{ $plan->id }}"
                                       data-plan-name="{{ $planName }}"
                                       data-plan-price="{{ $priceLabel }}">
                                        <span class="sec-5-home-14__row-num">[ <span class="text-scramble" data-scramble-text="{{ $rowNum }}">{{ $rowNum }}</span> ]</span>
                                        <span class="sec-5-home-14__row-icon">
                                            <img src="{{ asset('landing/garcon/assets/imgs/pages/home-14/'.$iconFile) }}" alt="پلن {{ $planName }}" loading="lazy" decoding="async" width="64" height="64">
                                        </span>
                                        <span class="sec-5-home-14__row-meta">
                                            <span class="sec-5-home-14__row-title">{{ $planName }}</span>
                                            <span class="sec-5-home-14__row-desc">{{ $planDesc }}</span>
                                        </span>
                                        <span class="sec-5-home-14__row-price">
                                            <span class="sec-5-home-14__row-price-amount">{{ $priceLabel }}</span>
                                            @if ($monthly > 0)
                                                <span class="sec-5-home-14__row-price-note">قیمت نهایی بعد از مشاوره</span>
                                            @endif
                                            <span class="sec-5-home-14__row-price-cta">{{ $ctaLabel }} &larr;</span>
                                        </span>
                                        <span class="sec-5-home-14__row-arrow" aria-hidden="true">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="19" viewBox="0 0 24 24" fill="none">
                                                <path d="M7 17L17 7M9 7h8v8" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                                            </svg>
                                        </span>
                                    </button>
                                </li>
                            @empty
                                <li class="sec-5-home-14__row">
                                    <button type="button" class="sec-5-home-14__row-link" data-plan-lead-open>
                                        <span class="sec-5-home-14__row-meta">
                                            <span class="sec-5-home-14__row-title">پلن‌ها به‌زودی</span>
                                            <span class="sec-5-home-14__row-desc">شماره بگذارید؛ برای مشاوره رایگان تماس می‌گیریم.</span>
                                        </span>
                                        <span class="sec-5-home-14__row-price">
                                            <span class="sec-5-home-14__row-price-cta">درخواست تماس &larr;</span>
                                        </span>
                                    </button>
                                </li>
                            @endforelse
                        </ul>

                    </div>
                </section>

                <!--Home 2 Section 11-->
                <div class="container-2200" dir="rtl" lang="fa">
                    <div class="home-2-section-11 postbox-scroll-zoom mx-lg-3 mx-2 mt-50 align-items-center justify-content-center">
                        <div class="postbox-item-wrap">
                            <div class="postbox-item">
                                <div class="postbox-thumb p-relative rounded-5">
                                    <div class="postbox-scroll-zoom-marquee" aria-hidden="true">
                                        <div class="postbox-scroll-zoom-marquee-row dir-left">
                                            <div class="postbox-scroll-zoom-marquee-track">
                                                <span>ویدیوی معرفی 2026</span><span>&bull;</span><span>همین حالا ببین</span><span>&bull;</span><span>پخش</span><span>&bull;</span><span>سامانه گارسون</span><span>&bull;</span>
                                                <span>ویدیوی معرفی 2026</span><span>&bull;</span><span>همین حالا ببین</span><span>&bull;</span><span>پخش</span><span>&bull;</span><span>سامانه گارسون</span><span>&bull;</span>
                                            </div>
                                        </div>
                                        <div class="postbox-scroll-zoom-marquee-row dir-right">
                                            <div class="postbox-scroll-zoom-marquee-track">
                                                <span>اسکرول کن تا باز شود</span><span>&bull;</span><span>گارسون</span><span>&bull;</span><span>پشت صحنه</span><span>&bull;</span><span>2026</span><span>&bull;</span>
                                                <span>اسکرول کن تا باز شود</span><span>&bull;</span><span>گارسون</span><span>&bull;</span><span>پشت صحنه</span><span>&bull;</span><span>2026</span><span>&bull;</span>
                                            </div>
                                        </div>
                                        <div class="postbox-scroll-zoom-marquee-row dir-left">
                                            <div class="postbox-scroll-zoom-marquee-track">
                                                <span>پخش</span><span>&bull;</span><span>ویدیو</span><span>&bull;</span><span>استودیو گارسون</span><span>&bull;</span><span>تماشا</span><span>&bull;</span>
                                                <span>پخش</span><span>&bull;</span><span>ویدیو</span><span>&bull;</span><span>استودیو گارسون</span><span>&bull;</span><span>تماشا</span><span>&bull;</span>
                                            </div>
                                        </div>
                                        <div class="postbox-scroll-zoom-marquee-row dir-right">
                                            <div class="postbox-scroll-zoom-marquee-track">
                                                <span>مدیریت رستوران</span><span>&bull;</span><span>ویدیوی معرفی 2026</span><span>&bull;</span><span>پخش</span><span>&bull;</span><span>همین حالا ببین</span><span>&bull;</span>
                                                <span>مدیریت رستوران</span><span>&bull;</span><span>ویدیوی معرفی 2026</span><span>&bull;</span><span>پخش</span><span>&bull;</span><span>همین حالا ببین</span><span>&bull;</span>
                                            </div>
                                        </div>
                                    </div>
                                    <span class="postbox-scroll-zoom-img-wrap">
                                        <img class="postbox-scroll-zoom-img img-cover" src="{{ asset('landing/garcon/assets/imgs/pages/bg-img-2.webp') }}" alt="نمای معرفی گارسون" loading="lazy" decoding="async" width="1920" height="1080">
                                    </span>
                                    <div class="postbox-play-btn postbox-scroll-zoom-play z-index-1 d-flex align-items-center justify-content-center gap-3">
                                        <span class="h1 text-white d-none d-md-flex yekan mb-0" aria-hidden="true">پخش</span>
                                        <a href="#contact" aria-label="درخواست دمو برای مشاهده معرفی گارسون">
                                            <span class="text-white">
                                                <svg width="15" height="18" viewBox="0 0 15 18" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                                    <path d="M15 9L0 17.6603L0 0.339746L15 9Z" fill="currentColor" />
                                                </svg>
                                            </span>
                                        </a>
                                        <span class="h1 text-white d-none d-md-flex yekan mb-0" aria-hidden="true">ویدیو</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Home 12 / Section 8 — FAQ (RTL, Persian — گارسون) -->
                <section class="sec-8-home-12" id="faq" dir="rtl" lang="fa" aria-label="سوالات متداول">
                    <div class="container">

                        <header class="sec-8-home-12__header">
                            <p class="sec-8-home-12__eyebrow at_fade_anim" data-fade-from="bottom" data-delay=".05">سوالات متداول</p>
                            <h2 class="sec-8-home-12__title reveal-text-fa mb-0">پاسخ پرسش‌های پرتکرار.</h2>
                        </header>

                        <div class="sec-8-home-12__list">

                            <details class="sec-8-home-12__item at_fade_anim" data-fade-from="bottom" data-delay=".05" name="garson-faq" open>
                                <summary class="sec-8-home-12__summary">
                                    <span class="sec-8-home-12__question">راه‌اندازی گارسون چقدر طول می‌کشد؟</span>
                                    <span class="sec-8-home-12__toggle" aria-hidden="true">
                                        <span class="sec-8-home-12__bar sec-8-home-12__bar--h"></span>
                                        <span class="sec-8-home-12__bar sec-8-home-12__bar--v"></span>
                                    </span>
                                </summary>
                                <div class="sec-8-home-12__answer">
                                    <span class="sec-8-home-12__divider" aria-hidden="true"></span>
                                    <p class="mb-0">معمولاً در کمتر از ۴۸ ساعت آماده استفاده می‌شوید. برای مجموعه‌های چندشعبه‌ای یا منوی پیچیده‌تر، زمان‌بندی شفاف از همان ابتدا اعلام می‌شود.</p>
                                </div>
                            </details>

                            <details class="sec-8-home-12__item at_fade_anim" data-fade-from="bottom" data-delay=".1" name="garson-faq">
                                <summary class="sec-8-home-12__summary">
                                    <span class="sec-8-home-12__question">فرآیند استقرار و آموزش چگونه است؟</span>
                                    <span class="sec-8-home-12__toggle" aria-hidden="true">
                                        <span class="sec-8-home-12__bar sec-8-home-12__bar--h"></span>
                                        <span class="sec-8-home-12__bar sec-8-home-12__bar--v"></span>
                                    </span>
                                </summary>
                                <div class="sec-8-home-12__answer">
                                    <span class="sec-8-home-12__divider" aria-hidden="true"></span>
                                    <p class="mb-0">با یک جلسه کوتاه شروع می‌کنیم، منو و میزها را تنظیم می‌کنیم، سپس تیم سالن و مطبخ را آموزش می‌دهیم تا همه با مسیر سفارش آشنا شوند.</p>
                                </div>
                            </details>

                            <details class="sec-8-home-12__item at_fade_anim" data-fade-from="bottom" data-delay=".15" name="garson-faq">
                                <summary class="sec-8-home-12__summary">
                                    <span class="sec-8-home-12__question">پشتیبانی و پاسخگویی چگونه انجام می‌شود؟</span>
                                    <span class="sec-8-home-12__toggle" aria-hidden="true">
                                        <span class="sec-8-home-12__bar sec-8-home-12__bar--h"></span>
                                        <span class="sec-8-home-12__bar sec-8-home-12__bar--v"></span>
                                    </span>
                                </summary>
                                <div class="sec-8-home-12__answer">
                                    <span class="sec-8-home-12__divider" aria-hidden="true"></span>
                                    <p class="mb-0">یک کانال مستقیم پشتیبانی دارید؛ در ساعات کاری سریع پاسخ می‌گیرید و برای مسائل فوری، اولویت رسیدگی مشخص است.</p>
                                </div>
                            </details>

                            <details class="sec-8-home-12__item at_fade_anim" data-fade-from="bottom" data-delay=".2" name="garson-faq">
                                <summary class="sec-8-home-12__summary">
                                    <span class="sec-8-home-12__question">آیا با سخت‌افزار و درگاه پرداخت فعلی‌مان سازگار است؟</span>
                                    <span class="sec-8-home-12__toggle" aria-hidden="true">
                                        <span class="sec-8-home-12__bar sec-8-home-12__bar--h"></span>
                                        <span class="sec-8-home-12__bar sec-8-home-12__bar--v"></span>
                                    </span>
                                </summary>
                                <div class="sec-8-home-12__answer">
                                    <span class="sec-8-home-12__divider" aria-hidden="true"></span>
                                    <p class="mb-0">بله. گارسون روی تبلت، موبایل و سیستم‌های رایج سالن کار می‌کند و به درگاه‌های پرداخت متداول متصل می‌شود.</p>
                                </div>
                            </details>

                            <details class="sec-8-home-12__item at_fade_anim" data-fade-from="bottom" data-delay=".25" name="garson-faq">
                                <summary class="sec-8-home-12__summary">
                                    <span class="sec-8-home-12__question">چه امکاناتی در نسخه نهایی دریافت می‌کنم؟</span>
                                    <span class="sec-8-home-12__toggle" aria-hidden="true">
                                        <span class="sec-8-home-12__bar sec-8-home-12__bar--h"></span>
                                        <span class="sec-8-home-12__bar sec-8-home-12__bar--v"></span>
                                    </span>
                                </summary>
                                <div class="sec-8-home-12__answer">
                                    <span class="sec-8-home-12__divider" aria-hidden="true"></span>
                                    <p class="mb-0">{{ $faqFeaturesAnswer }}</p>
                                </div>
                            </details>

                            <details class="sec-8-home-12__item at_fade_anim" data-fade-from="bottom" data-delay=".3" name="garson-faq">
                                <summary class="sec-8-home-12__summary">
                                    <span class="sec-8-home-12__question">با رشد مجموعه می‌توان مقیاس را افزایش داد؟</span>
                                    <span class="sec-8-home-12__toggle" aria-hidden="true">
                                        <span class="sec-8-home-12__bar sec-8-home-12__bar--h"></span>
                                        <span class="sec-8-home-12__bar sec-8-home-12__bar--v"></span>
                                    </span>
                                </summary>
                                <div class="sec-8-home-12__answer">
                                    <span class="sec-8-home-12__divider" aria-hidden="true"></span>
                                    <p class="mb-0">بله. از یک کافه کوچک تا چند شعبه، ساختار گارسون برای توسعه طراحی شده و مسیر ارتقا مشخص است.</p>
                                </div>
                            </details>

                            <details class="sec-8-home-12__item at_fade_anim" data-fade-from="bottom" data-delay=".35" name="garson-faq">
                                <summary class="sec-8-home-12__summary">
                                    <span class="sec-8-home-12__question">روی چه پلتفرم‌ها و دستگاه‌هایی کار می‌کند؟</span>
                                    <span class="sec-8-home-12__toggle" aria-hidden="true">
                                        <span class="sec-8-home-12__bar sec-8-home-12__bar--h"></span>
                                        <span class="sec-8-home-12__bar sec-8-home-12__bar--v"></span>
                                    </span>
                                </summary>
                                <div class="sec-8-home-12__answer">
                                    <span class="sec-8-home-12__divider" aria-hidden="true"></span>
                                    <p class="mb-0">وب‌اپلیکیشن واکنش‌گرا؛ روی موبایل مشتری، تبلت سالن و دسکتاپ مدیر بدون نصب پیچیده در دسترس است.</p>
                                </div>
                            </details>

                            <details class="sec-8-home-12__item at_fade_anim" data-fade-from="bottom" data-delay=".4" name="garson-faq">
                                <summary class="sec-8-home-12__summary">
                                    <span class="sec-8-home-12__question">چطور درخواست دمو بدهم؟</span>
                                    <span class="sec-8-home-12__toggle" aria-hidden="true">
                                        <span class="sec-8-home-12__bar sec-8-home-12__bar--h"></span>
                                        <span class="sec-8-home-12__bar sec-8-home-12__bar--v"></span>
                                    </span>
                                </summary>
                                <div class="sec-8-home-12__answer">
                                    <span class="sec-8-home-12__divider" aria-hidden="true"></span>
                                    <p class="mb-0">از دکمه «درخواست دمو» اقدام کنید؛ معمولاً ظرف دو روز کاری برای هماهنگی تماس می‌گیریم.</p>
                                </div>
                            </details>

                        </div>
                    </div>
                </section>

                @if($landingBlogs->isNotEmpty())
                <!-- Home 2 Section 13 — Blog (RTL, Persian — گارسون) -->
                <div class="home-2-section-13 pb-100" id="blog" dir="rtl" lang="fa" aria-label="مقالات و مجله گارسون">
                    <div class="container">
                        <div class="row">
                            <div class="col-12">
                                <div class="d-flex flex-wrap gap-4 align-items-end justify-content-between border-bottom border-neutral-100 pb-4 bg-neutral-0 at-header-pin p-relative z-index-3 pt-100">
                                    <div>
                                        <span class="at-btn common-black bg-transparent mb-10 rounded-0 p-0">
                                            <span>
                                                <span class="text-1">مقالات و مجله</span>
                                                <span class="text-2">مقالات و مجله</span>
                                            </span>
                                            <i aria-hidden="true">
                                                <svg width="11" height="11" viewBox="0 0 11 11" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M0.21967 9.40717C-0.0732232 9.70006 -0.0732232 10.1749 0.21967 10.4678C0.512563 10.7607 0.987437 10.7607 1.28033 10.4678L0.21967 9.40717ZM10.6875 0.75C10.6875 0.335786 10.3517 2.97145e-09 9.9375 1.50485e-07L3.1875 -2.70983e-07C2.77329 -2.70983e-07 2.4375 0.335786 2.4375 0.75C2.4375 1.16421 2.77329 1.5 3.1875 1.5H9.1875V7.5C9.1875 7.91421 9.52329 8.25 9.9375 8.25C10.3517 8.25 10.6875 7.91421 10.6875 7.5L10.6875 0.75ZM0.75 9.9375L1.28033 10.4678L10.4678 1.28033L9.9375 0.75L9.40717 0.21967L0.21967 9.40717L0.75 9.9375Z" fill="currentColor"></path></svg>
                                                <svg width="11" height="11" viewBox="0 0 11 11" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M0.21967 9.40717C-0.0732232 9.70006 -0.0732232 10.1749 0.21967 10.4678C0.512563 10.7607 0.987437 10.7607 1.28033 10.4678L0.21967 9.40717ZM10.6875 0.75C10.6875 0.335786 10.3517 2.97145e-09 9.9375 1.50485e-07L3.1875 -2.70983e-07C2.77329 -2.70983e-07 2.4375 0.335786 2.4375 0.75C2.4375 1.16421 2.77329 1.5 3.1875 1.5H9.1875V7.5C9.1875 7.91421 9.52329 8.25 9.9375 8.25C10.3517 8.25 10.6875 7.91421 10.6875 7.5L10.6875 0.75ZM0.75 9.9375L1.28033 10.4678L10.4678 1.28033L9.9375 0.75L9.40717 0.21967L0.21967 9.40717L0.75 9.9375Z" fill="currentColor"></path></svg>
                                            </i>
                                        </span>
                                        <h2 class="fz-ds-2 mb-0 yekan">از داخل گارسون</h2>
                                    </div>
                                    <div>
                                        <a class="at-btn px-5" href="{{ route('blog.index') }}">
                                            <span>
                                                <span class="text-1">همه مقالات</span>
                                                <span class="text-2">همه مقالات</span>
                                            </span>
                                            <i aria-hidden="true">
                                                <svg width="11" height="11" viewBox="0 0 11 11" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M0.21967 9.40717C-0.0732232 9.70006 -0.0732232 10.1749 0.21967 10.4678C0.512563 10.7607 0.987437 10.7607 1.28033 10.4678L0.21967 9.40717ZM10.6875 0.75C10.6875 0.335786 10.3517 2.97145e-09 9.9375 1.50485e-07L3.1875 -2.70983e-07C2.77329 -2.70983e-07 2.4375 0.335786 2.4375 0.75C2.4375 1.16421 2.77329 1.5 3.1875 1.5H9.1875V7.5C9.1875 7.91421 9.52329 8.25 9.9375 8.25C10.3517 8.25 10.6875 7.91421 10.6875 7.5L10.6875 0.75ZM0.75 9.9375L1.28033 10.4678L10.4678 1.28033L9.9375 0.75L9.40717 0.21967L0.21967 9.40717L0.75 9.9375Z" fill="currentColor"></path></svg>
                                                <svg width="11" height="11" viewBox="0 0 11 11" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M0.21967 9.40717C-0.0732232 9.70006 -0.0732232 10.1749 0.21967 10.4678C0.512563 10.7607 0.987437 10.7607 1.28033 10.4678L0.21967 9.40717ZM10.6875 0.75C10.6875 0.335786 10.3517 2.97145e-09 9.9375 1.50485e-07L3.1875 -2.70983e-07C2.77329 -2.70983e-07 2.4375 0.335786 2.4375 0.75C2.4375 1.16421 2.77329 1.5 3.1875 1.5H9.1875V7.5C9.1875 7.91421 9.52329 8.25 9.9375 8.25C10.3517 8.25 10.6875 7.91421 10.6875 7.5L10.6875 0.75ZM0.75 9.9375L1.28033 10.4678L10.4678 1.28033L9.9375 0.75L9.40717 0.21967L0.21967 9.40717L0.75 9.9375Z" fill="currentColor"></path></svg>
                                            </i>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="row p-relative z-1">
                            <div class="col-xxl-9 me-auto mt-70">
                                <div class="home-2-section-13__slider swiper">
                                    <div class="swiper-wrapper home-2-section-13__track">
                                        @foreach ($landingBlogs as $blogPost)
                                            @php
                                                $blogUrl = route('blog.single', [$blogPost->id, $blogPost->slug]);
                                                $blogImage = !empty($blogPost->image)
                                                    ? asset('storage/blog/'.$blogPost->image)
                                                    : asset('landing/garcon/assets/imgs/pages/img-50.webp');
                                                $blogAuthor = optional($blogPost->user)->name ?? 'گارسون';
                                                $blogCategory = $blogPost->categories->first()?->title ?? 'مجله';
                                                $blogExcerpt = \Illuminate\Support\Str::limit(strip_tags($blogPost->description ?? ''), 120);
                                            @endphp
                                            <div class="swiper-slide">
                                                <article class="blog-card-2 blog-card-2-wrap scroll-move-up" data-category="{{ $blogCategory }}">
                                                    <div class="blog-card-2__left">
                                                        <span class="blog-card-2__category">{{ $blogCategory }}</span>
                                                        <h3 class="h6 blog-card-2__title fw-600">
                                                            <a href="{{ $blogUrl }}" class="blog-card-2__title-link">{{ $blogPost->title }}</a>
                                                        </h3>
                                                    </div>
                                                    <div class="blog-card-2__thumb hover-effect-1">
                                                        <a href="{{ $blogUrl }}" class="blog-card-2__img-link">
                                                            <img src="{{ $blogImage }}" class="blog-card-2__img" alt="{{ $blogPost->title }}" loading="lazy" decoding="async" width="640" height="400">
                                                        </a>
                                                    </div>
                                                    <div class="blog-card-2__right">
                                                        <p class="blog-card-2__excerpt">{{ $blogExcerpt }}</p>
                                                        <p class="blog-card-2__meta">
                                                            <span class="blog-card-2__meta-text">نوشته </span>
                                                            <span class="blog-card-2__author">{{ $blogAuthor }}</span>
                                                            <span class="blog-card-2__meta-text"> – {{ $blogPost->created_at?->translatedFormat('j F Y') }}</span>
                                                        </p>
                                                    </div>
                                                </article>
                                            </div>
                                        @endforeach
                                    </div>
                                    <div class="swiper-pagination home-2-section-13__pagination" aria-label="صفحه‌بندی مقالات"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                @endif

            </main>

            <!-- Footer 12 (Home 12) — Figma: footer 12 (4109:3525) — RTL FA گارسون -->
            <footer class="footer-12 changeless" id="contact" dir="rtl" lang="fa" aria-label="پاورقی گارسون">

                <!-- ─── CTA strip ─────────────────────────────── -->
                <div class="footer-12__cta">
                    <div class="container-fluid px-3 px-lg-5">
                        <div class="footer-12__cta-inner">

                            <span class="footer-12__cta-pill at_fade_anim" data-fade-from="bottom" data-delay=".05">
                                <span class="footer-12__cta-pill-dot" aria-hidden="true"></span>
                                <span class="footer-12__cta-pill-text">آماده همکاری هستیم</span>
                            </span>

                            <h2 class="footer-12__cta-title reveal-text-fa mb-0">
                                <span class="d-block">دموی رایگان گارسون را</span>
                                <span class="d-block">برای سالن خود درخواست کنید.</span>
                            </h2>

                            <p class="footer-12__cta-sub mb-0 at_fade_anim" data-fade-from="bottom" data-delay=".15">پیام بگذارید؛ معمولاً ظرف دو روز کاری پاسخ می‌دهیم.</p>

                            <form class="footer-12__cta-form at_fade_anim" data-fade-from="bottom" data-delay=".25" action="{{ route('contact.send') }}" method="post" data-footer-demo-form>
                                @csrf
                                <input type="hidden" name="source" value="landing_footer">
                                <input type="hidden" name="name" value="درخواست دمو" data-footer-demo-name>
                                <input type="hidden" name="subject" value="درخواست دمو و مشاوره" data-footer-demo-subject>
                                <input type="hidden" name="message" value="درخواست تماس برای دمو و مشاوره از لندینگ" data-footer-demo-message>
                                <input type="hidden" name="plan_id" value="" data-footer-demo-plan-id>
                                <input type="hidden" name="plan_name" value="" data-footer-demo-plan-name>
                                <p class="footer-12__cta-plan-hint mb-0" data-footer-demo-plan-hint hidden></p>
                                {{-- Captcha must stay outside the pill row: reCAPTCHA is ~304px and
                                     breaks inline-flex + border-radius:999px when it loads async. --}}
                                <div class="footer-12__cta-row">
                                    <label class="visually-hidden" for="footer12Phone">شماره همراه</label>
                                    <input id="footer12Phone" class="footer-12__cta-input" type="tel" name="phone" placeholder="۰۹۱۲۱۲۳۴۵۶۷" required autocomplete="tel" inputmode="tel" maxlength="13" pattern="(?:\+?98|0)?9[0-9۰-۹]{9}" value="{{ old('phone') }}" data-footer-demo-phone>
                                    <button class="footer-12__cta-submit" type="submit" data-footer-demo-submit>
                                        <span>درخواست دمو</span>
                                    </button>
                                </div>
                                <div class="footer-12__captcha">
                                    {!! display_captcha() !!}
                                </div>
                            </form>

                        </div>
                    </div>
                </div>

                <!-- ─── Footer main ───────────────────────────── -->
                <div class="footer-12__main">
                    <div class="container-fluid px-3 px-lg-5">

                        <span class="footer-12__divider" aria-hidden="true"></span>

                        <div class="footer-12__columns">

                            <!-- Brand column -->
                            <div class="footer-12__col footer-12__col--brand at_fade_anim" data-fade-from="bottom" data-delay=".05">
                                <a class="footer-12__brand" href="{{ route('home') }}" aria-label="گارسون — صفحه اصلی">
                                    <img class="footer-12__brand-logo" src="{{ asset('landing/garcon/assets/imgs/template/logo/favicon.svg') }}" alt="گارسون" loading="lazy" decoding="async" width="40" height="40">
                                    <span class="footer-12__brand-name">گارسون</span>
                                </a>
                                <p class="footer-12__brand-desc">نرم‌افزار یکپارچه مدیریت کافه و رستوران با منوی دیجیتال، سفارش‌گیری، حسابداری، کنترل میز و مدیریت کارکنان.</p>
                                @if(!empty($socialLinks))
                                <div class="at-hero-social footer-12__socials" aria-label="شبکه‌های اجتماعی">
                                    @if(!empty($socialLinks['twitter']))
                                    <a href="{{ $socialLinks['twitter'] }}" rel="noopener noreferrer" target="_blank">
                                        توییتر
                                        <svg xmlns="http://www.w3.org/2000/svg" width="9" height="10" viewBox="0 0 9 10" fill="none" aria-hidden="true">
                                            <path d="M5.62494 9.99994L0.562517 10L0.5625 8.75003L4.49994 8.74996L4.5 2.39273L2.27828 4.86124L1.48278 3.97739L5.0625 0L8.64225 3.97739L7.84676 4.86124L5.625 2.3927L5.62494 9.99994Z" fill="currentColor" />
                                        </svg>
                                    </a>
                                    @endif
                                    @if(!empty($socialLinks['linkedin']))
                                    <a href="{{ $socialLinks['linkedin'] }}" rel="noopener noreferrer" target="_blank">
                                        لینکدین
                                        <svg xmlns="http://www.w3.org/2000/svg" width="9" height="10" viewBox="0 0 9 10" fill="none" aria-hidden="true">
                                            <path d="M5.62494 9.99994L0.562517 10L0.5625 8.75003L4.49994 8.74996L4.5 2.39273L2.27828 4.86124L1.48278 3.97739L5.0625 0L8.64225 3.97739L7.84676 4.86124L5.625 2.3927L5.62494 9.99994Z" fill="currentColor" />
                                        </svg>
                                    </a>
                                    @endif
                                    @if(!empty($socialLinks['instagram']))
                                    <a href="{{ $socialLinks['instagram'] }}" rel="noopener noreferrer" target="_blank">
                                        اینستاگرام
                                        <svg xmlns="http://www.w3.org/2000/svg" width="9" height="10" viewBox="0 0 9 10" fill="none" aria-hidden="true">
                                            <path d="M5.62494 9.99994L0.562517 10L0.5625 8.75003L4.49994 8.74996L4.5 2.39273L2.27828 4.86124L1.48278 3.97739L5.0625 0L8.64225 3.97739L7.84676 4.86124L5.625 2.3927L5.62494 9.99994Z" fill="currentColor" />
                                        </svg>
                                    </a>
                                    @endif
                                    @if(!empty($socialLinks['youtube']))
                                    <a href="{{ $socialLinks['youtube'] }}" rel="noopener noreferrer" target="_blank">
                                        یوتیوب
                                        <svg xmlns="http://www.w3.org/2000/svg" width="9" height="10" viewBox="0 0 9 10" fill="none" aria-hidden="true">
                                            <path d="M5.62494 9.99994L0.562517 10L0.5625 8.75003L4.49994 8.74996L4.5 2.39273L2.27828 4.86124L1.48278 3.97739L5.0625 0L8.64225 3.97739L7.84676 4.86124L5.625 2.3927L5.62494 9.99994Z" fill="currentColor" />
                                        </svg>
                                    </a>
                                    @endif
                                </div>
                                @endif
                            </div>

                            <!-- Product -->
                            <div class="footer-12__col at_fade_anim" data-fade-from="bottom" data-delay=".1">
                                <p class="footer-12__col-title">محصول</p>
                                <ul class="footer-12__col-links">
                                    <li><a href="#about">نرم افزار رستوران</a></li>
                                    <li><a href="{{ route('digital-menu') }}">منوی دیجیتال</a></li>
                                    <li><a href="{{ route('pricing') }}">قیمت‌ها</a></li>
                                    <li><a href="#contact">درخواست دمو</a></li>
                                </ul>
                            </div>

                            <!-- Features -->
                            <div class="footer-12__col at_fade_anim" data-fade-from="bottom" data-delay=".15">
                                <p class="footer-12__col-title">امکانات</p>
                                <ul class="footer-12__col-links">
                                    <li><a href="{{ route('online-ordering') }}">سفارش آنلاین رستوران</a></li>
                                    <li><a href="#about">مدیریت میز</a></li>
                                    <li><a href="#about">حسابداری رستوران</a></li>
                                    <li><a href="#about">گزارش‌گیری</a></li>
                                </ul>
                            </div>

                            <!-- Resources -->
                            <div class="footer-12__col at_fade_anim" data-fade-from="bottom" data-delay=".2">
                                <p class="footer-12__col-title">منابع</p>
                                <ul class="footer-12__col-links">
                                    <li><a href="#faq">سؤالات متداول</a></li>
                                    <li><a href="{{ route('blog.index') }}">مقالات</a></li>
                                    <li><a href="{{ route('contact') }}">تماس با ما</a></li>
                                    <li><a href="{{ route('privacy.policy') }}">حریم خصوصی</a></li>
                                    <li><a href="{{ route('cookie.policy') }}">سیاست کوکی‌ها</a></li>
                                </ul>
                            </div>

                            <!-- Hours -->
                            <div class="footer-12__col footer-12__col--hours at_fade_anim" data-fade-from="bottom" data-delay=".25">
                                <p class="footer-12__col-title">شنبه – پنج‌شنبه</p>
                                <p class="footer-12__hours-value mb-0">۹ تا ۱۷</p>
                            </div>

                        </div>

                        <span class="footer-12__divider" aria-hidden="true"></span>

                        <div class="footer-12__bottom">
                            <p class="footer-12__copy mb-0">© ۱۴۰۵ گارسون. تمامی حقوق محفوظ است.</p>
                            <ul class="footer-12__legal">
                                <li><a href="{{ route('privacy.policy') }}">حریم خصوصی</a></li>
                                <li><a href="{{ route('cookie.policy') }}">سیاست کوکی‌ها</a></li>
                                <li><a href="{{ route('contact') }}">تماس با ما</a></li>
                            </ul>
                        </div>

                    </div>
                </div>

            </footer>
        </div>
    </div>

    {{-- Outside #smooth-wrapper: ScrollSmoother transforms break position:fixed inside #smooth-content --}}
    <div class="plan-lead" data-plan-lead hidden>
        <div class="plan-lead__backdrop" data-plan-lead-close tabindex="-1" aria-hidden="true"></div>
        <div class="plan-lead__panel"
             role="dialog"
             aria-modal="true"
             aria-labelledby="planLeadTitle"
             tabindex="-1">
            <div class="plan-lead__handle" aria-hidden="true">
                <span class="plan-lead__handle-bar"></span>
            </div>
            <button type="button" class="plan-lead__close" data-plan-lead-close aria-label="بستن">
                <svg width="20" height="20" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                    <path d="M5 5l10 10M15 5L5 15" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>
                </svg>
            </button>

            <div class="plan-lead__form-view" data-plan-lead-form-view>
                <p class="plan-lead__kicker mb-0">بدون پرداخت آنلاین</p>
                <h3 class="plan-lead__title mb-0" id="planLeadTitle" data-plan-lead-title>درخواست تماس</h3>
                <p class="plan-lead__price mb-0" data-plan-lead-price hidden></p>
                <p class="plan-lead__trust mb-0">شماره بگذارید؛ تیم گارسون برای مشاوره و دمو تماس می‌گیرد.</p>

                <form class="plan-lead__form" action="{{ route('contact.send') }}" method="post" data-plan-lead-form novalidate>
                    @csrf
                    <input type="hidden" name="source" value="plan_lead">
                    <input type="hidden" name="name" value="درخواست تماس پلن" data-plan-lead-name>
                    <input type="hidden" name="subject" value="درخواست تماس — مشاوره پلن" data-plan-lead-subject>
                    <input type="hidden" name="message" value="درخواست تماس از بخش پلن‌های لندینگ" data-plan-lead-message>
                    <input type="hidden" name="plan_id" value="" data-plan-lead-plan-id>
                    <input type="hidden" name="plan_name" value="" data-plan-lead-plan-name>

                    <label class="plan-lead__label" for="planLeadPhone">شماره همراه</label>
                    <input id="planLeadPhone"
                           class="plan-lead__input"
                           type="tel"
                           name="phone"
                           placeholder="۰۹۱۲۱۲۳۴۵۶۷"
                           required
                           autocomplete="tel"
                           inputmode="tel"
                           maxlength="13"
                           pattern="(?:\+?98|0)?9[0-9۰-۹]{9}"
                           data-plan-lead-phone>

                    <div class="plan-lead__captcha">
                        {!! display_captcha() !!}
                    </div>

                    <p class="plan-lead__error mb-0" data-plan-lead-error hidden role="alert"></p>

                    <button type="submit" class="plan-lead__submit" data-plan-lead-submit>
                        <span data-plan-lead-submit-label>ثبت درخواست تماس</span>
                    </button>
                </form>
            </div>

            <div class="plan-lead__success" data-plan-lead-success hidden>
                <div class="plan-lead__success-icon" aria-hidden="true">
                    <svg width="36" height="36" viewBox="0 0 36 36" fill="none">
                        <circle cx="18" cy="18" r="17" stroke="currentColor" stroke-width="1.5"/>
                        <path d="M11 18.5l4.2 4.2L25 13" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </div>
                <h3 class="plan-lead__success-title mb-0">درخواست ثبت شد</h3>
                <p class="plan-lead__success-text mb-0" data-plan-lead-success-text>
                    به‌زودی با همین شماره برای مشاوره و دمو تماس می‌گیریم.
                </p>
                <button type="button" class="plan-lead__success-close" data-plan-lead-close>بستن</button>
            </div>
        </div>
    </div>

    <!-- back to top start -->
    <div class="back-to-top-wrapper">
        <button id="back_to_top" type="button" class="back-to-top-btn" aria-label="بازگشت به بالا">
            <svg width="12" height="7" viewBox="0 0 12 7" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <path d="M11 6L6 1L1 6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
        </button>
    </div>
    <!-- back to top end -->
    <!-- Core JS (deferred; order preserved) -->
    <script defer src="{{ asset('landing/garcon/assets/js/vendors/color-modes.js') }}?v=20260914a"></script>
    <script defer src="{{ asset('landing/garcon/assets/js/vendors/jquery-3.7.1.min.js') }}"></script>
    <script defer src="{{ asset('landing/garcon/assets/js/vendors/plugin.js') }}"></script>
    <script defer src="{{ asset('landing/garcon/assets/js/vendors/bootstrap.min.js') }}"></script>
    <script defer src="{{ asset('landing/garcon/assets/js/vendors/jquery.magnific-popup.min.js') }}"></script>
    <script defer src="{{ asset('landing/garcon/assets/js/vendors/image-hover-effects.js') }}"></script>
    <script defer src="{{ asset('landing/garcon/assets/js/at-cursor.js') }}?v=20260808a"></script>
    <script defer src="{{ asset('landing/garcon/assets/js/main.js') }}?v=20260910a"></script>
    <script defer src="{{ asset('landing/garcon/assets/js/custom-fa-anim.js') }}?v=20260723d"></script>
    <script defer src="{{ asset('landing/garcon/assets/js/custom-features-tabs.js') }}?v=20260723e"></script>
    <script defer src="{{ asset('landing/garcon/assets/js/custom-responsive.js') }}?v=20260730a"></script>
    {{-- Three.js / Matter / Swiper loaded on idle or near-viewport --}}
    <script defer src="{{ asset('landing/garcon/assets/js/landing-heavy-lazy.js') }}?v=20260808a"
        data-asset-base="{{ asset('landing/garcon/assets/js') }}"></script>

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
      .footer-12__cta-submit.is-loading{opacity:.7;pointer-events:none}
    </style>
    @vite(['resources/js/landing-toast.js', 'resources/js/landing-footer-form.js', 'resources/js/landing-plan-lead.js'])
    {!! google_captcha() !!}
    @if (@$settings->google_analytics->status && !empty($settings->google_analytics->measurement_id))
    <script async src="https://www.googletagmanager.com/gtag/js?id={{ $settings->google_analytics->measurement_id }}"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){ dataLayer.push(arguments); }
        gtag('js', new Date());
        gtag('config', @json($settings->google_analytics->measurement_id));
    </script>
    @endif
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