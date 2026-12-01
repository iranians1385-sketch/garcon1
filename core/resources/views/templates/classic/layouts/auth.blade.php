<!DOCTYPE html>
<html lang="{{ get_lang() }}" dir="{{ current_language()->direction }}">
<head>
    @include($activeTheme.'layouts.includes.head')
    @include($activeTheme.'layouts.includes.auth-styles')
    {!! head_code() !!}
</head>
<body class="auth-body {{ current_language()->direction }} @yield('auth_body_class')">

<div class="auth-ambient" aria-hidden="true">
    <div class="auth-ambient__grid"></div>
    <div class="auth-ambient__orb auth-ambient__orb--hero"></div>
    <div class="auth-ambient__orb auth-ambient__orb--edge"></div>
    <div class="auth-ambient__orb auth-ambient__orb--accent"></div>
    <div class="auth-ambient__vignette"></div>
</div>

<div class="auth-shell">
@yield('content')
</div>

@include($activeTheme.'layouts.includes.addons')
@include($activeTheme.'layouts.includes.auth-scripts')

@if (!request()->is('admin*'))
    @include('partials.capacitor-bridge')
@endif

{!! google_captcha() !!}

@if(session('status'))
    <script>
        Snackbar.show({ text: @json(session('status')) });
    </script>
@endif
</body>
</html>
