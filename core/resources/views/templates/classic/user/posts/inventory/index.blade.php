@extends($activeTheme . 'layouts.app')
@section('title', ___('Inventory Management') . ' - ' . $post->title)
@section('header_buttons')
    <a href="{{ route('inventory.report', $post->id) }}" class="button ripple-effect button-sliding-icon margin-left-auto">
        {{ ___('Inventory Report') }}<i class="icon-feather-file-text"></i>
    </a>
    <a href="{{ route('venues.menu', $post->id) }}" class="button ripple-effect button-sliding-icon margin-left-10">
        {{ ___('Menu Management') }}<i class="icon-feather-list"></i>
    </a>
    <a href="javascript:void(0)" class="button ripple-effect button-sliding-icon margin-left-10 add-ingredient">
        {{ ___('Add Ingredient') }}<i class="icon-feather-plus"></i>
    </a>
    @if (count($menuItems) > 0)
        <a href="{{ url()->current() }}/menu/{{ $menuItems->first()->id }}"
            class="button dark ripple-effect margin-left-10">
            {{ ___('Connect Ingredients to Menu') }} <i class="icon-feather-link"></i>
        </a>
    @endif
@endsection
@section('content')
    <div class="mt-5">
        <!-- Menu Ingredients Management Section -->
        <div class="row">
            <div class="col-xl-12">
                <div class="dashboard-box margin-top-0">
                    <div class="headline">
                        <h3><i class="icon-feather-package"></i> {{ ___('Menu Ingredients Management') }}</h3>
                    </div>
                    <div class="content with-padding padding-bottom-10 p-3">
                        <div class="row">
                            <div class="col-xl-12">
                                @if ($menuItems && $menuItems->count() > 0)
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead>
                                                <tr>
                                                    <th>{{ ___('Menu Item') }}</th>
                                                    <th>{{ ___('Category') }}</th>
                                                    <th>{{ ___('Ingredients') }}</th>
                                                    <th>{{ ___('Actions') }}</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($menuItems as $item)
                                                    <tr>
                                                        <td>
                                                            <div class="d-flex align-items-center">
                                                                @if($item->image)
                                                                    <img src="{{ asset('storage/menu/'.$item->image) }}"
                                                                         alt="{{ $item->name }}"
                                                                         class="menu-avatar margin-right-10"
                                                                         style="width: 40px; height: 40px; object-fit: cover;">
                                                                @endif
                                                                <span>{{ $item->name }}</span>
                                                            </div>
                                                        </td>
                                                        <td>{{ $item->category_id }}</td>
                                                        <td>
                                                            @if($item->ingredients && $item->ingredients->count() > 0)
                                                                <span class="badge badge-info">{{ $item->ingredients->count() }} {{ ___('Ingredients') }}</span>
                                                            @else
                                                                <span class="badge badge-warning">{{ ___('No Ingredients') }}</span>
                                                            @endif
                                                        </td>
                                                        <td>
                                                            <a href="{{ route('inventory.manageMenuIngredients', [$post->id, $item->id]) }}"
                                                               class="button ripple-effect btn-sm"
                                                               title="{{ ___('Manage Ingredients') }}"
                                                               data-tippy-placement="top">
                                                                <i class="icon-feather-package margin-left-0"></i>
                                                            </a>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @else
                                    <div class="notification warning">
                                        <p>{{ ___('No menu items found. Please add menu items first.') }}</p>
                                        <a href="{{ route('venues.menu', $post->id) }}" class="button ripple-effect">
                                            {{ ___('Go to Menu Management') }} <i class="icon-feather-arrow-right"></i>
                                        </a>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-xl-12">
                <div class="dashboard-box margin-top-0">
                    <div class="headline">
                        <h3><i class="icon-feather-package"></i> {{ ___('Raw Materials Inventory') }}</h3>
                    </div>
                    <div class="content with-padding padding-bottom-10 p-3">
                        <div class="row">
                            <div class="col-xl-12">
                                @if (count($ingredients) > 0)
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead>
                                                <tr>
                                                    <th>{{ ___('Name') }}</th>
                                                    <th>{{ ___('Description') }}</th>
                                                    <th>{{ ___('Quantity') }}</th>
                                                    <th>{{ ___('Minimum Stock') }}</th>
                                                    <th>{{ ___('Unit') }}</th>
                                                    <th>{{ ___('Status') }}</th>
                                                    <th>{{ ___('Actions') }}</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($ingredients as $ingredient)
                                                    <tr data-id="{{ $ingredient->id }}"
                                                        class="{{ $ingredient->needsRestock() ? 'low-stock' : '' }}">
                                                        <td>{{ $ingredient->name }}</td>
                                                        <td>{{ $ingredient->description }}</td>
                                                        <td>{{ $ingredient->quantity }} {{ $ingredient->unit }}</td>
                                                        <td>{{ $ingredient->minimum_quantity }} {{ $ingredient->unit }}
                                                        </td>
                                                        <td>{{ $ingredient->unit }}</td>
                                                        <td>
                                                            @if ($ingredient->needsRestock())
                                                                <span
                                                                    class="badge badge-danger">{{ ___('Low Stock') }}</span>
                                                            @else
                                                                <span
                                                                    class="badge badge-success">{{ ___('In Stock') }}</span>
                                                            @endif
                                                        </td>
                                                        <td>
                                                            <a href="#" data-id="{{ $ingredient->id }}"
                                                                data-data='{{ json_encode($ingredient) }}'
                                                                class="button green ripple-effect btn-sm restock-ingredient"
                                                                title="{{ ___('Restock') }}" data-tippy-placement="top"><i
                                                                    class="icon-feather-plus-circle margin-left-0"></i></a>
                                                            <a href="#" data-id="{{ $ingredient->id }}"
                                                                data-data='{{ json_encode($ingredient) }}'
                                                                class="button ripple-effect btn-sm edit-ingredient"
                                                                title="{{ ___('Edit') }}" data-tippy-placement="top"><i
                                                                    class="icon-feather-edit margin-left-0"></i></a>
                                                            <a href="#" data-id="{{ $ingredient->id }}"
                                                                class="button red ripple-effect btn-sm delete-ingredient"
                                                                title="{{ ___('Delete') }}" data-tippy-placement="top"><i
                                                                    class="icon-feather-trash-2 margin-left-0"></i></a>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @else
                                    <div class="text-center">
                                        <h4>{{ ___('No ingredients found') }}</h4>
                                        <p>{{ ___('Click "Add Ingredient" button to add your first ingredient.') }}</p>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-xl-12">
                <div class="dashboard-box">
                    <div class="headline">
                        <h3><i class="icon-feather-coffee"></i> {{ ___('Menu Items Inventory') }}</h3>
                    </div>
                    <div class="content with-padding padding-bottom-10 p-3">
                        <div class="row">
                            <div class="col-xl-12">
                                @if (count($menuItems) > 0)
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead>
                                                <tr>
                                                    <th>{{ ___('Name') }}</th>
                                                    <th>{{ ___('Category') }}</th>
                                                    <th>{{ ___('Track Inventory') }}</th>
                                                    <th>{{ ___('Current Stock') }}</th>
                                                    <th>{{ ___('Status') }}</th>
                                                    <th>{{ ___('Actions') }}</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($menuItems as $item)
                                                    <tr data-id="{{ $item->id }}"
                                                        class="{{ $item->isLowStock() ? 'low-stock' : '' }}">
                                                        <td>{{ $item->name }}</td>
                                                        <td>{{ $item->category_id }}</td>
                                                        <td>{{ $item->track_inventory ? ___('Yes') : ___('No') }}</td>
                                                        <td>{{ $item->stock_quantity }}</td>
                                                        <td>
                                                            @if ($item->track_inventory)
                                                                @if ($item->isLowStock())
                                                                    <span
                                                                        class="badge badge-warning">{{ ___('Low Stock') }}</span>
                                                                @elseif($item->stock_quantity <= 0)
                                                                    <span
                                                                        class="badge badge-danger">{{ ___('Out of Stock') }}</span>
                                                                @else
                                                                    <span
                                                                        class="badge badge-success">{{ ___('In Stock') }}</span>
                                                                @endif
                                                            @else
                                                                <span
                                                                    class="badge badge-info">{{ ___('Not Tracked') }}</span>
                                                            @endif
                                                        </td>
                                                        <td>
                                                            @if ($item->track_inventory)
                                                                <a href="#" data-id="{{ $item->id }}"
                                                                    data-data='{{ json_encode($item) }}'
                                                                    class="button green ripple-effect btn-sm restock-menu"
                                                                    title="{{ ___('Update Stock') }}"
                                                                    data-tippy-placement="top"><i
                                                                        class="icon-feather-refresh-cw margin-left-0"></i></a>
                                                            @endif
                                                            <a href="/restaurant/{{ $post->id }}/inventory/menu/{{ $item->id }}"
                                                                class="button blue ripple-effect btn-sm"
                                                                title="{{ ___('Connect Ingredients') }}"
                                                                data-tippy-placement="top"><i
                                                                    class="icon-feather-link margin-left-0"></i></a>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @else
                                    <div class="text-center">
                                        <h4>{{ ___('No menu items found') }}</h4>
                                        <p>{{ ___('Go to Menu Management to add menu items first.') }}</p>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Ingredient Popup -->
    <div id="add-ingredient-dialog" class="zoom-anim-dialog mfp-hide dialog-with-tabs">
        <div class="sign-in-form">
            <ul class="popup-tabs-nav">
                <li><a>{{ ___('Add Ingredient') }}</a></li>
            </ul>
            <div class="popup-tabs-container">
                <form id="add-ingredient-form" method="post" action="{{ route('inventory.addIngredient', $post->id) }}">
                    @csrf
                    <div class="popup-tab-content">
                        <div class="submit-field">
                            <label for="name">{{ ___('Name') }}</label>
                            <input name="name" type="text" class="with-border" placeholder="{{ ___('Name') }}"
                                required>
                        </div>
                        <div class="submit-field">
                            <label for="description">{{ ___('Description') }}</label>
                            <textarea name="description" rows="2" class="with-border" placeholder="{{ ___('Description') }}"></textarea>
                        </div>
                        <div class="submit-field">
                            <label for="quantity">{{ ___('Initial Quantity') }}</label>
                            <input name="quantity" type="number" min="0" step="1" class="with-border"
                                placeholder="{{ ___('Initial Quantity') }}" required>
                        </div>
                        <div class="submit-field">
                            <label for="minimum_quantity">{{ ___('Minimum Stock Quantity') }}</label>
                            <input name="minimum_quantity" type="number" min="0" step="1"
                                class="with-border" placeholder="{{ ___('Minimum Stock Quantity') }}" required>
                        </div>
                        <div class="submit-field">
                            <label for="unit">{{ ___('Unit') }}</label>
                            <select name="unit" class="with-border" required>
                                <option value="">{{ ___('Select Unit') }}</option>
                                <option value="g">{{ ___('Gram (g)') }}</option>
                                <option value="kg">{{ ___('Kilogram (kg)') }}</option>
                                <option value="ml">{{ ___('Milliliter (ml)') }}</option>
                                <option value="L">{{ ___('Liter (l)') }}</option>
                                <option value="pcs">{{ ___('Piece (pcs)') }}</option>
                                <option value="pkg">{{ ___('Package (pkg)') }}</option>
                                <option value="bottle">{{ ___('Bottle') }}</option>
                                <option value="box">{{ ___('Box') }}</option>
                                <option value="tbsp">{{ ___('Tablespoon (tbsp)') }}</option>
                                <option value="tsp">{{ ___('Teaspoon (tsp)') }}</option>
                            </select>
                        </div>
                        <button class="button full-width button-sliding-icon ripple-effect" type="submit">
                            {{ ___('Add') }} <i class="icon-material-outline-arrow-right-alt"></i>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <!-- Add Ingredient Popup / End -->

    <!-- Edit Ingredient Popup -->
    <div id="edit-ingredient-dialog" class="zoom-anim-dialog mfp-hide dialog-with-tabs">
        <div class="sign-in-form">
            <ul class="popup-tabs-nav">
                <li><a>{{ ___('Edit Ingredient') }}</a></li>
            </ul>
            <div class="popup-tabs-container">
                <form id="edit-ingredient-form" method="post"
                    action="{{ route('inventory.updateIngredient', $post->id) }}">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="id">
                    <div class="popup-tab-content">
                        <div class="submit-field">
                            <label for="name">{{ ___('Name') }}</label>
                            <input name="name" type="text" class="with-border" placeholder="{{ ___('Name') }}"
                                required>
                        </div>
                        <div class="submit-field">
                            <label for="description">{{ ___('Description') }}</label>
                            <textarea name="description" rows="2" class="with-border" placeholder="{{ ___('Description') }}"></textarea>
                        </div>
                        <div class="submit-field">
                            <label for="quantity">{{ ___('Current Quantity') }}</label>
                            <input name="quantity" type="number" min="0" step="1" class="with-border"
                                placeholder="{{ ___('Current Quantity') }}" required>
                        </div>
                        <div class="submit-field">
                            <label for="minimum_quantity">{{ ___('Minimum Stock Quantity') }}</label>
                            <input name="minimum_quantity" type="number" min="0" step="1"
                                class="with-border" placeholder="{{ ___('Minimum Stock Quantity') }}" required>
                        </div>
                        <div class="submit-field">
                            <label for="unit">{{ ___('Unit') }}</label>
                            <select name="unit" class="with-border" required>
                                <option value="">{{ ___('Select Unit') }}</option>
                                <option value="g">{{ ___('Gram (g)') }}</option>
                                <option value="kg">{{ ___('Kilogram (kg)') }}</option>
                                <option value="ml">{{ ___('Milliliter (ml)') }}</option>
                                <option value="L">{{ ___('Liter (l)') }}</option>
                                <option value="pcs">{{ ___('Piece (pcs)') }}</option>
                                <option value="pkg">{{ ___('Package (pkg)') }}</option>
                                <option value="bottle">{{ ___('Bottle') }}</option>
                                <option value="box">{{ ___('Box') }}</option>
                                <option value="tbsp">{{ ___('Tablespoon (tbsp)') }}</option>
                                <option value="tsp">{{ ___('Teaspoon (tsp)') }}</option>
                            </select>
                        </div>
                        <button class="button full-width button-sliding-icon ripple-effect" type="submit">
                            {{ ___('Update') }} <i class="icon-material-outline-arrow-right-alt"></i>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <!-- Edit Ingredient Popup / End -->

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
                            <p><strong>{{ ___('Current Stock') }}: </strong><span class="ingredient-quantity"></span>
                                <span class="ingredient-unit"></span>
                            </p>
                            <p><strong>{{ ___('Minimum Stock') }}: </strong><span class="ingredient-minimum"></span>
                                <span class="ingredient-unit"></span>
                            </p>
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
        .low-stock {
            background-color: #fff8dd;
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

        .badge-info {
            color: #fff;
            background-color: #17a2b8;
        }
    </style>
@endpush

@push('scripts_vendor')
    <script>
        (function($) {
            "use strict";

            // Add Ingredient
            $('.add-ingredient').on('click', function(e) {
                e.preventDefault();

                $('#add-ingredient-form').trigger('reset');

                $.magnificPopup.open({
                    items: {
                        src: '#add-ingredient-dialog',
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

            // Edit Ingredient
            $('.edit-ingredient').on('click', function(e) {
                e.preventDefault();
                e.stopPropagation();

                let data = $(this).data('data');

                let $edit_ingredient_form = $('#edit-ingredient-form');
                $edit_ingredient_form.find('[name="id"]').val(data.id);
                $edit_ingredient_form.find('[name="name"]').val(data.name);
                $edit_ingredient_form.find('[name="description"]').val(data.description);
                $edit_ingredient_form.find('[name="quantity"]').val(data.quantity);
                $edit_ingredient_form.find('[name="minimum_quantity"]').val(data.minimum_quantity);
                $edit_ingredient_form.find('[name="unit"]').val(data.unit);

                $.magnificPopup.open({
                    items: {
                        src: '#edit-ingredient-dialog',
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

            $('#add-ingredient-form').on('submit', formSubmit);
            $('#edit-ingredient-form').on('submit', formSubmit);
            $('#restock-ingredient-form').on('submit', formSubmit);
            $('#update-menu-stock-form').on('submit', formSubmit);

            // Delete Ingredient
            $('.delete-ingredient').on('click', function(e) {
                e.preventDefault();
                e.stopPropagation();

                let id = $(this).data('id'),
                    $this = $(this);

                if (confirm("{{ ___('Are you sure you want to delete this ingredient?') }}")) {
                    $this.addClass('button-progress').prop('disabled', true);
                    $.ajax({
                        type: "DELETE",
                        url: "{{ route('inventory.deleteIngredient', $post->id) }}",
                        data: {
                            id: id,
                            _token: "{{ csrf_token() }}"
                        },
                        dataType: 'json',
                        success: function(response) {
                            $this.removeClass('button-progress').prop('disabled', false);
                            if (response.success) {
                                $this.closest('tr').slideUp();
                                quick_alert(response.message);
                            } else {
                                quick_alert(response.message, 'error');
                            }
                        },
                        error: function(xhr) {
                            $this.removeClass('button-progress').prop('disabled', false);
                            quick_alert("{{ ___('An error occurred. Please try again.') }}",
                                'error');
                        }
                    });
                }
            });

        })(jQuery);
    </script>
@endpush

@push('scripts')
    <script>
        $(function() {
            // Add Ingredient Modal
            $('.add-ingredient').magnificPopup({
                type: 'inline',
                preloader: false,
                focus: '#name',
                midClick: true,
                removalDelay: 300,
                mainClass: 'my-mfp-zoom-in'
            });

            // Edit Ingredient Modal
            $('.edit-ingredient').on('click', function(e) {
                e.preventDefault();
                const id = $(this).data('id');
                const data = $(this).data('data');

                // Fill in the form with the ingredient data
                const form = $('#edit-ingredient-form');
                form.find('input[name="id"]').val(id);
                form.find('input[name="name"]').val(data.name);
                form.find('textarea[name="description"]').val(data.description);
                form.find('input[name="quantity"]').val(data.quantity);
                form.find('input[name="minimum_quantity"]').val(data.minimum_quantity);

                // Select the correct unit option
                form.find('select[name="unit"] option').each(function() {
                    if ($(this).val() === data.unit) {
                        $(this).prop('selected', true);
                    }
                });

                $.magnificPopup.open({
                    items: {
                        src: '#edit-ingredient-dialog',
                        type: 'inline'
                    },
                    preloader: false,
                    focus: '#name',
                    midClick: true,
                    removalDelay: 300,
                    mainClass: 'my-mfp-zoom-in'
                });
            });

            // Restock Ingredient Modal
            $('.restock-ingredient').on('click', function(e) {
                e.preventDefault();
                const id = $(this).data('id');
                const data = $(this).data('data');

                // Fill in the form with the ingredient data
                const form = $('#restock-ingredient-form');
                form.find('input[name="id"]').val(id);
                form.find('.ingredient-name').text(data.name);
                form.find('.ingredient-quantity').text(data.quantity);
                form.find('.ingredient-minimum').text(data.minimum_quantity);
                form.find('.ingredient-unit').text(data.unit);

                $.magnificPopup.open({
                    items: {
                        src: '#restock-ingredient-dialog',
                        type: 'inline'
                    },
                    preloader: false,
                    focus: 'input[name="quantity"]',
                    midClick: true,
                    removalDelay: 300,
                    mainClass: 'my-mfp-zoom-in'
                });
            });

            // Delete Ingredient
            $('.delete-ingredient').on('click', function(e) {
                e.preventDefault();
                const id = $(this).data('id');

                if (confirm("{{ ___('Are you sure you want to delete this ingredient?') }}")) {
                    $.ajax({
                        url: "{{ route('inventory.deleteIngredient', $post->id) }}",
                        type: 'DELETE',
                        data: {
                            id: id,
                            _token: "{{ csrf_token() }}"
                        },
                        success: function(response) {
                            if (response.success) {
                                location.reload();
                            } else {
                                alert(response.message);
                            }
                        },
                        error: function() {
                            alert("{{ ___('An error occurred. Please try again.') }}");
                        }
                    });
                }
            });

            // Restock Menu Item Modal
            $('.restock-menu').on('click', function(e) {
                e.preventDefault();
                const id = $(this).data('id');
                const data = $(this).data('data');

                // Show a prompt to get the new stock quantity
                const newStock = prompt("{{ ___('Enter new stock quantity for') }} " + data.name + ":",
                    data.stock_quantity);

                if (newStock !== null) {
                    $.ajax({
                        url: "{{ route('inventory.updateMenuStock', $post->id) }}",
                        type: 'POST',
                        data: {
                            id: id,
                            stock_quantity: newStock,
                            _token: "{{ csrf_token() }}"
                        },
                        success: function(response) {
                            if (response.success) {
                                location.reload();
                            } else {
                                alert(response.message);
                            }
                        },
                        error: function() {
                            alert("{{ ___('An error occurred. Please try again.') }}");
                        }
                    });
                }
            });
        });
    </script>
@endpush
