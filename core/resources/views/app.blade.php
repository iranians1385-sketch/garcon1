<!DOCTYPE html>
<html lang="{{ get_lang() }}" dir="{{ current_language()->direction }}" class="layout-without-menu">
<head>
    @include($activeTheme . 'layouts.includes.head')
    @include($activeTheme . 'layouts.includes.user-styles')
    @inertiaHead
    {!! head_code() !!}
</head>
<body class="{{ current_language()->direction }} layout-without-menu">
    <script>
        window.siteurl = @json(route('home'));
        window.APP_BASE_URL = @json(url('/'));
        document.documentElement.classList.add('layout-without-menu');
        document.documentElement.classList.remove(
            'layout-menu-fixed',
            'layout-menu-fixed-offcanvas',
            'layout-menu-expanded',
            'mm-opening',
            'mm-opened',
            'mm-blocking'
        );
    </script>
    @inertia

    @include($activeTheme . 'layouts.includes.user-scripts')
    @vite(['resources/js/app.js'])
    @include('partials.capacitor-bridge')
    <script>
        (function () {
            var neutralize = function () {
                var root = document.documentElement;
                root.classList.add('layout-without-menu');
                document.body.classList.add('layout-without-menu');
                root.classList.remove(
                    'layout-menu-fixed',
                    'layout-menu-fixed-offcanvas',
                    'layout-menu-expanded',
                    'layout-menu-offcanvas',
                    'mm-opening',
                    'mm-opened',
                    'mm-blocking'
                );
            };
            neutralize();
            document.addEventListener('DOMContentLoaded', neutralize);
            window.addEventListener('load', neutralize);
        })();
    </script>
</body>
</html>
