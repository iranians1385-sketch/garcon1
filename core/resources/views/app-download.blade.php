<!DOCTYPE html>
<html lang="fa" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>دانلود اپ موبایل گارسون</title>
    <link rel="stylesheet" href="{{ asset('assets/global/css/font.css') }}">
    @include($activeTheme . 'layouts.includes.head')

    <style>
        :root {
            --bg: #03050c;
            --panel: rgba(10, 16, 32, 0.82);
            --panel-soft: rgba(255, 255, 255, 0.055);
            --border: rgba(255, 255, 255, 0.12);
            --text: #f8fafc;
            --muted: #94a3b8;
            --subtle: #64748b;
            --brand: #6366f1;
            --brand-light: #22d3ee;
            --success: #34d399;
            --warning: #fbbf24;
        }

        * {
            box-sizing: border-box;
        }

        html {
            font-family: 'vazir', 'pelak', Tahoma, Arial, sans-serif;
        }

        body {
            margin: 0;
            min-height: 100vh;
            font-family: 'vazir', 'pelak', Tahoma, Arial, sans-serif;
            background:
                radial-gradient(circle at 18% 18%, rgba(99, 102, 241, 0.24), transparent 34rem),
                radial-gradient(circle at 82% 12%, rgba(34, 211, 238, 0.16), transparent 28rem),
                radial-gradient(circle at 50% 100%, rgba(14, 165, 233, 0.12), transparent 30rem),
                var(--bg);
            color: var(--text);
            padding: 0;
            overflow-x: hidden;
        }

        body::before {
            content: '';
            position: fixed;
            inset: 0;
            pointer-events: none;
            background-image:
                linear-gradient(rgba(255, 255, 255, 0.035) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255, 255, 255, 0.035) 1px, transparent 1px);
            background-size: 42px 42px;
            mask-image: radial-gradient(circle at center, black, transparent 72%);
        }

        .download-shell {
            position: relative;
            width: min(100%, 1180px);
            min-height: 100vh;
            margin: 0 auto;
            display: grid;
            align-items: center;
            padding: clamp(1rem, 4vw, 3rem);
        }

        .download-page {
            position: relative;
            width: 100%;
            overflow: hidden;
            border-radius: 34px;
            background:
                linear-gradient(135deg, rgba(255, 255, 255, 0.075), transparent 36%),
                rgba(10, 16, 32, 0.48);
            box-shadow:
                0 24px 90px rgba(0, 0, 0, 0.34),
                inset 0 1px 0 rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.08);
            backdrop-filter: blur(24px) saturate(1.25);
            -webkit-backdrop-filter: blur(24px) saturate(1.25);
        }

        .download-page::before {
            content: '';
            position: absolute;
            inset: 0;
            pointer-events: none;
            background:
                linear-gradient(135deg, rgba(255, 255, 255, 0.12), transparent 34%),
                radial-gradient(circle at 18% 0%, rgba(99, 102, 241, 0.28), transparent 32rem);
        }

        .download-content {
            position: relative;
            display: grid;
            gap: clamp(2rem, 5vw, 4rem);
            padding: clamp(1.5rem, 5vw, 4rem);
        }

        @media (min-width: 820px) {
            .download-content {
                grid-template-columns: 1fr 0.88fr;
                align-items: center;
            }
        }

        .download-close {
            position: absolute;
            inset-block-start: clamp(1rem, 3vw, 1.6rem);
            inset-inline-start: clamp(1rem, 3vw, 1.6rem);
            z-index: 2;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: auto;
            height: 2.65rem;
            padding: 0 1rem;
            border-radius: 999px;
            color: #cbd5e1;
            font-size: 0.86rem;
            font-weight: 800;
            text-decoration: none;
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(255, 255, 255, 0.1);
            transition: background 0.2s ease, color 0.2s ease, transform 0.2s ease;
        }

        .download-close:hover {
            color: #ffffff;
            background: rgba(255, 255, 255, 0.12);
            transform: translateY(-1px);
        }

        .download-copy {
            padding-inline-start: 0.4rem;
            padding-block-start: 2.6rem;
        }

        .eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 0.55rem;
            margin-bottom: 1.15rem;
            padding: 0.45rem 0.75rem;
            border-radius: 999px;
            color: #c4b5fd;
            font-size: 0.78rem;
            font-weight: 700;
            background: rgba(99, 102, 241, 0.12);
            border: 1px solid rgba(129, 140, 248, 0.2);
        }

        .eyebrow-dot {
            width: 0.45rem;
            height: 0.45rem;
            border-radius: 999px;
            background: var(--success);
            box-shadow: 0 0 14px rgba(52, 211, 153, 0.85);
        }

        h1 {
            font-family: 'iransens', 'vazir', Tahoma, Arial, sans-serif;
            margin: 0;
            max-width: 13ch;
            font-size: clamp(2rem, 6vw, 4.15rem);
            line-height: 1.08;
            letter-spacing: -0.02em;
            color: #ffffff;
        }

        p {
            margin: 1rem 0 0;
            max-width: 34rem;
            line-height: 1.7;
            color: var(--muted);
            font-size: 1rem;
        }

        .meta-row {
            display: flex;
            flex-wrap: wrap;
            gap: 0.75rem;
            margin-top: 1.35rem;
        }

        .meta-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            min-height: 2.35rem;
            padding: 0.45rem 0.75rem;
            border-radius: 999px;
            color: #cbd5e1;
            background: rgba(255, 255, 255, 0.055);
            border: 1px solid rgba(255, 255, 255, 0.1);
            font-size: 0.86rem;
        }

        .meta-pill strong {
            color: #ffffff;
            font-weight: 800;
        }

        .actions {
            display: flex;
            flex-wrap: wrap;
            gap: 0.8rem;
            margin-top: 1.6rem;
        }

        .download-button,
        .secondary-link {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.55rem;
            min-height: 3.15rem;
            padding: 0.85rem 1.15rem;
            border-radius: 16px;
            font-weight: 800;
            text-decoration: none;
            transition: transform 0.2s ease, box-shadow 0.2s ease, background 0.2s ease;
        }

        .download-button {
            color: #ffffff;
            background: linear-gradient(135deg, var(--brand), var(--brand-light));
            box-shadow: 0 16px 34px rgba(34, 211, 238, 0.24);
            flex: 1 1 220px;
        }

        .download-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 22px 44px rgba(34, 211, 238, 0.3);
        }

        .download-button[aria-disabled="true"] {
            color: #cbd5e1;
            background: rgba(148, 163, 184, 0.12);
            box-shadow: none;
            pointer-events: none;
        }

        .secondary-link {
            color: #dbeafe;
            background: rgba(255, 255, 255, 0.055);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .secondary-link:hover {
            transform: translateY(-1px);
            background: rgba(255, 255, 255, 0.09);
        }

        .install-panel {
            margin-top: 1.6rem;
            padding: 1rem;
            border-radius: 20px;
            background: rgba(255, 255, 255, 0.045);
            border: 1px solid rgba(255, 255, 255, 0.08);
        }

        .install-title {
            display: flex;
            align-items: center;
            gap: 0.55rem;
            margin: 0 0 0.75rem;
            color: #e2e8f0;
            font-size: 0.95rem;
            font-weight: 800;
        }

        .steps {
            display: grid;
            gap: 0.65rem;
            margin: 0;
            padding: 0;
            list-style: none;
            color: var(--muted);
            font-size: 0.92rem;
        }

        .steps li {
            display: grid;
            grid-template-columns: auto 1fr;
            align-items: start;
            gap: 0.65rem;
        }

        .steps span {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 1.35rem;
            height: 1.35rem;
            border-radius: 999px;
            color: #ffffff;
            background: rgba(99, 102, 241, 0.35);
            font-size: 0.75rem;
            font-weight: 900;
        }

        .phone-preview {
            position: relative;
            min-height: 25rem;
            display: grid;
            place-items: center;
        }

        .phone-glow {
            position: absolute;
            width: min(75vw, 22rem);
            height: min(75vw, 22rem);
            border-radius: 999px;
            background: radial-gradient(circle, rgba(34, 211, 238, 0.24), rgba(99, 102, 241, 0.08) 48%, transparent 70%);
            filter: blur(10px);
        }

        .phone {
            position: relative;
            width: min(72vw, 17rem);
            min-height: 23rem;
            padding: 0.8rem;
            border-radius: 2.2rem;
            background: linear-gradient(145deg, rgba(15, 23, 42, 0.98), rgba(30, 41, 59, 0.92));
            border: 1px solid rgba(255, 255, 255, 0.18);
            box-shadow:
                0 28px 70px rgba(0, 0, 0, 0.52),
                inset 0 0 0 1px rgba(255, 255, 255, 0.05);
            transform: rotate(-4deg);
        }

        .phone-screen {
            min-height: 21.4rem;
            overflow: hidden;
            border-radius: 1.55rem;
            background:
                radial-gradient(circle at 50% 0%, rgba(34, 211, 238, 0.22), transparent 13rem),
                linear-gradient(180deg, rgba(15, 23, 42, 0.92), rgba(2, 6, 23, 0.98));
            border: 1px solid rgba(255, 255, 255, 0.08);
            padding: 1.2rem;
        }

        .phone-notch {
            width: 4.4rem;
            height: 0.35rem;
            margin: 0 auto 1.6rem;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.18);
        }

        .app-icon {
            display: grid;
            place-items: center;
            width: 4.3rem;
            height: 4.3rem;
            margin: 0 auto 1.1rem;
            border-radius: 1.35rem;
            color: #ffffff;
            background: linear-gradient(135deg, var(--brand), var(--brand-light));
            box-shadow: 0 18px 36px rgba(34, 211, 238, 0.28);
        }

        .phone-title {
            margin: 0;
            color: #ffffff;
            text-align: center;
            font-size: 1.1rem;
            font-weight: 900;
        }

        .phone-subtitle {
            margin: 0.4rem auto 1.3rem;
            color: #94a3b8;
            text-align: center;
            font-size: 0.78rem;
            line-height: 1.6;
        }

        .signal-list {
            display: grid;
            gap: 0.7rem;
        }

        .signal {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.8rem;
            padding: 0.8rem;
            border-radius: 1rem;
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(255, 255, 255, 0.08);
        }

        .signal-label {
            display: block;
            color: #e2e8f0;
            font-size: 0.8rem;
            font-weight: 800;
        }

        .signal-copy {
            display: block;
            margin-top: 0.2rem;
            color: #64748b;
            font-size: 0.72rem;
        }

        .status-dot {
            width: 0.65rem;
            height: 0.65rem;
            border-radius: 999px;
            background: var(--success);
            box-shadow: 0 0 16px rgba(52, 211, 153, 0.8);
        }

        @media (max-width: 640px) {
            .download-shell {
                min-height: 100vh;
                padding: 0;
            }

            .download-page {
                min-height: 100vh;
                border-radius: 0;
                border-inline: 0;
            }

            .download-content {
                padding: 4.25rem 1.1rem 1.25rem;
            }

            h1 {
                max-width: 100%;
            }

            .phone-preview {
                min-height: 20rem;
            }

            .phone {
                width: min(78vw, 15rem);
                min-height: 19rem;
            }

            .phone-screen {
                min-height: 17.4rem;
            }
        }
    </style>
