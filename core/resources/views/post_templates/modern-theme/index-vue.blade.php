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
            var preview = /(?:\?|&)palette_preview=1(?:&|$)/.test(window.location.search);
            var theme = preview ? 'light' : (localStorage.getItem('theme') || 'light');
            document.documentElement.setAttribute('data-theme', theme);
            document.documentElement.style.colorScheme = theme;
        })();
    </script>

    <style>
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
    <main id="app" aria-label="منوی دیجیتال {{ $post->title }}"></main>
    <noscript>
        <section aria-labelledby="menu-noscript-title">
            <h1 id="menu-noscript-title">منوی دیجیتال {{ $post->title }}</h1>
            @if(trim((string) $post->description) !== '')
                <p>{{ strip_tags($post->description) }}</p>
            @endif
            @if(!empty($total_menus))
                <ul>
                    @foreach($total_menus as $menu)
                        @if((int) ($menu->active ?? 1) === 1 && trim((string) ($menu->name ?? '')) !== '')
                            <li id="menu-item-{{ (int) $menu->id }}">
                                <strong>{{ $menu->name }}</strong>
                                @if(trim((string) ($menu->description ?? '')) !== '')
                                    — {{ strip_tags($menu->description) }}
                                @endif
                            </li>
                        @endif
                    @endforeach
                </ul>
            @else
                <p>اطلاعات منو در حال آماده‌سازی است.</p>
            @endif
        </section>
    </noscript>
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
            themePalette: @json(sanitize_modern_theme_colors(data_get($postOptions, 'modern_theme_colors'))),
            palettePreview: @json(request()->boolean('palette_preview')),
            paletteEditor: @json(!empty($paletteEditor)),
            paletteSaveUrl: @json(!empty($paletteEditor) ? route('venues.theme-colors', $post->id) : null),
            paletteReturnUrl: @json(!empty($paletteEditor) ? route('venues.edit', $post->id) : null),
            waiterCallReasons: @json(WaiterCall::reasonOptions()),
            totalMenus: window.TOTAL_MENUS || {},
            routes: {
                sendOrder: @json(route('restaurant.sendOrder', $post->id)),
                otpSend: @json(route('order.otp.send')),
                otpVerify: @json(route('order.otp.verify')),
                phoneTrust: @json(route('order.phone.trust')),
                phoneForget: @json(route('order.phone.forget')),
                loyaltyWallet: @json(route('loyalty.wallet.public')),
                loyaltyPreview: @json(route('loyalty.preview.public')),
                callWaiter: @json(route('restaurant.callTheWaiter', $post->id)),
                seatingTables: @json(route('restaurant.seatingTables', $post->id)),
            },
        };
    </script>
    @vite('resources/js/modern-menu-app.js')
@endpush
