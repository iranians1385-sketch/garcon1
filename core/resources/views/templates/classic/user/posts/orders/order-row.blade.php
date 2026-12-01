@php
    use Morilog\Jalali\Jalalian;
    use Illuminate\Support\Str;

    $steps = $order->restaurant ? $order->restaurant->getOrderJourneySteps($order->type) : [];
    $stepKeys = array_column($steps, 'step_key');
    $currentIndex = array_search($order->status, $stepKeys, true);
    $statusLabel = $order->restaurant ? $order->restaurant->getOrderJourneyStepTitle($order->type, $order->status) : 'در انتظار تایید';
    $orderProgressPercent = 0;
    if ($currentIndex !== false && count($stepKeys) > 0) {
        $orderProgressPercent = intval((($currentIndex + 1) / count($stepKeys)) * 100);
    }

    $tableInfo = '';
    if ($order->type == 'on-table') {
        $tableInfo = ___('Table No.') . ' ' . $order->table_number;
    } elseif ($order->type == 'takeaway') {
        $tableInfo = ___('Takeaway');
    } elseif ($order->type == 'delivery') {
        $tableInfo = ___('Delivery');
    }

    $formattedTime = Jalalian::fromCarbon(\Carbon\Carbon::parse($order->created_at))->format('d M / H:i');

    $searchParts = [
        $order->id,
        $statusLabel,
        $tableInfo,
        $order->customer_name,
        $order->phone_number,
        $order->address,
    ];

    if ($order->items) {
        foreach ($order->items as $item) {
            if ($item->menu) {
                $searchParts[] = $item->menu->name;
            }
            if ($item->variant_title) {
                $searchParts[] = $item->variant_title;
            }
            if ($item->itemExtras) {
                foreach ($item->itemExtras as $itemExtra) {
                    $searchParts[] = $itemExtra->extra->title;
                }
            }
        }
    }

    $searchKeywords = Str::lower(trim(implode(' ', array_filter($searchParts))));

    $routes = [
        'start' => route('venues.updateOrderStatus', ['order' => $order->id, 'status' => 'preparing']),
        'ready' => route('venues.updateOrderStatus', ['order' => $order->id, 'status' => 'ready']),
        'delivered' => route('venues.updateOrderStatus', ['order' => $order->id, 'status' => 'completed']),
        'delete' => route('venues.deleteOrder', $order->id),
        'call' => route('venues.callCustomer', $order->id),
    ];

    $labels = [
        'start' => ___('Start'),
        'ready' => ___('Ready'),
        'delivered' => ___('Delivered'),
        'view' => ___('View Order'),
        'delete' => ___('Delete'),
    ];
@endphp

