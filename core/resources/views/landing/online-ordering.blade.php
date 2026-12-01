{{-- Online ordering money page — Phase 2A (conservative copy; no invented fees/commission) --}}
@extends('landing.garcon.layouts.page')

@section('title', 'سیستم سفارش آنلاین رستوران و کافه | گارسون')
@section('canonical', localized_route('online-ordering'))
@section('description', 'سیستم سفارش آنلاین برای رستوران و کافه با گارسون؛ از منوی دیجیتال تا ثبت سفارش و هماهنگی سالن و مطبخ. کانال سفارش روی برند و لینک خود مجموعه است. جزئیات تعرفه را ببینید.')
@section('robots', 'index, follow')
@section('og_type', 'website')

@push('head')
    <link rel="stylesheet" href="{{ asset('landing/garcon/assets/css/garcon-seo-landing.css') }}?v=20260914c">
@endpush

@push('jsonld')
@php
    $pageUrl = localized_route('online-ordering');
    $orderingJsonLd = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'WebPage',
                '@id' => $pageUrl . '#webpage',
                'url' => $pageUrl,
                'name' => 'سیستم سفارش آنلاین رستوران و کافه | گارسون',
                'description' => 'سفارش آنلاین از منوی دیجیتال تا ثبت در پنل سالن و مطبخ با گارسون.',
                'inLanguage' => 'fa',
                'isPartOf' => [
                    '@type' => 'WebSite',
                    'name' => 'گارسون',
                    'url' => localized_route('home'),
                ],
            ],
            [
                '@type' => 'FAQPage',
                '@id' => $pageUrl . '#faq',
                'mainEntity' => [
                    [
                        '@type' => 'Question',
                        'name' => 'سفارش آنلاین گارسون با اپ‌های سفارش غذا چه فرقی دارد؟',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => 'گارسون کانال سفارش مجموعهٔ خودتان را روی منوی دیجیتال فعال می‌کند؛ ابزار عملیاتی رستوران یا کافه است، نه جایگزین مارکت‌پلیس‌های شخص ثالث.',
                        ],
                    ],
                    [
                        '@type' => 'Question',
                        'name' => 'مسیر سفارش چگونه است؟',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => 'مهمان منو را باز می‌کند، آیتم را انتخاب می‌کند، سفارش ثبت می‌شود و تیم سالن یا مطبخ آن را در پنل گارسون پیگیری می‌کند.',
                        ],
                    ],
                    [
                        '@type' => 'Question',
                        'name' => 'هزینه سفارش آنلاین چقدر است؟',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => 'در این صفحه مبلغ کارمزد یا هزینهٔ سفارش اعلام نشده است. چارچوب طرح پیش‌فرض و اعتبار پیامک را در صفحهٔ تعرفه‌ها ببینید و برای مدل هزینهٔ مجموعهٔ خود با تیم گارسون هماهنگ کنید.',
                        ],
                    ],
                ],
            ],
        ],
    ];
