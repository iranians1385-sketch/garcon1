{{--
    Contact page — Garcon landing theme + BBC Reith Qalam + dark/light
--}}
@extends('landing.garcon.layouts.page')

@section('title', 'تماس با ما | گارسون')
@section('canonical', localized_route('contact'))

@section('description', 'تماس با گارسون برای درخواست دمو، مشاوره راه‌اندازی منوی دیجیتال و پشتیبانی نرم‌افزار مدیریت کافه و رستوران. فرم تماس یا شماره مستقیم — معمولاً ظرف دو روز کاری پاسخ می‌دهیم.')


@push('jsonld')
@php
    $contactJsonLd = [
        '@context' => 'https://schema.org',
        '@type' => 'ContactPage',
        'name' => 'تماس با ما | گارسون',
        'url' => localized_route('contact'),
        'inLanguage' => 'fa',
        'isPartOf' => [
            '@type' => 'WebSite',
            'name' => 'گارسون',
            'url' => localized_route('home'),
        ],
        'about' => [
            '@type' => 'SoftwareApplication',
            'name' => 'گارسون',
            'applicationCategory' => 'BusinessApplication',
        ],
    ];
@endphp
<script type="application/ld+json">{!! json_encode($contactJsonLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endpush

@section('content')
@php
    $contactPhone = trim((string) (@$settings->contact_phone ?: ''));
    $contactEmail = trim((string) (@$settings->contact_email ?: ''));
    $contactAddress = trim((string) (@$settings->contact_address ?: ''));
    $contactPhoneHref = $contactPhone !== '' ? preg_replace('/[^\d+]/', '', $contactPhone) : '';
    $subjects = [
        'درخواست دمو و مشاوره',
        'پشتیبانی فنی',
        'سوال درباره پلن‌ها',
        'همکاری و نمایندگی',
        'سایر',
    ];
    $oldSubject = old('subject', '');
@endphp

<section class="garcon-contact" aria-labelledby="contact-heading">
    <div class="container position-relative">
        <header class="garcon-contact__hero">
            <div class="garcon-contact__badge">
                <span class="garcon-contact__badge-dot" aria-hidden="true"></span>
                پشتیبانی · مشاوره
            </div>

            <span class="garcon-contact__brand">گارسون</span>
            <h1 id="contact-heading" class="garcon-contact__title">تماس با ما</h1>
            <p class="garcon-contact__lead">
                شماره همراه و موضوع را بفرستید؛ معمولاً ظرف دو روز کاری برای هماهنگی با شما تماس می‌گیریم.
            </p>
        </header>

        <div class="garcon-contact__layout">
            <aside class="garcon-contact__aside" aria-label="راه‌های ارتباطی">
                <div class="garcon-contact__info-card">
                    <div class="garcon-contact__info-top">
                        <span class="garcon-contact__info-kicker">ارتباط مستقیم</span>
                        <p class="garcon-contact__info-title">راه‌های ارتباطی</p>
                        <p class="garcon-contact__info-text">
                            تیم گارسون برای راه‌اندازی، آموزش و پشتیبانی مجموعه‌ها اینجاست.
                        </p>
                    </div>

                    <ul class="garcon-contact__info-list">
                        @if($contactPhone !== '')
                            <li>
                                <span class="garcon-contact__info-icon" aria-hidden="true">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none">
                                        <path d="M6.6 10.8c1.6 3.1 3.5 5 6.6 6.6l2.2-2.2c.3-.3.7-.4 1.1-.2 1.2.4 2.5.6 3.8.6.6 0 1 .4 1 1V20c0 .6-.4 1-1 1C11.4 21 3 12.6 3 2c0-.6.4-1 1-1h3.5c.6 0 1 .4 1 1 0 1.3.2 2.6.6 3.8.1.4 0 .8-.2 1.1L6.6 10.8Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/>
                                    </svg>
                                </span>
                                <span class="garcon-contact__info-copy">
                                    <span class="garcon-contact__info-label">تلفن</span>
                                    <a href="tel:{{ $contactPhoneHref }}" dir="ltr">{{ $contactPhone }}</a>
                                </span>
                            </li>
                        @endif
                        @if($contactEmail !== '')
                            <li>
                                <span class="garcon-contact__info-icon" aria-hidden="true">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none">
                                        <path d="M4 6.5h16v11H4v-11Z" stroke="currentColor" stroke-width="1.6"/>
                                        <path d="m5 7.5 7 5.5 7-5.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                </span>
                                <span class="garcon-contact__info-copy">
                                    <span class="garcon-contact__info-label">ایمیل</span>
                                    <a href="mailto:{{ $contactEmail }}" dir="ltr">{{ $contactEmail }}</a>
                                </span>
                            </li>
                        @endif
                        @if($contactAddress !== '')
                            <li>
                                <span class="garcon-contact__info-icon" aria-hidden="true">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none">
                                        <path d="M12 21s7-5.4 7-11a7 7 0 1 0-14 0c0 5.6 7 11 7 11Z" stroke="currentColor" stroke-width="1.6"/>
                                        <circle cx="12" cy="10" r="2.4" stroke="currentColor" stroke-width="1.6"/>
                                    </svg>
                                </span>
                                <span class="garcon-contact__info-copy">
                                    <span class="garcon-contact__info-label">آدرس</span>
                                    <span>{{ $contactAddress }}</span>
                                </span>
                            </li>
                        @endif
                        <li>
                            <span class="garcon-contact__info-icon" aria-hidden="true">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none">
                                    <circle cx="12" cy="12" r="8.25" stroke="currentColor" stroke-width="1.6"/>
                                    <path d="M12 7.5V12l3 2" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            </span>
                            <span class="garcon-contact__info-copy">
                                <span class="garcon-contact__info-label">ساعات پاسخگویی</span>
                                <span>شنبه تا پنج‌شنبه · ۹ تا ۱۷</span>
                            </span>
                        </li>
                    </ul>

                    <a class="garcon-contact__login-cta" href="{{ route('login') }}">
                        <span>ورود به گارسون</span>
                        <span class="garcon-contact__login-cta-icon" aria-hidden="true">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
                                <path d="M7 17 17 7M17 7H8M17 7v9" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </span>
                    </a>

                    <div class="garcon-contact__aside-links">
                        <a href="{{ route('privacy.policy') }}">حریم خصوصی</a>
                        <a href="{{ route('cookie.policy') }}">سیاست کوکی‌ها</a>
                    </div>
                </div>
            </aside>

            <div class="garcon-contact__panel">
                <div class="garcon-contact__panel-head">
                    <span class="garcon-contact__panel-kicker">فرم سریع</span>
                    <h2 class="garcon-contact__panel-title">ثبت درخواست</h2>
                    <p class="garcon-contact__panel-desc">شماره همراه و موضوع را انتخاب کنید؛ باقی کار با ماست.</p>
                </div>

                <form class="garcon-contact__form"
                      method="post"
                      action="{{ route('contact.send') }}"
                      data-garcon-contact-form>
                    @csrf
                    <input type="hidden" name="source" value="contact">

                    <div class="garcon-contact__fields">
                        <div class="garcon-contact__field">
                            <label for="contact-phone" class="garcon-contact__label">
                                <span>شماره همراه</span>
                                <span class="garcon-contact__label-hint">فقط موبایل ایران</span>
                            </label>
                            <div class="garcon-contact__control">
                                <span class="garcon-contact__control-icon" aria-hidden="true">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none">
                                        <rect x="7" y="3.5" width="10" height="17" rx="2.2" stroke="currentColor" stroke-width="1.6"/>
                                        <path d="M10.5 17.5h3" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>
                                    </svg>
                                </span>
                                <input id="contact-phone"
                                       name="phone"
                                       type="tel"
                                       class="garcon-contact__input @error('phone') is-invalid @enderror"
                                       value="{{ old('phone') }}"
                                       placeholder="09123456789"
                                       dir="ltr"
                                       inputmode="numeric"
                                       autocomplete="tel"
                                       maxlength="13"
                                       pattern="(?:\+98|0098|98|0)?9\d{9}"
                                       title="شماره همراه را معتبر وارد کنید."
                                       required>
                            </div>
                            @error('phone')
                                <span class="garcon-contact__error">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="garcon-contact__field">
                            <label for="contact-subject" class="garcon-contact__label">
                                <span>موضوع</span>
                                <span class="garcon-contact__label-hint">یکی را انتخاب کنید</span>
                            </label>
                            <div class="garcon-contact__control garcon-contact__select-wrap">
                                <span class="garcon-contact__control-icon" aria-hidden="true">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none">
                                        <path d="M4.5 7h15M7 12h10M9.5 17h5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>
                                    </svg>
                                </span>
                                <select id="contact-subject"
                                        name="subject"
                                        class="garcon-contact__input garcon-contact__select @error('subject') is-invalid @enderror"
                                        required>
                                    <option value="" disabled @selected($oldSubject === '' || $oldSubject === null)>
                                        انتخاب موضوع
                                    </option>
                                    @foreach($subjects as $subjectOption)
                                        <option value="{{ $subjectOption }}" @selected($oldSubject === $subjectOption)>
                                            {{ $subjectOption }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            @error('subject')
                                <span class="garcon-contact__error">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="garcon-contact__field">
                            {!! display_captcha() !!}
                            @error('g-recaptcha-response')
                                <span class="garcon-contact__error">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>

                    <div class="garcon-contact__actions">
                        <button type="submit"
                                class="garcon-contact__submit"
                                data-garcon-contact-submit>
                            <span class="garcon-contact__submit-label">ثبت</span>
                        </button>
                        <p class="garcon-contact__footnote">با ثبت، تیم گارسون برای پیگیری تماس می‌گیرد.</p>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>
@endsection
