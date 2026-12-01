@extends('admin.layouts.main')
@section('title', 'موفقیت مشتری — ' . $restaurant->title)

@section('header_buttons')
    <div class="d-flex align-items-center gap-2 flex-wrap">
        <form method="get" action="{{ route('admin.customer-success.show', $restaurant->id) }}" class="d-flex align-items-center gap-2">
            <input type="date" name="date" value="{{ $date }}" class="form-control">
            <button type="submit" class="btn btn-outline-secondary">برو</button>
        </form>
        <a href="{{ route('admin.customer-success.export', ['post' => $restaurant->id, 'date' => $date]) }}" class="btn btn-primary">دانلود بسته AI</a>
        <form method="post" action="{{ route('admin.customer-success.rebuild', $restaurant->id) }}">
            @csrf
            <input type="hidden" name="date" value="{{ $date }}">
            <button type="submit" class="btn btn-outline-primary">بازسازی</button>
        </form>
        <a href="{{ route('admin.customer-success.index', ['date' => $date]) }}" class="btn btn-text">بازگشت</a>
    </div>
@endsection

@section('content')
@php
    $sales = $payload['sales'] ?? [];
    $today = $sales['today'] ?? ['revenue' => 0, 'orders' => 0, 'aov' => 0];
    $quality = data_get($payload, 'meta.data_quality', []);
    $glossary = data_get($payload, 'meta.glossary', []);
    $confidence = $quality['confidence'] ?? '—';
@endphp

@if(!empty($payload['brief_fa']))
<div class="quick-card card mb-3">
    <div class="card-body">
        <h5 class="mb-2">خلاصه روز</h5>
        <p class="text-muted small mb-2">متن ساخته‌شده از همان اعداد گزارش؛ حدس مدل نیست.</p>
        <p class="mb-0">{{ $payload['brief_fa'] }}</p>
    </div>
</div>
@endif

@if($confidence !== 'high' && $confidence !== '—')
<div class="alert alert-warning">
    کیفیت قیمت قفل‌شده {{ $quality['orders_with_captured_price_pct'] ?? '—' }}٪ است ({{ $confidence }}).
    {{ $quality['meaning_fa'] ?? 'بعضی خطوط ممکن است با قیمت امروز منو بازسازی شده باشند.' }}
</div>
@endif

@if(!empty($glossary))
<div class="quick-card card mb-3">
    <div class="card-body">
        <h5 class="mb-2">این گزارش یعنی چه</h5>
        <p class="text-muted small mb-2">معنی اعداد ثابت است تا پشتیبان و AI یک حرف بزنند.</p>
        <ul class="mb-0 small">
            <li><strong>درآمد:</strong> {{ $glossary['revenue'] }}</li>
            <li><strong>میانگین سبد:</strong> {{ $glossary['aov'] }}</li>
            <li><strong>روند ۷روز:</strong> {{ $glossary['wow_pct'] }}</li>
            <li><strong>ستاره / کم‌فروش:</strong> {{ $glossary['star'] }} {{ $glossary['weak'] }}</li>
        </ul>
    </div>
</div>
@endif

@if(!empty($payload['alerts']))
<div class="quick-card card mb-3">
    <div class="card-body">
        <h5 class="mb-2">هشدارها</h5>
        <p class="text-muted small">مواردی که باید قبل از پیشنهاد کمپین دیده شوند.</p>
        <ul class="mb-0">
            @foreach($payload['alerts'] as $alert)
                <li>{{ $alert['message'] ?? '' }}</li>
            @endforeach
        </ul>
    </div>
</div>
@endif

