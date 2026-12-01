@php
    use App\Models\WaiterCall;

    $vueMenuApp = true;
@endphp
@extends('post_templates.layout')

@push('style_at_top')
    @if (current_language()->direction == 'rtl')
        <link rel="stylesheet" href="{{ asset('assets/post_templates/' . $theme . '/css/rtl.css') }}">
    @endif
    <link rel="stylesheet" href="{{ asset('assets/global/css/font.css') }}">

    <meta name="csrf-token" content="{{ csrf_token() }}">

    <script>
        (function () {
            var theme = localStorage.getItem('theme') || 'light';
            document.documentElement.setAttribute('data-theme', theme);
            document.documentElement.setAttribute('data-private-template', 'modern');
            document.documentElement.style.colorScheme = theme;
        })();
    </script>

    <style>
        html[data-private-template='modern']:not([data-theme='dark']) {
            --mm-bg: #f8f3ea;
            --mm-bg-elevated: #fffaf1;
            --mm-surface: #fffaf1;
            --mm-surface-2: #f1e4d1;
            --mm-border: rgba(92, 64, 39, .14);
            --mm-border-strong: rgba(92, 64, 39, .22);
            --mm-shadow: 0 10px 30px rgba(92, 64, 39, .1);
            --mm-shadow-lg: 0 20px 54px rgba(92, 64, 39, .16);
            --mm-radius: 22px;
            --mm-radius-sm: 16px;
        }

        html[data-private-template='modern'][data-theme='dark'] {
            --mm-bg: #17120d;
            --mm-bg-elevated: #201811;
            --mm-surface: #241a12;
            --mm-surface-2: #302317;
            --mm-border: rgba(255, 232, 205, .1);
            --mm-border-strong: rgba(255, 232, 205, .18);
            --mm-shadow: 0 12px 34px rgba(0, 0, 0, .46);
            --mm-shadow-lg: 0 24px 64px rgba(0, 0, 0, .58);
            --mm-radius: 22px;
            --mm-radius-sm: 16px;
        }

        html, body {
            margin: 0;
            padding: 0;
            min-height: 100%;
            background: var(--mm-bg, var(--primary-color, #f4f5f7)) !important;
            color: var(--mm-text, var(--text-color, #141414));
            transition: background-color 0.35s ease, color 0.35s ease;
        }

        html.mm-theme-vt,
        html.mm-theme-vt body {
            transition: none !important;
        }

        #app {
            min-height: 100vh;
        }

        .preloading {
            display: none !important;
        }

        /* Theme toggle on welcome: keep absolute + inset from the RTL start edge */
        .mm-welcome__theme-btn.mm-theme-toggle {
            position: absolute !important;
            top: calc(.75rem + env(safe-area-inset-top, 0px));
            inset-inline-start: 1rem;
            inset-inline-end: auto;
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
            themeColor: @json($post->color),
            waiterCallReasons: @json(WaiterCall::reasonOptions()),
            totalMenus: window.TOTAL_MENUS || {},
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
    </script>
    @vite('resources/js/modern-menu-app.js')
@endpush
