@extends($activeTheme . 'layouts.app')
@section('title', ___('Inventory Management'))

@section('content')
<div class="container-fluid p-4">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title">{{ ___('Select a Restaurant') }}</h5>
                </div>
                <div class="card-body" style="margin-top: 0rem;border: none;">
                    <div class="row">
                        @foreach($restaurants as $restaurant)
                            <div class="col-md-4 mb-4">
                                <div class="card h-100">
                                    <div class="card-body d-flex flex-column">
                                        <h5 class="card-title">{{ $restaurant->title }}</h5>
                                        @if(!empty($restaurant->cover_image) && $restaurant->cover_image != 'default.png')
                                            <img src="{{ asset('storage/restaurant/logo/' . $restaurant->main_image) }}"
                                                class="img-fluid rounded mb-3" alt="{{ $restaurant->title }}">
                                        @endif
                                        <p class="card-text">{{ $restaurant->description }}</p>
                                        <a href="{{ route('inventory.index', $restaurant->id) }}"
                                           class="btn btn-primary mt-auto">
                                            {{ ___('Manage Inventory') }}
                                        </a>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
