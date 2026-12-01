@extends($activeTheme . 'layouts.app')
@section('title', ___('settlements'))
@section('content')
    <div class="container">
        <h2 class="titleCenter">ثبت درخواست تسویه حساب</h2>

        @if (session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif

        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        @if(count($restaurants) > 1)
            <div class="btn-group bootstrap-select with-border mb-4">
                <button type="button" class="btn dropdown-toggle btn-default" data-toggle="dropdown">
                    <span class="filter-option pull-left" id="user-lang">
                        {{___('Restaurant')}} : {{ $current_restaurant ? $current_restaurant->title : 'انتخاب مجموعه' }}
                    </span>&nbsp;
                    <span class="caret"></span>
                </button>
                <div class="dropdown-menu scrollable-menu open">
                    <ul class="dropdown-menu inner">
                        @foreach($restaurants as $restaurant)
                            <li>
                                <a href="{{ route('settlements.create') }}?restaurant_id={{ $restaurant->id }}">{{ $restaurant->title }}</a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        @if($current_restaurant)
            <div class="card mb-4">
                <div class="card-body">
                    <h5>اطلاعات : {{ $current_restaurant->title }}</h5>
                    <p class="pelak">موجودی کیف پول: {{ number_format($current_restaurant->wallet ?? 0) }} ریال</p>
                </div>
            </div>

            <form action="{{ route('settlements.store') }}" method="POST">
                @csrf
                <input type="hidden" name="restaurant_id" value="{{ $current_restaurant->id }}">

                <div class="mb-3">
                    <label for="amount" class="form-label">مبلغ تسویه (ریال)</label>
                    <input type="number" class="form-control" id="amount" name="amount" required min="10000">
                </div>
                <button type="submit" class="btn btn-primary">ثبت درخواست</button>
            </form>
        @elseif(count($restaurants) == 0)
            <div class="alert alert-warning">
                شما هیچ مجموعهی ندارید. لطفا ابتدا یک مجموعه ایجاد کنید.
            </div>
        @else
            <div class="alert alert-info">
                لطفا یک مجموعه را از لیست بالا انتخاب کنید.
            </div>
        @endif
    </div>
@endsection
