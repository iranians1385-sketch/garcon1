@extends('post_templates.layout')

@push('style_at_top')
    @if (current_language()->direction == 'rtl')
        <link rel="stylesheet" href="{{ asset('assets/post_templates/' . $theme . '/css/rtl.css') }}">
    @endif
    <link rel="stylesheet" href="{{ asset('assets/global/bootstrap/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css" 
        integrity="sha512-2SwdPD6INVrV/lHTZbO2nodKhrnDdJK9/kg2XD1r9uGqPo1cUbujc+IYdlYdEErWNu69gVcYgdxlmVmzTWnetw==" 
        crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link rel="stylesheet" href="{{ asset('global/css/font.css') }}">
    <style>
        *,
        *::before,
        *::after {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: pelak, sans-serif;
            background-color: #f5f5f5;
        }

        .container {
            width: min(95%, 480px);
            margin: 1em auto;
            padding: 0 0.25rem;
        }

        /* ---- invoice (thermal receipt prints out of slot-hole) ---- */
        .invoice-container {
            position: relative;
            margin-bottom: 2em;
            min-height: 7.5rem;
        }

        .invoice-slot {
            position: relative;
            z-index: 10;
            width: 100%;
            height: 120px;
            background-color: #2b2b2b;
            border: 2px solid #2c2c2c;
            border-radius: 1em;
            box-shadow: 0 0 1px 0 #000, 0 5px 15px 0 rgba(0, 0, 0, 0.45);
            pointer-events: none;
            transition: transform 0.2s ease;
        }

        .invoice-container.is-printing .invoice-slot {
            animation: slotShake 0.12s ease-in-out infinite alternate;
        }

        @keyframes slotShake {
            from { transform: translateY(0); }
            to { transform: translateY(1px); }
        }

        .slot-hole {
            background-color: #000;
            border-radius: 100vmax;
            width: 90%;
            height: 25px;
            margin: 1em auto;
            border: 1px solid #1b1b1b;
            box-shadow: inset 0 4px 14px rgba(0, 0, 0, 0.95);
        }

        .invoice-container.is-printing .slot-hole {
            animation: slotHoleFeed 0.35s ease-in-out infinite alternate;
        }

        @keyframes slotHoleFeed {
            from {
                box-shadow: inset 0 4px 14px rgba(0, 0, 0, 0.95);
            }
            to {
                box-shadow: inset 0 2px 8px rgba(30, 30, 30, 0.85), 0 0 12px rgba(255, 255, 255, 0.06);
            }
        }

        .invoice {
            position: absolute;
            top: 1.5em;
            left: 0;
            right: 0;
            width: 85%;
            margin-inline: auto;
            z-index: 999;
            background-color: #fff;
            color: #6b7280;
            padding: 1em;
            /* padding-top: 2.3rem !important; */
            border-radius: 0 0 0.5em 0.5em;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.12);
            max-height: 0;
            overflow: hidden;
            will-change: max-height, box-shadow;
        }

        .invoice.is-printing {
            overflow: hidden;
        }

        .invoice.is-printed {
            overflow: visible;
            will-change: auto;
        }

        .invoice.is-printing::after {
            content: "";
            position: absolute;
            left: 0;
            right: 0;
            bottom: 0;
            height: 5px;
            background: repeating-linear-gradient(
                90deg,
                #d1d5db 0 3px,
                #ffffff 3px 6px
            );
            opacity: 0.85;
            pointer-events: none;
            z-index: 3;
        }

        .invoice::before {
            content: "";
            position: absolute;
            width: 100%;
            height: 80px;
            left: 0;
            top: 0;
            z-index: 1;
            pointer-events: none;
            background: linear-gradient(180deg,
                    rgba(0, 0, 0, 0.95) 0%,
                    rgba(0, 0, 0, 0.75) 10%,
                    rgba(0, 0, 0, 0.65) 25%,
                    rgba(0, 0, 0, 0.45) 40%,
                    rgba(0, 0, 0, 0.25) 60%,
                    transparent 100%);
        }

        .invoice .title,
        .invoice .amount,
        .invoice .orders-list,
        .invoice .btn-group,
        .invoice .call-waiter-btn,
        .invoice .cw-trigger-btn {
            position: relative;
            z-index: 2;
        }

        .invoice .title {
            position: relative;
            font-size: 1.15rem;
            padding: 0.55em 0;
            letter-spacing: 0.5px;
            text-align: center;
            margin-bottom: 1.25em;
            font-weight: 500;
            color: #1b1b1b;
        }

        .invoice .title::before {
            content: "";
            position: absolute;
            height: 1.5px;
            width: 100%;
            top: 0;
            left: 0;
            background-image: repeating-linear-gradient(90deg,
                    #1b1b1b,
                    #1b1b1b 8px,
                    transparent 8px,
                    transparent 16px);
        }

        .invoice .title::after {
            content: "";
            position: absolute;
            height: 1.5px;
            width: 100%;
            bottom: 0;
            left: 0;
            background-image: repeating-linear-gradient(90deg,
                    #1b1b1b,
                    #1b1b1b 8px,
                    transparent 8px,
                    transparent 16px);
        }

        .invoice .amount,
        .invoice .payment-status .heading {
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 1rem;
            margin-bottom: 0.5em;
        }

        .invoice .amount .value {
            font-weight: 700;
            color: #000;
        }

        .invoice .payment-status {
            border: 1px solid #ddd;
            padding: 1em;
            border-radius: 15px;
            margin-top: 1em;
        }

        .invoice .payment-status .heading span {
            text-transform: uppercase;
            font-weight: 500;
            color: #000;
        }

        .orders-list {
            list-style-type: none;
            margin: 0.5em 0;
        }

        .order-item-wrapper {
            border-bottom: 1px solid #eee;
            padding-bottom: 1em;
            margin-bottom: 1em;
        }

        .order-item-wrapper:last-child {
            border-bottom: none;
            margin-bottom: 0;
        }

        .order-info-row {
            display: flex;
            align-items: center;
        }

        .order-info-text {
            flex-grow: 1;
            padding: 0.5em;
        }

        .order-header-text {
            font-size: 1rem;
            margin: 0 0 0.3em 0;
            font-weight: 600;
        }

        .order-category {
            color: #111827;
        }

        .order-id-text {
            font-size: 0.8rem;
            color: #6b7280;
            margin: 0;
        }

        .orders-list .order-icon-container {
            padding: 0.5em;
            border-right: 1px solid #eee;
        }

        .orders-list .order-icon-container i {
            font-size: 24px;
            color: #6b7280;
        }

        /* Order Items Details */
        .order-items-details {
            padding: 0.75em 0.5em;
            background-color: #fafafa;
            border-radius: 8px;
            margin-top: 0.5em;
        }

        .order-items-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .order-items-list li {
            display: flex;
            justify-content: space-between;
            padding: 0.4em 0.5em;
            border-bottom: 1px dashed #e5e7eb;
        }

        .order-items-list li:last-child {
            border-bottom: none;
        }

        .order-items-list .item-name {
            color: #374151;
            font-size: 0.9rem;
        }

        .order-items-list .item-quantity {
            color: #6b7280;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .order-items-list .extra-item {
            padding-right: 1em;
        }

        .order-items-list .extra-name {
            color: #9ca3af;
            font-size: 0.85rem;
            font-style: italic;
        }

        /* Order Status Section */
        .order-status-section {
            padding: 0.85em 0.65em;
            background-color: #f9fafb;
            border-radius: 10px;
            margin-top: 0.5em;
            border: 1px solid #f0f0f0;
        }

        .order-status-heading {
            font-size: 0.82rem;
            color: #6b7280;
            margin: 0 0 0.65em 0;
            text-align: center;
            font-weight: 600;
        }

        .order-status-current {
            margin-top: 0.85em;
            padding: 0.55em 0.75em;
            font-size: 0.88rem;
            color: #111827;
            font-weight: 700;
            text-align: center;
            background: #fff;
            border-radius: 8px;
            border: 1px solid #e5e7eb;
        }

        .fa-circle-check { color: #22c55e; }
        .fa-clock { color: #d97706; }
        .fa-stamp { color: #111827; }

        .btn-group {
            display: flex;
            flex-wrap: wrap;
            align-items: stretch;
            gap: 0.65em;
            margin-top: 1.25em;
        }

        /* Vertical journey timeline — responsive on all widths */
        .journey-timeline {
            display: flex;
            flex-direction: column;
            gap: 0;
            margin-top: 0.25em;
        }

        .journey-step {
            display: grid;
            grid-template-columns: 2rem 1fr;
            gap: 0 0.65rem;
            position: relative;
            padding-bottom: 0.65rem;
        }

        .journey-step:last-child {
            padding-bottom: 0;
        }

        .journey-step-node {
            width: 2rem;
            height: 2rem;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #fff;
            border: 2px solid #e5e7eb;
            color: #9ca3af;
            font-size: 0.72rem;
            z-index: 1;
            flex-shrink: 0;
        }

        .journey-step-node .circle {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background: #d1d5db;
        }

        .journey-step.is-done .journey-step-node {
            border-color: #22c55e;
            background: #ecfdf5;
            color: #16a34a;
        }

        .journey-step.is-current .journey-step-node {
            border-color: #111827;
            background: #111827;
            color: #fff;
            box-shadow: 0 0 0 4px rgba(17, 24, 39, 0.12);
        }

        .journey-step.is-current .journey-step-node .circle {
            background: #fff;
        }

        .journey-step-body {
            padding-top: 0.2rem;
            min-width: 0;
        }

        .journey-step-title {
            display: block;
            font-size: 0.84rem;
            font-weight: 600;
            color: #6b7280;
            line-height: 1.45;
            word-break: break-word;
        }

        .journey-step.is-done .journey-step-title {
            color: #374151;
        }

        .journey-step.is-current .journey-step-title {
            color: #111827;
            font-weight: 700;
        }

        .journey-step-badge {
            display: inline-block;
            margin-top: 0.2rem;
            font-size: 0.68rem;
            font-weight: 600;
            color: #16a34a;
            background: #ecfdf5;
            padding: 0.1rem 0.45rem;
            border-radius: 999px;
        }

        .journey-step.is-current .journey-step-badge {
            color: #111827;
            background: #f3f4f6;
        }

        .journey-step-connector {
            position: absolute;
            right: 0.94rem;
            top: 2rem;
            bottom: 0;
            width: 2px;
            background: #e5e7eb;
            z-index: 0;
        }

        .journey-step.is-done .journey-step-connector {
            background: #86efac;
        }

        .journey-step:last-child .journey-step-connector {
            display: none;
        }

        .journey-empty-message {
            font-size: 0.85rem;
            color: #6b7280;
            text-align: center;
            margin: 0.5em 0;
        }

        .order-status-customer-text {
            margin-top: 0.5em;
            padding: 0.5em 0.65em;
            font-size: 0.8rem;
            color: #4b5563;
            text-align: center;
            line-height: 1.55;
            background: #fff;
            border-radius: 8px;
            border: 1px dashed #e5e7eb;
        }

        .btn {
            flex-grow: 1;
            border-radius: 100vmax;
            padding: 0.5em 0;
            font-size: 0.85rem;
            box-shadow: 0 5px 10px 0 rgba(0, 0, 0, 0.15);
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .refresh-btn {
            color: #fff;
            background-color: #111827;
            border: 1px solid #1b1b1b;
        }

        .refresh-btn:hover {
            background-color: #000;
        }

        .new-order-btn {
            border: 1px solid #eee;
            background-color: #fff;
            color: #333;
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .new-order-btn:hover {
            background-color: #f8f9fa;
            text-decoration: none;
        }

        hr {
            border: none;
            height: 1px;
            background-color: #ddd;
            margin: 0.75em 0;
        }

        .refresh-btn i.rotating {
            animation: rotate 0.5s linear;
        }

        @keyframes rotate {
            from {
                transform: rotate(0deg);
            }

            to {
                transform: rotate(360deg);
            }
        }

        /* Notification styles */
        .notification {
            position: fixed;
            top: 20px;
            right: 20px;
            background-color: #111827;
            color: white;
            padding: 15px 20px;
            border-radius: 8px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
            z-index: 10000;
            animation: slideIn 0.3s ease;
        }

        @keyframes slideIn {
            from {
                transform: translateX(400px);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        /* Call waiter button */
        .call-waiter-btn {
            width: 100%;
            margin-top: 0.75em;
            background-color: #d97706 !important;
            color: white !important;
            border: 1px solid #b45309 !important;
        }

        .call-waiter-btn:hover {
            background-color: #b45309 !important;
        }

        .call-waiter-btn i {
            margin-left: 0.5em;
        }

        /* Sidenav and Overlay */
        .overlay {
            position: fixed;
            width: 100%;
            height: 100%;
            top: 0;
            left: 0;
            background: rgba(0, 0, 0, 0.7);
            z-index: 998;
            display: none;
        }

        .overlay.active {
            display: block;
        }

        .sidenav {
            position: fixed;
            width: 100%;
            max-width: 400px;
            background: #fff;
            z-index: 999;
            transition: all 0.3s ease;
        }

        .sidenav.bottom {
            bottom: 0;
            left: 50%;
            transform: translateX(-50%) translateY(100%);
            border-radius: 20px 20px 0 0;
            box-shadow: 0 -5px 25px rgba(0, 0, 0, 0.2);
        }

        .sidenav.bottom.active {
            transform: translateX(-50%) translateY(0);
        }

        .sidebar-header {
            padding: 1em;
            border-bottom: 1px solid #eee;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .navbar-heading h4 {
            margin: 0;
            color: #111827;
            font-size: 1.1rem;
        }

        #dismiss {
            background: none;
            border: none;
            font-size: 1.5rem;
            color: #666;
            cursor: pointer;
            padding: 0;
            width: 30px;
            height: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        #dismiss:hover {
            color: #000;
        }

        .sidebar-wrapper {
            padding: 1.5em;
        }

        .form-group {
            margin-bottom: 1em;
        }

        .form-control {
            width: 100%;
            padding: 0.75em;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 1rem;
            font-family: pelak, sans-serif;
        }

        .form-control:focus {
            outline: none;
            border-color: #111827;
        }

        .footer-extras {
            padding: 1em;
            border-top: 1px solid #eee;
        }

        .btn-primary {
            width: 100%;
            padding: 0.75em;
            background-color: #111827;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            cursor: pointer;
        }

        .btn-primary:hover {
            background-color: #000;
        }

        .form-error {
            color: #dc2626;
            display: block;
            margin-bottom: 0.5em;
        }
/* 
        body.noscroll {
            overflow: hidden;
        } */

        @media (max-width: 424px) {
            .invoice {
                padding: 0.75em;
            }

            .invoice .title {
                font-size: 1rem;
                padding: 0.5em 0;
            }

            .slot-hole {
                width: 95%;
            }

            .invoice {
                width: 90%;
            }

            .invoice .amount {
                font-size: 0.85rem;
            }

            .order-header-text {
                font-size: 0.9rem;
            }

            .order-id-text {
                font-size: 0.75rem;
            }

            .order-items-list .item-name {
                font-size: 0.85rem;
            }

            .order-items-list .item-quantity {
                font-size: 0.8rem;
            }

            .order-items-list .extra-name {
                font-size: 0.8rem;
            }

            .order-status-heading {
                font-size: 0.8rem;
            }

            .order-status-section {
                padding: 0.65em 0.5em;
            }

            .order-items-details {
                padding: 0.5em;
            }

            .order-status-current {
                font-size: 0.82rem;
            }

            .journey-step-title {
                font-size: 0.8rem;
            }

            .journey-step-node {
                width: 1.75rem;
                height: 1.75rem;
                font-size: 0.65rem;
            }

            .journey-step {
                grid-template-columns: 1.75rem 1fr;
            }

            .journey-step-connector {
                right: 0.82rem;
                top: 1.75rem;
            }

            .btn {
                padding: 0.55em 0;
                font-size: 0.8rem;
                min-height: 2.5rem;
            }

            .btn-group {
                flex-direction: column;
            }

            .sidenav.bottom {
                max-width: 100%;
                border-radius: 15px 15px 0 0;
            }

            .sidebar-wrapper {
                padding: 1em;
            }

            .navbar-heading h4 {
                font-size: 1rem;
            }
        }
    </style>
@endpush

@section('title', ___('order status'))
@section('content')
    <section class="container">
        <section class="invoice-container">
            <div class="invoice-slot">
                <div class="slot-hole"></div>
            </div>
            <div class="invoice">
                <h2 class="title">{{ $post->title }} &mdash; رسید سفارش</h2>
                
                @php
                    $transactionIdList = collect($relatedTransactionIds ?? [$transaction->id])
                        ->map(fn($id) => '#' . $id)
                        ->implode('، ');
                @endphp
                <p class="amount">
                    شناسه تراکنش <span class="value">{{ $transactionIdList }}</span>
                </p>
                <p class="amount">
                    مبلغ کل <span class="value">{{ number_format($transaction->totalAmount) }} تومان</span>
                </p>
                
                @if($transaction->details && isset($transaction->details->pay_via) && $transaction->details->pay_via === 'pay_on_counter')
                    <p class="amount">
                        روش پرداخت <span class="value">{{ ___('pay_on_counter') }}</span>
                    </p>
                @endif
                
                @php
                    $orderDate = null;
                    $jalaliDate = null;
                    if($orders->count() > 0) {
                        $firstOrder = $orders->first();
                        if($firstOrder && $firstOrder->created_at) {
                            $orderDate = $firstOrder->created_at;
                        } elseif($transaction->created_at) {
                            $orderDate = $transaction->created_at;
                        }
                    } elseif($transaction->created_at) {
                        $orderDate = $transaction->created_at;
                    }
                    
                    if($orderDate) {
                        try {
                            $jalaliDate = \Morilog\Jalali\Jalalian::fromCarbon(\Carbon\Carbon::parse($orderDate))->format('H:i Y/m/d ');
                        } catch(\Exception $e) {
                            $jalaliDate = $orderDate->format('H:i Y/m/d ');
                        }
                    }
                @endphp
                
                @if($jalaliDate)
                    <p class="amount">
                        {{ ___('created_at') }} <span class="value">{{ $jalaliDate }}</span>
                    </p>
                @endif

                @php
                    // دریافت شماره همراه از transaction details یا از اولین order
                    $customerPhone = null;
                    if ($transaction->details && isset($transaction->details->phone)) {
                        $customerPhone = $transaction->details->phone;
                    } elseif ($orders->count() > 0) {
                        $firstOrder = $orders->first();
                        if ($firstOrder && $firstOrder->phone_number) {
                            $customerPhone = $firstOrder->phone_number;
                        }
                    }
                @endphp

                @if($customerPhone)
                    <p class="amount">
                        شماره همراه <span class="value">{{ $customerPhone }}</span>
                    </p>
                @endif

                <hr />

                <ul class="orders-list">
                    @foreach ($orders as $order)
                        <li data-order-id="{{ $order->id }}" class="order-item-wrapper">
                            <div class="order-info-row">
                                <div class="order-icon-container">
                                    <i class="fa-solid fa-utensils"></i>
                                </div>
                                <div class="order-info-text">
                                    <p class="order-header-text">
                                        <span class="order-category">
                                            @if($order->items->first() && $order->items->first()->menu && $order->items->first()->menu->category)
                                                {{ $order->items->first()->menu->category->name }}
                                            @else
                                                سفارش
                                            @endif
                                        </span>
                                    </p>
                                    <p class="order-id-text">سفارش #{{ $order->id }}</p>
                                </div>
                            </div>
                            
                            <!-- جزئیات سفارش -->
                            <div class="order-items-details">
                                <ul class="order-items-list">
                                    @foreach ($order->items as $item)
                                        <li>
                                            <span class="item-name">{{ $item->menu->name }}</span>
                                            <span class="item-quantity">× {{ $item->quantity }}</span>
                                        </li>
                                        @if($item->itemExtras && $item->itemExtras->count() > 0)
                                            @foreach($item->itemExtras as $itemExtra)
                                                <li class="extra-item">
                                                    <span class="extra-name">+ {{ $itemExtra->extra->title }}</span>
                                                </li>
                                            @endforeach
                                        @endif
                                    @endforeach
                                </ul>
                            </div>
                            
                            <!-- وضعیت سفارش -->
                            <div class="order-status-section">
                                @php
                                    $journeyType = $order->getJourneyType();
                                    $orderPaymentMode = $order->resolvePaymentMode();
                                    $steps = $order->restaurant ? $order->restaurant->getOrderJourneySteps($journeyType, $orderPaymentMode) : [];
                                    $stepKeys = array_column($steps, 'step_key');
                                    $currentIndex = array_search($order->status, $stepKeys, true);
                                    $stepCount = count($steps);
                                    $orderStatusLabel = $order->status === 'cancelled'
                                        ? 'لغو شده'
                                        : ($order->restaurant
                                            ? $order->restaurant->getOrderJourneyStepTitle($journeyType, $order->status, $orderPaymentMode)
                                            : 'در انتظار تایید');
                                    $customerText = $order->status !== 'cancelled' && $order->restaurant
                                        ? $order->restaurant->getOrderJourneyStepCustomerText($journeyType, $order->status, $orderPaymentMode)
                                        : '';
                                    $orderProgressPercent = 0;
                                    if ($currentIndex !== false && $stepCount > 0) {
                                        $orderProgressPercent = intval((($currentIndex + 1) / $stepCount) * 100);
                                    }
                                    $journeyStepsPayload = array_map(function ($step) {
                                        return [
                                            'step_key' => $step['step_key'] ?? '',
                                            'title' => $step['title'] ?? ($step['step_key'] ?? ''),
                                        ];
                                    }, $steps);
                                @endphp

                                <p class="order-status-heading">مراحل سفارش</p>

                                @if ($stepCount === 0)
                                    <p class="journey-empty-message">مسیر سفارش برای این نوع تعریف نشده است.</p>
                                @else
                                    <div
                                        class="journey-timeline order-progress"
                                        data-order-id="{{ $order->id }}"
                                        data-steps='@json($journeyStepsPayload, JSON_UNESCAPED_UNICODE)'
                                    >
                                        @foreach ($steps as $index => $step)
                                            @php
                                                $isDone = $currentIndex !== false && $index < $currentIndex;
                                                $isCurrent = $currentIndex !== false && $index === $currentIndex;
                                                $isLast = $index === $stepCount - 1;
                                                $stepTitle = $step['title'] ?? ($step['step_key'] ?? '');
                                            @endphp
                                            <div class="journey-step {{ $isDone ? 'is-done' : '' }} {{ $isCurrent ? 'is-current' : '' }}">
                                                <div class="journey-step-connector"></div>
                                                <div class="journey-step-node">
                                                    @if ($isDone)
                                                        <i class="fa-solid fa-check"></i>
                                                    @elseif ($isCurrent && $isLast)
                                                        <i class="fa-solid fa-stamp"></i>
                                                    @elseif ($isCurrent)
                                                        <span class="circle"></span>
                                                    @else
                                                        <span>{{ $index + 1 }}</span>
                                                    @endif
                                                </div>
                                                <div class="journey-step-body">
                                                    <span class="journey-step-title">{{ $stepTitle }}</span>
                                                    @if ($isCurrent)
                                                        <span class="journey-step-badge">وضعیت فعلی</span>
                                                    @elseif ($isDone)
                                                        <span class="journey-step-badge">انجام شد</span>
                                                    @endif
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif

                                <div class="order-status-current" data-order-id="{{ $order->id }}" data-status-text="{{ $orderStatusLabel }}">
                                    {{ $orderStatusLabel }}
                                </div>
                                @if (!empty($customerText))
                                    <p class="order-status-customer-text" data-order-id="{{ $order->id }}">{{ $customerText }}</p>
                                @else
                                    <p class="order-status-customer-text" data-order-id="{{ $order->id }}" style="display: none;"></p>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>

                <div class="btn-group">
                    <button class="btn refresh-btn" id="refresh-all-orders">
                        <i class="fa-solid fa-sync-alt"></i> به‌روزرسانی
                    </button>
                    <a href="{{ route('publicView', $post->slug) }}" class="btn new-order-btn">
                        <i class="fa-solid fa-utensils"></i> سفارش جدید
                    </a>
                </div>

                @if (!empty($showCallWaiter))
                    @include('partials.call-waiter-panel', [
                        'post' => $post,
                        'postOptions' => $postOptions,
                        'source' => 'order_status',
                        'defaultTable' => $callWaiterDefaultTable,
                        'defaultTableId' => $callWaiterDefaultTableId,
                        'seatingTables' => $callWaiterSeatingTables ?? [],
                        'title' => 'فراخوان گارسون',
                        'simpleMode' => true,
                        'triggerClass' => 'call-waiter-btn',
                        'part' => 'trigger',
                    ])
                @endif
            </div>
        </section>
    </section>

    @if (!empty($showCallWaiter))
        @include('partials.call-waiter-panel', [
            'post' => $post,
            'postOptions' => $postOptions,
            'source' => 'order_status',
            'defaultTable' => $callWaiterDefaultTable,
            'defaultTableId' => $callWaiterDefaultTableId,
            'seatingTables' => $callWaiterSeatingTables ?? [],
            'title' => 'فراخوان گارسون',
            'simpleMode' => true,
            'part' => 'modal',
        ])
    @endif

    @push('scripts_at_bottom')
        <script src="{{ asset('assets/global/js/jquery.min.js') }}"></script>
        <script src="{{ asset('assets/global/bootstrap/js/bootstrap.min.js') }}"></script>
        <script>
            const whatsappUrl = <?php echo json_encode(session('whatsapp_url')); ?>;
            if (whatsappUrl) {
                window.addEventListener('load', function() {
                    window.open(whatsappUrl, '_blank');
                });
            }

            const INVOICE_TOP_OFFSET = 24;

            function measureInvoiceHeight($invoice) {
                const el = $invoice[0];
                const previous = {
                    maxHeight: $invoice.css('max-height'),
                    overflow: $invoice.css('overflow'),
                    visibility: $invoice.css('visibility'),
                };

                $invoice.css({
                    maxHeight: 'none',
                    overflow: 'hidden',
                    visibility: 'hidden',
                });

                const fullHeight = el.scrollHeight;

                $invoice.css({
                    maxHeight: previous.maxHeight,
                    overflow: previous.overflow,
                    visibility: previous.visibility,
                });

                return fullHeight;
            }

            function syncInvoiceContainerHeight($container, fullHeight) {
                $container.css('min-height', (INVOICE_TOP_OFFSET + fullHeight + 20) + 'px');
            }

            function initInvoicePrintEffect() {
                const $container = $('.invoice-container');
                const $invoice = $container.find('.invoice');
                if (!$invoice.length || $container.data('print-init')) {
                    return;
                }
                $container.data('print-init', true);

                const runPrint = () => {
                    const fullHeight = measureInvoiceHeight($invoice);
                    const duration = Math.min(2400, Math.max(1000, Math.round(fullHeight * 1.35)));
                    const easing = 'cubic-bezier(0.33, 0.02, 0.18, 1)';
                    const transitionValue = 'max-height ' + duration + 'ms ' + easing + ', box-shadow ' + duration + 'ms ease';

                    $invoice.removeClass('is-printed').addClass('is-printing');
                    $container.addClass('is-printing');

                    $container.css({
                        minHeight: (INVOICE_TOP_OFFSET + 48) + 'px',
                        transition: 'min-height ' + duration + 'ms ' + easing,
                    });

                    $invoice.css({
                        maxHeight: '0px',
                        overflow: 'hidden',
                        transition: 'none',
                        boxShadow: '0 2px 8px rgba(0, 0, 0, 0.08)',
                    });

                    void $invoice[0].offsetHeight;

                    requestAnimationFrame(function() {
                        requestAnimationFrame(function() {
                            $invoice.css({
                                transition: transitionValue,
                                maxHeight: fullHeight + 'px',
                                boxShadow: '0 14px 34px rgba(0, 0, 0, 0.2)',
                            });
                            $container.css('min-height', (INVOICE_TOP_OFFSET + fullHeight + 24) + 'px');
                        });
                    });

                    setTimeout(function() {
                        $container.removeClass('is-printing');
                        $invoice.removeClass('is-printing').addClass('is-printed').css({
                            maxHeight: 'none',
                            overflow: 'visible',
                            transition: 'none',
                            willChange: 'auto',
                        });
                        syncInvoiceContainerHeight($container, fullHeight);
                    }, duration + 100);
                };

                const startPrint = () => {
                    setTimeout(runPrint, 320);
                };

                if (document.fonts && document.fonts.ready) {
                    document.fonts.ready.then(startPrint);
                } else {
                    setTimeout(startPrint, 180);
                }
            }

            function refreshInvoiceLayout() {
                const $container = $('.invoice-container');
                const $invoice = $container.find('.invoice.is-printed');
                if (!$invoice.length) {
                    return;
                }
                syncInvoiceContainerHeight($container, measureInvoiceHeight($invoice));
            }

            $(initInvoicePrintEffect);

            function getJourneyStepsForOrder($progressBar) {
                const raw = $progressBar.attr('data-steps');
                if (!raw) {
                    return [];
                }
                try {
                    const steps = JSON.parse(raw);
                    return Array.isArray(steps) ? steps : [];
                } catch (error) {
                    return [];
                }
            }

            function resolveJourneyProgress(status, steps) {
                if (!steps.length) {
                    return { progressPercent: 0, currentIndex: -1 };
                }

                const currentIndex = steps.findIndex((step) => step.step_key === status);
                if (currentIndex < 0) {
                    return { progressPercent: 0, currentIndex: -1 };
                }

                return {
                    progressPercent: Math.round(((currentIndex + 1) / steps.length) * 100),
                    currentIndex,
                };
            }

            function updateOrderStatus(orderId, status, statusLabel, progressPercent) {
                const $progressBar = $(`.order-progress[data-order-id="${orderId}"]`);
                const steps = getJourneyStepsForOrder($progressBar);
                const journeyProgress = resolveJourneyProgress(status, steps);
                const resolvedProgress = typeof progressPercent === 'number'
                    ? progressPercent
                    : journeyProgress.progressPercent;

                updateOrderProgress(orderId, status, resolvedProgress, journeyProgress.currentIndex);

                const statusText = statusLabel || getStatusTextFromSteps(status, steps);
                const $statusTextEl = $(`.order-status-current[data-order-id="${orderId}"]`);
                if ($statusTextEl.length) {
                    $statusTextEl.text(statusText);
                }
            }

            function getStatusTextFromSteps(status, steps) {
                if (status === 'cancelled') {
                    return 'لغو شده';
                }

                const currentStep = steps.find((step) => step.step_key === status);
                return currentStep?.title || 'در انتظار تایید';
            }

            function renderJourneyStepNode(index, resolvedIndex, totalSteps) {
                const isDone = resolvedIndex >= 0 && index < resolvedIndex;
                const isCurrent = resolvedIndex >= 0 && index === resolvedIndex;
                const isLast = index === totalSteps - 1;

                if (isDone) {
                    return '<i class="fa-solid fa-check"></i>';
                }
                if (isCurrent && isLast) {
                    return '<i class="fa-solid fa-stamp"></i>';
                }
                if (isCurrent) {
                    return '<span class="circle"></span>';
                }
                return `<span>${index + 1}</span>`;
            }

            function updateOrderProgress(orderId, status, progressPercent, currentIndex) {
                const $timeline = $(`.order-progress[data-order-id="${orderId}"]`);
                if (!$timeline.length) {
                    return;
                }

                const steps = getJourneyStepsForOrder($timeline);
                const resolvedIndex = currentIndex >= 0
                    ? currentIndex
                    : steps.findIndex((step) => step.step_key === status);

                $timeline.find('.journey-step').each(function(index) {
                    const $step = $(this);
                    const isDone = resolvedIndex >= 0 && index < resolvedIndex;
                    const isCurrent = resolvedIndex >= 0 && index === resolvedIndex;
                    const isLast = index === steps.length - 1;

                    $step.toggleClass('is-done', isDone);
                    $step.toggleClass('is-current', isCurrent);

                    $step.find('.journey-step-node').html(
                        renderJourneyStepNode(index, resolvedIndex, steps.length)
                    );

                    $step.find('.journey-step-badge').remove();
                    if (isCurrent) {
                        $step.find('.journey-step-body').append('<span class="journey-step-badge">وضعیت فعلی</span>');
                    } else if (isDone) {
                        $step.find('.journey-step-body').append('<span class="journey-step-badge">انجام شد</span>');
                    }
                });
            }

            const statusCheckUrl = <?php echo json_encode(route('order.status.check', $transaction->unique_code)); ?>;

            function checkAllOrdersStatus() {
                const $refreshBtn = $('#refresh-all-orders i');
                $refreshBtn.addClass('rotating');

                console.log('Checking status for all orders');

                $.ajax({
                    url: statusCheckUrl,
                    type: 'GET',
                    dataType: 'json',
                    success: function(response) {
                        console.log('Server response:', response);

                        // Update all order statuses
                        if (response.orders && Array.isArray(response.orders)) {
                            response.orders.forEach(order => {
                                updateOrderStatus(
                                    order.id,
                                    order.status,
                                    order.status_label,
                                    order.progress_percent
                                );

                                const $customerTextEl = $(`.order-status-customer-text[data-order-id="${order.id}"]`);
                                if ($customerTextEl.length) {
                                    if (order.customer_text) {
                                        $customerTextEl.text(order.customer_text).show();
                                    } else {
                                        $customerTextEl.hide();
                                    }
                                }
                            });

                            refreshInvoiceLayout();
                        }

                        if (response.show_call_waiter === false) {
                            $('#call-the-waiter-btn').remove();
                            $('#call-waiter-dismiss').trigger('click');
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error('AJAX Error:', {
                            status: status,
                            error: error,
                            response: xhr.responseText
                        });
                        alert('خطا در به‌روزرسانی وضعیت سفارش. لطفاً دوباره تلاش کنید.');
                    },
                    complete: function() {
                        setTimeout(() => {
                            $refreshBtn.removeClass('rotating');
                        }, 500);
                    }
                });
            }

            // Manual refresh button click handler
            $('#refresh-all-orders').on('click', function() {
                checkAllOrdersStatus();
            });

            // Auto-refresh every 15 seconds
            setInterval(() => {
                checkAllOrdersStatus();
            }, 15000);

            // Initial check when page loads
            setTimeout(() => {
                checkAllOrdersStatus();
            }, 1000);
        </script>
    @endpush
@endsection
