@php
    $accent = data_get($settings ?? null, 'theme_color') ?: '#e32652';
    $siteTitle = data_get($settings ?? null, 'site_title') ?: 'Callbell';
    $faviconPath = data_get($settings ?? null, 'site_favicon');
    $logoPath = data_get($settings ?? null, 'site_logo');
    $favicon = $faviconPath ? asset($faviconPath) : null;
    $logo = $logoPath ? asset($logoPath) : null;
    try {
        $dir = optional(function_exists('current_language') ? current_language() : null)->direction ?? 'rtl';
    } catch (\Throwable $e) {
        $dir = 'rtl';
    }
    try {
        $lang = function_exists('get_lang') ? get_lang() : 'fa';
    } catch (\Throwable $e) {
        $lang = 'fa';
    }
@endphp
<!DOCTYPE html>
<html lang="{{ $lang }}" dir="{{ $dir }}">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="robots" content="noindex,nofollow" />
    <title>{{ $siteTitle }} — @yield('title')</title>
    @if ($favicon)
        <link rel="shortcut icon" href="{{ $favicon }}">
    @endif
    <link rel="stylesheet" href="{{ asset('landing/garcon/assets/css/persian-fonts.css') }}">
    <style>
        :root {
            --err-accent: {{ $accent }};
            --err-bg: #faf9f8;
            --err-surface: #ffffff;
            --err-text: #141414;
            --err-muted: #6b7280;
            --err-line: color-mix(in srgb, var(--err-accent) 14%, #e8e4e1);
            --err-soft: color-mix(in srgb, var(--err-accent) 8%, #ffffff);
            --err-radius: 16px;
            --err-font: 'Vazir', Vazirmatn, Tahoma, sans-serif;
        }

        *, *::before, *::after { box-sizing: border-box; }

        html, body {
            margin: 0;
            min-height: 100%;
        }

        body {
            font-family: var(--err-font);
            color: var(--err-text);
            background:
                radial-gradient(ellipse 80% 55% at 50% -10%, var(--err-soft), transparent 70%),
                radial-gradient(ellipse 50% 40% at 100% 100%, color-mix(in srgb, var(--err-accent) 5%, transparent), transparent 60%),
                var(--err-bg);
            -webkit-font-smoothing: antialiased;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem 1.25rem;
            min-height: 100vh;
        }

        .err {
            width: 100%;
            max-width: 28rem;
            text-align: center;
            animation: err-in .5s cubic-bezier(.22, 1, .36, 1) both;
        }

        @keyframes err-in {
            from { opacity: 0; transform: translateY(12px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .err__brand {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: .6rem;
            margin-bottom: 2.5rem;
            text-decoration: none;
            color: var(--err-text);
        }

        .err__brand img {
            height: 1.75rem;
            width: auto;
            display: block;
        }

        .err__brand-name {
            font-size: .95rem;
            font-weight: 600;
            letter-spacing: -.01em;
        }

        .err__code {
            margin: 0;
            font-size: clamp(4.5rem, 18vw, 6.5rem);
            font-weight: 700;
            line-height: 1;
            letter-spacing: -.04em;
            color: var(--err-accent);
            font-variant-numeric: tabular-nums;
        }

        .err__title {
            margin: 1rem 0 0;
            font-size: 1.35rem;
            font-weight: 600;
            letter-spacing: -.02em;
            color: var(--err-text);
        }

        .err__desc {
            margin: .75rem auto 0;
            max-width: 22rem;
            font-size: .95rem;
            line-height: 1.7;
            color: var(--err-muted);
        }

        .err__actions {
            display: flex;
            flex-wrap: wrap;
            gap: .75rem;
            justify-content: center;
            margin-top: 2rem;
        }

        .err__btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 2.75rem;
            padding: 0 1.35rem;
            border-radius: calc(var(--err-radius) - 4px);
            border: 1px solid transparent;
            font-family: inherit;
            font-size: .9rem;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: background .2s ease, color .2s ease, border-color .2s ease, transform .15s ease;
        }

        .err__btn:active {
            transform: scale(.98);
        }

        .err__btn--primary {
            background: var(--err-accent);
            color: #fff;
        }

        .err__btn--primary:hover {
            background: color-mix(in srgb, var(--err-accent) 88%, #000);
        }

        .err__btn--ghost {
            background: transparent;
            color: var(--err-text);
            border-color: var(--err-line);
        }

        .err__btn--ghost:hover {
            background: var(--err-surface);
            border-color: color-mix(in srgb, var(--err-accent) 35%, var(--err-line));
        }

        .err__meta {
            margin-top: 1.75rem;
            font-size: .8rem;
            color: color-mix(in srgb, var(--err-muted) 80%, transparent);
        }

        @media (prefers-reduced-motion: reduce) {
            .err { animation: none; }
            .err__btn { transition: none; }
        }
    </style>
    @stack('styles')
</head>
<body>
    <main class="err" role="main">
        <a class="err__brand" href="{{ url('/') }}">
            @if ($logo)
                <img src="{{ $logo }}" alt="{{ $siteTitle }}">
            @else
                <span class="err__brand-name">{{ $siteTitle }}</span>
            @endif
        </a>

        <p class="err__code" aria-hidden="true">@yield('code')</p>
        <h1 class="err__title">@yield('message')</h1>
        <p class="err__desc">@yield('description')</p>

        <div class="err__actions">
            @hasSection('actions')
                @yield('actions')
            @else
                <a href="{{ url('/') }}" class="err__btn err__btn--primary">{{ ___('Back to home') }}</a>
            @endif
        </div>

        @hasSection('meta')
            <p class="err__meta">@yield('meta')</p>
        @endif
    </main>

    @stack('scripts')
</body>
</html>
