@php
    use App\Models\WaiterCall;

    $vueMenuApp = true;
    $qhVideoDir = base_path('../assets/post_templates/private-qahvechi/video');
    if (!is_dir($qhVideoDir)) {
        $qhVideoDir = public_path('assets/post_templates/private-qahvechi/video');
    }
    $qhBust = function ($file) use ($qhVideoDir) {
        $path = $qhVideoDir . DIRECTORY_SEPARATOR . $file;
        $ver = is_file($path) ? filemtime($path) : time();
        return asset('assets/post_templates/private-qahvechi/video/' . $file) . '?v=' . $ver;
    };
    $qahvechiMotionWebm = $qhBust('logo-motion.webm');
    $qahvechiMotionMp4 = $qhBust('logo-motion.mp4');
    $qahvechiFreeze = $qhBust('logo-freeze.png');
@endphp
@extends('post_templates.layout')

@push('style_at_top')
    <link rel="stylesheet" href="{{ asset('assets/global/css/font.css') }}">
    <link rel="preload" as="image" href="{{ $qahvechiFreeze }}">
    <link rel="prefetch" href="{{ $qahvechiMotionMp4 }}">
    <link rel="prefetch" href="{{ $qahvechiMotionWebm }}">

    <meta name="csrf-token" content="{{ csrf_token() }}">

    <script>
        (function () {
            document.documentElement.setAttribute('data-private-template', 'qahvechi');
            document.documentElement.classList.add('qh-welcome-lock');
            document.documentElement.style.setProperty('--qh-bg', '#102A1E');
            var theme = localStorage.getItem('theme') || 'light';
            document.documentElement.setAttribute('data-theme', theme);
            document.documentElement.style.colorScheme = theme;
            var themeMeta = document.querySelector('meta[name="theme-color"]');
            if (themeMeta) themeMeta.setAttribute('content', '#102A1E');
        })();
    </script>

    <style>
        @font-face {
            font-family: 'Darvish';
            src: url('{{ asset('assets/global/css/Font/darvish/Darvish-SemiBold.ttf') }}') format('truetype');
            font-weight: 600;
            font-style: normal;
            font-display: swap;
        }

        html[data-private-template="qahvechi"] {
            --qh-font-display: 'Darvish', system-ui, -apple-system, 'Segoe UI', sans-serif;
        }

        html[data-private-template="qahvechi"] .mm-app h1,
        html[data-private-template="qahvechi"] .mm-app h2,
        html[data-private-template="qahvechi"] .mm-app h3,
        html[data-private-template="qahvechi"] .mm-app h4,
        html[data-private-template="qahvechi"] .mm-app h5,
        html[data-private-template="qahvechi"] .mm-app h6,
        html[data-private-template="qahvechi"] .mm-app [class*="__title"],
        html[data-private-template="qahvechi"] .mm-app [class*="__name"],
        html[data-private-template="qahvechi"] .mm-app [class*="__ask"],
        html[data-private-template="qahvechi"] .mm-app [class*="__greeting"],
        html[data-private-template="qahvechi"] .mm-app [class*="--primary"],
        html[data-private-template="qahvechi"] .mm-app .qh-welcome,
        html[data-private-template="qahvechi"] .mm-app .qh-welcome *,
        html[data-private-template="qahvechi"] .mm-app .qh-welcome__line,
        html[data-private-template="qahvechi"] .mm-app .qh-welcome__cta {
            font-family: var(--qh-font-display) !important;
        }

        html, body {
            margin: 0;
            padding: 0;
            min-height: 100%;
            background: var(--mm-bg, var(--primary-color, #f4f5f7)) !important;
            color: var(--mm-text, var(--text-color, #141414));
            transition: background-color 0.35s ease, color 0.35s ease;
        }

        html.qh-welcome-lock,
        html.qh-welcome-lock body {
            background: var(--qh-bg, #102A1E) !important;
            color: #F5F0E8;
        }

        #app {
            min-height: 100svh;
            min-height: 100dvh;
        }

        .preloading {
            display: none !important;
        }
    </style>
@endpush

@section('content')
    <div id="app"></div>
@endsection

@push('scripts_at_bottom')
    <script>
        window.RESTAURANT_SLUG = @json($post->slug);
        window.__MENU_BOOT__ = {
            slug: @json($post->slug),
            restaurantId: {{ (int) $post->id }},
            allowOrder: @json((bool) $allow_order),
            allowOnTable: @json((bool) $allow_on_table),
            allowTakeaway: @json((bool) $allow_takeaway),
            allowDelivery: @json((bool) $allow_delivery),
            deliveryMode: @json((bool) $allow_delivery && (request('delivery') || request('order') === 'delivery')),
            allowPayment: @json((bool) $allow_payment),
            allowOnlinePayment: @json((bool) $allow_payment),
            allowCallWaiter: @json(!empty($postOptions->allow_call_waiter)),
            allowSeatingControl: @json(!empty($postOptions->allow_seating_control)),
            lockedTable: @json(request('table')),
            lockedTableId: @json(request('table_id') ? (int) request('table_id') : null),
            deliveryCharge: @json((float) (@$postOptions->restaurant_delivery_charge ?? 0)),
            direction: @json(current_language()->direction),
            themeColor: @json($post->color ?: '#e32652'),
            themePalette: @json(sanitize_modern_theme_colors(data_get($postOptions, 'modern_theme_colors'))),
            palettePreview: @json(request()->boolean('palette_preview')),
            paletteEditor: @json(!empty($paletteEditor)),
            paletteSaveUrl: @json(!empty($paletteEditor) ? route('venues.theme-colors', $post->id) : null),
            paletteReturnUrl: @json(!empty($paletteEditor) ? route('venues.edit', $post->id) : null),
            waiterCallReasons: @json(WaiterCall::reasonOptions()),
            totalMenus: window.TOTAL_MENUS || {},
            restaurantTitle: @json($post->title),
            routes: {
                sendOrder: @json(route('restaurant.sendOrder', $post->id)),
                otpSend: @json(route('order.otp.send')),
                otpVerify: @json(route('order.otp.verify')),
                phoneTrust: @json(route('order.phone.trust')),
                phoneForget: @json(route('order.phone.forget')),
                loyaltyWallet: @json(route('loyalty.wallet.public')),
                loyaltyProfile: @json(route('loyalty.profile.public')),
                loyaltyPreview: @json(route('loyalty.preview.public')),
                callWaiter: @json(route('restaurant.callTheWaiter', $post->id)),
                seatingTables: @json(route('restaurant.seatingTables', $post->id)),
            },
        };
        window.__QAHVECHI_WELCOME__ = {
            motionWebm: @json($qahvechiMotionWebm),
            motionMp4: @json($qahvechiMotionMp4),
            freezeUrl: @json($qahvechiFreeze),
            line1: 'هر آنچه داریم',
            line2: 'بر اسام کمک کردن و کمک گرفتن است.',
            cta: 'شروع سفارش',
        };
    </script>
    @vite('resources/js/qahvechi-menu-app.js')
@endpush
