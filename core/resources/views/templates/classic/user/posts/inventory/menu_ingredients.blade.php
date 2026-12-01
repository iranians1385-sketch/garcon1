@extends($activeTheme.'layouts.app')
@section('title', ___('Manage Menu Ingredients').' - '.$menu->name)
@section('header_buttons')
    <a href="{{ route('inventory.index', $post->id) }}" class="button ripple-effect button-sliding-icon margin-left-auto">
        {{___('Back to Inventory')}}<i class="icon-feather-arrow-left"></i>
    </a>
@endsection
@section('content')
    <div class="margin-top-0">
        <div class="row">
            <div class="col-xl-12">
                <div class="dashboard-box margin-top-0">
                    <div class="headline">
                        <h3><i class="icon-feather-coffee"></i> {{___('Menu Item Information')}}</h3>
                    </div>
                    <div class="content with-padding padding-bottom-10 p-3">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="menu-details">
                                    <p><strong>{{___('Name')}}: </strong>{{ $menu->name }}</p>
                                    <p><strong>{{___('Description')}}: </strong>{{ $menu->description ?: ___('No description') }}</p>
                                    <p><strong>{{___('Price')}}: </strong>{{ $menu->price }}</p>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="menu-image text-right">
                                    <img src="{{ asset('storage/menu/' . ($menu->image ?: 'default.png')) }}" alt="{{ $menu->name }}" style="max-height: 150px; max-width: 100%;">
                                </div>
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
                        <h3><i class="icon-feather-package"></i> {{___('Inventory Settings')}}</h3>
                    </div>
                    <div class="content with-padding padding-bottom-10 p-3">
                        <form id="menu-inventory-form" method="post" action="{{ route('inventory.updateMenuIngredients', [$post->id, $menu->id]) }}">
                            @csrf
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="submit-field">
                                        <label class="switch padding-left-40">
                                            <input name="track_inventory" value="1" type="checkbox" {{ $menu->track_inventory ? 'checked' : '' }} id="track-inventory-checkbox">
                                            <span class="switch-button"></span> {{___('Track Inventory for this item')}}
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <div id="inventory-settings" class="{{ $menu->track_inventory ? '' : 'hidden' }}">
                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="submit-field">
                                            <label for="stock_quantity">{{___('Current Stock Quantity')}}</label>
                                            <input name="stock_quantity" type="number" min="0" class="with-border" value="{{ $menu->stock_quantity }}" required>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="submit-field">
                                            <label for="restock_alert_quantity">{{___('Low Stock Alert Threshold')}}</label>
                                            <input name="restock_alert_quantity" type="number" min="0" class="with-border" value="{{ $menu->restock_alert_quantity }}" required>
                                            <small>{{___('You will be alerted when stock falls below this number')}}</small>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="submit-field">
                                            <label class="switch padding-left-40 margin-top-35">
                                                <input name="disable_when_out_of_stock" value="1" type="checkbox" {{ $menu->disable_when_out_of_stock ? 'checked' : '' }}>
                                                <span class="switch-button"></span> {{___('Disable when out of stock')}}
                                            </label>
                                        </div>
                                    </div>
                                </div>

                                <div class="dashboard-box">
                                    <div class="headline">
                                        <h3><i class="icon-feather-list"></i> {{___('Required Ingredients')}}</h3>
                                    </div>
                                    <div class="content with-padding padding-bottom-10 p-3">
                                        @if(count($ingredients) > 0)
                                            <div class="ingredients-container">
                                                <div class="row ingredients-header">
                                                    <div class="col-md-5">
                                                        <strong>{{___('Ingredient')}}</strong>
                                                    </div>
                                                    <div class="col-md-3">
                                                        <strong>{{___('Quantity Used Per Item')}}</strong>
                                                    </div>
                                                    <div class="col-md-3">
                                                        <strong>{{___('Available Stock')}}</strong>
                                                    </div>
                                                    <div class="col-md-1">
                                                        <a href="#" class="add-ingredient-row button green ripple-effect btn-sm" title="{{ ___('Add Ingredient') }}"><i class="icon-feather-plus margin-left-0"></i></a>
                                                    </div>
                                                </div>
                                                <div class="ingredient-rows">
                                                    @if($menu->ingredients->count() > 0)
                                                        @foreach($menu->ingredients as $menuIngredient)
                                                            <div class="row ingredient-row margin-top-10">
                                                                <div class="col-md-5">
                                                                    <select name="ingredient_ids[]" class="with-border selectpicker ingredient-select" data-container="body" required>
                                                                        <option value="">{{___('Select Ingredient')}}</option>
                                                                        @foreach($ingredients as $ingredient)
                                                                            <option value="{{ $ingredient->id }}"
                                                                                data-unit="{{ $ingredient->unit }}"
                                                                                data-quantity="{{ $ingredient->quantity }}"
                                                                                data-min="{{ $ingredient->minimum_quantity }}"
                                                                                {{ $ingredient->id == $menuIngredient->id ? 'selected' : '' }}>
                                                                                {{ $ingredient->name }} ({{ $ingredient->quantity }} {{ $ingredient->unit }} available)
                                                                            </option>
                                                                        @endforeach
                                                                    </select>
                                                                </div>
                                                                <div class="col-md-3">
                                                                    <div class="input-with-icon">
                                                                        <input name="quantities[]" type="number" min="0.1" step="0.1" class="with-border quantity-input" value="{{ $menuIngredient->pivot->quantity_used }}" required>
                                                                        <i class="ingredient-unit">{{ $menuIngredient->unit }}</i>
                                                                    </div>
                                                                </div>
                                                                <div class="col-md-3">
                                                                    <span class="available-quantity">{{ $menuIngredient->quantity }} {{ $menuIngredient->unit }}</span>
                                                                    <div class="max-items-info">
                                                                        <small>{{___('Can make')}} <span class="max-items">{{ floor($menuIngredient->quantity / $menuIngredient->pivot->quantity_used) }}</span> {{___('items')}}</small>
                                                                    </div>
                                                                </div>
                                                                <div class="col-md-1">
                                                                    <a href="#" class="remove-ingredient-row button red ripple-effect btn-sm" title="{{ ___('Remove') }}"><i class="icon-feather-trash-2 margin-left-0"></i></a>
                                                                </div>
                                                            </div>
                                                        @endforeach
                                                    @else
                                                        <div class="row ingredient-row margin-top-10">
                                                            <div class="col-md-5">
                                                                <select name="ingredient_ids[]" class="with-border selectpicker" data-container="body" required>
                                                                    <option value="">{{___('Select Ingredient')}}</option>
                                                                    @foreach($ingredients as $ingredient)
                                                                        <option value="{{ $ingredient->id }}" data-unit="{{ $ingredient->unit }}" data-quantity="{{ $ingredient->quantity }}">
                                                                            {{ $ingredient->name }}
                                                                        </option>
                                                                    @endforeach
                                                                </select>
                                                            </div>
                                                            <div class="col-md-3">
                                                                <div class="input-with-icon">
                                                                    <input name="quantities[]" type="number" min="1" class="with-border" value="1" required>
                                                                    <i class="ingredient-unit"></i>
                                                                </div>
                                                            </div>
                                                            <div class="col-md-3">
                                                                <span class="available-quantity"></span>
                                                            </div>
                                                            <div class="col-md-1">
                                                                <a href="#" class="remove-ingredient-row button red ripple-effect btn-sm" title="{{ ___('Remove') }}"><i class="icon-feather-trash-2 margin-left-0"></i></a>
                                                            </div>
                                                        </div>
                                                    @endif
                                                </div>
                                            </div>
                                        @else
                                            <div class="notification warning">
                                                <p>{{___('No ingredients found. Please add ingredients first in the inventory management section.')}}</p>
                                                <a href="{{ route('inventory.index', $post->id) }}" class="button ripple-effect">{{___('Go to Inventory Management')}}</a>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <div class="row margin-top-30">
                                <div class="col-md-12">
                                    <button class="button button-sliding-icon ripple-effect" type="submit">
                                        {{___('Save Changes')}} <i class="icon-material-outline-arrow-right-alt"></i>
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('styles')
<style>
    .hidden {
        display: none;
    }
    .ingredient-row {
        align-items: center;
        padding: 10px 0;
        border-bottom: 1px solid #eee;
    }
    .input-with-icon {
        position: relative;
    }
    .input-with-icon input {
        padding-right: 40px;
    }
    .input-with-icon i {
        position: absolute;
        right: 15px;
        top: 50%;
        transform: translateY(-50%);
        color: #666;
    }
    .available-quantity {
        display: block;
        padding: 5px 0;
        font-weight: 500;
    }
    .max-items-info {
        margin-top: 5px;
    }
    .low-stock .available-quantity,
    .low-stock .max-items {
        color: #ff9800;
    }
    .out-of-stock .available-quantity,
    .out-of-stock .max-items {
        color: #f44336;
    }
