@extends('admin.layouts.main')
@section('title', 'موفقیت مشتری')

@section('header_buttons')
    <form method="get" action="{{ route('admin.customer-success.index') }}" class="d-flex align-items-center gap-2">
        <input type="date" name="date" value="{{ $date }}" class="form-control">
        <button type="submit" class="btn btn-primary">نمایش</button>
    </form>
@endsection

@section('content')
<div class="quick-card card">
    <div class="card-body">
        <p class="text-muted mb-3">گزارش روزانه فقط سفارش پرداخت‌شده. درآمد کیف‌پول نیست. برای دیدن معنی اعداد وارد جزئیات شوید. بسته‌های قدیمی با «بازسازی» به نسخه جدید می‌رسند.</p>
        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>مجموعه</th>
                        <th>درآمد روز</th>
                        <th>فرصت‌ها</th>
                        <th>هشدار</th>
                        <th>کیفیت داده</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $row)
                        <tr>
                            <td>{{ $row['restaurant']->title }}</td>
                            <td>{{ $row['package'] ? number_format((float) $row['revenue']) : '—' }}</td>
                            <td>{{ $row['package'] ? $row['opportunities'] : '—' }}</td>
                            <td>
                                @if($row['alerts'] > 0)
                                    <span class="badge bg-danger">{{ $row['alerts'] }}</span>
                                @elseif($row['package'])
                                    —
                                @else
                                    ساخته نشده
                                @endif
                            </td>
                            <td>{{ $row['confidence'] }}</td>
                            <td>
                                <a href="{{ route('admin.customer-success.show', ['post' => $row['restaurant']->id, 'date' => $date]) }}" class="btn btn-sm btn-outline-primary">جزئیات</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center">مجموعه‌ای ثبت نشده.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts_at_top')
<script>
    var QuickMenu = {"page": "customer-success"};
</script>
@endpush
