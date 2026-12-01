{{-- Digital menu money page — Phase 2A (conservative copy; no invented fees) --}}
@extends('landing.garcon.layouts.page')

@section('title', 'منوی دیجیتال برای رستوران و کافه | گارسون')
@section('canonical', localized_route('digital-menu'))
@section('description', 'منوی دیجیتال برای رستوران و کافه با گارسون؛ به‌روزرسانی آسان منو، نمایش روی موبایل مشتری و مسیر آماده برای سفارش. جزئیات طرح پیش‌فرض و پیامک را در تعرفه‌ها ببینید.')
@section('robots', 'index, follow')
@section('og_type', 'website')

@push('head')
    <link rel="stylesheet" href="{{ asset('landing/garcon/assets/css/garcon-seo-landing.css') }}?v=20260914c">
@endpush

@push('jsonld')
@php
    $pageUrl = localized_route('digital-menu');
    $digitalMenuJsonLd = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'WebPage',
                '@id' => $pageUrl . '#webpage',
                'url' => $pageUrl,
                'name' => 'منوی دیجیتال برای رستوران و کافه | گارسون',
                'description' => 'منوی دیجیتال برای رستوران و کافه با گارسون؛ به‌روزرسانی آسان منو و نمایش روی موبایل مشتری.',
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
                        'name' => 'منوی دیجیتال گارسون چیست؟',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => 'صفحهٔ وب منوی مجموعه شماست که مشتری با لینک مستقیم یا، در صورت نیاز، اسکن کد روی میز می‌بیند و آیتم‌ها را مرور می‌کند.',
                        ],
                    ],
                    [
                        '@type' => 'Question',
                        'name' => 'آیا برای منوی دیجیتال اشتراک ماهانه اجباری است؟',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => 'طرح پیش‌فرض گارسون برای هستهٔ منوی دیجیتال بدون اشتراک ماهانه اجباری تعریف شده است. جزئیات تعرفه و اعتبار پیامک را در صفحهٔ تعرفه‌ها ببینید.',
                        ],
                    ],
                    [
                        '@type' => 'Question',
                        'name' => 'هزینه پیامک چطور است؟',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => 'پیامک بخشی از هستهٔ منو نیست. در صورت استفاده از پیامک‌های عملیاتی یا باشگاه مشتریان، از اعتبار پیامکی پنل کسر می‌شود. نرخ هر پیامک در این صفحه اعلام نشده است.',
                        ],
                    ],
                ],
            ],
        ],
    ];