<div class="quick-card card mb-3">
    <div class="card-body">
        <h5 class="mb-1">فروش پرداخت‌شده</h5>
        <p class="text-muted small">{{ $today['meaning_fa'] ?? 'فقط سفارش‌های پرداخت‌شده؛ لغو و unpaid داخل درآمد نیستند.' }}</p>
        <div class="table-responsive">
            <table class="table mb-0">
                <tr>
                    <th>درآمد امروز</th>
                    <td>{{ number_format((float) ($today['revenue'] ?? 0)) }}</td>
                    <th>تعداد سفارش</th>
                    <td>{{ $today['orders'] ?? 0 }}</td>
                    <th>میانگین سبد</th>
                    <td>{{ number_format((float) ($today['aov'] ?? 0)) }}</td>
                </tr>
                <tr>
                    <th>آیتم فروخته‌شده</th>
                    <td>{{ $today['items_sold'] ?? '—' }}</td>
                    <th>آیتم در هر سفارش</th>
                    <td>{{ $today['items_per_order'] ?? '—' }}</td>
                    <th>ساعت اوج امروز</th>
                    <td>
                        @php $peak = $sales['peak_hour_today'] ?? null; @endphp
                        {{ isset($peak['hour']) && $peak['hour'] !== null ? sprintf('%02d:00 (%d سفارش)', $peak['hour'], $peak['orders'] ?? 0) : '—' }}
                    </td>
                </tr>
                <tr>
                    <th>درآمد ۷روز</th>
                    <td>{{ number_format((float) data_get($sales, 'd7.revenue', 0)) }}</td>
                    <th>روند هفته</th>
                    <td>
                        @php $wow = data_get($sales, 'wow_pct'); @endphp
                        {{ $wow === null ? '—' : $wow.'٪' }}
                    </td>
                    <th>کیفیت snapshot</th>
                    <td>{{ $quality['orders_with_captured_price_pct'] ?? '—' }}٪ ({{ $confidence }})</td>
                </tr>
            </table>
        </div>
        @if(!empty($sales['wow_meaning_fa']))
            <p class="small text-muted mt-2 mb-0">{{ $sales['wow_meaning_fa'] }}</p>
        @endif
        @if(!empty($sales['operational_today']))
            <p class="small text-muted mt-2 mb-0">
                زمینه عملیاتی امروز — لغو: {{ $sales['operational_today']['cancelled'] ?? 0 }}،
                پرداخت‌نشده: {{ $sales['operational_today']['unpaid'] ?? 0 }}.
                {{ $sales['operational_today']['meaning_fa'] ?? '' }}
            </p>
        @endif
    </div>
</div>