</style>
@endpush

@push('scripts')
<script>
(function ($) {
    "use strict";

    // Function to calculate max items
    function calculateMaxItems(row) {
        const selectedOption = row.find('select[name="ingredient_ids[]"] option:selected');
        const quantityInput = row.find('input[name="quantities[]"]');
        const maxItemsSpan = row.find('.max-items');

        if (selectedOption.val() && quantityInput.val() > 0) {
            const availableQuantity = parseFloat(selectedOption.data('quantity'));
            const requiredQuantity = parseFloat(quantityInput.val());
            const maxItems = Math.floor(availableQuantity / requiredQuantity);

            maxItemsSpan.text(maxItems);

            // Visual feedback on stock levels
            if (maxItems <= 0) {
                row.addClass('out-of-stock').removeClass('low-stock');
            } else if (maxItems <= 5) {
                row.addClass('low-stock').removeClass('out-of-stock');
            } else {
                row.removeClass('low-stock out-of-stock');
            }
        } else {
            maxItemsSpan.text('0');
        }
    }

    // Track inventory checkbox toggle
    $('#track-inventory-checkbox').on('change', function() {
        if ($(this).is(':checked')) {
            $('#inventory-settings').removeClass('hidden');
        } else {
            $('#inventory-settings').addClass('hidden');
        }
    });

    // Handle ingredient selection
    $(document).on('change', 'select[name="ingredient_ids[]"]', function() {
        const selectedOption = $(this).find('option:selected');
        const row = $(this).closest('.ingredient-row');
        const unit = selectedOption.data('unit');
        const quantity = selectedOption.data('quantity');

        row.find('.ingredient-unit').text(unit);
        row.find('.available-quantity').text(quantity + ' ' + unit);

        // Calculate max items
        calculateMaxItems(row);
    });

    // Handle quantity input changes
    $(document).on('input', 'input[name="quantities[]"]', function() {
        calculateMaxItems($(this).closest('.ingredient-row'));
    });

    // Add new ingredient row
    $('.add-ingredient-row').on('click', function(e) {
        e.preventDefault();

        const template = `
            <div class="row ingredient-row margin-top-10">
                <div class="col-md-5">
                    <select name="ingredient_ids[]" class="with-border selectpicker ingredient-select" data-container="body" required>
                        <option value="">{{___('Select Ingredient')}}</option>
                        @foreach($ingredients as $ingredient)
                            <option value="{{ $ingredient->id }}"
                                data-unit="{{ $ingredient->unit }}"
                                data-quantity="{{ $ingredient->quantity }}"
                                data-min="{{ $ingredient->minimum_quantity }}">
                                {{ $ingredient->name }} ({{ $ingredient->quantity }} {{ $ingredient->unit }} available)
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <div class="input-with-icon">
                        <input name="quantities[]" type="number" min="0.1" step="0.1" class="with-border quantity-input" value="1" required>
                        <i class="ingredient-unit"></i>
                    </div>
                </div>
                <div class="col-md-3">
                    <span class="available-quantity"></span>
                    <div class="max-items-info">
                        <small>{{___('Can make')}} <span class="max-items">0</span> {{___('items')}}</small>
                    </div>
                </div>
                <div class="col-md-1">
                    <a href="#" class="remove-ingredient-row button red ripple-effect btn-sm" title="{{ ___('Remove') }}"><i class="icon-feather-trash-2 margin-left-0"></i></a>
                </div>
            </div>
        `;

        $('.ingredient-rows').append(template);
        $('.selectpicker').selectpicker('refresh');
    });

    // Remove ingredient row
    $(document).on('click', '.remove-ingredient-row', function(e) {
        e.preventDefault();

        const rows = $('.ingredient-row').length;
        if (rows > 1) {
            $(this).closest('.ingredient-row').remove();
        } else {
            alert("{{___('You must have at least one ingredient row.')}}");
        }
    });

    // Calculate initial max items for existing rows
    $('.ingredient-row').each(function() {
        calculateMaxItems($(this));
    });

    // Submit form validation
    $('#menu-inventory-form').on('submit', function(e) {
        const trackInventory = $('#track-inventory-checkbox').is(':checked');

        if (trackInventory) {
            const ingredientRows = $('.ingredient-row').length;
            const selectedIngredients = $('select[name="ingredient_ids[]"]').filter(function() {
                return $(this).val() !== '';
            }).length;

            if (ingredientRows > 0 && selectedIngredients === 0) {
                e.preventDefault();
                alert("{{___('Please select at least one ingredient or disable inventory tracking.')}}");
                return false;
            }
        }

        return true;
    });

})(jQuery);
</script>
@endpush
