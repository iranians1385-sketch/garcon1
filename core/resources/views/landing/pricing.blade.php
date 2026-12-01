{{-- Pricing — Garcon layout + canonical. Conservative copy from confirmed free/trial settings only. --}}
@extends('landing.garcon.layouts.page')

@section('title', 'تعرفه گارسون | منوی دیجیتال و سفارش آنلاین')
@section('canonical', localized_route('pricing'))
@section('description', 'تعرفه گارسون: در طرح پیش‌فرض فعلی اشتراک ماهانه اجباری برای هستهٔ منوی دیجیتال تعریف نشده است. پیامک با اعتبار جداگانه محاسبه می‌شود. برای جزئیات مجموعه خود مشاوره بگیرید.')
@section('robots', 'index, follow')
@section('og_type', 'website')

@push('head')
    <link rel="stylesheet" href="{{ asset('landing/garcon/assets/css/garcon-seo-landing.css') }}?v=20260914c">
@endpush

@push('jsonld')
@php
    $pageUrl = localized_route('pricing');
    $pricingJsonLd = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'WebPage',
                '@id' => $pageUrl . '#webpage',
                'url' => $pageUrl,
                'name' => 'تعرفه گارسون | منوی دیجیتال و سفارش آنلاین',
                'description' => 'چارچوب تعرفه طرح پیش‌فرض، دورهٔ آزمایشی و اعتبار پیامک گارسون.',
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
                        'name' => 'چه چیزی در طرح پیش‌فرض رایگان است؟',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => 'در پیکربندی فعلی، طرح پیش‌فرض بدون اشتراک ماهانه اجباری برای هستهٔ منوی دیجیتال تعریف شده است (دسته‌بندی و آیتم منو طبق سقف طرح). پیامک جزو این هسته نیست و در صورت ارسال، از اعتبار پیامکی کسر می‌شود.',
                        ],
                    ],
                    [
                        '@type' => 'Question',
                        'name' => 'آیا سفارش آنلاین کاملاً رایگان است؟',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => 'در تنظیمات طرح پیش‌فرض، امکان پذیرش سفارش فعال است؛ اما این صفحه تضمین نمی‌کند که سفارش برای همهٔ مدل‌های تجاری بدون هیچ هزینه‌ای باشد. شرایط نهایی هر مجموعه با مشاوره مشخص می‌شود.',
                        ],
                    ],
                    [
                        '@type' => 'Question',
                        'name' => 'پیامک چطور محاسبه می‌شود؟',
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => 'هر بار که سامانه پیامک عملیاتی یا باشگاه مشتریان ارسال کند، از موجودی اعتبار پیامکی پنل کسر می‌شود. نرخ ریالی هر پیامک در این صفحه اعلام نشده است؛ شارژ اعتبار از پنل یا با پشتیبانی انجام می‌شود.',
                        ],
                    ],
                ],
            ],
        ],
    ];
