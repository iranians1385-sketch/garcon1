@php
    $vueMenuApp = true;
    $hameWelcomeBgUrl = asset('assets/post_templates/hame/welcome-bg.jpg');
@endphp
@extends('post_templates.layout')

@push('style_at_top')
    <link rel="stylesheet" href="{{ asset('assets/global/css/font.css') }}">
    <link rel="preload" as="image" href="{{ $hameWelcomeBgUrl }}">

    <meta name="csrf-token" content="{{ csrf_token() }}">

    <script>
        (function () {
            document.documentElement.setAttribute('data-private-template', 'hame');
            document.documentElement.setAttribute('data-theme', 'light');
            document.documentElement.style.colorScheme = 'light';
        })();
    </script>

    <style>
        html, body {
            margin: 0;
            padding: 0;
            min-height: 100%;
            background: #0a1612 !important;
            color: #f5f0e8;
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
            themeColor: @json($post->color ?: '#102A1E'),
            totalMenus: window.TOTAL_MENUS || {},
            brandLogoUrl: @json(!empty($post->main_image) ? asset('storage/restaurant/logo/'.$post->main_image) : null),
            restaurantTitle: @json($post->title),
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
        window.__HAME_WELCOME__ = {
            backgroundUrl: @json($hameWelcomeBgUrl),
        };
    </script>
    @vite('resources/js/hame-menu-app.js')
@endpush