@endphp
<script type="application/ld+json">{!! json_encode($orderingJsonLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endpush

@section('content')
<section class="garcon-seo" aria-labelledby="online-ordering-heading">
    <div class="container">
        <header class="garcon-seo__hero">
            <div class="garcon-seo__badge">
                <span class="garcon-seo__badge-dot" aria-hidden="true"></span>
                سفارش آنلاین · کانال اختصاصی مجموعه
            </div>
            <span class="garcon-seo__brand">گارسون</span>
            <h1 id="online-ordering-heading" class="garcon-seo__title">سیستم سفارش آنلاین رستوران و کافه</h1>
            <p class="garcon-seo__lead">
                سفارش از منوی دیجیتال تا ثبت در پنل؛ برای مجموعه‌هایی که می‌خواهند کانال سفارش خودشان را داشته باشند، نه فقط حضور در اپ‌های واسط.
            </p>
            <p class="garcon-seo__note">
                این صفحه دربارهٔ قابلیت سفارش است، نه اعلام قیمت نهایی.
                چارچوب طرح پیش‌فرض و اعتبار پیامک در
                <a href="{{ route('pricing') }}">تعرفه‌ها</a>
                آمده است. برای فعال‌سازی عملیاتی،
                <a href="{{ route('contact') }}">مشاوره</a>
                بگیرید.
            </p>
        </header>

        <div class="garcon-seo__grid garcon-seo__grid--2">
            <article class="garcon-seo__card">
                <span class="garcon-seo__card-index" aria-hidden="true">۰۱</span>
                <span class="garcon-seo__card-kicker">فرآیند</span>
                <h2>مسیر سفارش</h2>
                <ul>
                    <li>باز کردن لینک منو (و در صورت نیاز، کد QR)</li>
                    <li>انتخاب آیتم و ثبت سفارش</li>
                    <li>پیگیری در پنل سالن / مطبخ گارسون</li>
                </ul>
            </article>
            <article class="garcon-seo__card">
                <span class="garcon-seo__card-index" aria-hidden="true">۰۲</span>
                <span class="garcon-seo__card-kicker">تمایز</span>
                <h2>تفاوت با مارکت‌پلیس</h2>
                <p>
                    پلتفرم‌های سفارش غذا معمولاً مشتری را در اکوسیستم خود نگه می‌دارند.
                    گارسون ابزار مجموعه است: منو و سفارش روی برند و لینک شما جریان پیدا می‌کند.
                </p>
            </article>
            <article class="garcon-seo__card">
                <span class="garcon-seo__card-index" aria-hidden="true">۰۳</span>
                <span class="garcon-seo__card-kicker">یکپارچگی</span>
                <h2>اتصال به منوی دیجیتال</h2>
                <p>
                    سفارش آنلاین روی همان
                    <a href="{{ route('digital-menu') }}">منوی دیجیتال</a>
                    سوار می‌شود؛ یک تجربه برای مهمان، یک پنل برای تیم شما.
                </p>
            </article>
            <article class="garcon-seo__card">
                <span class="garcon-seo__card-index" aria-hidden="true">۰۴</span>
                <span class="garcon-seo__card-kicker">انواع</span>
                <h2>انواع سفارش</h2>
                <ul>
                    <li>سفارش سر میز (در صورت فعال‌سازی)</li>
                    <li>بیرون‌بر / تحویل (طبق تنظیمات مجموعه)</li>
                    <li>هماهنگی وضعیت سفارش در پنل</li>
                </ul>
            </article>
        </div>

        <div class="garcon-seo__faq" aria-label="سؤالات متداول سفارش آنلاین">
            <div class="garcon-seo__faq-head">
                <h2>سؤالات متداول</h2>
                <p>تفاوت با اپ‌های واسط، مسیر سفارش و هزینه</p>
            </div>
            <details>
                <summary>سفارش آنلاین گارسون با اپ‌های سفارش غذا چه فرقی دارد؟</summary>
                <p>گارسون کانال سفارش مجموعهٔ خودتان را روی منوی دیجیتال فعال می‌کند؛ ابزار عملیاتی رستوران یا کافه است، نه جایگزین مارکت‌پلیس‌های شخص ثالث.</p>
            </details>
            <details>
                <summary>مسیر سفارش چگونه است؟</summary>
                <p>مهمان منو را باز می‌کند، آیتم را انتخاب می‌کند، سفارش ثبت می‌شود و تیم سالن یا مطبخ آن را در پنل گارسون پیگیری می‌کند.</p>
            </details>
            <details>
                <summary>هزینه سفارش آنلاین چقدر است؟</summary>
                <p>در این صفحه مبلغ کارمزد یا هزینهٔ سفارش اعلام نشده است. چارچوب طرح پیش‌فرض و اعتبار پیامک را در صفحهٔ تعرفه‌ها ببینید و برای مدل هزینهٔ مجموعهٔ خود با تیم گارسون هماهنگ کنید.</p>
            </details>
        </div>

        <div class="garcon-seo__cta-band">
            <p class="garcon-seo__cta-band-title">می‌خواهید سفارش روی برند خودتان باشد؟</p>
            <p class="garcon-seo__cta-band-text">برای فعال‌سازی عملیاتی با تیم گارسون هماهنگ کنید.</p>
            <div class="garcon-seo__cta-wrap">
                @include('landing.garcon.partials.cta-pair', [
                    'ctaPrimaryHref' => route('contact'),
                    'ctaPrimaryLabel' => 'درخواست فعال‌سازی سفارش',
                ])
                <a class="garcon-seo__cta-secondary" href="{{ route('digital-menu') }}">منوی دیجیتال</a>
                <a class="garcon-seo__cta-secondary" href="{{ route('pricing') }}">مشاهده تعرفه‌ها</a>
            </div>
        </div>
    </div>
</section>
@endsection
