<!DOCTYPE html>
<html lang="{{ get_lang() }}" dir="rtl">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <meta http-equiv="X-UA-Compatible" content="ie=edge" />
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <title>{{ ___('Invoice') . ' #' . $transaction->id }}</title>
    <link rel="shortcut icon" type="image/x-icon" href="{{ asset('storage/logo/' . $settings->site_favicon) }}">
    <meta name="theme-color" content="{{ $settings->theme_color }}">
    <link rel="stylesheet" href="{{ asset($activeThemeAssets . 'css/font.css') }}">
    <style>
        :root {
            --ink: #111827;
            --muted: #6b7280;
            --line: #e5e7eb;
            --soft: #f9fafb;
            --accent: {{ $settings->theme_color ?? '#111827' }};
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #eef0f3;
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
            padding: 0.55rem 1.25rem;
            font: inherit;
            font-size: 0.875rem;
            cursor: pointer;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.06);
            text-decoration: none;
        }

        .print-btn:hover {
            border-color: #d1d5db;
            background: #fafafa;
        }

        .invoice {
            width: min(100%, 720px);
            margin: 1rem auto 2.5rem;
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 12px 40px rgba(15, 23, 42, 0.07);
        }

        .invoice-body {
            padding: 2rem 2rem 1.5rem;
        }

        /* ── Header ── */
        .invoice-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 1.5rem;
            padding-bottom: 1.5rem;
            border-bottom: 2px solid var(--ink);
            margin-bottom: 1.5rem;
        }

        .brand-block {
            flex: 1;
        }

        .brand-block img {
            max-height: 48px;
            max-width: 180px;
            object-fit: contain;
            margin-bottom: 0.5rem;
        }

        .brand-block h1 {
            margin: 0;
            font-size: 1.15rem;
            font-weight: 800;
        }

        .brand-block p {
            margin: 0.15rem 0 0;
            color: var(--muted);
            font-size: 0.82rem;
        }

        .invoice-meta {
            text-align: left;
            flex-shrink: 0;
        }

        .invoice-badge {
            display: inline-block;
            background: var(--accent);
            color: #fff;
            font-size: 0.78rem;
            font-weight: 700;
            padding: 0.3rem 0.85rem;
            border-radius: 6px;
            margin-bottom: 0.65rem;
            letter-spacing: 0.02em;
        }

        .invoice-meta dl {
            margin: 0;
            font-size: 0.84rem;
        }

        .invoice-meta dt {
            display: inline;
            color: var(--muted);
            font-weight: 500;
        }

        .invoice-meta dt::after {
            content: ':';
        }

        .invoice-meta dd {
            display: inline;
            margin: 0 0 0 0.35rem;
            font-weight: 700;
            direction: ltr;
            unicode-bidi: plaintext;
        }

        .invoice-meta .meta-row {
            display: block;
            margin-bottom: 0.2rem;
        }

        /* ── Parties ── */
        .parties {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.25rem;
            margin-bottom: 1.5rem;
        }

        .party-box {
            background: var(--soft);
            border: 1px solid var(--line);
            border-radius: 10px;
            padding: 1rem 1.1rem;
        }

        .party-box h3 {
            margin: 0 0 0.65rem;
            font-size: 0.78rem;
            font-weight: 700;
            color: var(--accent);
            text-transform: uppercase;
            letter-spacing: 0.04em;
            border-bottom: 1px solid var(--line);
            padding-bottom: 0.45rem;
        }

        .party-box p {
            margin: 0;
            font-size: 0.84rem;
            line-height: 1.9;
        }

        .party-box strong {
            color: var(--muted);
            font-weight: 600;
            display: inline-block;
            min-width: 4.5rem;
        }

        /* ── Order info strip ── */
        .order-strip {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem 1.5rem;
            background: var(--soft);
            border: 1px solid var(--line);
            border-radius: 10px;
            padding: 0.75rem 1.1rem;
            margin-bottom: 1.5rem;
            font-size: 0.84rem;
        }

        .order-strip span {
            color: var(--muted);
        }

        .order-strip strong {
            color: var(--ink);
            font-weight: 700;
            margin-right: 0.25rem;
        }

        .order-strip .num {
            direction: ltr;
            unicode-bidi: plaintext;
            display: inline-block;
        }

        /* ── Items table ── */
        .section-label {
            font-size: 0.78rem;
            font-weight: 700;
            color: var(--muted);
            letter-spacing: 0.03em;
            margin-bottom: 0.65rem;
        }

        .items-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.86rem;
            margin-bottom: 1.25rem;
        }

        .items-table thead th {
            background: var(--ink);
            color: #fff;
            font-weight: 600;
            font-size: 0.8rem;
            padding: 0.65rem 0.75rem;
            text-align: right;
            white-space: nowrap;
        }

        .items-table thead th:first-child {
            border-radius: 0 8px 0 0;
            text-align: center;
            width: 2.5rem;
        }

        .items-table thead th:last-child {
            border-radius: 8px 0 0 0;
        }

        .items-table thead th.col-num,
        .items-table tbody td.col-num {
            text-align: center;
            width: 2.5rem;
            color: var(--muted);
            font-size: 0.8rem;
        }

        .items-table thead th.col-qty,
        .items-table tbody td.col-qty {
            text-align: center;
            width: 3.5rem;
        }

        .items-table thead th.col-price,
        .items-table tbody td.col-price,
        .items-table thead th.col-total,
        .items-table tbody td.col-total {
            text-align: left;
            direction: ltr;
            unicode-bidi: plaintext;
            white-space: nowrap;
            width: 6.5rem;
        }

        .items-table tbody tr {
            border-bottom: 1px solid var(--line);
        }

        .items-table tbody tr:last-child {
            border-bottom: none;
        }

        .items-table tbody tr:nth-child(even) {
            background: var(--soft);
        }

        .items-table tbody td {
            padding: 0.75rem 0.75rem;
            vertical-align: top;
        }

        .item-name {
            font-weight: 600;
            color: var(--ink);
        }

        .item-sub {
            margin-top: 0.2rem;
            color: var(--muted);
            font-size: 0.78rem;
            font-weight: 400;
        }

        .item-sub span {
            display: block;
        }

        /* ── Totals ── */
        .totals-wrap {
            display: flex;
            justify-content: flex-start;
            margin-bottom: 1.25rem;
        }

        .totals-table {
            width:100%;
            margin-right: auto;
            border-collapse: collapse;
            font-size: 0.86rem;
        }

        .totals-table tr {
            border-bottom: 1px solid var(--line);
        }

        .totals-table tr:last-child {
            border-bottom: none;
        }

        .totals-table td {
            padding: 0.55rem 0.75rem;
        }

        .totals-table td:first-child {
            color: var(--muted);
            text-align: right;
        }

        .totals-table td:last-child {
            text-align: left;
            direction: ltr;
            unicode-bidi: plaintext;
            font-weight: 600;
            white-space: nowrap;
        }

        .totals-table tr.grand td {
            background: var(--ink);
            color: #fff;
            font-size: 1rem;
            font-weight: 800;
            padding: 0.75rem;
            border-radius: 0 0 8px 8px;
        }

        .totals-table tr.grand td:first-child {
            color: rgba(255, 255, 255, 0.8);
            border-radius: 0 0 8px 0;
        }

        .totals-table tr.grand td:last-child {
            color: #fff;
            font-size: 1.05rem;
            border-radius: 0 0 0 8px;
        }

        .totals-table .discount td:last-child {
            color: #dc2626;
        }

        /* ── Payment badge ── */
        .payment-badge {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.4rem;
            padding: 0.55rem 1rem;
            border-radius: 8px;
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
            color: #065f46;
            font-size: 0.84rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }

        .payment-badge svg {
            flex-shrink: 0;
        }

        .payment-refs {
            border: 1px dashed var(--line);
            border-radius: 8px;
            padding: 0.65rem 1rem;
            margin-bottom: 0.5rem;
            display: grid;
            gap: 0.35rem;
        }

        .payment-ref-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 1rem;
            font-size: 0.84rem;
        }

        .payment-ref-row span {
            color: var(--muted);
            flex-shrink: 0;
        }

        .payment-ref-row strong {
            direction: ltr;
            unicode-bidi: plaintext;
            font-weight: 700;
            color: var(--ink);
            text-align: left;
        }

        /* ── Footer ── */
        .invoice-footer {
            text-align: center;
            padding: 1rem 2rem 1.25rem;
            background: var(--soft);
            border-top: 1px dashed var(--line);
            color: var(--muted);
            font-size: 0.8rem;
        }

        .invoice-footer strong {
            display: block;
            color: var(--ink);
            font-size: 0.9rem;
            margin-bottom: 0.2rem;
        }

        .invoice-footer ul {
            list-style: none;
            margin: 0.35rem 0 0;
            padding: 0;
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: 0.5rem 1.25rem;
        }

        .invoice-footer li {
            direction: ltr;
            unicode-bidi: plaintext;
        }

        .invoice-footer a {
            color: var(--accent);
            text-decoration: none;
        }

        @media (max-width: 560px) {
            .invoice-body {
                padding: 1.25rem 1rem 1rem;
            }

            .invoice-header {
                flex-direction: column;
            }

            .invoice-meta {
                text-align: right;
            }

            .parties {
                grid-template-columns: 1fr;
            }

            .items-table thead th.col-price,
            .items-table tbody td.col-price {
                display: none;
            }

            .totals-wrap {
                justify-content: stretch;
            }

            .totals-table {
                width: 100%;
            }
        }

        @media print {
            body {
                background: #fff;
            }

            .toolbar {
                display: none;
            }

            .invoice {
                width: 100%;
                max-width: none;
                margin: 0;
                border: none;
                border-radius: 0;
                box-shadow: none;
            }

            .items-table tbody tr:nth-child(even) {
                background: #f9fafb;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .items-table thead th,
            .totals-table tr.grand td {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            @page {
                size: A4 portrait;
                margin: 12mm;
            }
        }
    </style>
</head>

<body>
    <div class="toolbar">
        <a href="javascript:window.print()" class="print-btn">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <path d="M6 9V3h12v6M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2M6 14h12v7H6v-7z" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            {{ ___('Print this invoice') }}
        </a>
    </div>

    <article class="invoice">
        <div class="invoice-body">

            {{-- Header --}}
            <header class="invoice-header">
                <div class="brand-block">
                    @if (!empty($settings->site_logo))
                        <img src="{{ asset('storage/logo/' . $settings->site_logo) }}" alt="{{ $settings->site_title ?? '' }}">
                    @endif
                    <h1>{{ $restaurant->title ?? ($settings->site_title ?? '') }}</h1>
                    @if (!empty($restaurant->address))
                        <p>{{ $restaurant->address }}</p>
                    @elseif (!empty(config('settings.invoice_admin_address')))
                        <p>{{ config('settings.invoice_admin_address') }}</p>
                    @endif
                </div>
                <div class="invoice-meta">
                    <div class="invoice-badge">{{ ___('Invoice') }}</div>
                    <dl>
                        <div class="meta-row">
                            <dt>{{ ___('Invoice') }}</dt>
                            <dd>{{ $invoiceNumber }}</dd>
                        </div>
                        <div class="meta-row">
                            <dt>{{ ___('Date') }}</dt>
                            <dd>{{ jdate($transaction->created_at)->format('Y/m/d') }}</dd>
                        </div>
                        <div class="meta-row">
                            <dt>ساعت</dt>
                            <dd>{{ jdate($transaction->created_at)->format('H:i') }}</dd>
                        </div>
                        @php
                            $paymentDetails = is_object($transaction->details)
                                ? $transaction->details
                                : (object) (is_array($transaction->details) ? $transaction->details : []);
                            $zarinpalRefId = $paymentDetails->ref_id ?? null;
                        @endphp
                        @if (!empty($zarinpalRefId))
                            <div class="meta-row">
                                <dt>کد پیگیری زرین‌پال</dt>
                                <dd>{{ $zarinpalRefId }}</dd>
                            </div>
                        @endif
                        @if (!empty($transaction->payment_id) && $transaction->transaction_gatway === 'zarinpal')
                            <div class="meta-row">
                                <dt>شناسه Authority</dt>
                                <dd>{{ $transaction->payment_id }}</dd>
                            </div>
                        @endif
                    </dl>
                </div>
            </header>

            {{-- Parties --}}
            <div class="parties">
                <div class="party-box">
                    <h3>{{ ___('Supplier') }}</h3>
                    <p>
                        @if (!empty(config('settings.invoice_admin_name')))
                            <strong>{{ ___('Name') }}</strong> {{ config('settings.invoice_admin_name') }}<br>
                        @elseif (!empty($restaurant->title))
                            <strong>{{ ___('Name') }}</strong> {{ $restaurant->title }}<br>
                        @endif
                        @if (!empty(config('settings.invoice_admin_address')))
                            <strong>{{ ___('Address') }}</strong> {{ config('settings.invoice_admin_address') }}<br>
                        @endif
                        @if (!empty(config('settings.invoice_admin_city')))
                            <strong>{{ ___('City') }}</strong> {{ config('settings.invoice_admin_city') }}<br>
                        @endif
                        @if (!empty(config('settings.invoice_admin_phone')))
                            <strong>تلفن</strong> <span style="direction:ltr;unicode-bidi:plaintext;display:inline-block;">{{ config('settings.invoice_admin_phone') }}</span><br>
                        @endif
                        @if (!empty(config('settings.invoice_admin_tax_type')) && !empty(config('settings.invoice_admin_tax_id')))
                            <strong>{{ config('settings.invoice_admin_tax_type') }}</strong>
                            <span style="direction:ltr;unicode-bidi:plaintext;display:inline-block;">{{ config('settings.invoice_admin_tax_id') }}</span>
                        @endif
                    </p>
                </div>
                <div class="party-box">
                    <h3>{{ ___('Customer') }}</h3>
                    <p>
                        @if (!empty($transaction->billing->name))
                            <strong>{{ ___('Name') }}</strong> {{ $transaction->billing->name }}<br>
                        @elseif (!empty($order->customer_name))
                            <strong>{{ ___('Name') }}</strong> {{ $order->customer_name }}<br>
                        @endif
                        @if (!empty($transaction->billing->address))
                            <strong>{{ ___('Address') }}</strong> {{ $transaction->billing->address }}<br>
                        @elseif (!empty($order->address))
                            <strong>{{ ___('Address') }}</strong> {{ $order->address }}<br>
                        @endif
                        @if (!empty($transaction->billing->city))
                            <strong>{{ ___('City') }}</strong> {{ $transaction->billing->city }}<br>
                        @endif
                        @if (!empty($transaction->billing->phone) || !empty($order->phone_number))
                            <strong>تلفن</strong>
                            <span style="direction:ltr;unicode-bidi:plaintext;display:inline-block;">{{ $transaction->billing->phone ?? $order->phone_number }}</span><br>
                        @endif
                        @if (!empty($transaction->billing->country))
                            <strong>{{ ___('Country') }}</strong>
                            {{ get_country_name($transaction->billing->country) }}
                        @endif
                    </p>
                </div>
            </div>

            {{-- Order meta strip --}}
            <div class="order-strip">
                <div><span>شماره سفارش:</span> <strong class="num">#{{ $order->id }}</strong></div>
                <div><span>نوع سفارش:</span> <strong>{{ $orderTypeLabel }}</strong></div>
                @if ($order->type === 'on-table' && !empty($order->table_number))
                    <div><span>میز:</span> <strong class="num">{{ $order->table_number }}</strong></div>
                @endif
                @if (!empty($title))
                    <div><span>شرح:</span> <strong>{{ $title }}</strong></div>
                @endif
            </div>

            {{-- Items table --}}
            <div class="section-label">{{ ___('Items') }}</div>
            <table class="items-table">
                <thead>
                    <tr>
                        <th class="col-num">#</th>
                        <th>{{ ___('Item') }}</th>
                        <th class="col-qty">{{ ___('Quantity') }}</th>
                        <th class="col-price">{{ ___('Price') }}</th>
                        <th class="col-total">مبلغ</th>
                    </tr>
                </thead>
                <tbody>
                    @php $rowNum = 0; @endphp
                    @foreach ($orderItems as $item)
                        @if ($item->menu)
                            @php $rowNum++; @endphp
                            <tr>
                                <td class="col-num">{{ $rowNum }}</td>
                                <td>
                                    <div class="item-name">{{ $item->menu->name }}</div>
                                    @if (!empty($item->variant_title) || $item->itemExtras->count() > 0)
                                        <div class="item-sub">
                                            @if (!empty($item->variant_title))
                                                <span>{{ $item->variant_title }}</span>
                                            @endif
                                            @foreach ($item->itemExtras as $itemExtra)
                                                @if ($itemExtra->extra)
                                                    <span>+ {{ $itemExtra->extra->title }}</span>
                                                @endif
                                            @endforeach
                                        </div>
                                    @endif
                                </td>
                                <td class="col-qty">{{ $item->quantity }}</td>
                                <td class="col-price">{{ price_symbol_format($item->unit_price ?? $item->menu->price) }}</td>
                                <td class="col-total">{{ price_symbol_format($item->line_total ?? ($item->menu->price * $item->quantity)) }}</td>
                            </tr>
                        @endif
                    @endforeach
                </tbody>
            </table>

            {{-- Totals --}}
            <div class="totals-wrap">
                <table class="totals-table">
                    @if ($transaction->coupon)
                        @php
                            $discount = ($transaction->base_amount * $transaction->coupon->percentage) / 100;
                        @endphp
                        <tr>
                            <td>{{ ___('Subtotal') }}</td>
                            <td>{{ price_symbol_format($transaction->base_amount) }}</td>
                        </tr>
                        <tr class="discount">
                            <td>{{ ___('Discount') }} ({{ $transaction->coupon->percentage }}%)</td>
                            <td>- {{ price_symbol_format($discount) }}</td>
                        </tr>
                    @endif

                    @foreach ($applied_taxes as $tax)
                        <tr>
                            <td>
                                {{ $tax->name }}
                                <small>({{ $tax->type == 'inclusive' ? ___('Inclusive') : ___('Exclusive') }})</small>
                            </td>
                            <td>{{ $tax->type != 'inclusive' ? '+' : '' }}{{ price_symbol_format($tax->value) }}</td>
                        </tr>
                    @endforeach

                    <tr class="grand">
                        <td>{{ ___('Total') }}</td>
                        <td>{{ price_symbol_format($transaction->amount) }}</td>
                    </tr>
                </table>
            </div>

            @if ($paymentLabel)
                <div class="payment-badge">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M20 6H4a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2z" stroke="currentColor" stroke-width="1.6"/>
                        <path d="M2 10h20" stroke="currentColor" stroke-width="1.6"/>
                    </svg>
                    {{ $paymentLabel }}
                </div>
            @endif

            @if (!empty($zarinpalRefId) || (!empty($transaction->payment_id) && $transaction->transaction_gatway === 'zarinpal'))
                <div class="payment-refs">
                    @if (!empty($zarinpalRefId))
                        <div class="payment-ref-row">
                            <span>کد پیگیری زرین‌پال</span>
                            <strong>{{ $zarinpalRefId }}</strong>
                        </div>
                    @endif
                    @if (!empty($transaction->payment_id) && $transaction->transaction_gatway === 'zarinpal')
                        <div class="payment-ref-row">
                            <span>شناسه Authority</span>
                            <strong>{{ $transaction->payment_id }}</strong>
                        </div>
                    @endif
                </div>
            @endif

        </div>

        <footer class="invoice-footer">
            <strong>با تشکر از انتخاب شما</strong>
            <ul>
                @if (!empty(config('settings.invoice_admin_email')))
                    <li>{{ config('settings.invoice_admin_email') }}</li>
                @endif
                @if (!empty(config('settings.invoice_admin_phone')))
                    <li>{{ config('settings.invoice_admin_phone') }}</li>
                @endif
                <li><a href="{{ url('/') }}">{{ url('/') }}</a></li>
            </ul>
        </footer>
    </article>
</body>

</html>
