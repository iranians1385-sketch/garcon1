@php
    $vueMenuApp = true;
    $kafPublicRoot = rtrim(request()->getSchemeAndHttpHost() . str_replace('\\', '/', dirname(request()->server('SCRIPT_NAME', '/'))), '/');
    $kafHeroLoopUrl = $kafPublicRoot . '/assets/kaf/hero/loop/new';
@endphp
@extends('post_templates.layout')

@push('style_at_top')
    <link rel="stylesheet" href="{{ asset('assets/global/css/font.css') }}">

    <meta name="csrf-token" content="{{ csrf_token() }}">

    <script>
        (function () {
            var theme = localStorage.getItem('theme') || 'light';
            document.documentElement.setAttribute('data-theme', theme);
            document.documentElement.setAttribute('data-private-template', 'kaf');
            document.documentElement.style.colorScheme = theme;
        })();
    </script>

    <style>
        html, body {
            margin: 0;
            padding: 0;
            min-height: 100%;
            background: var(--mm-bg, #f6f0e8) !important;
            color: var(--mm-text, #2a1a12);
            transition: background-color 0.35s ease, color 0.35s ease;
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
            allowSeatingControl: @json(!empty($postOptions->allow_seating_control)),
            lockedTable: @json(request('table')),
            lockedTableId: @json(request('table_id') ? (int) request('table_id') : null),
            deliveryCharge: @json((float) (@$postOptions->restaurant_delivery_charge ?? 0)),
            direction: @json(current_language()->direction),
            themeColor: @json($post->color ?: '#895e35'),
            totalMenus: window.TOTAL_MENUS || {},
            routes: {
                sendOrder: @json(route('restaurant.sendOrder', $post->id)),
                otpSend: @json(route('order.otp.send')),
                otpVerify: @json(route('order.otp.verify')),
                phoneTrust: @json(route('order.phone.trust')),
                phoneForget: @json(route('order.phone.forget')),
                loyaltyWallet: @json(route('loyalty.wallet.public')),
                loyaltyPreview: @json(route('loyalty.preview.public')),
                seatingTables: @json(route('restaurant.seatingTables', $post->id)),
            },
        };
        window.__KAF_HERO__ = {
            publicRoot: @json($kafPublicRoot),
            loopBaseUrl: @json($kafHeroLoopUrl),
            loopFrameCount: 98,
            loopFrameOffset: 0,
            loopFrameNaming: 'paren1',
            fps: 24,
        };
    </script>
    @vite('resources/js/kaf-menu-app.js')
@endpush
