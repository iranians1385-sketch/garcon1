<!DOCTYPE html>
<html lang="fa" dir="rtl">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <meta name="robots" content="noindex, nofollow">
    <title>فاکتور سفارش #{{ $order->id }}</title>
    <link rel="shortcut icon" type="image/x-icon" href="{{ asset('storage/logo/' . $settings->site_favicon) }}">
    <link rel="stylesheet" href="{{ asset($activeThemeAssets . 'css/font.css') }}">
    <style>
        :root {
            --ink: #1a1a1a;
            --muted: #6b7280;
            --line: #e8eaed;
            --soft: #f7f8fa;
            --accent: {{ $settings->theme_color ?? '#111827' }};
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #f3f4f6;
            color: var(--ink);
            font-family: vazir, pelak, Tahoma, sans-serif;
            line-height: 1.7;
            -webkit-font-smoothing: antialiased;
        }

        .toolbar {
            text-align: center;
            padding: 1.25rem 1rem 0;
        }

        .print-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            border: 1px solid var(--line);
            background: #fff;
            color: var(--ink);
            border-radius: 999px;
            padding: 0.55rem 1.1rem;
            font: inherit;
            font-size: 0.875rem;
            cursor: pointer;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04);
        }

        .print-btn:hover {
            border-color: #d1d5db;
            background: #fafafa;
        }

        .receipt {
            width: min(100%, 420px);
            margin: 1rem auto 2.5rem;
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 18px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.06);
        }

        .receipt-inner {
            padding: 1.5rem 1.35rem 1.25rem;
        }

        .brand {
            text-align: center;
            padding-bottom: 1rem;
            border-bottom: 1px dashed var(--line);
        }

        .brand img {
            max-height: 42px;
            max-width: 160px;
            object-fit: contain;
            margin-bottom: 0.65rem;
        }

        .brand h1 {
            margin: 0;
            font-size: 1.05rem;
            font-weight: 700;
        }

        .brand p {
            margin: 0.2rem 0 0;
            color: var(--muted);
            font-size: 0.8rem;
        }

        .meta-grid {
            display: grid;
            gap: 0.45rem;
            padding: 1rem 0;
            border-bottom: 1px dashed var(--line);
            font-size: 0.84rem;
        }

        .meta-row {
            display: flex;
            justify-content: space-between;
            gap: 1rem;
        }

        .meta-row span:first-child {
            color: var(--muted);
            flex-shrink: 0;
        }

        .meta-row span:last-child {
            text-align: left;
            direction: ltr;
            unicode-bidi: plaintext;
        }

        .section-title {
            margin: 1rem 0 0.65rem;
            font-size: 0.78rem;
            font-weight: 700;
            color: var(--muted);
            letter-spacing: 0.02em;
        }

        .items {
            display: grid;
            gap: 0;
        }

        .item {
            padding: 0.75rem 0;
            border-bottom: 1px solid var(--soft);
        }

        .item:last-child {
            border-bottom: none;
        }

        .item-head {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 0.75rem;
        }

        .item-name {
            font-size: 0.92rem;
            font-weight: 600;
            text-align: right;
        }

        .item-price {
            font-size: 0.92rem;
            font-weight: 700;
            white-space: nowrap;
            text-align: left;
            direction: ltr;
            unicode-bidi: plaintext;
        }

        .item-meta {
            margin-top: 0.25rem;
            color: var(--muted);
            font-size: 0.78rem;
        }

        .item-meta span {
            display: block;
        }

        .totals {
            margin-top: 0.85rem;
            padding-top: 0.85rem;
            border-top: 1px dashed var(--line);
            display: grid;
            gap: 0.45rem;
        }

        .total-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 1rem;
            font-size: 0.86rem;
        }

        .total-row span:first-child {
            color: var(--muted);
        }

        .total-row span:last-child {
            text-align: left;
            direction: ltr;
            unicode-bidi: plaintext;
            font-weight: 600;
        }

        .total-row.grand {
            margin-top: 0.35rem;
            padding-top: 0.75rem;
            border-top: 1px solid var(--line);
            font-size: 1rem;
        }

        .total-row.grand span:first-child {
            color: var(--ink);
            font-weight: 700;
        }

        .total-row.grand span:last-child {
            font-size: 1.08rem;
            font-weight: 800;
            color: var(--accent);
        }

        .payment-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-top: 0.85rem;
            width: 100%;
            padding: 0.45rem 0.75rem;
            border-radius: 999px;
            background: var(--soft);
            color: var(--muted);
            font-size: 0.78rem;
            font-weight: 600;
        }

        .footer {
            text-align: center;
            padding: 1rem 1.35rem 1.35rem;
            background: var(--soft);
            color: var(--muted);
            font-size: 0.78rem;
        }

        .footer strong {
            display: block;
            color: var(--ink);
            font-size: 0.86rem;
            margin-bottom: 0.15rem;
        }

        @media print {
            body {
                background: #fff;
            }

            .toolbar {
                display: none;
            }

            .receipt {
                width: 100%;
                max-width: none;
                margin: 0;
                border: none;
                border-radius: 0;
                box-shadow: none;
            }

            @page {
                size: auto;
                margin: 5mm 4mm 0;
            }
        }
        body {
            line-height: 1.8;
        }

        .receipt {
            width: min(100%, 480px);
            border-radius: 16px;
        }

        .receipt-inner {
            padding: 1.25rem 1.2rem 1.1rem;
        }

        .brand {
            padding-bottom: 0.9rem;
        }

        .brand h1 {
            font-size: 1.25rem;
            font-weight: 800;
        }

        .brand p {
            margin-top: 0.3rem;
            font-size: 0.9rem;
        }

        .receipt-label {
            display: inline-block;
            margin-top: 0.35rem;
            color: var(--muted);
            font-size: 0.85rem;
            font-weight: 600;
        }

        .meta-grid {
            gap: 0.55rem;
            padding: 0.9rem 0;
            font-size: 0.92rem;
        }

        .meta-row {
            justify-content: space-between;
        }

        .meta-row span:first-child {
            flex: 0 0 auto;
        }

        .meta-row span:last-child {
            flex: 0 1 65%;
            min-width: 0;
            text-align: left;
            direction: rtl;
            overflow-wrap: anywhere;
        }

        .section-title {
            display: flex;
            justify-content: space-between;
            gap: 0.75rem;
            margin: 0.95rem 0 0.5rem;
            font-size: 0.95rem;
            color: var(--ink);
            letter-spacing: 0;
        }

        .section-title span:last-child {
            color: var(--muted);
            font-size: 0.85rem;
            font-weight: 500;
        }

        .item {
            padding: 0.7rem 0;
        }

        .item-name {
            font-size: 1rem;
            font-weight: 700;
        }

        .item-price {
            font-size: 0.98rem;
            font-weight: 800;
            direction: ltr;
        }

        .item-meta {
            display: grid;
            gap: 0.15rem;
            margin-top: 0.3rem;
            font-size: 0.85rem;
        }

        .totals {
            margin-top: 0.8rem;
            padding-top: 0.75rem;
            gap: 0.4rem;
        }

        .total-row {
            font-size: 0.92rem;
        }

        .total-row span:last-child {
            direction: ltr;
        }

        .total-row.grand {
            padding-top: 0.65rem;
            font-size: 1.08rem;
        }

        .total-row.grand span:last-child {
            font-size: 1.2rem;
        }

        .payment-badge {
            padding: 0.5rem 0.75rem;
            font-size: 0.88rem;
        }

        .footer {
            padding: 0.85rem 1.2rem 1rem;
            font-size: 0.88rem;
        }

        .footer strong {
            font-size: 0.95rem;
        }

        @media print {
            body {
                background: #fff;
                font-size: 15px;
                line-height: 1.65;
                print-color-adjust: exact;
                -webkit-print-color-adjust: exact;
            }

            .receipt {
                width: 100%;
                max-width: none;
                margin: 0;
            }

            .receipt-inner {
                padding: 0;
            }

            .footer {
                padding: 0.7rem 0 0;
                background: #fff;
            }
        }
    </style>
