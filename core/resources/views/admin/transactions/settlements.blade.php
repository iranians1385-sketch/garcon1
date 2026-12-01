@extends('admin.layouts.main')
@section('title', ___('Settlements'))
@section('content')
    <div class="container">
        <h2 class="mb-4">درخواست‌های تسویه حساب</h2>

        <table class="table table-striped">
            <thead>
                <tr>
                    <th>شناسه</th>
                    <th>کاربر</th>
                    <th>مبلغ (تومان)</th>
                    <th>وضعیت</th>
                    <th>تاریخ</th>
                    <th>عملیات</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($settlements as $settlement)
                    <tr>
                        <td>{{ $settlement->id }}</td>
                        <td>{{ $settlement->user->name ?? 'نامشخص' }}</td>
                        <td>{{ number_format($settlement->amount) }}</td>
                        <td>
                            @if ($settlement->status == 'pending')
                                ⏳ در انتظار تایید
                            @elseif($settlement->status == 'approved')
                                ✅ تایید شده
                            @else
                                ❌ رد شده
                            @endif
                        </td>
                        <td>{{ \Morilog\Jalali\Jalalian::fromCarbon($settlement->created_at)->format('Y/m/d - H:i') }}</td>
                        <td>
                            @if ($settlement->status == 'pending')
                                <form action="{{ route('admin.transactions.approve', $settlement->id) }}" method="POST"
                                    style="display: inline;">
                                    @csrf
                                    <button type="submit" class="btn btn-success btn-sm">✅ تایید</button>
                                </form>

                                <form action="{{ route('admin.transactions.reject', $settlement->id) }}" method="POST"
                                    style="display: inline;">
                                    @csrf
                                    <button type="submit" class="btn btn-danger btn-sm">❌ رد</button>
                                </form>
                            @else
                                -
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        {{ $settlements->links() }}
    </div>
@endsection
