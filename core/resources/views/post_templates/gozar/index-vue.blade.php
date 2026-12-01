@php
    use App\Models\WaiterCall;

    $vueMenuApp = true;
@endphp
@extends('post_templates.layout')

@push('style_at_top')
    <link rel="stylesheet" href="{{ asset('assets/global/css/font.css') }}">

    <meta name="csrf-token" content="{{ csrf_token() }}">

    <script>
        (function () {
            document.documentElement.setAttribute('data-private-template', 'gozar');
            document.documentElement.setAttribute('data-theme', 'light');
            document.documentElement.style.colorScheme = 'light';
        })();
    </script>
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
    @vite('resources/js/gozar-menu-app.js')
@endpush
