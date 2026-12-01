@extends($activeTheme . 'layouts.app')
@section('title', ___('Inventory Report') . ' - ' . $post->title)
@section('header_buttons')
    <a href="{{ count($lowStockMenuItems) > 0 ? route('inventory.manageMenuIngredients', [$post->id, $lowStockMenuItems->first()->id]) : '#' }}"
       class="button ripple-effect {{ count($lowStockMenuItems) == 0 ? 'disabled' : '' }}">
        {{ ___('Connect Ingredients to Menu') }} <i class="icon-feather-link"></i>
    </a>
    <a href="{{ route('inventory.index', $post->id) }}" class="button ripple-effect button-sliding-icon margin-left-auto">
        {{ ___('Back to Inventory') }}<i class="icon-feather-arrow-left"></i>
    </a>
@endsection
@section('content')
    <div class="mt-5">
        <!-- نمایش اطلاعات کلی -->
        <div class="row">
            <div class="col-xl-12">
                <div class="dashboard-box margin-top-0">
                    <div class="headline">
                        <h3><i class="icon-feather-bar-chart-2"></i> {{ ___('Inventory Status Overview') }}</h3>
                    </div>
                    <div class="content with-padding padding-bottom-10 p-3">
                        <div class="row mb-4">
                            <div class="col-12 col-md-4 mb-3 mb-md-4">
                                <div class="card shadow-sm h-100">
                                    <div class="card-body text-center   ">
                                        <span class="icon-box mb-3">
                                            <i class="icon-feather-package" style="font-size: 2.5rem; color: #3498db;"></i>
                                        </span>
                                        <h3 class="fw-bold mb-0">{{ $post->ingredients()->count() }}</h3>
                                        <p class="text-muted">{{ ___('Total Ingredients') }}</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-12 col-md-4 mb-3 mb-md-4">
                                <div class="card shadow-sm h-100">
                                    <div class="card-body text-center">
                                        <span class="icon-box mb-3">
                                            <i class="icon-feather-alert-triangle"
                                                style="font-size: 2.5rem; color: #f39c12;"></i>
                                        </span>
                                        <h3 class="fw-bold mb-0">{{ $lowStockIngredients->count() }}</h3>
                                        <p class="text-muted">{{ ___('Low Stock Ingredients') }}</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-12 col-md-4 mb-3 mb-md-4">
                                <div class="card shadow-sm h-100">
                                    <div class="card-body text-center">
                                        <span class="icon-box mb-3">
                                            <i class="icon-feather-bar-chart-2"
                                                style="font-size: 2.5rem; color: #2ecc71;"></i>
                                        </span>
                                        <h3 class="fw-bold mb-0">{{ $lowStockMenuItems->count() }}</h3>
                                        <p class="text-muted">{{ ___('Low Stock Menu Items') }}</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- مواد اولیه با موجودی کم -->
        <div class="row">
            <div class="col-xl-12">
                <div class="dashboard-box">
                    <div class="headline">
                        <h3><i class="icon-feather-alert-circle"></i> {{ ___('Low Stock Ingredients') }}</h3>
                    </div>
                    <div class="content with-padding padding-bottom-10 p-3">
                        <div class="row">
                            <div class="col-xl-12">
                                @if (count($lowStockIngredients) > 0)
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead>
                                                <tr>
                                                    <th>{{ ___('Name') }}</th>
                                                    <th>{{ ___('Current Stock') }}</th>
                                                    <th>{{ ___('Minimum Required') }}</th>
                                                    <th>{{ ___('Unit') }}</th>
                                                    <th>{{ ___('Status') }}</th>
                                                    <th>{{ ___('Actions') }}</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($lowStockIngredients as $ingredient)
                                                    <tr
                                                        class="{{ $ingredient->quantity == 0 ? 'out-of-stock' : 'low-stock' }}">
                                                        <td>{{ $ingredient->name }}</td>
                                                        <td>{{ $ingredient->quantity }}</td>
                                                        <td>{{ $ingredient->minimum_quantity }}</td>
                                                        <td>{{ $ingredient->unit }}</td>
                                                        <td>
                                                            @if ($ingredient->quantity == 0)
                                                                <span
                                                                    class="badge badge-danger">{{ ___('Out of Stock') }}</span>
                                                            @else
                                                                <span
                                                                    class="badge badge-warning">{{ ___('Low Stock') }}</span>
                                                            @endif
                                                        </td>
                                                        <td>
                                                            <a href="#" data-id="{{ $ingredient->id }}"
                                                                data-data='{{ json_encode($ingredient) }}'
                                                                class="button green ripple-effect btn-sm restock-ingredient"
                                                                data-tippy-placement="top" title="{{ ___('Restock') }}"><i
                                                                    class="icon-feather-plus-circle margin-left-0"></i></a>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @else
                                    <div class="notification success">
                                        <p>{{ ___('Great! All ingredients have sufficient stock.') }}</p>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- محصولات منو با موجودی کم -->
        <div class="row">
            <div class="col-xl-12">
                <div class="dashboard-box">
                    <div class="headline">
                        <h3><i class="icon-feather-alert-circle"></i> {{ ___('Low Stock Menu Items') }}</h3>
                        <div>
                            <a href="{{ route('inventory.index', $post->id) . '#menu-items' }}" class="button ripple-effect">
                                {{ ___('View All Items') }} <i class="icon-feather-list"></i>
                            </a>
                            @if(count($lowStockMenuItems) > 0)
                            <a href="{{ route('inventory.manageMenuIngredients', [$post->id, $lowStockMenuItems->first()->id]) }}" class="button dark ripple-effect">
                                {{ ___('Connect Ingredients') }} <i class="icon-feather-link"></i>
                            </a>
                            @endif
                        </div>
                    </div>
                    <div class="content with-padding padding-bottom-10 p-3">
                        <div class="row">
                            <div class="col-xl-12">
                                @if (count($lowStockMenuItems) > 0)
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead>
                                                <tr>
                                                    <th>{{ ___('Name') }}</th>
                                                    <th>{{ ___('Current Stock') }}</th>
                                                    <th>{{ ___('Alert Threshold') }}</th>
                                                    <th>{{ ___('Status') }}</th>
                                                    <th>{{ ___('Actions') }}</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($lowStockMenuItems as $item)
                                                    <tr
                                                        class="{{ $item->stock_quantity == 0 ? 'out-of-stock' : 'low-stock' }}">
                                                        <td>{{ $item->name }}</td>
                                                        <td>{{ $item->stock_quantity }}</td>
                                                        <td>{{ $item->restock_alert_quantity }}</td>
                                                        <td>
                                                            @if ($item->stock_quantity == 0)
                                                                <span
                                                                    class="badge badge-danger">{{ ___('Out of Stock') }}</span>
                                                            @else
                                                                <span
                                                                    class="badge badge-warning">{{ ___('Low Stock') }}</span>
                                                            @endif
                                                        </td>
                                                        <td>
                                                            <a href="#" data-id="{{ $item->id }}"
                                                                data-data='{{ json_encode($item) }}'
                                                                class="button green ripple-effect btn-sm restock-menu"
                                                                data-tippy-placement="top"
                                                                title="{{ ___('Update Stock') }}"><i
                                                                    class="icon-feather-refresh-cw margin-left-0"></i></a>
                                                            <a href="{{ route('inventory.manageMenuIngredients', [$post->id, $item->id]) }}"
                                                                class="button ripple-effect btn-sm"
                                                                data-tippy-placement="top"
                                                                title="{{ ___('Manage Ingredients') }}"><i
                                                                    class="icon-feather-package margin-left-0"></i></a>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @else
                                    <div class="notification success">
                                        <p>{{ ___('Great! All menu items have sufficient stock.') }}</p>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Restock Ingredient Popup -->
    <div id="restock-ingredient-dialog" class="zoom-anim-dialog mfp-hide dialog-with-tabs">
        <div class="sign-in-form">
            <ul class="popup-tabs-nav">
                <li><a>{{ ___('Restock Ingredient') }}</a></li>
            </ul>
            <div class="popup-tabs-container">
                <form id="restock-ingredient-form" method="post"
                    action="{{ route('inventory.restockIngredient', $post->id) }}">
                    @csrf
                    <input type="hidden" name="id">
                    <div class="popup-tab-content">
                        <div class="ingredient-details margin-bottom-20">
                            <p><strong>{{ ___('Name') }}: </strong><span class="ingredient-name"></span></p>
                            <p><strong>{{ ___('Current Stock') }}: </strong><span class="ingredient-quantity"></span> <span
                                    class="ingredient-unit"></span></p>
                            <p><strong>{{ ___('Minimum Stock') }}: </strong><span class="ingredient-minimum"></span> <span
                                    class="ingredient-unit"></span></p>
                        </div>
                        <div class="submit-field">
                            <label for="quantity">{{ ___('Quantity to Add') }}</label>
                            <input name="quantity" type="number" min="1" step="1" class="with-border"
                                placeholder="{{ ___('Quantity to Add') }}" required>
                        </div>
                        <button class="button full-width button-sliding-icon ripple-effect" type="submit">
                            {{ ___('Restock') }} <i class="icon-material-outline-arrow-right-alt"></i>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <!-- Restock Ingredient Popup / End -->

    <!-- Update Menu Stock Popup -->
    <div id="update-menu-stock-dialog" class="zoom-anim-dialog mfp-hide dialog-with-tabs">
        <div class="sign-in-form">
            <ul class="popup-tabs-nav">
                <li><a>{{ ___('Update Menu Stock') }}</a></li>
            </ul>
            <div class="popup-tabs-container">
                <form id="update-menu-stock-form" method="post"
                    action="{{ route('inventory.updateMenuStock', $post->id) }}">
                    @csrf
                    <input type="hidden" name="id">
                    <div class="popup-tab-content">
                        <div class="menu-details margin-bottom-20">
                            <p><strong>{{ ___('Item') }}: </strong><span class="menu-name"></span></p>
                            <p><strong>{{ ___('Current Stock') }}: </strong><span class="menu-stock"></span></p>
                        </div>
                        <div class="submit-field">
                            <label for="stock_quantity">{{ ___('New Stock Quantity') }}</label>
                            <input name="stock_quantity" type="number" min="0" step="1"
                                class="with-border" placeholder="{{ ___('New Stock Quantity') }}" required>
                        </div>
                        <button class="button full-width button-sliding-icon ripple-effect" type="submit">
                            {{ ___('Update') }} <i class="icon-material-outline-arrow-right-alt"></i>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <!-- Update Menu Stock Popup / End -->
