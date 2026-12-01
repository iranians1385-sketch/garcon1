@extends($activeTheme . 'layouts.app')
@section('title', ___('Orders') . ' - ' . $post->title)
{{-- 
@if (!empty($menu_languages))
@section('header_buttons')
<div class="btn-group bootstrap-select user-lang-switcher">
    <button type="button" class="btn dropdown-toggle btn-default" data-toggle="dropdown"
        title="{{ $default_menu_language->name }}">
        <span class="filter-option pull-left"
            id="user-lang">{{ strtoupper($default_menu_language->code) }}</span>&nbsp;
        <span class="caret"></span>
    </button>
    <div class="dropdown-menu scrollable-menu open">
        <ul class="dropdown-menu inner">
            @foreach ($menu_languages as $lang)
            <li data-code="{{ $lang->code }}">
                <a role="menuitem" tabindex="-1" rel="alternate" href="#">{{ $lang->name }}</a>
            </li>
            @endforeach
        </ul>
    </div>
</div>
@endsection
@endif --}}
@section('content')

<!-- فیلترهای بهبود یافته -->
<div class="filter-panel my-3">
    <div class="filter-container">
        @if (count($accessible_restaurants) > 1)
        <div class="filter-item">
            <label>{{ ___('Restaurant Selection') }}</label>
            <div class="btn-group bootstrap-select with-border">
                <button type="button" class="btn dropdown-toggle btn-default" data-toggle="dropdown">
                    <span class="filter-option pull-left">{{ $post->title }}</span>&nbsp;
                    <span class="caret"></span>
                </button>
                <div class="dropdown-menu scrollable-menu">
                    <ul class="dropdown-menu inner">
                        @foreach ($accessible_restaurants as $restaurant)
                        <li class="{{ $restaurant->id == $post->id ? 'active' : '' }}">
                            <a href="{{ route('venues.orders', $restaurant->id) }}">
                                <i class="far fa-utensils"></i> {{ $restaurant->title }}
                            </a>
                        </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
        @endif


    </div>
</div>

