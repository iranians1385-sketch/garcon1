@php
    $pendingCount = $pendingCount ?? 0;
    $active = $active ?? 'requests';
    $statusQuery = isset($activeStatus) && $activeStatus !== 'all' ? '?status='.$activeStatus : '';
@endphp
<ul class="nav nav-pills flex-nowrap overflow-auto mb-3">
    <li class="nav-item">
        <a class="nav-link {{ $active === 'requests' ? 'active' : '' }}" href="{{ route('admin.sales-boost.requests').$statusQuery }}">
            درخواست‌ها
            @if($pendingCount > 0)
                <span class="badge rounded-pill bg-warning text-dark ms-1">{{ $pendingCount }}</span>
            @endif
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ $active === 'settings' ? 'active' : '' }}" href="{{ route('admin.sales-boost.settings') }}">تنظیمات و قیمت‌گذاری</a>
    </li>
</ul>