@endsection

@push('styles')
    <style>
        @media (max-width: 767px) {
            .card-body {
                border-radius: 0;
            }
        }

        .low-stock {
            background-color: #fff8dd;
        }

        .out-of-stock {
            background-color: #ffebee;
        }

        .badge {
            display: inline-block;
            padding: 0.25em 0.6em;
            font-size: 75%;
            font-weight: 700;
            line-height: 1;
            text-align: center;
            white-space: nowrap;
            vertical-align: baseline;
            border-radius: 0.25rem;
        }

        .badge-success {
            color: #fff;
            background-color: #28a745;
        }

        .badge-warning {
            color: #212529;
            background-color: #ffc107;
        }

        .badge-danger {
            color: #fff;
            background-color: #dc3545;
        }

        .fun-fact {
            background-color: #fff;
            border-radius: 4px;
            padding: 25px 40px;
            margin-bottom: 15px;
            display: flex;
            flex-wrap: wrap;
            height: 100%;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.08);
        }

        .fun-fact-icon {
            font-size: 38px;
            width: 50px;
            display: inline-block;
            color: #666;
            text-align: center;
        }

        .fun-fact-text {
            padding-left: 20px;
            flex: 1;
        }

        .fun-fact-text span {
            color: #888;
            font-size: 14px;
            margin-bottom: 7px;
            line-height: 22px;
            display: block;
        }

        .fun-fact-text h4 {
            font-size: 22px;
            color: #333;
            margin-bottom: 0;
            font-weight: 600;
        }
    </style>