@endphp
<script type="application/ld+json">{!! json_encode($pricingJsonLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endpush

@section('content')
@php
    $free = is_object($free_plan) ? $free_plan : (object) ($free_plan ?? []);
    $trial = is_object($trial_plan) ? $trial_plan : (object) ($trial_plan ?? []);
    $freeName = data_get($free, 'translations.fa.name')
        ?: (data_get($free, 'name') ?: 'طرح رایگان');
    $trialName = data_get($trial, 'translations.fa.name')
        ?: (data_get($trial, 'name') ?: 'طرح آزمایشی');
    $freeSettings = (array) data_get($free, 'settings', []);
    $trialDays = data_get($trial, 'days');
    $paidPlans = ($plans ?? collect())->filter(fn ($p) => (int) ($p->status ?? 0) === 1);
@endphp

<section class="garcon-seo" aria-labelledby="pricing-heading">
    <div class="container">
        <header class="garcon-seo__hero">
            <div class="garcon-seo__badge">
                <span class="garcon-seo__badge-dot" aria-hidden="true"></span>
                تعرفه · شفاف و بدون عددسازی
            </div>
            <span class="garcon-seo__brand">گارسون</span>
            <h1 id="pricing-heading" class="garcon-seo__title">تعرفه‌ها</h1>
            <p class="garcon-seo__lead">
                خلاصهٔ شفاف از آنچه در پیکربندی فعلی سامانه رایگان است، چه چیزی جداگانه هزینه دارد، و کجا باید مشاوره بگیرید.
            </p>
            <p class="garcon-seo__note">
                برای برآورد دقیق مجموعهٔ شما
                <a href="{{ route('contact') }}">درخواست مشاوره</a>
                دهید.
            </p>
        </header>

        <div class="garcon-seo__plan-list">
            @if((string) data_get($free, 'status', '1') === '1')
                <article class="garcon-seo__plan garcon-seo__plan--accent">
                    <span class="garcon-seo__plan-badge">چه چیزی رایگان است؟</span>
                    <h2>{{ $freeName }}</h2>
                    <p>
                        در پیکربندی فعلی، این طرح پیش‌فرض است و برای هستهٔ منوی دیجیتال
                        <strong>اشتراک ماهانه اجباری تعریف نشده</strong>.
                        یعنی می‌توانید منوی دیجیتال را بدون پرداخت اشتراک ماهانهٔ اجباری شروع کنید.
                    </p>
                    <ul>
                        @if(($freeSettings['category_limit'] ?? null) == '999')
                            <li>دسته‌بندی منو نامحدود</li>
                        @elseif(!empty($freeSettings['category_limit']))
                            <li>سقف دسته‌بندی منو: {{ $freeSettings['category_limit'] }}</li>
                        @endif
                        @if(($freeSettings['menu_limit'] ?? null) == '999')
                            <li>آیتم منو نامحدود (طبق تنظیم طرح)</li>
                        @elseif(!empty($freeSettings['menu_limit']))
                            <li>سقف آیتم منو: {{ $freeSettings['menu_limit'] }}</li>
                        @endif
                        @if(($freeSettings['scan_limit'] ?? null) == '999')
                            <li>بازدید / اسکن ماهانه نامحدود (طبق سقف طرح)</li>
                        @elseif(!empty($freeSettings['scan_limit']))
                            <li>سقف بازدید / اسکن ماهانه: {{ $freeSettings['scan_limit'] }}</li>
                        @endif
                        @if(!empty($freeSettings['allow_ordering']))
                            <li>
                                امکان پذیرش سفارش در تنظیمات طرح فعال است
                                (فعال‌سازی برای هر مجموعه جداگانه انجام می‌شود؛ این به‌معنای «سفارش همیشه و برای همه رایگان» نیست)
                            </li>
                        @endif
                    </ul>
                </article>
            @endif

            @if((string) data_get($trial, 'status', '0') === '1')
                <article class="garcon-seo__plan">
                    <span class="garcon-seo__plan-badge">آزمایشی</span>
                    <h2>{{ $trialName }}</h2>
                    <p>
                        @if($trialDays)
                            دورهٔ آزمایشی {{ $trialDays }} روزه طبق تنظیمات سامانه — برای ارزیابی امکانات قبل از استقرار کامل.
                        @else
                            دورهٔ آزمایشی طبق تنظیمات سامانه — برای ارزیابی امکانات قبل از استقرار کامل.
                        @endif
                    </p>
                </article>
            @endif

            <article class="garcon-seo__plan">
                <span class="garcon-seo__plan-badge">چه چیزی هزینه دارد؟</span>
                <h2>اعتبار پیامکی</h2>
                <p>
                    پیامک بخشی از هستهٔ رایگان منو نیست.
                    وقتی سامانه پیامک عملیاتی یا باشگاه مشتریان ارسال کند، از
                    <strong>موجودی اعتبار پیامکی</strong>
                    پنل کسر می‌شود.
                    در این صفحه نرخ ریالی هر پیامک اعلام نمی‌شود؛ شارژ اعتبار از پنل یا با هماهنگی پشتیبانی انجام می‌شود.
                </p>
            </article>

            @forelse ($paidPlans as $plan)
                @php
                    $planName = !empty($plan->translations->{get_lang()}->name)
                        ? $plan->translations->{get_lang()}->name
                        : $plan->name;
                    $planDesc = !empty($plan->translations->{get_lang()}->description)
                        ? $plan->translations->{get_lang()}->description
                        : ($plan->description ?: '');
                    $monthly = (float) $plan->monthly_price;
                @endphp
                <article class="garcon-seo__plan">
                    <span class="garcon-seo__plan-badge">پلن تکمیلی</span>
                    <h2>{{ $planName }}</h2>
                    @if($planDesc !== '')
                        <p>{{ $planDesc }}</p>
                    @endif
                    <p>
                        @if($monthly > 0)
                            قیمت اعلام‌شده در سامانه: {{ number_format($monthly) }} (ماهانه) — برای تأیید نهایی با مشاوره هماهنگ شوید.
                        @else
                            شرایط این پلن با مشاوره نهایی می‌شود.
                        @endif
                    </p>
                </article>
            @empty
            @endforelse
        </div>

        <div class="garcon-seo__aside-grid">
            <article class="garcon-seo__card">
                <span class="garcon-seo__card-kicker">محصول</span>
                <h2>مرتبط با محصول</h2>
                <ul>
                    <li><a href="{{ route('digital-menu') }}">منوی دیجیتال</a></li>
                    <li><a href="{{ route('online-ordering') }}">سفارش آنلاین</a></li>
                </ul>
            </article>
            <article class="garcon-seo__card">
                <span class="garcon-seo__card-kicker">شفافیت</span>
                <h2>مرز ادعاها</h2>
                <p>
                    «بدون اشتراک ماهانه اجباری» فقط دربارهٔ طرح پیش‌فرض فعلی و هستهٔ منوی دیجیتال است.
                    پیامک در صورت ارسال هزینه دارد.
                    هزینهٔ نهایی سفارش یا پلن‌های سفارشی در این صفحه عددگذاری نشده و با مشاوره مشخص می‌شود.
                </p>
            </article>
        </div>

        <div class="garcon-seo__faq" aria-label="سؤالات متداول تعرفه">
            <div class="garcon-seo__faq-head">
                <h2>سؤالات متداول</h2>
                <p>رایگان بودن، سفارش و محاسبهٔ پیامک</p>
            </div>
            <details>
                <summary>چه چیزی در طرح پیش‌فرض رایگان است؟</summary>
                <p>در پیکربندی فعلی، طرح پیش‌فرض بدون اشتراک ماهانه اجباری برای هستهٔ منوی دیجیتال تعریف شده است (دسته‌بندی و آیتم منو طبق سقف طرح). پیامک جزو این هسته نیست و در صورت ارسال، از اعتبار پیامکی کسر می‌شود.</p>
            </details>
            <details>
                <summary>آیا سفارش آنلاین کاملاً رایگان است؟</summary>
                <p>در تنظیمات طرح پیش‌فرض، امکان پذیرش سفارش فعال است؛ اما این صفحه تضمین نمی‌کند که سفارش برای همهٔ مدل‌های تجاری بدون هیچ هزینه‌ای باشد. شرایط نهایی هر مجموعه با مشاوره مشخص می‌شود.</p>
            </details>
            <details>
                <summary>پیامک چطور محاسبه می‌شود؟</summary>
                <p>هر بار که سامانه پیامک عملیاتی یا باشگاه مشتریان ارسال کند، از موجودی اعتبار پیامکی پنل کسر می‌شود. نرخ ریالی هر پیامک در این صفحه اعلام نشده است؛ شارژ اعتبار از پنل یا با پشتیبانی انجام می‌شود.</p>
            </details>
        </div>

        <div class="garcon-seo__cta-band">
            <p class="garcon-seo__cta-band-title">برای برآورد دقیق مجموعهٔ خود</p>
            <p class="garcon-seo__cta-band-text">شرایط نهایی با مشاوره مشخص می‌شود؛ بدون عددسازی برای پیامک یا سفارش.</p>
            <div class="garcon-seo__cta-wrap">
                @include('landing.garcon.partials.cta-pair', [
                    'ctaPrimaryHref' => route('contact'),
                    'ctaPrimaryLabel' => 'مشاوره تعرفه و راه‌اندازی',
                ])
                <a class="garcon-seo__cta-secondary" href="{{ route('digital-menu') }}">منوی دیجیتال</a>
                <a class="garcon-seo__cta-secondary" href="{{ route('register') }}">ایجاد حساب</a>
            </div>
        </div>
    </div>
</section>
@endsection
