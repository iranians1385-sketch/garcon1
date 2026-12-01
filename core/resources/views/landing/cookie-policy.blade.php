{{--
    Cookie policy — Garcon landing theme + BBC Reith Qalam + dark/light
--}}
@extends('landing.garcon.layouts.page')

@section('title', 'سیاست کوکی‌ها | گارسون')
@section('canonical', localized_route('cookie.policy'))

@section('description', 'سیاست استفاده از کوکی‌ها در پلتفرم گارسون؛ توضیح انواع کوکی‌های ضروری، امنیتی، ترجیحات زبان و توکن اعتماد مهمان در منوی دیجیتال.')


@push('jsonld')
@php
    $cookieJsonLd = [
        '@context' => 'https://schema.org',
        '@type' => 'WebPage',
        'name' => 'سیاست کوکی‌ها | گارسون',
        'url' => localized_route('cookie.policy'),
        'inLanguage' => 'fa',
        'isPartOf' => [
            '@type' => 'WebSite',
            'name' => 'گارسون',
            'url' => localized_route('home'),
        ],
    ];
@endphp
<script type="application/ld+json">{!! json_encode($cookieJsonLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endpush

@section('content')
@php
    $updatedAt = '۱۷ مرداد ۱۴۰۵';
    $contactEmail = trim((string) (@$settings->contact_email ?: ''));
    $contactPhone = trim((string) (@$settings->contact_phone ?: ''));
@endphp

<section class="garcon-legal" aria-labelledby="cookie-policy-heading">
    <div class="container position-relative">
        <header class="garcon-legal__hero">
            <div class="garcon-legal__badge">
                <span class="garcon-legal__badge-dot" aria-hidden="true"></span>
                شفافیت · حریم خصوصی · امنیت
            </div>

            <span class="garcon-legal__brand">گارسون</span>
            <h1 id="cookie-policy-heading" class="garcon-legal__title">سیاست کوکی‌ها</h1>
            <p class="garcon-legal__lead">
                این صفحه توضیح می‌دهد گارسون — پلتفرم مدیریت عملیات کافه و رستوران —
                چگونه از کوکی‌ها و فناوری‌های مشابه برای پایداری نشست، امنیت، ترجیحات زبانی
                و تجربهٔ منوی دیجیتال استفاده می‌کند.
            </p>
            <div class="garcon-legal__meta">
                <span>آخرین به‌روزرسانی: {{ $updatedAt }}</span>
                <span aria-hidden="true">·</span>
                <span>نسخه {{ config('appinfo.version', '1.0') }}</span>
            </div>
        </header>

        <div class="garcon-legal__layout">
            <aside class="garcon-legal__toc" aria-label="فهرست مطالب">
                <div class="garcon-legal__toc-inner">
                    <p class="garcon-legal__toc-title">فهرست</p>
                    <ul class="garcon-legal__toc-list">
                        <li><a href="#what-are-cookies">کوکی چیست؟</a></li>
                        <li><a href="#why-we-use">چرا استفاده می‌کنیم</a></li>
                        <li><a href="#cookie-types">انواع کوکی‌ها</a></li>
                        <li><a href="#cookie-list">فهرست کوکی‌ها</a></li>
                        <li><a href="#local-storage">حافظهٔ محلی</a></li>
                        <li><a href="#manage-cookies">مدیریت کوکی‌ها</a></li>
                        <li><a href="#third-parties">اشخاص ثالث</a></li>
                        <li><a href="#updates">به‌روزرسانی</a></li>
                        <li><a href="#contact-legal">تماس با ما</a></li>
                    </ul>
                </div>
            </aside>

            <article class="garcon-legal__panel">
                <section id="what-are-cookies" class="garcon-legal__section">
                    <h2>۱. کوکی چیست؟</h2>
                    <p>
                        کوکی فایل کوچکی است که وب‌سایت روی مرورگر شما ذخیره می‌کند تا در بازدیدهای بعدی
                        بتواند وضعیت نشست، تنظیمات و برخی ترجیحات را به‌خاطر بسپارد. فناوری‌های مشابه
                        مانند <strong>Local Storage</strong> نیز ممکن است برای نگه‌داری ترجیحات ساده
                        (مثل تأیید بنر رضایت کوکی) استفاده شوند.
                    </p>
                </section>

                <section id="why-we-use" class="garcon-legal__section">
                    <h2>۲. چرا گارسون از کوکی استفاده می‌کند؟</h2>
                    <p>ما کوکی‌ها را فقط برای اهداف عملیاتی و امنیتی به‌کار می‌گیریم، از جمله:</p>
                    <ul>
                        <li>نگه‌داری نشست ورود کاربران، کارکنان و نمایندگان فروش</li>
                        <li>محافظت از فرم‌ها در برابر حملات CSRF با توکن امنیتی</li>
                        <li>به‌خاطر سپردن زبان نمایش منوی دیجیتال رستوران</li>
                        <li>بهبود تجربهٔ سفارش مهمان از طریق توکن اعتماد شماره تماس (در منوی QR)</li>
                        <li>نمایش و مدیریت رضایت کاربر نسبت به کوکی‌ها در رابط کاربری</li>
                    </ul>
                    <p class="garcon-legal__note">
                        گارسون از کوکی‌ها برای تبلیغات شخص‌ثالث یا ردیابی رفتاری بازاریابی استفاده نمی‌کند.
                        هدف ما پایداری سرویس، امنیت و تجربهٔ روان عملیات رستوران است.
                    </p>
                </section>

                <section id="cookie-types" class="garcon-legal__section">
                    <h2>۳. انواع کوکی‌هایی که ممکن است ببینید</h2>

                    <h3>کوکی‌های ضروری (Strictly Necessary)</h3>
                    <p>
                        برای کارکرد پایهٔ سامانه لازم‌اند؛ بدون آن‌ها ورود، سبد سفارش، پنل مدیریت
                        و ارسال امن فرم‌ها ممکن نیست. این کوکی‌ها معمولاً بدون نیاز به رضایت جداگانه
                        فعال می‌مانند چون برای ارائهٔ خدمت ضروری‌اند.
                    </p>

                    <h3>کوکی‌های امنیتی</h3>
                    <p>
                        برای جلوگیری از جعل درخواست (CSRF) و حفاظت از نشست‌های احراز هویت استفاده می‌شوند.
                    </p>

                    <h3>کوکی‌های ترجیحات / عملکردی</h3>
                    <p>
                        زبان منو، وضعیت رضایت کوکی و در برخی مسیرهای منوی دیجیتال، توکن اعتماد مهمان
                        را نگه‌داری می‌کنند تا کاربر مجبور نباشد هر بار تنظیمات را از نو وارد کند.
                    </p>
                </section>

                <section id="cookie-list" class="garcon-legal__section">
                    <h2>۴. فهرست کوکی‌های اصلی در گارسون</h2>
                    <p>
                        بسته به بخشی که استفاده می‌کنید (لندینگ، پنل مدیریت، منوی QR یا اپ)، ممکن است
                        همه یا بخشی از موارد زیر روی مرورگر شما ذخیره شود:
                    </p>

                    <div class="garcon-legal__table-wrap">
                        <table class="garcon-legal__table">
                            <thead>
                                <tr>
                                    <th scope="col">نام</th>
                                    <th scope="col">هدف</th>
                                    <th scope="col">نوع</th>
                                    <th scope="col">مدت تقریبی</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td data-label="نام"><code>garcon_session</code></td>
                                    <td data-label="هدف">شناسایی نشست کاربر پس از ورود به پنل و حفظ وضعیت احراز هویت</td>
                                    <td data-label="نوع"><span class="garcon-legal__chip garcon-legal__chip--essential">ضروری</span></td>
                                    <td data-label="مدت تقریبی">تا پایان نشست / مطابق تنظیمات سرور</td>
                                </tr>
                                <tr>
                                    <td data-label="نام"><code>XSRF-TOKEN</code></td>
                                    <td data-label="هدف">محافظت از درخواست‌های فرم و API در برابر حملات CSRF</td>
                                    <td data-label="نوع"><span class="garcon-legal__chip garcon-legal__chip--essential">امنیتی</span></td>
                                    <td data-label="مدت تقریبی">نشست جاری</td>
                                </tr>
                                <tr>
                                    <td data-label="نام"><code>Quick_user_lang_code</code></td>
                                    <td data-label="هدف">به‌خاطر سپردن زبان انتخاب‌شده در منوی دیجیتال رستوران</td>
                                    <td data-label="نوع"><span class="garcon-legal__chip garcon-legal__chip--preference">ترجیحات</span></td>
                                    <td data-label="مدت تقریبی">تا حذف توسط کاربر / مرورگر</td>
                                </tr>
                                <tr>
                                    <td data-label="نام"><code>Quick_lang</code> / <code>Quick_user_lang</code></td>
                                    <td data-label="هدف">هماهنگی ترجیح زبان در قالب‌های منو و پنل کلاسیک</td>
                                    <td data-label="نوع"><span class="garcon-legal__chip garcon-legal__chip--preference">ترجیحات</span></td>
                                    <td data-label="مدت تقریبی">تا حذف توسط کاربر / مرورگر</td>
                                </tr>
                                <tr>
                                    <td data-label="نام"><code>garcon_guest_phone</code></td>
                                    <td data-label="هدف">
                                        توکن امن اعتماد شمارهٔ همراه مهمان برای تسریع سفارش از منوی QR
                                        (بدون ذخیرهٔ مستقیم شماره در کوکی؛ مقدار توکن تصادفی و HttpOnly است)
                                    </td>
                                    <td data-label="نوع"><span class="garcon-legal__chip garcon-legal__chip--preference">عملکردی</span></td>
                                    <td data-label="مدت تقریبی">تا ۹۰ روز</td>
                                </tr>
                                <tr>
                                    <td data-label="نام">کوکی‌های محلی‌سازی زبان</td>
                                    <td data-label="هدف">حفظ زبان رابط در صورت فعال بودن چندزبانه بودن سامانه</td>
                                    <td data-label="نوع"><span class="garcon-legal__chip garcon-legal__chip--preference">ترجیحات</span></td>
                                    <td data-label="مدت تقریبی">مطابق تنظیمات محلی‌سازی</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <p class="garcon-legal__note">
                        نام دقیق کوکی نشست ممکن است بر اساس پیکربندی محیط اندکی متفاوت باشد
                        (مثلاً پیشوند نام اپلیکیشن). ماهیت آن همیشه «نشست امن کاربر» است.
                    </p>
                </section>

                <section id="local-storage" class="garcon-legal__section">
                    <h2>۵. حافظهٔ محلی مرورگر (Local Storage)</h2>
                    <p>
                        علاوه بر کوکی، گارسون ممکن است از Local Storage برای به‌خاطر سپردن وضعیت
                        رضایت بنر کوکی استفاده کند؛ از جمله کلیدهایی مانند
                        <code dir="ltr">cookieConsent</code> یا <code dir="ltr">Quick-cookie</code>.
                        این مقادیر روی سرور ارسال نمی‌شوند و فقط در مرورگر شما می‌مانند.
                    </p>
                </section>

                <section id="manage-cookies" class="garcon-legal__section">
                    <h2>۶. چگونه کوکی‌ها را مدیریت یا حذف کنید؟</h2>
                    <p>شما همیشه کنترل دارید. می‌توانید:</p>
                    <ul>
                        <li>از تنظیمات مرورگر، کوکی‌ها و داده‌های سایت را برای دامنهٔ گارسون پاک کنید</li>
                        <li>مسدودسازی کوکی‌های شخص‌ثالث یا همهٔ کوکی‌ها را در مرورگر فعال کنید</li>
                        <li>در حالت ناشناس (Incognito / Private) مرور کنید تا داده‌ها پس از بستن پنجره پاک شوند</li>
                    </ul>
                    <p>
                        توجه: غیرفعال کردن کوکی‌های ضروری ممکن است ورود به پنل، ثبت سفارش،
                        یا حفظ زبان منو را مختل کند. حذف <code dir="ltr">garcon_guest_phone</code>
                        باعث می‌شود در سفارش بعدی منوی QR، تأیید شمارهٔ همراه مجدداً لازم باشد.
                    </p>
                </section>

                <section id="third-parties" class="garcon-legal__section">
                    <h2>۷. سرویس‌های جانبی</h2>
                    <p>
                        در برخی صفحات (مانند فرم درخواست دمو یا تماس) ممکن است ابزارهایی مثل
                        Google reCAPTCHA برای جلوگیری از درخواست‌های خودکار بارگذاری شوند.
                        این سرویس‌ها سیاست حریم خصوصی و کوکی مستقل خود را دارند و تحت کنترل مستقیم گارسون نیستند.
                    </p>
                    <p>
                        درگاه‌های پرداخت آنلاین نیز هنگام هدایت به صفحهٔ پرداخت ممکن است کوکی‌های
                        امنیتی خود را تنظیم کنند؛ جزئیات در مستندات همان درگاه آمده است.
                    </p>
                </section>

                <section id="updates" class="garcon-legal__section">
                    <h2>۸. به‌روزرسانی این سیاست</h2>
                    <p>
                        ممکن است با افزودن قابلیت‌های جدید (مثل پنل سالن، باشگاه مشتریان یا منوی دیجیتال)
                        فهرست کوکی‌ها تغییر کند. نسخهٔ به‌روز همیشه در همین صفحه منتشر می‌شود و
                        تاریخ «آخرین به‌روزرسانی» در بالای صفحه اصلاح خواهد شد.
                    </p>
                </section>

                <section id="contact-legal" class="garcon-legal__section">
                    <h2>۹. تماس با ما</h2>
                    <p>
                        اگر دربارهٔ کوکی‌ها، دادهٔ نشست یا حذف توکن اعتماد مهمان سؤالی دارید،
                        از طریق صفحهٔ تماس یا اطلاعات زیر با تیم گارسون در ارتباط باشید.
                    </p>
                    <ul>
                        @if($contactPhone !== '')
                            <li>تلفن: <span dir="ltr">{{ $contactPhone }}</span></li>
                        @endif
                        @if($contactEmail !== '')
                            <li>ایمیل: <a href="mailto:{{ $contactEmail }}" dir="ltr">{{ $contactEmail }}</a></li>
                        @endif
                        <li>وب‌سایت: <a href="{{ route('home') }}">صفحهٔ اصلی گارسون</a></li>
                        <li>حریم خصوصی: <a href="{{ route('privacy.policy') }}">مشاهدهٔ سیاست حریم خصوصی</a></li>
                    </ul>

                    @include('landing.garcon.partials.cta-pair', [
                        'ctaPrimaryHref' => route('contact'),
                        'ctaPrimaryLabel' => 'تماس با ما',
                        'ctaSecondaryHref' => route('privacy.policy'),
                        'ctaSecondaryLabel' => 'حریم خصوصی',
                    ])
                </section>
            </article>
        </div>
    </div>
</section>
@endsection
