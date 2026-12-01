<!doctype html>
<html lang="fa" dir="rtl" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="csrf-refresh-url" content="{{ route('csrf.token.refresh') }}">
    <meta name="robots" content="noindex, nofollow">
    <meta name="description" content="@yield('meta_description', 'ورود به گارسون')">
    <title>@yield('title', 'ورود') | گارسون</title>
    @include('landing.garcon.partials.favicon')

    <link rel="preload" href="{{ asset('landing/garcon/assets/fonts/yekan/normal/yekan-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ asset('landing/garcon/assets/fonts/bbc-reight-qalam/bold/bbc-reight-qalam-bold.woff2') }}" as="font" type="font/woff2" crossorigin>

    <link rel="stylesheet" href="{{ asset('landing/garcon/assets/css/persian-fonts.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/global/fonts/css/fontawesome.css') }}">
    <link rel="stylesheet" href="{{ asset('landing/garcon/assets/css/auth.css') }}?v=20260725d">

    @stack('head')
</head>
<body class="garcon-auth-body">
    <main class="garcon-auth-main">
        <div class="garcon-auth-stage">
            @yield('content')
        </div>
    </main>

    <script src="{{ asset('assets/global/js/session-recovery.js') }}"></script>
    @stack('scripts_at_bottom')

    @if (!request()->is('admin*'))
        @include('partials.capacitor-bridge')
    @endif

    {!! google_captcha() !!}
</body>
</html>