<div class="dashboard-box main-box-in-row">
    <div class="headline">
        <h3><i class="icon-feather-activity"></i> {{ ___('Orders') }}</h3>
        <a href="javascript:void(0)" class="margin-left-auto order-notification-sound"
            title="{{ ___('Notification Sound') }}"><i class="icon-feather-volume-2"></i></a>
    </div>
    @if (count($categories) > 0)
    <div class="filter-item mt-3 col-11" style="margin: 0 auto;">
        <label class="my-2">{{ ___('Counter') }}</label>
        <div class="btn-group bootstrap-select with-border">
            <button type="button" class="btn dropdown-toggle btn-default" data-toggle="dropdown">
                <span class="filter-option pull-left">
                    {{ $selectedCategory ? $selectedCategory->name : ___('All Categories') }}
                </span>&nbsp;
                <span class="caret"></span>
            </button>
            <div class="dropdown-menu scrollable-menu">
                <ul class="dropdown-menu inner">
                    <li class="{{ !$selectedCategory ? 'active' : '' }}">
                        <a href="{{ route('venues.orders', $post->id) }}">
                            <i class="icon-feather-grid"></i> {{ ___('All Categories') }}
                        </a>
                    </li>
                    @foreach ($categories as $category)
                    <li
                        class="{{ $selectedCategory && $selectedCategory->id == $category->id ? 'active' : '' }}">
                        <a
                            href="{{ route('venues.orders', ['restaurant' => $post->id, 'category' => $category->id]) }}">
                            {{ $category->name }}
                        </a>
                    </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
    @endif
    <div class="content with-padding">
        @php
        $ordersCollection = method_exists($orders, 'items') ? collect($orders->items()) : collect($orders);
        $pendingOrders = $ordersCollection->where('status', 'pending')->values();
        $preparingOrders = $ordersCollection
        ->filter(fn($order) => in_array($order->status, ['confirmed', 'preparing']))
        ->values();
        $readyOrders = $ordersCollection
        ->filter(fn($order) => $order->status === 'ready')
        ->values();
        @endphp

        @if (count($ordersCollection))
        <div class="orders-search">
            <input type="text" id="orders-search-input" class="orders-search-input vazir" placeholder="جستجو در سفارش‌ها...">
        </div>
        @endif

        <div class="order-status-groups">
            <div class="orders-status-section pending-section">
                <div class="orders-status-header">
                    <div class="orders-status-title">
                        <i class="icon-feather-clock status-icon"></i>
                        <h4 class="vazir">سفارش‌های در انتظار تایید</h4>
                    </div>
                    <span class="status-count">{{ $pendingOrders->count() }}</span>
                </div>
                <div class="orders-status-body">
                    <div class="orders-slider" data-section="pending">
                        <div class="orders-track pending-track" data-status="pending">
                            @foreach ($pendingOrders as $order)
                            @include($activeTheme . 'user.posts.orders.order-row')
                            @endforeach
                        </div>
                    </div>
                    <div class="orders-empty-state{{ $pendingOrders->count() ? ' d-none' : '' }}" data-status="pending">
                        {{ ___('No Data Found') }}
                    </div>
                </div>
            </div>

            <div class="orders-status-section preparing-section">
                <div class="orders-status-header">
                    <div class="orders-status-title">
                        <i class="icon-feather-loader status-icon"></i>
                        <h4 class="vazir">سفارش‌های در حال آماده‌سازی</h4>
                    </div>
                    <span class="status-count">{{ $preparingOrders->count() }}</span>
                </div>
                <div class="orders-status-body">
                    <div class="orders-slider" data-section="preparing">
                        <div class="orders-track preparing-track" data-status="preparing">
                            @foreach ($preparingOrders as $order)
                            @include($activeTheme . 'user.posts.orders.order-row')
                            @endforeach
                        </div>
                    </div>
                    <div class="orders-empty-state{{ $preparingOrders->count() ? ' d-none' : '' }}" data-status="preparing">
                        {{ ___('No Data Found') }}
                    </div>
                </div>
            </div>

            <div class="orders-status-section ready-section">
                <div class="orders-status-header">
                    <div class="orders-status-title">
                        <i class="icon-feather-check-circle status-icon"></i>
                        <h4 class="vazir">سفارش‌های آماده تحویل</h4>
                    </div>
                    <span class="status-count">{{ $readyOrders->count() }}</span>
                </div>
                <div class="orders-status-body">
                    <div class="orders-slider" data-section="ready">
                        <div class="orders-track ready-track" data-status="ready">
                            @foreach ($readyOrders as $order)
                            @include($activeTheme . 'user.posts.orders.order-row')
                            @endforeach
                        </div>
                    </div>
                    <div class="orders-empty-state{{ $readyOrders->count() ? ' d-none' : '' }}" data-status="ready">
                        {{ ___('No Data Found') }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<div id="view-order" class="zoom-anim-dialog mfp-hide dialog-with-tabs">
    <!--Tabs -->
    <div class="sign-in-form">
        <ul class="popup-tabs-nav">
            <li><a>{{ ___('Order') }}</a></li>
        </ul>

        <div class="popup-tabs-container">
            <!-- Tab -->
            <div class="popup-tab-content">
                <div class="order-print">
                    <div class="order-print-header text-center">
                        <h3>{{ $post->title }}</h3>
                        <p>{{ $post->address }}</p>
                    </div>
                    <div class="order-print-divider"></div>
                    <div id="order-print-content">
                    </div>
                    <div class="order-print-divider"></div>
                    <p class="text-center">{{ ___('Thank you for visiting.') }}</p>
                </div>
                <button class="button order-print-button"><i class="fa fa-print"></i> {{ ___('Print Receipt') }}
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts_vendor')
<script>
    const LANG_ARE_YOU_SURE = <?php echo json_encode(___('Are you sure?')); ?>;
    const LANG_COMPLETED = <?php echo json_encode(___('Completed')); ?>;
    const LANG_STATUS_UPDATED = <?php echo json_encode(___('Status updated successfully')); ?>;
    const LABEL_START = <?php echo json_encode(___('Start')); ?>;
    const LABEL_READY = <?php echo json_encode(___('Ready')); ?>;
    const LABEL_DELIVERED = <?php echo json_encode(___('Delivered')); ?>;
    const LABEL_VIEW = <?php echo json_encode(___('View Order')); ?>;
    const LABEL_DELETE = <?php echo json_encode(___('Delete')); ?>;

    let currentSearchQuery = '';

    const STATUS_MAP = {
        pending: 'pending',
        confirmed: 'preparing',
        preparing: 'preparing',
        ready: 'ready',
        completed: 'completed'
    };

    const SECTION_CONFIG = {
        pending: {
            track: '.orders-track[data-status="pending"]',
            empty: '.orders-empty-state[data-status="pending"]'
        },
        preparing: {
            track: '.orders-track[data-status="preparing"]',
            empty: '.orders-empty-state[data-status="preparing"]'
        },
        ready: {
            track: '.orders-track[data-status="ready"]',
            empty: '.orders-empty-state[data-status="ready"]'
        }
    };

    function normalizeStatus(status) {
        return Object.prototype.hasOwnProperty.call(STATUS_MAP, status) ? STATUS_MAP[status] : 'pending';
    }

    function getTrackByStatus(status) {
        const normalized = normalizeStatus(status);
        if (normalized === 'completed') {
            return $();
        }
        const config = SECTION_CONFIG[normalized];
        const selector = config ? config.track : null;
        return selector ? $(selector).first() : $();
    }

    function getEmptyStateByStatus(status) {
        const normalized = normalizeStatus(status);
        const config = SECTION_CONFIG[normalized];
        const selector = config ? config.empty : null;
        return selector ? $(selector).first() : $();
    }

    window.getTrackByStatus = getTrackByStatus;

    function initDragScroll($track) {
        if (!$track || !$track.length || $track.data('drag-attached')) {
            return;
        }

        let isDown = false;
        let startX = 0;
        let scrollLeft = 0;

        $track.on('pointerdown', function(e) {
            const isInteractive = e.target.closest('.order-card-actions') || e.target.closest('.order-action') || e.target.closest('button') || e.target.closest('a');
            if (isInteractive) {
                isDown = false;
                $(this).removeClass('dragging');
                return;
            }

            isDown = true;
            startX = e.clientX;
            scrollLeft = this.scrollLeft;
            $(this).addClass('dragging');
            try {
                this.setPointerCapture(e.pointerId);
            } catch (err) {}
        });

        $track.on('pointermove', function(e) {
            if (!isDown) return;
            const dx = e.clientX - startX;
            this.scrollLeft = scrollLeft - dx;
        });

        $track.on('pointerup pointerleave pointercancel', function(e) {
            if (!isDown) return;
            isDown = false;
            $(this).removeClass('dragging');
            try {
                this.releasePointerCapture(e.pointerId);
            } catch (err) {}
        });

        $track.data('drag-attached', true);
    }

    $('.user-lang-switcher').on('click', '.dropdown-menu li', function(e) {
        e.preventDefault();
        var code = $(this).data('code');
        if (code != null) {
            $('#user-lang').html(code.toUpperCase());
            $.cookie('Quick_user_lang_code', code, {
                path: '/'
            });
            location.reload();
        }
    });

    $(document).on('click', '.qr-update-status', function(e) {
        e.preventDefault();
        var $button = $(this);
        var route = $button.data('route');
        var method = $button.data('method');
        var $card = $button.closest('.order-card');
        var orderId = $card.data('order-id');

        if (!orderId) {
            return;
        }

        if (!confirm(LANG_ARE_YOU_SURE)) {
            return;
        }

        $.ajax({
            url: route,
            type: method,
            data: {
                _token: <?php echo json_encode(csrf_token()); ?>
            },
            success: function(response) {
                if (response.success) {
                    quick_alert_success(LANG_STATUS_UPDATED);
                    if (response.status) {
                        applyStatusChange(orderId, response.status);
                    }
                } else {
                    quick_alert_error(response.message);
                }
            },
            error: function(xhr) {
                var errorMessage = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Error updating status';
                quick_alert_error(errorMessage);
            }
        });
    });

    // تابع بررسی و نمایش کول‌دان
    function checkCallCooldown($button) {
        var lastCallAt = $button.data('last-call-at');
        if (!lastCallAt) {
            return false; // کول‌دان نیست
        }

        var lastCallTime = parseInt(lastCallAt);
        var now = Math.floor(Date.now() / 1000);
        var cooldownSeconds = 5 * 60; // 5 دقیقه
        var elapsed = now - lastCallTime;
        var remaining = cooldownSeconds - elapsed;

        if (remaining > 0) {
            return remaining; // ثانیه‌های باقیمانده
        }

        return false; // کول‌دان تمام شده
    }

    // تابع به‌روزرسانی تایمر
    function updateCallCooldownTimer($button) {
        var remaining = checkCallCooldown($button);
        var $timer = $button.find('.call-cooldown-timer');

        if (remaining) {
            var minutes = Math.floor(remaining / 60);
            var seconds = remaining % 60;
            $timer.text(minutes + ':' + (seconds < 10 ? '0' : '') + seconds).show();
            $button.prop('disabled', true).addClass('cooldown-active').removeClass('button-progress');
            
            setTimeout(function() {
                updateCallCooldownTimer($button);
            }, 1000);
        } else {
            $timer.hide();
            $button.prop('disabled', false).removeClass('cooldown-active button-progress');
        }
    }

    // بررسی کول‌دان برای تمام دکمه‌های تماس هنگام لود صفحه
    function initCallCooldowns() {
        $('.qr-call-customer').each(function() {
            var $button = $(this);
            updateCallCooldownTimer($button);
        });
    }

    // اجرای اولیه
    initCallCooldowns();
    // بررسی هر 10 ثانیه
    setInterval(initCallCooldowns, 10000);

    $(document).on('click', '.qr-call-customer', function(e) {
        e.preventDefault();
        var $button = $(this);
        var route = $button.data('route');
        var method = $button.data('method');
        var $card = $button.closest('.order-card');
        var orderId = $card.data('order-id');

        if (!orderId) {
            return;
        }

            // بررسی کول‌دان قبل از ارسال
        var remaining = checkCallCooldown($button);
        if (remaining) {
            // نمایش تایمر در دکمه
            updateCallCooldownTimer($button);
            var minutes = Math.floor(remaining / 60);
            var seconds = remaining % 60;
            quick_alert_error('لطفاً ' + minutes + ' دقیقه و ' + seconds + ' ثانیه دیگر تلاش کنید');
            return;
        }

        $button.addClass('button-progress').prop('disabled', true);

        $.ajax({
            url: route,
            type: method,
            data: {
                _token: <?php echo json_encode(csrf_token()); ?>
            },
            success: function(response) {
                // حذف loading state
                $button.removeClass('button-progress');
                
                if (response.success) {
                    quick_alert_success(response.message || 'تماس با موفقیت ارسال شد');
                    
                    // به‌روزرسانی زمان آخرین تماس
                    if (response.last_call_at) {
                        var timestamp = new Date(response.last_call_at).getTime() / 1000;
                        $button.data('last-call-at', timestamp);
                        $card.data('last-call-at', timestamp);
                    } else {
                        var now = Math.floor(Date.now() / 1000);
                        $button.data('last-call-at', now);
                        $card.data('last-call-at', now);
                    }
                    
                    // شروع تایمر کول‌دان (این loading را حذف می‌کند و تایمر را نمایش می‌دهد)
                    updateCallCooldownTimer($button);
                } else {
                    quick_alert_error(response.message || 'خطا در ارسال تماس');
                    $button.prop('disabled', false);
                    
                    // اگر کول‌دان از سرور برگشته، تایمر را شروع کن
                    if (response.cooldown_remaining) {
                        var lastCallTime = Math.floor(Date.now() / 1000) - (5 * 60 - response.cooldown_remaining);
                        $button.data('last-call-at', lastCallTime);
                        $card.data('last-call-at', lastCallTime);
                        updateCallCooldownTimer($button);
                    }
                }
            },
            error: function(xhr) {
                // حذف loading state
                $button.removeClass('button-progress');
                
                var errorMessage = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'خطا در ارسال تماس';
                quick_alert_error(errorMessage);
                
                // اگر کول‌دان از سرور برگشته
                if (xhr.responseJSON && xhr.responseJSON.cooldown_remaining) {
                    var lastCallTime = Math.floor(Date.now() / 1000) - (5 * 60 - xhr.responseJSON.cooldown_remaining);
                    $button.data('last-call-at', lastCallTime);
                    $card.data('last-call-at', lastCallTime);
                    updateCallCooldownTimer($button);
                } else {
                    $button.prop('disabled', false);
                }
            }
        });
    });

    $(document).on('click', '.qr-delete-order', function(e) {
        e.preventDefault();
        const $button = $(this);
        const route = $button.data('route');

        if (confirm(LANG_ARE_YOU_SURE)) {
            $.ajax({
                url: route,
                type: 'POST',
                data: {
                    _token: <?php echo json_encode(csrf_token()); ?>
                },
                success: function(response) {
                    if (response.success) {
                        quick_alert_success(response.message || LANG_STATUS_UPDATED);
                        const $card = $button.closest('.order-card');
                        const $track = $card.closest('.orders-track');
                        $card.remove();
                        updateEmptyState($track);
                        updateStatusCounts();
                    } else {
                        quick_alert_error(response.message);
                    }
                },
                error: function(xhr) {
                    var errorMessage = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Error deleting order';
                    quick_alert_error(errorMessage);
                }
            });
        }
    });

    function applyStatusChange(orderId, status) {
        const $card = $(`.order-card[data-order-id="${orderId}"]`);
        if (!$card.length) return;
        updateOrderProgressVisual($card, status);
        updateOrderActions($card, status);
        moveOrderCard($card, status);
        $card.addClass('row-highlight');
        setTimeout(() => $card.removeClass('row-highlight'), 1000);
        
        // به‌روزرسانی تایمر تماس صوتی بعد از به‌روزرسانی actions
        setTimeout(function() {
            $card.find('.qr-call-customer').each(function() {
                updateCallCooldownTimer($(this));
            });
        }, 100);
    }

    window.applyStatusChange = applyStatusChange;

    function updateOrderProgressVisual($card, status) {
        let progressPercent = 0;

        switch (status) {
            case 'confirmed':
            case 'preparing':
                progressPercent = 33;
                break;
            case 'ready':
                progressPercent = 66;
                break;
            case 'completed':
                progressPercent = 100;
                break;
            case 'pending':
            default:
                progressPercent = 0;
                status = 'pending';
        }

        const $progressBar = $card.find('.order-progress-bar');
        if ($progressBar.length) {
            const width = progressPercent + '%';
            $progressBar.css('--progress', width);
            $progressBar.attr('data-progress', progressPercent);
        }

        const statusText = getStatusText(status);
        $card.attr('data-order-status', status);
        $card.find('.order-progress-current')
            .text(statusText)
            .attr('data-status-text', statusText);
    }

    function updateOrderActions($card, status) {
        const $actions = $card.find('.order-card-actions');
        if (!$actions.length) return;

        const orderId = $card.data('order-id');
        const routeStart = $card.data('route-start');
        const routeReady = $card.data('route-ready');
        const routeDelivered = $card.data('route-delivered');
        const routeDelete = $card.data('route-delete');
        const routeCall = $card.data('route-call');
        const labelStart = $card.data('label-start') || LABEL_START;
        const labelReady = $card.data('label-ready') || LABEL_READY;
        const labelDelivered = $card.data('label-delivered') || LABEL_DELIVERED;
        const labelView = $card.data('label-view') || LABEL_VIEW;
        const labelDelete = $card.data('label-delete') || LABEL_DELETE;

        let actionMarkup = '';

        if (status === 'pending' && routeStart) {
            actionMarkup += `
                    <button class="order-action order-action-primary qr-update-status" data-route="${routeStart}" data-method="POST" title="${labelStart}">
                        <i class="icon-feather-check-circle"></i>
                        <span class="vazir">${labelStart}</span>
                    </button>`;
        } else if ((status === 'confirmed' || status === 'preparing') && routeReady) {
            actionMarkup += `
                    <button class="order-action order-action-warning qr-update-status" data-route="${routeReady}" data-method="POST" title="${labelReady}">
                        <i class="icon-feather-check-square"></i>
                        <span class="vazir">${labelReady}</span>
                    </button>`;
        } else if (status === 'ready' && routeDelivered) {
            actionMarkup += `
                    <button class="order-action order-action-success qr-update-status" data-route="${routeDelivered}" data-method="POST" title="${labelDelivered}">
                        <i class="icon-feather-check"></i>
                        <span class="vazir">${labelDelivered}</span>
                    </button>`;
            if (routeCall) {
                const lastCallAt = $card.data('last-call-at') || '';
                actionMarkup += `
                    <button class="order-action order-action-info qr-call-customer" data-route="${routeCall}" data-method="POST" data-last-call-at="${lastCallAt}" title="تماس با مشتری">
                        <i class="icon-feather-phone"></i>
                        <span class="call-cooldown-timer" style="display: none;"></span>
                    </button>`;
                
                // به‌روزرسانی تایمر برای دکمه جدید
                setTimeout(function() {
                    const $newButton = $card.find('.qr-call-customer[data-last-call-at="' + lastCallAt + '"]');
                    if ($newButton.length) {
                        updateCallCooldownTimer($newButton);
                    }
                }, 50);
            }
        }

        actionMarkup += `
                <button class="order-action order-action-ghost qr-view-order" data-id="${orderId}" title="${labelView}">
                    <i class="icon-feather-eye"></i>
                </button>`;

        if (routeDelete) {
            actionMarkup += `
                    <button class="order-action order-action-danger qr-delete-order" data-route="${routeDelete}" title="${labelDelete}">
                        <i class="icon-feather-trash-2"></i>
                    </button>`;
        }

        $actions.html(actionMarkup);
    }

    function moveOrderCard($card, status) {
        if (!$card || !$card.length) return;

        const $currentTrack = $card.closest('.orders-track');
        const normalizedStatus = normalizeStatus(status);

        if (normalizedStatus === 'completed') {
            $card.remove();
            updateEmptyState($currentTrack);
            updateStatusCounts();
            filterOrders(currentSearchQuery);
            return;
        }

        const $targetTrack = getTrackByStatus(normalizedStatus);

        if ($targetTrack.length) {
            if (!$card.closest('.orders-track').is($targetTrack)) {
                $card.detach().appendTo($targetTrack);
            } else {
                $card.appendTo($targetTrack);
            }
            initDragScroll($targetTrack);
        }

        updateEmptyState($currentTrack);
        updateEmptyState($targetTrack);
        updateStatusCounts();
        filterOrders(currentSearchQuery);
    }

    function updateEmptyState(target) {
        let $track;

        if (!target) return;

        if (target instanceof jQuery) {
            $track = target;
        } else if (typeof target === 'string') {
            $track = getTrackByStatus(target);
        } else {
            $track = $(target);
        }

        if (!$track || !$track.length) return;

        const status = $track.data('status') || 'pending';
        const $emptyState = getEmptyStateByStatus(status);
        if (!$emptyState.length) return;

        const hasCards = $track.find('.order-card').not('.is-hidden').length > 0;

        if (hasCards) {
            $emptyState.addClass('d-none');
        } else {
            $emptyState.removeClass('d-none');
        }
    }

    window.updateEmptyState = updateEmptyState;

    function updateStatusCounts() {
        $('.orders-status-section').each(function() {
            const $section = $(this);
            const count = $section.find('.order-card').not('.is-hidden').length;
            $section.find('.status-count').text(count);
        });
    }

    window.updateStatusCounts = updateStatusCounts;

    function appendOrderCard($card) {
        if (!$card || !$card.length) return;
        const status = $card.data('order-status') || 'pending';
        const orderId = $card.data('order-id');

        if (orderId) {
            const $existing = $(`.order-card[data-order-id="${orderId}"]`).not($card);
            if ($existing.length) {
                const $oldTrack = $existing.closest('.orders-track');
                $existing.remove();
                updateEmptyState($oldTrack);
            }
        }

        updateOrderProgressVisual($card, status);
        updateOrderActions($card, status);
        const $track = getTrackByStatus(status);
        if (!$track.length) return;
        initDragScroll($track);
        $card.appendTo($track).addClass('row-highlight');
        setTimeout(() => $card.removeClass('row-highlight'), 1200);
        updateEmptyState($track);
        updateStatusCounts();
        filterOrders(currentSearchQuery);
    }

    window.appendOrderCard = appendOrderCard;

    function getStatusText(status) {
        switch (status) {
            case 'confirmed':
            case 'preparing':
                return 'در حال آماده‌سازی';
            case 'ready':
                return 'آماده تحویل';
            case 'completed':
                return 'تکمیل شده';
            case 'pending':
            default:
                return 'در انتظار تایید';
        }
    }

    function filterOrders(query) {
        const normalized = (query || '').trim().toLowerCase();
        $('.order-card').each(function() {
            const searchable = ($(this).data('search') || '').toString();
            const matches = !normalized || searchable.indexOf(normalized) !== -1;
            $(this).toggleClass('is-hidden', !matches);
        });

        $('.orders-track').each(function() {
            updateEmptyState($(this));
        });
        updateStatusCounts();
    }

    const $searchInput = $('#orders-search-input');
    if ($searchInput.length) {
        currentSearchQuery = $searchInput.val() || '';
        $searchInput.on('input', function() {
            currentSearchQuery = $(this).val();
            filterOrders(currentSearchQuery);
        });
    }

    $(function() {
        $('.orders-track').each(function() {
            const $track = $(this);
            initDragScroll($track);
            updateEmptyState($track);
        });
        $('.order-card').each(function() {
            const $card = $(this);
            const status = $card.data('order-status') || 'pending';
            updateOrderActions($card, status);
        });
        updateStatusCounts();
        filterOrders(currentSearchQuery);
    });
</script>
<script src="{{ asset($activeThemeAssets . 'js/orders.js?var=' . config('appinfo.version')) }}"></script>
@endpush

@push('styles_vendor')
<style>
    .order-status-groups {
        display: flex;
        flex-direction: column;
        gap: 1.25rem;
    }

    .orders-status-section {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 1.25rem;
    }

    .orders-status-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        margin-bottom: 0.75rem;
    }

    .orders-status-title {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        color: #0f172a;
    }

    .orders-status-title h4 {
        margin: 0;
        font-size: 1rem;
        font-weight: 600;
    }

    .status-count {
        min-width: 40px;
        height: 28px;
        border-radius: 999px;
        font-size: 0.85rem;
        font-weight: 600;
        background: #eef2ff;
        color: #4338ca;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    .orders-slider {
        position: relative;
        overflow: hidden;
        padding-bottom: 0.6rem;
    }

    .orders-track {
        display: flex;
        gap: 0.75rem;
        overflow-x: auto;
        scroll-snap-type: x proximity;
        padding-bottom: 0.35rem;
        cursor: grab;
    }

    .orders-track.dragging {
        cursor: grabbing;
    }

    .orders-track::-webkit-scrollbar {
        height: 6px;
    }

    .orders-track::-webkit-scrollbar-thumb {
        background: rgba(148, 163, 184, 0.35);
        border-radius: 999px;
    }

    .orders-track::-webkit-scrollbar-track {
        background: rgba(226, 232, 240, 0.35);
    }

    .order-card {
        flex: 0 0 260px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 1rem;
        display: flex;
        flex-direction: column;
        gap: 0.75rem;
        scroll-snap-align: start;
        transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
    }

    .order-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 18px 36px -20px rgba(15, 23, 42, 0.4);
        border-color: rgba(59, 130, 246, 0.45);
    }

    .order-card.row-highlight {
        border-color: rgba(59, 130, 246, 0.65) !important;
        box-shadow: 0 18px 38px -18px rgba(59, 130, 246, 0.55) !important;
    }

    .order-card-top {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 0.7rem;
    }

    .order-card-heading {
        display: flex;
        flex-direction: column;
        gap: 0.35rem;
    }

    .order-card-title {
        font-size: 0.95rem;
        font-weight: 600;
        color: #0f172a;
    }

    .order-card-subtitle {
        font-size: 0.78rem;
        color: #64748b;
    }

    .order-card-meta {
        display: flex;
        flex-direction: column;
        gap: 0.3rem;
        align-items: flex-end;
        font-size: 0.78rem;
        color: #64748b;
        text-align: right;
    }

    .order-card-price {
        font-weight: 600;
        color: #0f172a;
        font-size: 0.9rem;
    }

    .order-card-body {
        display: flex;
        flex-direction: column;
        gap: 0.6rem;
    }

    .order-card-details {
        display: flex;
        flex-direction: column;
        gap: 0.3rem;
        font-size: 0.8rem;
        color: #475569;
    }

    .order-card-items ul {
        list-style: none;
        margin: 0;
        padding: 0;
        display: flex;
        flex-direction: column;
        gap: 0.3rem;
    }

    .order-card-items li {
        display: flex;
        justify-content: space-between;
        font-size: 0.82rem;
        color: #1f2937;
    }

    .order-item-extra {
        display: block;
        font-size: 0.72rem;
        color: #94a3b8;
        margin-top: 0.15rem;
    }

    .order-progress-wrapper {
        display: flex;
        flex-direction: column;
        gap: 0.3rem;
    }

    .order-progress-bar {
        position: relative;
        height: 5px;
        border-radius: 999px;
        background: #e2e8f0;
        overflow: hidden;
    }

    .order-progress-bar::after {
        content: '';
        position: absolute;
        inset: 0;
        width: var(--progress, 0%);
        background: linear-gradient(90deg, #3b82f6, #2563eb);
        transition: width 0.2s ease;
    }

    .order-progress-current {
        font-size: 0.78rem;
        color: #475569;
    }

    .order-card-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 0.45rem;
    }

    .order-action {
        border: none;
        border-radius: 999px;
        padding: 0.45rem 0.85rem;
        font-size: 0.78rem;
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        cursor: pointer;
        transition: transform 0.15s ease, opacity 0.15s ease;
    }

    .order-action:hover {
        transform: translateY(-1px);
        opacity: 0.92;
    }

    .order-action-primary {
        background: #2563eb;
        color: #ffffff;
    }

    .order-action-warning {
        background: #7c3aed;
        color: #ffffff;
    }

    .order-action-success {
        background: #059669;
        color: #ffffff;
    }

    .order-action-danger {
        background: #fee2e2;
        color: #b91c1c;
    }

    .order-action-info {
        background: #dbeafe;
        color: #2563eb;
    }

    .order-action-info.cooldown-active {
        opacity: 0.6;
        cursor: not-allowed;
    }

    .call-cooldown-timer {
        margin-right: 0.3rem;
        font-size: 0.7rem;
        font-weight: 600;
        color: #2563eb;
    }

    .order-action-info.button-progress .call-cooldown-timer {
        display: none !important;
    }

    .order-action-ghost {
        background: #f1f5f9;
        color: #0f172a;
    }

    .order-card-paid {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 28px;
        height: 28px;
        border-radius: 50%;
        background: rgba(16, 185, 129, 0.12);
        color: #047857;
        font-size: 0.95rem;
    }

    .orders-empty-state {
        margin-top: 0.5rem;
        text-align: center;
        color: #94a3b8;
        font-size: 0.8rem;
    }

    .orders-status-section.pending-section {
        border-top: 3px solid #f59e0b;
    }

    .orders-status-section.preparing-section {
        border-top: 3px solid #2563eb;
    }

    .orders-status-section.ready-section {
        border-top: 3px solid #059669;
    }

    .orders-track,
    .orders-track * {
        user-select: none;
        -webkit-user-select: none;
    }

    .orders-card-text {
        user-select: text !important;
        -webkit-user-select: text !important;
    }

    .orders-search {
        margin: 1rem 3.2rem;
        border: 1px solid var(--bs-blue);
        border-radius: 6px;
    }

    .orders-search-input {
        width: 100%;
        padding: 0.6rem 0.9rem;
        border: 1px solid #dbe0ea;
        border-radius: 12px;
        font-size: 0.9rem;
        background: #ffffff;
        transition: border-color 0.2s ease, box-shadow 0.2s ease;
    }

    .orders-search-input:focus {
        outline: none;
        border-color: #6366f1;
        box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.15);
    }

    .order-card.is-hidden {
        display: none !important;
    }

    @media (max-width: 768px) {
        .orders-status-section {
            padding: 1rem;
        }

        .order-card {
            flex: 0 0 220px;
        }

    }
</style>
@endpush