</head>
<body>
    <div class="download-shell">
        <section class="download-page" aria-labelledby="download-title">


            <div class="download-content">
                <div class="download-copy">
                    <div class="eyebrow">
                        <span class="eyebrow-dot" aria-hidden="true"></span>
                        اپ رسمی پنل گارسون
                    </div>

                    <h1 id="download-title">پنل مدیریت، همیشه همراه شما</h1>
                    <p>
                        نسخه اندروید گارسون را نصب کنید تا اعلان سفارش‌ها، وضعیت آماده‌سازی و مدیریت روزانه مجموعه را سریع‌تر روی موبایل دنبال کنید.
                    </p>

                    <div class="meta-row" aria-label="مشخصات فایل">
                        @if ($apkAvailable)
                            <span class="meta-pill">نسخه <strong>{{ $apkVersion }}</strong></span>
                            <span class="meta-pill">حجم <strong>{{ $apkSize }}</strong></span>
                            <span class="meta-pill">وضعیت <strong>آماده دانلود</strong></span>
                        @else
                            <span class="meta-pill">وضعیت <strong>در انتظار آپلود APK</strong></span>
                        @endif
                    </div>

                    <div class="actions">
                        @if ($apkAvailable)
                            <a class="download-button" href="{{ $downloadUrl }}">
                                <svg width="18" height="18" viewBox="0 0 18 18" fill="none" aria-hidden="true">
                                    <path d="M9 3v8m0 0 3-3m-3 3L6 8M4 14.5h10" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                                دانلود فایل APK
                            </a>
                        @else
                            <span class="download-button" aria-disabled="true">فایل هنوز آماده نیست</span>
                        @endif

                        <a class="secondary-link" href="{{ route('dashboard') }}">بازگشت به پنل</a>
                    </div>

                    <div class="install-panel">
                        <div class="install-title">
                            <svg width="17" height="17" viewBox="0 0 17 17" fill="none" aria-hidden="true">
                                <path d="M8.5 1.8a6.7 6.7 0 1 0 0 13.4 6.7 6.7 0 0 0 0-13.4Zm0 3.2v3.7M8.5 11.7h.01" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                            </svg>
                            راهنمای نصب سریع
                        </div>
                        <ol class="steps">
                            <li><span>۱</span>فایل APK را دانلود کنید.</li>
                            <li><span>۲</span>اگر اندروید درخواست کرد، نصب از منابع ناشناس را برای مرورگر فعال کنید.</li>
                            <li><span>۳</span>فایل را باز کنید و نصب را تایید کنید.</li>
                            <li><span>۴</span>با همان حساب پنل وب وارد شوید.</li>
                        </ol>
                    </div>
                </div>

                <div class="phone-preview" aria-hidden="true">
                    <div class="phone-glow"></div>
                    <div class="phone">
                        <div class="phone-screen">
                            <div class="phone-notch"></div>
                            <div class="app-icon">
                                <svg width="34" height="34" viewBox="0 0 34 34" fill="none">
                                    <path d="M10.5 9.5h13A2.5 2.5 0 0 1 26 12v10a2.5 2.5 0 0 1-2.5 2.5h-13A2.5 2.5 0 0 1 8 22V12a2.5 2.5 0 0 1 2.5-2.5Z" stroke="currentColor" stroke-width="2"/>
                                    <path d="M12.5 16.5h9M12.5 20.5h5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                                </svg>
                            </div>
                            <h2 class="phone-title">Garcon Panel</h2>
                            <p class="phone-subtitle">اعلان‌ها، سفارش‌ها و عملیات روزانه در یک اپ سبک</p>

                            <div class="signal-list">
                                <div class="signal">
                                    <span>
                                        <span class="signal-label">اعلان سفارش</span>
                                        <span class="signal-copy">بدون وابستگی به مرورگر</span>
                                    </span>
                                    <span class="status-dot"></span>
                                </div>
                                <div class="signal">
                                    <span>
                                        <span class="signal-label">ورود امن</span>
                                        <span class="signal-copy">با حساب پنل فعلی</span>
                                    </span>
                                    <span class="status-dot"></span>
                                </div>
                                <div class="signal">
                                    <span>
                                        <span class="signal-label">مدیریت سریع</span>
                                        <span class="signal-copy">مناسب موبایل مدیر مجموعه</span>
                                    </span>
                                    <span class="status-dot"></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
</body>
</html>