</head>

<body>
    <div class="toolbar">
        <button type="button" class="print-btn" onclick="window.print()">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <path d="M6 9V3h12v6M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2M6 14h12v7H6v-7z" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            چاپ فاکتور
        </button>
    </div>

    <article class="receipt">
        <div class="receipt-inner">
            <header class="brand">
                <h1>{{ $restaurant->title }}</h1>
                <span class="receipt-label">رسید سفارش</span>
                @if (!empty($restaurant->address))
                    <p>{{ $restaurant->address }}</p>
                @endif
            </header>

            <div class="meta-grid">
                <div class="meta-row">
                    <span>شماره سفارش</span>
                    <span>#{{ $order->id }}</span>
                </div>
                <div class="meta-row">
                    <span>تاریخ</span>
                    <span>{{ jdate($order->created_at)->format('Y/m/d') }}</span>
                </div>
                <div class="meta-row">
                    <span>ساعت</span>
                    <span>{{ jdate($order->created_at)->format('H:i') }}</span>
                </div>
                <div class="meta-row">
                    <span>نوع سفارش</span>
                    <span>{{ $orderTypeLabel }}</span>
                </div>
                @if (!empty($order->customer_name))
                    <div class="meta-row">
                        <span>مشتری</span>
                        <span>{{ $order->customer_name }}</span>
                    </div>
                @endif
                @if (!empty($order->phone_number))
                    <div class="meta-row">
                        <span>تلفن</span>
                        <span>{{ $order->phone_number }}</span>
                    </div>
                @endif
                @if ($order->type === 'on-table' && !empty($order->table_number))
                    <div class="meta-row">
                        <span>میز</span>
                        <span>{{ $order->table_number }}</span>
                    </div>
                @endif
                @if (!empty($order->address))
                    <div class="meta-row">
                        <span>آدرس</span>
                        <span>{{ $order->address }}</span>
                    </div>
                @endif
            </div>

            <div class="section-title">
                <span>اقلام سفارش</span>
                <span>{{ $orderItems->sum('quantity') }} عدد</span>
            </div>
            <div class="items">
                @foreach ($orderItems as $item)
                    @if ($item->menu)
                        <div class="item">
                            <div class="item-head">
                                <div class="item-name">{{ $item->menu->name }}</div>
                                <div class="item-price">{{ price_symbol_format($item->line_total) }}</div>
                            </div>
                            <div class="item-meta">
                                <span>{{ $item->quantity }} × {{ price_symbol_format($item->unit_price) }}</span>
                                @if (!empty($item->variant_title))
                                    <span>{{ $item->variant_title }}</span>
                                @endif
                                @foreach ($item->itemExtras as $itemExtra)
                                    @if ($itemExtra->extra)
                                        <span>+ {{ $itemExtra->extra->title }}</span>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    @endif
                @endforeach
            </div>

            <div class="totals">
                <div class="total-row">
                    <span>جمع اقلام</span>
                    <span>{{ price_symbol_format($orderAmount - $deliveryCharge) }}</span>
                </div>
                @if ($deliveryCharge > 0)
                    <div class="total-row">
                        <span>هزینه ارسال</span>
                        <span>{{ price_symbol_format($deliveryCharge) }}</span>
                    </div>
                @endif
                <div class="total-row grand">
                    <span>مبلغ قابل پرداخت</span>
                    <span>{{ price_symbol_format($payableAmount) }}</span>
                </div>
            </div>

            @if ($paymentLabel)
                <div class="payment-badge">{{ $paymentLabel }}</div>
            @endif
        </div>

        <footer class="footer">
            <strong>با تشکر از انتخاب شما</strong>
            @if (!empty(config('settings.invoice_admin_phone')))
                <div>{{ config('settings.invoice_admin_phone') }}</div>
            @endif
        </footer>
    </article>
</body>

</html>