<div class="quick-card card mb-3">
    <div class="card-body">
        <h5 class="mb-1">ستاره‌ها</h5>
        <p class="text-muted small">{{ data_get($payload, 'items.stars_meaning_fa', 'پرفروش‌ترین آیتم‌های ۷روز از نظر درآمد پرداخت‌شده.') }}</p>
        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>آیتم</th>
                        <th>دسته</th>
                        <th>امروز</th>
                        <th>تعداد ۷روز</th>
                        <th>درآمد ۷روز</th>
                        <th>سهم</th>
                        <th>روند</th>
                        <th>یعنی چه</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse(data_get($payload, 'items.stars', []) as $item)
                        <tr>
                            <td>{{ $item['name'] }}</td>
                            <td>{{ $item['category_name'] ?? '—' }}</td>
                            <td>{{ $item['qty_today'] ?? '—' }}</td>
                            <td>{{ $item['qty_d7'] }}</td>
                            <td>{{ number_format((float) $item['revenue_d7']) }}</td>
                            <td>{{ $item['share_of_d7_revenue_pct'] ?? '—' }}٪</td>
                            <td>{{ $item['wow_pct'] === null ? '—' : $item['wow_pct'].'٪' }}</td>
                            <td class="small">{{ $item['flag_meaning_fa'] ?? '' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8">داده‌ای نیست.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="quick-card card mb-3">
    <div class="card-body">
        <h5 class="mb-1">کم‌فروش / افت</h5>
        <p class="text-muted small">{{ data_get($payload, 'items.weak_meaning_fa', 'آیتم‌هایی با فروش پایین یا افت نسبت به هفته قبل.') }}</p>
        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>آیتم</th>
                        <th>۷روز</th>
                        <th>۳۰روز</th>
                        <th>سهم</th>
                        <th>روند</th>
                        <th>یعنی چه</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse(data_get($payload, 'items.weak', []) as $item)
                        <tr>
                            <td>{{ $item['name'] }}</td>
                            <td>{{ $item['qty_d7'] }}</td>
                            <td>{{ $item['qty_d30'] }}</td>
                            <td>{{ $item['share_of_d7_revenue_pct'] ?? '—' }}٪</td>
                            <td>{{ $item['wow_pct'] === null ? '—' : $item['wow_pct'].'٪' }}</td>
                            <td class="small">{{ $item['flag_meaning_fa'] ?? '' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6">داده‌ای نیست.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@if(!empty(data_get($payload, 'items.pairs')))
<div class="quick-card card mb-3">
    <div class="card-body">
        <h5 class="mb-1">هم‌خرید</h5>
        <p class="text-muted small">{{ data_get($payload, 'items.pairs_meaning_fa', 'دو آیتم که در یک سفارش پرداخت‌شده با هم آمده‌اند.') }}</p>
        <ul class="mb-0">
            @foreach(data_get($payload, 'items.pairs', []) as $pair)
                <li>
                    {{ $pair['name_a'] }} + {{ $pair['name_b'] }}
                    ({{ $pair['count'] }} سبد
                    @if(isset($pair['basket_share_pct']))
                        ، {{ $pair['basket_share_pct'] }}٪ سفارش‌های ۷روز
                    @endif)
                    @if(!empty($pair['meaning_fa']))
                        <span class="text-muted small"> — {{ $pair['meaning_fa'] }}</span>
                    @endif
                </li>
            @endforeach
        </ul>
    </div>
</div>
@endif

@if(!empty(data_get($payload, 'items.catalog_context')))
<div class="quick-card card mb-3">
    <div class="card-body">
        <h5 class="mb-1">در منو هست، ۳۰روز فروخته نشده</h5>
        <p class="text-muted small">{{ data_get($payload, 'items.catalog_context_meaning_fa', '') }}</p>
        <ul class="mb-0">
            @foreach(data_get($payload, 'items.catalog_context', []) as $dead)
                <li>{{ $dead['name'] }}@if(!empty($dead['category_name'])) — {{ $dead['category_name'] }}@endif</li>
            @endforeach
        </ul>
    </div>
</div>
@endif

<div class="quick-card card mb-3">
    <div class="card-body">
        <h5 class="mb-1">فرصت‌ها</h5>
        <p class="text-muted small">پیشنهاد کاندید با دلیل عددی. پشتیبان باید اجرا را ثبت کند تا هفته بعد قابل سنجش باشد.</p>
        @forelse(data_get($payload, 'opportunities', []) as $opportunity)
            <div class="border-bottom pb-3 mb-3">
                <strong>{{ $opportunity['title_fa'] ?? $opportunity['item_name'] }}</strong>
                @if(isset($opportunity['priority']))
                    <span class="small text-muted">اولویت {{ $opportunity['priority'] }} · {{ $opportunity['evidence_strength'] ?? '' }} · نمونه {{ $opportunity['sample_size'] ?? '—' }}</span>
                @endif
                @if(!empty($opportunity['type_meaning_fa']))
                    <div class="small text-muted mt-1">یعنی چه: {{ $opportunity['type_meaning_fa'] }}</div>
                @endif
                <div class="mt-1">چرا: {{ $opportunity['why_fa'] ?? $opportunity['evidence'] ?? '' }}</div>
                <div class="mt-1">اقدام: {{ $opportunity['what_to_do_fa'] ?? $opportunity['action'] ?? '' }}</div>
                <div class="small mt-1">معیار ۷روز: {{ $opportunity['how_to_measure_fa'] ?? $opportunity['success_metric_7d'] ?? '' }}</div>
                @if(!empty($opportunity['do_not_fa']) || !empty($opportunity['risk']))
                    <div class="small text-danger mt-1">نکنید: {{ $opportunity['do_not_fa'] ?? $opportunity['risk'] }}</div>
                @endif
                <form method="post" action="{{ route('admin.customer-success.actions.store', $restaurant->id) }}" class="mt-2 d-flex flex-wrap gap-2 align-items-end">
                    @csrf
                    <input type="hidden" name="insight_date" value="{{ $date }}">
                    <input type="hidden" name="opportunity_id" value="{{ $opportunity['id'] }}">
                    <input type="hidden" name="item_id" value="{{ $opportunity['item_id'] }}">
                    <input type="hidden" name="hypothesis" value="{{ $opportunity['what_to_do_fa'] ?? $opportunity['action'] ?? '' }}">
                    <input type="hidden" name="channel" value="manual">
                    <select name="status" class="form-select form-select-sm" style="width:auto">
                        <option value="executed">اجرا شد</option>
                        <option value="accepted">پذیرفته</option>
                        <option value="skipped">رد شد</option>
                    </select>
                    <button type="submit" class="btn btn-sm btn-primary">ثبت اقدام</button>
                </form>
            </div>
        @empty
            <p class="mb-0">فرصتی ساخته نشد.</p>
        @endforelse
    </div>
</div>

<div class="quick-card card mb-3">
    <div class="card-body">
        <h5 class="mb-1">مشتری</h5>
        <p class="text-muted small mb-2">
            {{ data_get($payload, 'customers.new_meaning_fa', 'جدید: اولین خرید پرداخت‌شده در روز گزارش.') }}
            {{ data_get($payload, 'customers.at_risk_meaning_fa', '') }}
        </p>
        <p class="mb-1">جدید امروز: {{ data_get($payload, 'customers.new', 0) }} — بازگشتی: {{ data_get($payload, 'customers.returning', 0) }}</p>
        @if(!empty(data_get($payload, 'customers.at_risk')))
            <table class="table table-sm">
                <thead>
                    <tr><th>شناسه</th><th>۴ رقم آخر</th><th>روز از آخرین خرید</th><th>فاصله مورد انتظار</th><th>خرج تقریبی</th></tr>
                </thead>
                <tbody>
                    @foreach(data_get($payload, 'customers.at_risk', []) as $risk)
                        <tr>
                            <td>{{ $risk['id'] }}</td>
                            <td>{{ $risk['phone_tail'] ?? '—' }}</td>
                            <td>{{ $risk['last_visit_days'] }}</td>
                            <td>{{ $risk['expected_visit_interval_days'] ?? '—' }}</td>
                            <td>{{ number_format((float) ($risk['lifetime_spend'] ?? 0)) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
        @if(!empty(data_get($payload, 'customers.segments')))
            <p class="small text-muted mb-0">
                منظم: {{ data_get($payload, 'customers.segments.regular', '—') }}،
                خفته: {{ data_get($payload, 'customers.segments.dormant', '—') }}،
                تکرار امروز: {{ data_get($payload, 'customers.retention.repeat_rate_today_pct') ?? '—' }}٪
            </p>
        @endif
    </div>
</div>

@if(!empty($payload['signals']))
<div class="quick-card card mb-3">
    <div class="card-body">
        <h5 class="mb-1">سیگنال‌های قطعی</h5>
        <p class="text-muted small">از موتور تحلیل ساخته شده‌اند، نه از مدل زبانی.</p>
        <ul class="mb-0 small">
            @foreach($payload['signals'] as $signal)
                <li>
                    {{ $signal['type'] ?? '' }}
                    @if(!empty($signal['evidence']['name'])) — {{ $signal['evidence']['name'] }}@endif
                    (نمونه {{ $signal['sample_size'] ?? 0 }}، {{ $signal['confidence'] ?? '' }})
                </li>
            @endforeach
        </ul>
    </div>
</div>
@endif

@if(!empty($payload['unavailable_metrics']))
<div class="quick-card card mb-3">
    <div class="card-body">
        <h5 class="mb-1">آنچه فعلاً نمی‌دانیم</h5>
        <ul class="mb-0 small">
            @foreach($payload['unavailable_metrics'] as $missing)
                <li>{{ $missing['reason'] ?? '' }} — {{ implode(', ', $missing['missing_fields'] ?? []) }}</li>
            @endforeach
        </ul>
    </div>
</div>
@endif

<div class="quick-card card">
    <div class="card-body">
        <h5 class="mb-1">اقدام‌های قبلی</h5>
        <p class="text-muted small">اگر اجرا شده باشد، بعد از ۷روز نتیجه قبل/بعد روی همان آیتم پر می‌شود.</p>
        <table class="table table-striped">
            <thead>
                <tr>
                    <th>تاریخ</th>
                    <th>فرضیه</th>
                    <th>وضعیت</th>
                    <th>نتیجه</th>
                </tr>
            </thead>
            <tbody>
                @forelse($actions as $action)
                    <tr>
                        <td>{{ $action->insight_date?->toDateString() }}</td>
                        <td>{{ $action->hypothesis }}</td>
                        <td>{{ $action->status }}</td>
                        <td>
                            @if($action->result_json)
                                قبل: {{ number_format((float) data_get($action->result_json, 'before_7d.revenue', 0)) }}
                                → بعد: {{ number_format((float) data_get($action->result_json, 'after_7d.revenue', 0)) }}
                            @else
                                —
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4">اقدامی ثبت نشده.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts_at_top')
<script>
    var QuickMenu = {"page": "customer-success"};
</script>
@endpush
