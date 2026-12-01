<!DOCTYPE html>
<html lang="{{ get_lang() }}" dir="{{ current_language()->direction }}">

<head>
    @php
        $venueName = trim((string) ($post->title ?? ''));
        $menuCanonical = route('publicView', $post->slug);
        $menuDescription = text_shorting(strip_tags((string) ($post->description ?? '')), 150);
        if ($menuDescription === '' && $venueName !== '') {
            $menuDescription = 'منوی دیجیتال '.$venueName.' — مشاهده منو و سفارش آنلاین با گارسون.';
        }
        $menuSeoTitle = $venueName !== ''
            ? 'منوی دیجیتال '.$venueName.' | گارسون'
            : 'منوی دیجیتال | گارسون';
        $menuItemsForSeo = collect($total_menus ?? [])->filter(function ($menu) {
            return (int) ($menu->active ?? 1) === 1 && trim((string) ($menu->name ?? '')) !== '';
        })->values();
        $menuSchemaItems = $menuItemsForSeo->map(function ($menu) use ($menuCanonical) {
            $item = ['@type' => 'MenuItem', 'name' => trim((string) $menu->name), 'url' => $menuCanonical . '#menu-item-' . (int) $menu->id];
            $description = trim(strip_tags((string) ($menu->description ?? '')));
            if ($description !== '') $item['description'] = text_shorting($description, 300);
            if (is_numeric($menu->price ?? null) && (float) $menu->price > 0) $item['offers'] = ['@type' => 'Offer', 'price' => (string) $menu->price, 'priceCurrency' => (string) config('settings.currency_code', 'IRR'), 'availability' => 'https://schema.org/InStock'];
            return $item;
        })->all();
        $menuStructuredData = ['@context' => 'https://schema.org', '@type' => 'Restaurant', 'name' => $venueName !== '' ? $venueName : 'منوی دیجیتال', 'url' => $menuCanonical, 'image' => null, 'description' => $menuDescription, 'hasMenu' => ['@type' => 'Menu', 'name' => 'منوی ' . ($venueName !== '' ? $venueName : 'مجموعه'), 'url' => $menuCanonical, 'hasMenuItem' => $menuSchemaItems]];
        $logoFile = trim((string) ($post->main_image ?? ''));
        $logoRelative = ($logoFile !== '' && $logoFile !== 'default.png' && is_file(public_path('storage/restaurant/logo/'.$logoFile)))
            ? 'storage/restaurant/logo/'.$logoFile
            : (is_file(public_path('storage/restaurant/logo/default.png')) ? 'storage/restaurant/logo/default.png' : null);
        $menuLogo = $logoRelative ? asset($logoRelative) : asset('storage/restaurant/logo/default.png');
        $postOptions = $postOptions ?? post_options($post->id);
        $darkLogoFile = $postOptions->logo_dark ?? null;
        $darkLogoRelative = is_string($darkLogoFile)
            && $darkLogoFile !== ''
            && basename($darkLogoFile) === $darkLogoFile
            && $darkLogoFile !== 'default.png'
            && is_file(public_path('storage/restaurant/logo/'.$darkLogoFile))
                ? 'storage/restaurant/logo/'.$darkLogoFile
                : null;
        $menuDarkLogo = $darkLogoRelative ? asset($darkLogoRelative) : null;
        $faviconFile = $postOptions->venue_favicon ?? null;
        $faviconRelative = is_string($faviconFile)
            && $faviconFile !== ''
            && basename($faviconFile) === $faviconFile
            && in_array(strtolower(pathinfo($faviconFile, PATHINFO_EXTENSION)), ['png', 'jpg', 'jpeg'], true)
            && is_file(public_path('storage/restaurant/favicon/'.$faviconFile))
                ? 'storage/restaurant/favicon/'.$faviconFile
                : null;
        $menuFavicon = $faviconRelative ? asset($faviconRelative) : null;
    @endphp
    <meta charset="utf-8">
    <meta name='viewport' content='width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=0'>
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <meta name="csrf-refresh-url" content="{{ route('csrf.token.refresh') }}" />
    <meta name="robots" content="index, follow">

    <meta name="author" content="{{ $venueName !== '' ? $venueName : 'گارسون' }}">
    <meta name="title" content="{{ $menuSeoTitle }}">
    <meta name="description" content="{{ $menuDescription }}" />
    <meta property="profile:username" content="{{ $post->slug }}" />
    <link rel="shortcut icon" href="{{ $menuFavicon ?: $menuLogo }}" data-menu-favicon>
    <link rel="icon" href="{{ $menuFavicon ?: $menuLogo }}" data-menu-favicon>
    <link rel="canonical" href="{{ $menuCanonical }}" />
    <meta property="og:title" content="{{ $menuSeoTitle }}" />
    <meta property="og:url" content="{{ $menuCanonical }}" />
    <meta property="og:description" content="{{ $menuDescription }}" />
    <meta property="og:image:secure_url" content="{{ $menuLogo }}" />
    <meta property="og:image" content="{{ $menuLogo }}" />
    <meta name="twitter:card" content="summary" />
    <meta name="twitter:title" content="{{ $menuSeoTitle }}" />
    <meta name="twitter:image" content="{{ $menuLogo }}" />
    <meta name="twitter:url" content="{{ $menuCanonical }}" />
    <meta property="og:type" content="restaurant.menu" />
    <meta property="og:site_name" content="گارسون" />
    <meta name="twitter:description" content="{{ $menuDescription }}" />
    <script type="application/ld+json">@json($menuStructuredData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)</script>
    <link rel="preload" as="image" href="{{ $menuLogo }}" />
    <title>{{ $menuSeoTitle }}</title>
    <link rel="apple-touch-icon" sizes="180x180" href="{{ $menuFavicon ?: $menuLogo }}" data-menu-favicon>

    <script>
        (function () {
            var customFavicon = @json($menuFavicon);
            var lightLogo = @json($menuLogo);
            var darkLogo = @json($menuDarkLogo);
            var icons = document.querySelectorAll('[data-menu-favicon]');

            function updateFavicon() {
                var theme = document.documentElement.getAttribute('data-theme')
                    || (document.body && document.body.getAttribute('data-theme'))
                    || 'light';
                var iconUrl = customFavicon || (theme === 'dark' && darkLogo ? darkLogo : lightLogo);
                icons.forEach(function (icon) {
                    icon.href = iconUrl;
                });
            }

            var observer = new MutationObserver(updateFavicon);
            observer.observe(document.documentElement, {
                attributes: true,
                attributeFilter: ['data-theme']
            });

            if (document.body) {
                observer.observe(document.body, {
                    attributes: true,
                    attributeFilter: ['data-theme']
                });
            } else {
                document.addEventListener('DOMContentLoaded', function () {
                    observer.observe(document.body, {
                        attributes: true,
                        attributeFilter: ['data-theme']
                    });
                    updateFavicon();
                }, { once: true });
            }

            updateFavicon();
        })();
    </script>

    <meta name="theme-color" content="{{ $post->color }}">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-touch-fullscreen" content="yes">
    <meta name="HandheldFriendly" content="True">

    <script>
        var themecolor = @json($post->color);
        var siteurl = @json(route('home'));
        window.APP_BASE_URL = @json(url('/'));
    </script>
    <!--Loop for Theme Color codes-->
    <style>
        :root {
            @php $themecolor =$post->color;
            list($r, $g, $b)=sscanf($themecolor, "#%02x%02x%02x");

            $i =0.01;

            while($i <=1) {
                echo "--theme-color-" .str_replace('.', '_', $i).": rgba($r,$g,$b,$i);";
                $i +=0.01;
            }

            echo "--theme-color-1: rgba($r,$g,$b,1);";
        @endphp
        }
    </style>
    <link rel="stylesheet" href="{{ asset('assets/global/css/font.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/global/css/icons.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/global/fonts/css/fontawesome.css') }}">

    <script src="{{ asset('assets/global/js/jquery.min.js') }}"></script>
    @stack('style_at_top')
</head>

<body class="{{ current_language()->direction }}" lang="{{ get_lang() }}"
    dir="{{ current_language()->direction }}">

    @yield('content')

    <script src="{{ asset('assets/global/js/session-recovery.js?ver=' . config('appinfo.version')) }}"></script>
    <script src="{{ asset('assets/global/js/csrf-handler.js') }}"></script>

    <script>
        window.__MENU_BRAND_LOGOS__ = {
            lightUrl: @json($menuLogo),
            darkUrl: @json($menuDarkLogo),
        };
        var TOTAL_MENUS = @json($total_menus ?? []);
        var CURRENCY_SIGN = @json(@$postOptions->currency_sign);
        var CURRENCY_LEFT = @json(@$postOptions->currency_pos);

        // Language Var
        var LANG_ADD = @json(___('Add'));
        var LANG_PAY_NOW = @json(___('Pay Now'));
        var LANG_SEND_ORDER = @json(___('Send Order'));
    </script>

    @stack('scripts_at_bottom')

    @if (empty($vueMenuApp))
        <script src="{{ asset('assets/post_templates/' . $theme . '/js/script.js?ver=' . config('appinfo.version')) }}">
        </script>
    @endif
</body>

</html>