@endphp
<script type="application/ld+json">{!! json_encode($digitalMenuJsonLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endpush

@section('content')
<section class="garcon-seo" aria-labelledby="digital-menu-heading">
    <div class="container">
        <header class="garcon-seo__hero">
            <div class="garcon-seo__badge">
                <span class="garcon-seo__badge-dot" aria-hidden="true"></span>
                منوی دیجیتال · رستوران و کافه
            </div>
            <span class="garcon-seo__brand">گارسون</span>
            <h1 id="digital-menu-heading" class="garcon-seo__title">منوی دیجیتال رستوران و کافه</h1>
            <p class="garcon-seo__lead">
                منوی وب برای مجموعه شما؛ به‌روزرسانی قیمت و آیتم‌ها بدون چاپ مجدد، و مسیر آماده برای اتصال به سفارش‌گیری.
            </p>
            <p class="garcon-seo__note">
                طرح پیش‌فرض برای هستهٔ منوی دیجیتال بدون اشتراک ماهانه اجباری است. هزینهٔ پیامک فقط در صورت مصرف اعتبار پیامکی اعمال می‌شود —
                <a href="{{ route('pricing') }}">جزئیات در تعرفه‌ها</a>.
            </p>
        </header>

        <div class="garcon-seo__grid garcon-seo__grid--2">
            <article class="garcon-seo__card">
                <span class="garcon-seo__card-index" aria-hidden="true">۰۱</span>
                <span class="garcon-seo__card-kicker">محصول</span>
                <h2>برای رستوران و کافه</h2>
                <ul>
                    <li>نمایش منو روی موبایل مهمان از طریق لینک اختصاصی</li>
                    <li>دسته‌بندی و آیتم با تصویر و توضیح</li>
                    <li>به‌روزرسانی سریع موجودی و قیمت</li>
                </ul>
            </article>
            <article class="garcon-seo__card">
                <span class="garcon-seo__card-index" aria-hidden="true">۰۲</span>
                <span class="garcon-seo__card-kicker">مزیت</span>
                <h2>چرا منوی دیجیتال؟</h2>
                <ul>
                    <li>کاهش وابستگی به چاپ منوی کاغذی</li>
                    <li>تجربه یکسان روی گوشی‌های مختلف</li>
                    <li>پایهٔ مسیر سفارش آنلاین داخل گارسون</li>
                </ul>
            </article>
            <article class="garcon-seo__card">
                <span class="garcon-seo__card-index" aria-hidden="true">۰۳</span>
                <span class="garcon-seo__card-kicker">امکانات</span>
                <h2>امکانات مرتبط</h2>
                <ul>
                    <li>قالب‌های نمایش منو متناسب با برند مجموعه</li>
                    <li>در صورت نیاز، امکان دسترسی مهمان با کد روی میز (QR)</li>
                    <li>امکان اتصال به سفارش حضوری یا بیرون‌بر (در صورت فعال‌سازی)</li>
                    <li>مدیریت از پنل گارسون</li>
                </ul>
            </article>
            <article class="garcon-seo__card">
                <span class="garcon-seo__card-index" aria-hidden="true">۰۴</span>
                <span class="garcon-seo__card-kicker">ادامه</span>
                <h2>گام بعدی</h2>
                <p>
                    اگر سفارش آنلاین هم می‌خواهید، صفحهٔ
                    <a href="{{ route('online-ordering') }}">سیستم سفارش آنلاین</a>
                    را ببینید یا برای راه‌اندازی
                    <a href="{{ route('contact') }}">درخواست مشاوره</a>
                    بدهید.
                </p>
            </article>
        </div>

        <div class="garcon-seo__faq" aria-label="سؤالات متداول منوی دیجیتال">
            <div class="garcon-seo__faq-head">
                <h2>سؤالات متداول</h2>
                <p>پاسخ‌های کوتاه دربارهٔ منوی دیجیتال و تعرفه</p>
            </div>
            <details>
                <summary>منوی دیجیتال گارسون چیست؟</summary>
                <p>صفحهٔ وب منوی مجموعه شماست که مشتری با لینک مستقیم یا، در صورت نیاز، اسکن کد روی میز می‌بیند و آیتم‌ها را مرور می‌کند.</p>
            </details>
            <details>
                <summary>آیا برای منوی دیجیتال اشتراک ماهانه اجباری است؟</summary>
                <p>طرح پیش‌فرض گارسون برای هستهٔ منوی دیجیتال بدون اشتراک ماهانه اجباری تعریف شده است. جزئیات تعرفه و اعتبار پیامک را در صفحهٔ تعرفه‌ها ببینید.</p>
            </details>
            <details>
                <summary>هزینه پیامک چطور است؟</summary>
                <p>پیامک بخشی از هستهٔ منو نیست. در صورت استفاده از پیامک‌های عملیاتی یا باشگاه مشتریان، از اعتبار پیامکی پنل کسر می‌شود. نرخ هر پیامک در این صفحه اعلام نشده است.</p>
            </details>
        </div>

        <div class="garcon-seo__cta-band">
            <p class="garcon-seo__cta-band-title">آمادهٔ راه‌اندازی منوی دیجیتال؟</p>
            <p class="garcon-seo__cta-band-text">برای دمو و استقرار با تیم گارسون هماهنگ کنید.</p>
            <div class="garcon-seo__cta-wrap">
                @include('landing.garcon.partials.cta-pair', [
                    'ctaPrimaryHref' => route('contact'),
                    'ctaPrimaryLabel' => 'درخواست دمو منوی دیجیتال',
                ])
                <a class="garcon-seo__cta-secondary" href="{{ route('online-ordering') }}">سفارش آنلاین</a>
                <a class="garcon-seo__cta-secondary" href="{{ route('pricing') }}">مشاهده تعرفه‌ها</a>
            </div>
        </div>
    </div>
</section>
@endsection