@endpush

@push('scripts_vendor')
    <script>
        (function($) {
            "use strict";

            // Restock Ingredient
            $('.restock-ingredient').on('click', function(e) {
                e.preventDefault();
                e.stopPropagation();

                let data = $(this).data('data');

                let $restock_ingredient_form = $('#restock-ingredient-form');
                $restock_ingredient_form.find('[name="id"]').val(data.id);
                $restock_ingredient_form.find('.ingredient-name').text(data.name);
                $restock_ingredient_form.find('.ingredient-quantity').text(data.quantity);
                $restock_ingredient_form.find('.ingredient-minimum').text(data.minimum_quantity);
                $restock_ingredient_form.find('.ingredient-unit').text(data.unit);

                $.magnificPopup.open({
                    items: {
                        src: '#restock-ingredient-dialog',
                        type: 'inline',
                        fixedContentPos: false,
                        fixedBgPos: true,
                        overflowY: 'auto',
                        closeBtnInside: true,
                        preloader: false,
                        midClick: true,
                        removalDelay: 300,
                        mainClass: 'my-mfp-zoom-in'
                    }
                });
            });

            // Update Menu Stock
            $('.restock-menu').on('click', function(e) {
                e.preventDefault();
                e.stopPropagation();

                let data = $(this).data('data');

                let $update_menu_stock_form = $('#update-menu-stock-form');
                $update_menu_stock_form.find('[name="id"]').val(data.id);
                $update_menu_stock_form.find('.menu-name').text(data.name);
                $update_menu_stock_form.find('.menu-stock').text(data.stock_quantity);
                $update_menu_stock_form.find('[name="stock_quantity"]').val(data.stock_quantity);

                $.magnificPopup.open({
                    items: {
                        src: '#update-menu-stock-dialog',
                        type: 'inline',
                        fixedContentPos: false,
                        fixedBgPos: true,
                        overflowY: 'auto',
                        closeBtnInside: true,
                        preloader: false,
                        midClick: true,
                        removalDelay: 300,
                        mainClass: 'my-mfp-zoom-in'
                    }
                });
            });

            // Form Submit handler
            let formSubmit = function(e) {
                e.preventDefault();

                let $form = $(this);
                $form.find('button').addClass('button-progress').prop('disabled', true);
                $.ajax({
                    type: $form.attr('method'),
                    url: $form.attr('action'),
                    data: $form.serialize(),
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            quick_alert(response.message);
                            location.reload();
                        } else {
                            quick_alert(response.message, 'error');
                        }
                        $form.find('button').removeClass('button-progress').prop('disabled', false);
                    },
                    error: function(xhr) {
                        let errors = xhr.responseJSON.errors;
                        let errorMessage = '';
                        for (let field in errors) {
                            errorMessage += errors[field][0] + '<br>';
                        }
                        quick_alert(errorMessage, 'error');
                        $form.find('button').removeClass('button-progress').prop('disabled', false);
                    }
                });
                return false;
            };

            $('#restock-ingredient-form').on('submit', formSubmit);
            $('#update-menu-stock-form').on('submit', formSubmit);

        })(jQuery);
    </script>
@endpush
