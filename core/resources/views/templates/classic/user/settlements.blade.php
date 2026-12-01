@extends($activeTheme . 'layouts.app')
@section('title', ___('settlements'))
@section('content')

    <div class="dashboard-box margin-top-0">
        <a style="color: var(--theme-color-1)" href="{{ route('settlements.create') }}">
            <div class="headline mb-3">
                <h3 class="btn with-border"
                    style="color: var(--theme-color-1);font-family: vazir;margin:0;border:1px solid var(--theme-color-1);">
                    درخواست تسویه حساب
                </h3>
            </div>
        </a>

        <div class="container" style="font-family: vazir;">
            @if (count($restaurants) > 1)
                <h4 class="vazir mt-3">انتخاب مجموعه :</h3>
                    <div class="btn-group bootstrap-select with-border mb-4">
                        <button type="button" class="btn dropdown-toggle btn-default" data-toggle="dropdown">
                            <span class="filter-option pull-left" id="user-lang">{{ ___('Restaurant') }} :
                                {{ $current_restaurant->title }}</span>&nbsp;
                            <span class="caret"></span>
                        </button>
                        <div class="dropdown-menu scrollable-menu open">
                            <ul class="dropdown-menu inner">
                                @foreach ($restaurants as $restaurant)
                                    <li>
                                        <a
                                            href="{{ route('settlements') }}?restaurant_id={{ $restaurant->id }}">{{ $restaurant->title }}</a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
            @endif

            <div class="notification notice " style="padding-right: 30px;">
                برای احراز هویت با شما تماس میگیریم.
            </div>
            <div class="fun-facts-container">

                <div class="fun-fact" data-fun-fact-color="rgb(30 66 187 / 63%)" style="background: rgb(54 104 198 / 15%);">
                    <div class="fun-fact-text">
                        <span>موجودی کیف پول در {{ $current_restaurant->title }}:</span>
                        <h4>{{ number_format($walletAmount ?? 0) }} تومان</h4>
                    </div>
                    <div class="fun-fact-icon" style="background-color: rgba(30, 66, 187, 0.07);"><i
                            class="menu-icon tf-icons bx bx-wallet"></i></div>
                </div>

                <div class="fun-fact" data-fun-fact-color="#ff9800" style="background: rgb(255 152 0 / 15%);">
                    <div class="fun-fact-text">
                        <span>مبالغ در انتظار تایید:</span>
                        <h4>{{ number_format($pendingAmount ?? 0) }} تومان</h4>
                    </div>
                    <div class="fun-fact-icon" style="background-color: rgba(54, 189, 120, 0.07);">
                        <i class="icon-feather-loader"></i>
                    </div>
                </div>
            </div>


            <table class="table table-striped mb-5">
                <thead>
                    <tr>
                        <th>شناسه</th>
                        <th>مجموعه</th>
                        <th>مبلغ (تومان)</th>
                        <th>وضعیت</th>
                        <th>تاریخ</th>
                        <th>جزئیات</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($settlements as $settlement)
                        <tr>
                            <td style="font-family: pelak !important">{{ $settlement->id }}</td>
                            <td>
                                {{ $restaurantNames[$settlement->post_id] ?? 'نامشخص' }}
                            </td>
                            <td class="" style="font-family: pelak !important">
                                {{ number_format($settlement->amount) }}
                            </td>
                            <td>
                                @if ($settlement->status == 'pending')
                                    ⏳ در انتظار تایید
                                @elseif($settlement->status == 'approved')
                                    ✅ تایید شده
                                @else
                                    ❌ رد شده
                                @endif
                            </td>
                            <td style="font-family: pelak">
                                {{ \Morilog\Jalali\Jalalian::fromCarbon(\Carbon\Carbon::parse($settlement->created_at))->format('d/ m /Y , H:i:s') }}
                            </td>

                            </td>

                            @if ($settlement->status == 'pending')
                                <td>
                                    <form action="{{ route('settlement.destroy', $settlement->id) }}" method="POST"
                                        onsubmit="return confirm('آیا مطمئن هستید که می‌خواهید این درخواست را حذف کنید؟');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm">
                                            <i class="tf-icons bx bx-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            @endif
                            <td>-</td>

                        </tr>
                    @endforeach
                </tbody>
            </table>
            {{ $settlements->links() }}

        </div>
    </div>

@endsection