<div class="order-card" data-order-id="{{ $order->id }}" data-order-status="{{ $order->status }}" data-search="{{ $searchKeywords }}"
    data-route-start="{{ $routes['start'] }}" data-route-ready="{{ $routes['ready'] }}" data-route-delivered="{{ $routes['delivered'] }}" data-route-delete="{{ $routes['delete'] }}" data-route-call="{{ $routes['call'] }}"
    data-label-start="{{ $labels['start'] }}" data-label-ready="{{ $labels['ready'] }}" data-label-delivered="{{ $labels['delivered'] }}" data-label-view="{{ $labels['view'] }}" data-label-delete="{{ $labels['delete'] }}"
    data-last-call-at="{{ $order->last_voice_call_at ? $order->last_voice_call_at->timestamp : '' }}"
    data-print-selector="order-print-tpl-{{ $order->id }}" style="--progress: {{ $orderProgressPercent }}%;">
    <div class="order-card-top">
        <div class="order-card-heading">
            <span class="order-card-title">سفارش #{{ $order->id }}</span>
            @if (!empty($tableInfo))
                <span class="order-card-subtitle">{{ $tableInfo }}</span>
            @endif
        </div>
        <div class="order-card-meta">
            <span class="order-card-time">{{ $formattedTime }}</span>
            <span class="order-card-price">{{ price_symbol_format($order->price ?? 0) }}</span>
            @if ($order->is_paid)
                <span class="order-card-paid" title="{{ ___('Paid') }}">
                    <i class="icon-feather-check"></i>
                </span>
            @endif
        </div>
    </div>

    <div class="order-card-body orders-card-text">
        @if (!empty($order->customer_name) || !empty($order->phone_number) || !empty($order->address))
            <div class="order-card-details">
                @if (!empty($order->customer_name))
                    <span>{{ $order->customer_name }}</span>
                @endif
                @if (!empty($order->phone_number))
                    <span>{{ $order->phone_number }}</span>
                @endif
                @if (!empty($order->address))
                    <span>{{ $order->address }}</span>
                @endif
            </div>
        @endif

        <div class="order-card-items">
            <ul>
                @foreach ($order->items as $item)
                    @if ($item->menu)
                        <li>
                            <span>{{ $item->menu->name }}</span>
                            <span>× {{ $item->quantity }}</span>
                        </li>
                        @if ($item->variant_title)
                            <span class="order-item-extra">{{ $item->variant_title }}</span>
                        @endif
                        @if ($item->itemExtras)
                            @foreach ($item->itemExtras as $itemExtra)
                                <span class="order-item-extra">+ {{ $itemExtra->extra->title }}</span>
                            @endforeach
                        @endif
                    @endif
                @endforeach
            </ul>
        </div>
    </div>

    <div class="order-progress-wrapper">
        <div class="order-progress-bar" data-progress="{{ $orderProgressPercent }}"></div>
        <span class="order-progress-current" data-status-text="{{ $statusLabel }}">{{ $statusLabel }}</span>
    </div>

    <div class="order-card-actions">
        @if ($order->status == 'pending')
            <button class="order-action order-action-primary qr-update-status"
                data-route="{{ $routes['start'] }}"
                data-method="POST"
                title="{{ ___('Start Preparation') }}">
                <i class="icon-feather-check-circle"></i>
                <span class="vazir">{{ $labels['start'] }}</span>
            </button>
        @elseif($order->status == 'confirmed' || $order->status == 'preparing')
            <button class="order-action order-action-warning qr-update-status"
                data-route="{{ $routes['ready'] }}"
                data-method="POST"
                title="{{ ___('Mark as Ready') }}">
                <i class="icon-feather-check-square"></i>
                <span class="vazir">{{ $labels['ready'] }}</span>
            </button>
        @elseif($order->status == 'ready')
            <button class="order-action order-action-success qr-update-status"
                data-route="{{ $routes['delivered'] }}"
                data-method="POST"
                title="{{ ___('Mark as Delivered') }}">
                <i class="icon-feather-check"></i>
                <span class="vazir">{{ $labels['delivered'] }}</span>
            </button>
            <button class="order-action order-action-info qr-call-customer"
                data-route="{{ $routes['call'] }}"
                data-method="POST"
                data-last-call-at="{{ $order->last_voice_call_at ? $order->last_voice_call_at->timestamp : '' }}"
                title="{{ ___('Call Customer') }}">
                <i class="icon-feather-phone"></i>
                <span class="call-cooldown-timer" style="display: none;"></span>
            </button>
        @endif

        <button class="order-action order-action-ghost qr-view-order"
            title="{{ $labels['view'] }}"
            data-id="{{ $order->id }}">
            <i class="icon-feather-eye"></i>
        </button>

        <button class="order-action order-action-danger qr-delete-order"
            data-route="{{ $routes['delete'] }}"
            title="{{ $labels['delete'] }}">
            <i class="icon-feather-trash-2"></i>
        </button>
    </div>

    <div class="order-print-tpl-{{ $order->id }} d-none">
        <table>
            <tr>
                <td>{{ ___('Time') }}</td>
                <td>{{ date_formating($order->created_at, 'd, M Y h:i A') }}</td>
            </tr>
            <tr>
                <td>{{ ___('Customer') }}</td>
                <td>{{ $order->customer_name }}</td>
            </tr>
            <tr>
                @if ($order->type == 'on-table')
                    <td>{{ ___('Table No.') }}</td>
                    <td>{{ $order->table_number }}</td>
                @elseif($order->type == 'takeaway')
                    <td>{{ ___('Type') }}</td>
                    <td>{{ ___('Takeaway') }}</td>
                @elseif($order->type == 'delivery')
                    <td>{{ ___('Type') }}</td>
                    <td>{{ ___('Delivery') }}</td>
                @endif
            </tr>
            @if (!empty($order->phone_number))
                <tr>
                    <td>{{ ___('Phone') }}</td>
                    <td>{{ $order->phone_number }}</td>
                </tr>
            @endif
            @if (!empty($order->address))
                <tr>
                    <td>{{ ___('Address') }}</td>
                    <td>{{ $order->address }}</td>
                </tr>
            @endif
            @if (!empty($order->message))
                <tr>
                    <td>{{ ___('Message') }}</td>
                    <td>{{ $order->message }}</td>
                </tr>
            @endif
            @if ($order->is_paid)
                <tr>
                    <td>{{ ___('Payment') }}</td>
                    <td>{{ ___('Paid') }}</td>
                </tr>
            @endif
        </table>
        <div class='order-print-divider'></div>
        <table class='order-print-menu'>
            <thead>
                <tr>
                    <th>{{ ___('Menu') }}</th>
                    <th>{{ ___('Price') }}</th>
                </tr>
            </thead>
            <tbody id='order-print-menu'>
                @if ($order->items)
                    @foreach ($order->items as $item)
                        @if ($item->menu)
                            <tr>
                                <td>{{ $item->menu->name }}
                                    @if ($item->variant_title)
                                        <small>{{ $item->variant_title }}</small>
                                    @endif
                                    &times; {{ $item->quantity }}
                                </td>
                                <td>{{ price_symbol_format($item->menu->price * $item->quantity) }}</td>
                            </tr>
                        @endif

                        @if ($item->itemExtras)
                            @foreach ($item->itemExtras as $itemExtra)
                                <tr class="order-menu-extra">
                                    <td>
                                        <span class="margin-left-5">
                                            {{ $itemExtra->extra->title }}
                                        </span>
                                    </td>
                                    <td>{{ price_symbol_format($itemExtra->extra->price * $item->quantity) }}</td>
                                </tr>
                            @endforeach
                        @endif
                    @endforeach
                @endif
                @if ($order->type == 'delivery' && $postOptions->restaurant_delivery_charge)
                    <tr>
                        <td>{{ ___('Delivery Charge') }}</td>
                        <td>{{ price_symbol_format($postOptions->restaurant_delivery_charge) }}</td>
                    </tr>
                @endif
            </tbody>
            <tfoot>
                <tr>
                    <th>{{ ___('Total') }}</th>
                    <td>{{ price_symbol_format($order->price ?? 0) }}</td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
