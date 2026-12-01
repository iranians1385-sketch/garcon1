(function ($) {
    "use strict";

    // remove old localstorage data
    localStorage.setItem('quickqr_order', '[]');

    // enable tooltip
    if (typeof tippy !== 'undefined') {
        tippy('body', {
            target: '[data-tippy-placement]',
            dynamicTitle: true,
            delay: 100,
            arrow: true,
            arrowType: 'sharp',
            size: 'regular',
            duration: 200,
            animation: 'shift-away',
            animateFill: true,
            theme: 'dark',
            distance: 10,
        });
    } else {
        console.warn('Tippy library not loaded. Tooltips disabled.');
    }

    var $menuCustomize = $('#menuCustomize'),
        $view_order_wrapper = $('#view-order-wrapper');

    $(".menu-lightbox").each(function () {
        lightGallery($(this).get(0), {
            selector: '.menu-lightbox-image',
            download: false,
            counter: false
        });
    });

    $(document).ready(function () {
        $("img.lazy-load").lazyload({
            effect: "fadeIn",
            load: function () {
                $(this).removeClass('lazy-load');
            }
        });
    });

    /* PRELOADER */
    $(window).on('load', function () {
        $(".preloading").fadeOut("slow");
    });


    // on category click
    $('.menu-category').on('click', function (e) {
        e.preventDefault();
        $('.menu-category').removeClass("active");
        $(this).addClass("active");

        $('.menu-category-item').hide();
        $('.menu-category-' + $(this).data('catid')).show();

        /* Hack for lazy load */
        $(window).resize();

        $('#sidebarleft').removeClass('active');
        $('.overlay').removeClass('active');
        $('body').removeClass('noscroll');
    });
    $('.menu-category').first().trigger('click');

    $(document).on('click', '.accordion', function (e) {
        /* Hack for lazy load */
        $(window).resize();
    });

    /* Check if the order paid */
    let current_url = new URL(window.location.href);

    if (current_url.searchParams.get('return') == 'success') {
        $('.your-order-content').slideUp();
        $('.order-success-message').slideDown();
        $('#viewOrder').addClass('active');

        current_url.searchParams.delete('return');
    } else {
        $('#sidebarleft').addClass('active');
    }
    $('body').addClass('noscroll');

    $(window).scroll(function () {
        var scroll = $(window).scrollTop();
        if (scroll > 0) {
            $(".bg-header").addClass("active");
        } else {
            $(".bg-header").removeClass("active");
        }
    });

    /* SIDE NAVIGATION */
    $('#dismiss, .overlay').on('click', function () {
        $(this).parents('.sidenav').removeClass('active');
        $('#viewOrder').removeClass('active');
        $('#sidebarleft').removeClass('active');
        $('#call-waiter-box').removeClass('active');
        $('.overlay').removeClass('active');
        $menuCustomize.removeClass('active');
        $('body').removeClass('noscroll');
    });

    $('#sidebarleftbutton').on('click', function () {
        $('.overlay').addClass('active');
        $('body').addClass('noscroll');
        $('#sidebarleft').addClass('active');
    });

    $('#viewOrderBtn').on('click', function () {
        var order_data = JSON.parse(localStorage.getItem('quickqr_order'));
        var $order_items_wrapper = $('.your-order-items'),
            $order_total_selector = $('.your-order-price');

        $('.your-order-content').show();
        $('.order-success-message').hide();

        function generateViewOrder() {
            var order_total = 0;
            $order_items_wrapper.html('');
            for (var i in order_data) {
                if (order_data.hasOwnProperty(i)) {
                    var order = order_data[i],
                        price = Number(order.item_price),
                        quantity = Number(order.quantity),
                        extras = order.extras,
                        extra_total = 0;

                    var $order_tpl = $('<div class="section-menu">' +
                        '<div class="menu-item list">' +
                        '<div class="badge only"><i class="fa fa-circle"></i></div>' +
                        '<div class="menu-content">' +
                        '<div class="menu-detail">' +
                        '<div class="menu-title">' +
                        '<h4></h4>' +
                        '<div class="menu-price"></div>' +
                        '</div>' +
                        '<div class="add-menu">' +
                        '<div class="add-btn add-item-btn">' +
                        '<div class="wrapper h-100">' +
                        '<div class="addition menu-order-quantity-decrease">' +
                        '<i class="icon-feather-minus"></i>' +
                        '</div>' +
                        '<div class="count">' +
                        '<span class="num menu-order-quantity">1</span>' +
                        '</div>' +
                        '<div class="addition menu-order-quantity-increase">' +
                        '<i class="icon-feather-plus"></i>' +
                        '</div>' +
                        '</div>' +
                        '</div>' +
                        '<span class="price menu_price"></span>' +
                        '</div>' +
                        '</div>' +
                        '<div class="menu-extra-wrapper"></div>' +
                        '</div>' +
                        '</div>' +
                        '</div>');

                    var title = order.item_name;

                    var variant_title = '';
                    if (order.variants) {
                        variant_title = getVariantsTitle(order.id, order.variants);
                        variant_title = `<small>(${variant_title})</small>`;
                    }

                    $order_tpl.data('cart_id', i);
                    $order_tpl.find('h4').html(title + ' ' + variant_title);
                    $order_tpl.find('.badge').addClass(TOTAL_MENUS[order.id].type);
                    $order_tpl.find('.menu-price').html(formatPrice(price));
                    $order_tpl.find('.menu-order-quantity').html(quantity);
                    $order_tpl.find('.menu_price').html(formatPrice(price * quantity));

                    for (var j in extras) {
                        if (extras.hasOwnProperty(j)) {
                            var extra = extras[j],
                                extra_price = Number(extra.price);

                            var $extra_tpl = $('<div class="menu-detail">' +
                                '<div class="menu-title">' +
                                '<a href="javascript:void(0)" class="item-extra-delete"><i class="icon-feather-trash-2 m-r-5"></i></a>' +
                                '<h4></h4>' +
                                '</div>' +
                                '<div>' +
                                '<span class="price menu_price"></span>' +
                                '</div>' +
                                '</div>');

                            $extra_tpl.data('extra_cart_id', j);
                            $extra_tpl.find('h4').html(extra.name + ' <span class="menu-price">' + '</span>');
                            $extra_tpl.find('.menu_price').html(formatPrice(extra_price * quantity));

                            var $extra_delete = $extra_tpl.find('.item-extra-delete');
                            $extra_delete.on('click', function () {
                                var cart_key = $(this).closest('.section-menu').data('cart_id');
                                var extra_cart_key = $(this).closest('.menu-detail').data('extra_cart_id');
                                order_data[cart_key]['extras'].splice(extra_cart_key, 1);

                                localStorage.setItem('quickqr_order', JSON.stringify(order_data));
                                generateViewOrder();
                            });

                            extra_total += extra_price;
                            $order_tpl.find('.menu-extra-wrapper').append($extra_tpl);
                        }
                    }
                    var this_item_total = (extra_total + price) * quantity;
                    order_total += this_item_total;

                    $order_tpl.find('.menu-order-quantity-decrease').off().on('click', function (e) {
                        e.stopPropagation();
                        var $item = $(this).closest('.section-menu');
                        var $quantity = $item.find('.menu-order-quantity');
                        var quantity = Number($quantity.text()) - 1;
                        var cart_key = $item.data('cart_id');
                        var $menu_item = $('.section-menu[data-id="' + order_data[cart_key]['id'] + '"]');
                        if (quantity == 0) {
                            order_data.splice(cart_key, 1);
                        } else {
                            $menu_item.find('.menu-order-quantity').text(quantity);
                            order_data[cart_key]['quantity'] = quantity;
                        }

                        localStorage.setItem('quickqr_order', JSON.stringify(order_data));
                        generateViewOrder();
                    });
                    $order_tpl.find('.menu-order-quantity-increase').off().on('click', function (e) {
                        e.stopPropagation();
                        var $item = $(this).closest('.section-menu');
                        var $quantity = $item.find('.menu-order-quantity');
                        var cart_key = $item.data('cart_id');
                        var $menu_item = $('.section-menu[data-id="' + order_data[cart_key]['id'] + '"]');
                        var quantity = Number($quantity.text()) + 1;

                        $menu_item.find('.menu-order-quantity').text(quantity);
                        order_data[cart_key]['quantity'] = quantity;
                        localStorage.setItem('quickqr_order', JSON.stringify(order_data));

                        generateViewOrder();
                    });
                    $order_items_wrapper.append($order_tpl);

                }
            }
            $order_total_selector.html(formatPrice(order_total));
            if (order_total == 0) {
                $('.overlay').trigger('click');
            }
            manageViewOrder();
        }

        generateViewOrder();
        $('#viewOrder').addClass('active');
        $('.overlay').addClass('active');
        $('body').addClass('noscroll');
    });

    // add menu to order
    $(document).on('click', '.add-item-to-order', function (e) {
        e.preventDefault();

        $('#add-order-button').prop('disabled', false);
        var $item = $(this).closest('.section-menu'),
            item_id = $item.data('id'),
            name = $item.data('name'),
            description = $item.data('description'),
            price = $item.data('price'),
            amount = $item.data('amount'),
            order_price = Number(amount),
            extras = TOTAL_MENUS[$item.data('id')].extras || [];

        $menuCustomize.find('h4').html(name);
        $menuCustomize.find('.customize-item-description').html(description);
        $menuCustomize.data('price', amount);
        $('#order-price').html(formatPrice(amount));
        $('#menu-order-quantity').text(1);

        /* Variants */
        var $variant_wrapper = $('#menu-variants');
        $variant_wrapper.html('');
        var variant_options = TOTAL_MENUS[item_id].variant_options || [];

        if (variant_options.length == 0) {
            $variant_wrapper.hide();
        } else {
            $variant_wrapper.show();
        }

        var js_variants = TOTAL_MENUS[item_id].variants || [],
            selected_variant = null,
            all_variants = [],
            available_variant_options = [];

        var hasConfiguredOptionPrices = variant_options.some(function (group) {
            var prices = group.option_prices || [];
            return prices.some(function (value) {
                return value !== null && value !== undefined && Number(value) !== 0;
            });
        });

        var canDeriveOptionPrices = variant_options.some(function (group) {
            return js_variants.some(function (row) {
                var opts = row.options || {};
                var keys = Object.keys(opts);
                return keys.length === 1 && String(keys[0]) === String(group.id);
            });
        });

        /* Additive when deltas exist/can be derived; otherwise fall back to combo rows. */
        var useAdditivePricing = variant_options.length >= 2
            && (hasConfiguredOptionPrices || canDeriveOptionPrices || !js_variants.length);

        /* Variant */
        $.each(js_variants, function (key, item) {
            var variants_key = '';

            $.each(item['options'], function (variant_option_id, variant_option_key) {
                available_variant_options.push(variant_option_id + '-' + variant_option_key);
                variants_key += variant_option_id + '-' + variant_option_key + '-';
            });

            all_variants.push({
                id: item['id'],
                price: item['price'],
                key: variants_key
            });
        });

        function effectiveOptionPrices(group) {
            var stored = group.option_prices || [];
            var hasNonZero = stored.some(function (value) {
                return value !== null && value !== undefined && Number(value) !== 0;
            });
            if (hasNonZero) return stored;

            var options = group.options || [];
            var count = Array.isArray(options) ? options.length : Object.keys(options).length;
            var derived = [];
            var found = false;

            for (var index = 0; index < count; index++) {
                var variant = js_variants.find(function (row) {
                    var opts = row.options || {};
                    var keys = Object.keys(opts);
                    return keys.length === 1
                        && String(keys[0]) === String(group.id)
                        && String(opts[keys[0]]) === String(index);
                });
                if (!variant) {
                    derived[index] = Number(stored[index] ?? 0) || 0;
                    continue;
                }
                found = true;
                var delta = Number(variant.price);
                derived[index] = delta > 0 ? delta : 0;
            }

            return found ? derived : stored;
        }

        function rebuildAdditivePrice() {
            var price = order_price;
            $('input[name^="variant-radio-"]:checked').each(function () {
                var groupId = String($(this).data('option-id'));
                var optionKey = $(this).data('option-key');
                var group = variant_options.find(function (item) {
                    return String(item.id) === groupId;
                });
                if (!group) return;
                var deltas = effectiveOptionPrices(group);
                price += Number(deltas[optionKey] ?? deltas[String(optionKey)] ?? 0) || 0;
            });
            selected_variant = null;
            $menuCustomize.data('price', price);
            $('#add-order-button').prop('disabled', false);
            calculateOrderPrice();
        }

        for (var i in variant_options) {
            if (variant_options.hasOwnProperty(i)) {
                var $options_tpl = $(
                    '<div>' +
                    '<div class="section">' +
                    '<div class="extras-heading">' +
                    '<div class="title"></div>' +
                    '</div>' +
                    '<div class="menu-variant-option">' +
                    /* Variant Radio options will come here */
                    '</div>' +
                    '</div>' +
                    '<div class="line-separate mt-0"></div>' +
                    '</div>');

                $options_tpl.find('.title').html(variant_options[i].title);
                $options_tpl.data('id', variant_options[i].id);

                /* Variant Options */
                $.each(variant_options[i].options, function (key, item) {
                    var radio_key = variant_options[i].id + '-' + key;
                    var optionAllowed = useAdditivePricing || available_variant_options.includes(radio_key);

                    if (optionAllowed) {
                        var $radio_options = $(
                            '<div class="extras menu-extra-item">' +
                            '<label for="checkbox0" class="extra-item-title mb-0"></label>' +
                            '<div class="d-flex align-items-center">' +
                            '<div class="custom-control custom-radio mr-sm-2">' +
                            '<input type="radio" name="variant" class="custom-control-input" id="checkbox0">' +
                            '<label class="custom-control-label" for="checkbox0"></label>' +
                            '</div>' +
                            '</div>' +
                            '</div>'
                        );


                        $radio_options.find('input').attr('id', 'radio-' + radio_key);
                        $radio_options.find('input').attr('value', radio_key);
                        $radio_options.find('input').attr('name', 'variant-radio-' + variant_options[i].id);
                        $radio_options.find('input').data('option-id', variant_options[i].id);
                        $radio_options.find('input').data('option-key', key);
                        $radio_options.find('label').attr('for', 'radio-' + radio_key);
                        $radio_options.find('.extra-item-title').html(item);
                    }

                    $options_tpl.find('.menu-variant-option').append($radio_options);
                });

                $options_tpl.find('.menu-extra-item input').on('click', function () {
                    var $radio = $(this);
                    let selected_element_item_option_id = $radio.data('option-id');
                    let selected_element_item_option_key = $radio.data('option-key');

                    /* Go through all variants */
                    $('input[name^="variant-radio-"]').each(function (key, item_option_element) {
                        var $item_option_element = $(item_option_element);
                        /* Avoid the already selected and the parents */
                        if (
                            (
                                $item_option_element.data('option-id') == selected_element_item_option_id
                                && $item_option_element.data('option-key') == selected_element_item_option_key
                            )
                            ||
                            (
                                selected_element_item_option_id > $item_option_element.data('option-id')
                            )
                        ) {
                            // nothing.
                        } else {

                            /* Deselect radio button */
                            $item_option_element.prop('checked', false);

                        }
                    });

                    if (!useAdditivePricing) {
                        let available_item_options = [];

                        /* Verify all the selected buttons */
                        let selected_potential_item_variant = '';

                        $('input[name^="variant-radio-"]:checked').each(function (key, item) {
                            selected_potential_item_variant += `${item.value}-`;
                        });

                        $.each(js_variants, function (key, item) {
                            let potential_item_variant = '';
                            let triggered = false;

                            $.each(item['options'], function (variant_option_id, variant_option_key) {
                                potential_item_variant += `${variant_option_id}-${variant_option_key}-`;

                                if (
                                    selected_potential_item_variant == potential_item_variant
                                    && selected_element_item_option_id == variant_option_id
                                    && selected_element_item_option_key == variant_option_key
                                ) {
                                    triggered = true;
                                    return;
                                }

                                if (triggered) {
                                    available_item_options.push(`${variant_option_id}-${variant_option_key}`);
                                }

                            });
                        });

                        /* Go through all variants */
                        $('input[name^="variant-radio-"]').each(function (key, item_option_element) {
                            var $item_option_element = $(item_option_element);
                            /* Verify if we can have the element active */
                            if ($item_option_element.data('option-id') > selected_element_item_option_id) {

                                /* Remove the disabled state as it can be potentially used */
                                $item_option_element.prop('disabled', false);
                                $item_option_element.parents('.menu-extra-item').css('opacity', 1);

                                if (!available_item_options.includes($item_option_element.val())) {

                                    /* Disable radio button */
                                    $item_option_element.prop('disabled', true);
                                    $item_option_element.parents('.menu-extra-item').css('opacity', 0.5);

                                }
                            }
                        });
                    }

                    /* Check the clicked input */
                    $radio.prop('checked', true);

                    /* Reset the quantity */
                    $('#menu-order-quantity').val(1);

                    if (useAdditivePricing) {
                        rebuildAdditivePrice();
                        return;
                    }

                    /* Verify all the selected buttons */
                    let potential_item_variant = '';

                    $('input[name^="variant-radio-"]:checked').each(function (key, element) {
                        potential_item_variant += `${element.value}-`;
                    });

                    let found_item_variant = all_variants.find(element => {
                        return element.key == potential_item_variant
                    });

                    /* Display the price in the listing and modify it */
                    if (found_item_variant) {
                        selected_variant = found_item_variant;

                        /* Variant price is an additive delta over base; 0 means add nothing */
                        var variantPrice = Number(found_item_variant.price);
                        var delta = variantPrice > 0 ? variantPrice : 0;
                        $menuCustomize.data('price', order_price + delta);
                        $('#add-order-button').prop('disabled', false);

                        calculateOrderPrice();
                    }

                    /* Make sure the add-to-cart is disabled if a variant is not found */
                    else {
                        selected_variant = null;
                        $menuCustomize.data('price', order_price);
                        $('#add-order-button').prop('disabled', true);

                        calculateOrderPrice();
                    }

                });

                $variant_wrapper.append($options_tpl);
                $variant_wrapper.find('.menu-extra-item input').first().trigger('click');
            }
        }

        /* Extras */
        var $extra_wrapper = $('#customize-extras');
        $extra_wrapper.html('');

        if (extras.length == 0) {
            $('.menu-extra-wrapper').hide();
        } else {
            $('.menu-extra-wrapper').show();
        }

        for (var i in extras) {
            if (extras.hasOwnProperty(i)) {
                var $extra_tpl = $(
                    '<div class="extras menu-extra-item">' +
                    '<span class="extra-item-title"></span>' +
                    '<div class="d-flex align-items-center">' +
                    '<span class="mr-2 extra-item-price"></span>' +
                    '<div class="custom-control custom-checkbox mr-sm-2">' +
                    '<input type="checkbox" class="custom-control-input" id="customControl">' +
                    '<label class="custom-control-label" for="customControl"></label>' +
                    '</div>' +
                    '</div>' +
                    '</div>');

                $extra_tpl.find('.custom-control-input').attr('id', 'checkbox' + extras[i].id);
                $extra_tpl.find('label').attr('for', 'checkbox' + extras[i].id);
                $extra_tpl.find('.extra-item-title').html(extras[i].title);
                $extra_tpl.find('.extra-item-price').html(formatPrice(extras[i].price));
                $extra_tpl.data('price', extras[i].price);
                $extra_tpl.data('id', extras[i].id);

                $extra_tpl.find('.custom-control-input').on('change', function () {
                    $('#menu-order-quantity').text(1);
                    calculateOrderPrice();

                });
                $extra_wrapper.append($extra_tpl);
            }
        }

        $menuCustomize.find('.menu-order-quantity-decrease').off().on('click', function (e) {
            e.stopPropagation();
            var quatity = Number($('#menu-order-quantity').text()) - 1;
            if (quatity == 0) {
                quatity = 1;
            }
            $('#menu-order-quantity').text(quatity);
            calculateOrderPrice();
        });
        $menuCustomize.find('.menu-order-quantity-increase').off().on('click', function (e) {
            e.stopPropagation();
            $('#menu-order-quantity').text(Number($('#menu-order-quantity').text()) + 1);
            calculateOrderPrice();
        });

        $('#add-order-button').off().on('click', function (e) {
            calculateOrderPrice();
            var price = $('#order-price').html();
            var order_data = JSON.parse(localStorage.getItem('quickqr_order'));

            // this order's extras
            var extras = [];
            $('.menu-extra-item').each(function () {
                if ($(this).find('.custom-checkbox .custom-control-input').is(':checked')) {
                    extras.push({
                        'id': $(this).data('id'),
                        'name': $(this).find('.extra-item-title').html(),
                        'price': $(this).data('price')
                    });
                }
            });

            var item = {
                'id': item_id,
                'item_name': name,
                'item_price': $menuCustomize.data('price'),
                'extras': extras,
                'variants': selected_variant ? selected_variant.id : null,
                'quantity': $('#menu-order-quantity').text()
            };
            item['item_key'] = md5(JSON.stringify(item));

            /* Check if we should add it to the cart or update the quantity of an already existing item in the cart */
            let item_already_added = order_data.findIndex(element => element.item_key == item['item_key']);

            if (item_already_added == -1) {
                order_data.push(item);
            } else {
                order_data[item_already_added].quantity++;
            }

            localStorage.setItem('quickqr_order', JSON.stringify(order_data));

            manageViewOrder();
            $('.overlay').trigger('click');
        });


        $menuCustomize.addClass('active');
        $('.overlay').addClass('active');
        $('body').addClass('noscroll');

        manageViewOrder();
    });

    /*
    * Ordering type
    */
    function syncPhoneRequirementForOrderType() {
        var ordering_type = $("#ordering-type").val();
        var $phone = $('input[name="phone-number"]');
        var defaultPlaceholder = $phone.data('placeholder-default') || $phone.attr('placeholder') || '';
        if (!$phone.data('placeholder-default')) {
            $phone.data('placeholder-default', defaultPlaceholder);
        }

        if (ordering_type === 'on-table') {
            $phone.prop('required', false);
            $phone.attr('placeholder', (defaultPlaceholder ? defaultPlaceholder + ' ' : '') + '(اختیاری)');
        } else {
            $phone.prop('required', true);
            $phone.attr('placeholder', defaultPlaceholder);
        }
    }

    $("#ordering-type").on("change", function (e) {
        let ordering_type = $(this).val();
        $('#phone-number-field').slideDown();

        if (ordering_type == 'on-table') {
            $('#table-number-field').slideDown();
            $('#address-field').slideUp();
        } else if (ordering_type == 'takeaway') {
            $('#table-number-field').slideUp();
            $('#address-field').slideUp();
        } else if (ordering_type == 'delivery') {
            $('#table-number-field').slideUp();
            $('#address-field').slideDown();
        }
        syncPhoneRequirementForOrderType();
        /*if($("#pay_via").val() == 'pay_online'){
            $('#phone-number-field').slideDown();
        }*/
    }).trigger('change');

    if ($("#ordering-type").find('option').length == 1) {
        $("#ordering-type").closest('.section').hide();
    }

    /*
    * pay via
    */
    $("#pay_via").on("change", function (e) {
        let pay_via = $(this).val();
        if (pay_via == 'pay_on_counter') {
            $('#submit-order-button').html(LANG_SEND_ORDER);
            /*if($("#ordering-type").val() == 'on-table'){
                $('#phone-number-field').slideUp();
            }*/

        } else if (pay_via == 'pay_online') {
            $('#submit-order-button').html(LANG_PAY_NOW);
            //$('#phone-number-field').slideDown();
        }
    });

    /*
    * Send Order - با تایید و OTP
    */
    var orderFormData = null;
    var orderFormAction = null;
    var otpVerified = false;
    var paymentUrl = null;

    // نمایش مودال تایید سفارش
    function showOrderConfirmationModal(formData, formAction) {
        orderFormData = formData;
        orderFormAction = formAction;
        otpVerified = false;
        paymentUrl = null;

        var order_data = JSON.parse(localStorage.getItem('quickqr_order'));
        var totalPrice = 0;
        var summaryHtml = '<div class="order-summary-item"><strong>آیتم</strong><strong>تعداد</strong></div>';

        for (var i in order_data) {
            if (order_data.hasOwnProperty(i)) {
                var item = order_data[i];
                var itemTotal = parseFloat(item.item_price) * parseInt(item.quantity);
                totalPrice += itemTotal;
                summaryHtml += '<div class="order-summary-item">';
                summaryHtml += '<span>' + item.item_name + '</span>';
                summaryHtml += '<span>' + item.quantity + ' × ' + formatPrice(item.item_price) + '</span>';
                summaryHtml += '</div>';
            }
        }

        summaryHtml += '<div class="order-summary-total">';
        summaryHtml += '<span>جمع کل:</span>';
        summaryHtml += '<span>' + formatPrice(totalPrice) + '</span>';
        summaryHtml += '</div>';

        $('#order-summary-content').html(summaryHtml);
        $('#otp-section').hide();
        $('#otp-code-input').val('');
        $('#otp-error').hide();
        $('#confirm-order-btn').show();
        $('#order-confirmation-modal').addClass('active');
    }

    // بستن مودال تایید
    $('#close-confirmation-modal, #cancel-order-btn').on('click', function() {
        $('#order-confirmation-modal').removeClass('active');
        orderFormData = null;
        orderFormAction = null;
        otpVerified = false;
        $('#confirm-order-btn').show();
        $('#otp-section').hide();
        $('#otp-code-input').val('');
        $('#otp-error').hide();
    });

    // تایید و ادامه: اگر دستگاه trusted باشد بدون OTP؛ وگرنه OTP
    $('#confirm-order-btn').on('click', function() {
        var phoneNumber = ($('input[name="phone-number"]').val() || '').trim();

        if (!phoneNumber) {
            alert('لطفاً شماره همراه را وارد کنید');
            return;
        }
        if (!/^(?:\+?98|0098|0)?9\d{9}$/.test(phoneNumber)) {
            alert('شماره همراه معتبر نیست');
            return;
        }

        var $btn = $(this);
        $btn.prop('disabled', true);

        checkPhoneTrust(function(trust) {
            $btn.prop('disabled', false);
            if (trust && trust.verified && trust.phone && phonesLikelyMatch(trust.phone, phoneNumber)) {
                otpVerified = true;
                $('input[name="phone-number"]').val(trust.phone);
                submitOrderAfterVerification();
                return;
            }

            $('#otp-section').slideDown();
            $('#otp-phone-display').text(phoneNumber);
            $('#confirm-order-btn').hide();
            sendOrderOtp(phoneNumber);
        });
    });

    // مسیرهای OTP / trust
    var orderOtpSendUrl = $('#send-order-form').data('otp-send') || '/order/otp/send';
    var orderOtpVerifyUrl = $('#send-order-form').data('otp-verify') || '/order/otp/verify';
    var orderPhoneTrustUrl = $('#send-order-form').data('phone-trust') || '/order/phone/trust';

    function phonesLikelyMatch(a, b) {
        var na = String(a || '').replace(/\D/g, '');
        var nb = String(b || '').replace(/\D/g, '');
        if (na.length > 10) na = na.slice(-10);
        if (nb.length > 10) nb = nb.slice(-10);
        return na && nb && na === nb;
    }

    function checkPhoneTrust(done) {
        $.ajax({
            type: 'GET',
            url: orderPhoneTrustUrl,
            dataType: 'json',
            cache: false,
            success: function(response) {
                done(response || null);
            },
            error: function() {
                done(null);
            }
        });
    }

    function prefillTrustedPhone() {
        checkPhoneTrust(function(trust) {
            if (!trust || !trust.verified || !trust.phone) return;
            var $input = $('input[name="phone-number"]');
            if (!$input.val() || !$input.val().trim()) {
                $input.val(trust.phone);
            }
        });
    }

    // Prefill when confirmation modal opens
    var _origShowOrderConfirmationModal = showOrderConfirmationModal;
    showOrderConfirmationModal = function(formData, formAction) {
        _origShowOrderConfirmationModal(formData, formAction);
        prefillTrustedPhone();
    };

    // ارسال OTP
    function sendOrderOtp(phoneNumber) {
        var csrfToken = $('input[name="_token"]').val() || $('meta[name="csrf-token"]').attr('content');
        $.ajax({
            type: "POST",
            url: orderOtpSendUrl,
            data: {
                _token: csrfToken,
                phone_number: phoneNumber
            },
            dataType: 'json',
            success: function (response) {
                if (response.success) {
                    $('#otp-error').hide();
                } else {
                    $('#otp-error').text(response.message || 'خطا در ارسال کد').show();
                }
            },
            error: function(xhr) {
                var errorMsg = xhr.responseJSON && xhr.responseJSON.message 
                    ? xhr.responseJSON.message 
                    : 'خطا در ارسال کد تایید';
                $('#otp-error').text(errorMsg).show();
            }
        });
    }

    // تایید OTP
    $('#verify-otp-btn').on('click', function() {
        var otpCode = $('#otp-code-input').val();
        var phoneNumber = $('input[name="phone-number"]').val();

        if (!otpCode || otpCode.length !== 6) {
            $('#otp-error').text('لطفاً کد 6 رقمی را وارد کنید').show();
            return;
        }

        var csrfToken = $('input[name="_token"]').val() || $('meta[name="csrf-token"]').attr('content');
        $.ajax({
            type: "POST",
            url: orderOtpVerifyUrl,
            data: {
                _token: csrfToken,
                phone_number: phoneNumber,
                otp_code: otpCode
            },
            dataType: 'json',
            success: function (response) {
                if (response.success) {
                    otpVerified = true;
                    $('#otp-error').hide();
                    // ارسال سفارش
                    submitOrderAfterVerification();
                } else {
                    $('#otp-error').text(response.message || 'کد تایید نامعتبر است').show();
                }
            },
            error: function(xhr) {
                var errorMsg = xhr.responseJSON && xhr.responseJSON.message 
                    ? xhr.responseJSON.message 
                    : 'کد تایید نامعتبر است';
                $('#otp-error').text(errorMsg).show();
            }
        });
    });

    // ارسال مجدد OTP
    $('#resend-otp-btn').on('click', function() {
        var phoneNumber = $('input[name="phone-number"]').val();
        sendOrderOtp(phoneNumber);
    });

    // فقط اعداد در ورودی OTP
    $('#otp-code-input').on('input', function() {
        this.value = this.value.replace(/[^0-9]/g, '');
    });

    // بستن مودال با کلیک روی پس‌زمینه
    $('#order-confirmation-modal').on('click', function(e) {
        if ($(e.target).is('#order-confirmation-modal')) {
            $(this).removeClass('active');
            orderFormData = null;
            orderFormAction = null;
            otpVerified = false;
            $('#confirm-order-btn').show();
            $('#otp-section').hide();
            $('#otp-code-input').val('');
            $('#otp-error').hide();
        }
    });

    // ارسال سفارش بعد از تایید OTP
    function submitOrderAfterVerification() {
        if (!orderFormData || !orderFormAction) {
            return;
        }

        var $form = $("#send-order-form");
        var $btn = $form.find('button');
        var $form_error = $form.find('.form-error');

        $form_error.slideUp();
        $btn.addClass('button-progress').prop('disabled', true);
        
        // بستن مودال
        $('#order-confirmation-modal').removeClass('active');

        $.ajax({
            type: "POST",
            url: orderFormAction,
            data: orderFormData,
            dataType: 'json',
            success: function (response) {
                $btn.removeClass('button-progress').prop('disabled', false);
                if (response.success) {
                    // clear order data
                    localStorage.setItem('quickqr_order', '[]');
                    manageViewOrder();

                    paymentUrl = response.message;

                    // هدایت سریع بر اساس نوع پرداخت
                    if (paymentUrl && paymentUrl !== '') {
                        if (response.pay_via === 'pay_online') {
                            // پرداخت آنلاین: مستقیم به درگاه
                            location.href = paymentUrl;
                            return;
                        }
                        if (response.pay_via === 'pay_on_counter') {
                            // پرداخت در کافه: مستقیم به فاکتور
                            location.href = paymentUrl;
                            return;
                        }
                    }

                    // حالت‌های دیگر
                    $('.your-order-content').slideUp();
                    $('.order-success-message').slideDown();

                    if (response.whatsapp_url != '' && response.whatsapp_url != null) {
                        // send to whatsapp
                        location.href = response.whatsapp_url;
                    }
                } else {
                    $form.find('.form-error').html(response.message).slideDown().focus();
                }
            },
            error: function(xhr) {
                $btn.removeClass('button-progress').prop('disabled', false);
                var errorMsg = xhr.responseJSON && xhr.responseJSON.message 
                    ? xhr.responseJSON.message 
                    : 'خطا در ارسال سفارش';
                $form.find('.form-error').html(errorMsg).slideDown().focus();
            }
        });
    }

    // دکمه پرداخت
    $('#pay-now-button').on('click', function() {
        if (paymentUrl) {
            location.href = paymentUrl;
        }
    });

    // فرم ارسال سفارش - نمایش مودال تایید
    $("#send-order-form").on("submit", function (e) {
        e.preventDefault();
        var order_data = JSON.parse(localStorage.getItem('quickqr_order')),
            items = [],
            $form = $(this),
            $form_error = $form.find('.form-error'),
            $data = $form.serializeArray();

        if (!order_data || order_data.length === 0) {
            $form_error.html('لطفاً حداقل یک آیتم به سبد خرید اضافه کنید').slideDown().focus();
            return;
        }

        for (var i in order_data) {
            if (order_data.hasOwnProperty(i)) {
                items.push(order_data[i]);
            }
        }
        $data.push({ name: 'items', value: JSON.stringify(items) });

        // نمایش مودال تایید
        showOrderConfirmationModal($data, $form.attr('action'));
    });

    /* on lang change */
    $('.user-lang-switcher').on('click', '.dropdown-menu a', function (e) {
        e.preventDefault();
        var lang = $(this).data('lang');
        var code = $(this).data('code');
        if (lang != null) {
            var res = lang.substr(0, 2);
            $('#selected_lang').html(res);
            $.cookie('Quick_lang', lang, { path: '/' });
            $.cookie('Quick_user_lang', lang, { path: '/' });
            $.cookie('Quick_user_lang_code', code, { path: '/' });
            location.reload();
        }
    });
    var code = $.cookie('Quick_user_lang_code');
    if (code != null) {
        $('.user-lang-switcher .filter-option').html(code.toUpperCase());
    }

    function manageViewOrder() {
        var order_data = JSON.parse(localStorage.getItem('quickqr_order'));
        var price = 0,
            quantity = 0;
        for (var i in order_data) {
            if (order_data.hasOwnProperty(i)) {
                var extra_price = 0,
                    extras = order_data[i]['extras'];
                for (var j in extras) {
                    if (extras.hasOwnProperty(j)) {
                        extra_price += Number(extras[j]['price']);
                    }
                }
                price += (Number(order_data[i]['item_price']) + extra_price) * Number(order_data[i]['quantity']);
                quantity += Number(order_data[i]['quantity']);
            }
        }
        $('#view-order-quantity').html(quantity);
        $('#view-order-price').html(formatPrice(price));
        if (quantity > 0) {
            $view_order_wrapper.show();
        } else {
            $view_order_wrapper.hide();
        }
    }

    /* Get variant title for order view */
    function getVariantsTitle(item_id, variant_id) {
        var variant_options = TOTAL_MENUS[item_id].variant_options || [],
            js_variants = TOTAL_MENUS[item_id].variants || [],
            variant_title = [];

        var variant = js_variants.find(element => {
            return element.id == variant_id
        });

        $.each(variant['options'], function (variant_option_id, variant_option_key) {
            var variant_option = variant_options.find(element => {
                return element.id == variant_option_id
            });
            variant_title.push(variant_option['options'][variant_option_key]);
        });

        return variant_title.join(', ');
    }

    function formatPrice(price) {
        return (CURRENCY_LEFT == 1 ? CURRENCY_SIGN + ' ' : '') + price + (CURRENCY_LEFT == 0 ? ' ' + CURRENCY_SIGN : '');
    }

    function calculateOrderPrice() {
        var amount = Number($menuCustomize.data('price'));
        var extra = 0;
        $('.menu-extra-item').each(function () {
            if ($(this).find('.custom-checkbox .custom-control-input').is(':checked')) {
                extra += Number($(this).data('price'));
            }
        });
        $('#order-price').html(formatPrice((amount + extra) * Number($('#menu-order-quantity').text())));
    }
})(jQuery);


//Set Waves
Waves.attach('.components li a', ['waves-block']);
Waves.init();

$(document).ready(function () {
    var submitIcon = $('.searchbox-icon');
    var inputBox = $('.searchbox-input');
    var searchBox = $('.searchbox');
    var isOpen = false;
    submitIcon.click(function () {
        if (isOpen == false) {
            searchBox.addClass('searchbox-open');
            inputBox.focus();
            isOpen = true;
        } else {
            searchBox.removeClass('searchbox-open');
            inputBox.focusout();
            isOpen = false;
        }
    });
    submitIcon.mouseup(function () {
        return false;
    });
    searchBox.mouseup(function () {
        return false;
    });
    $(document).mouseup(function () {
        if (isOpen == true) {
            $('.searchbox-icon').css('display', 'block');
            submitIcon.click();
        }
    });
});

function buttonUp() {
    var inputVal = $('.searchbox-input').val();
    inputVal = $.trim(inputVal).length;
    if (inputVal !== 0) {
        $('.searchbox-icon').css('display', 'none');
    } else {
        $('.searchbox-input').val('');
        $('.searchbox-icon').css('display', 'block');
    }
}

function inlineBG() {
    $(".single-page-header").each(function () {
        var attrImageBG = $(this).attr('data-background-image');
        if (attrImageBG !== undefined) {
            $(this).append('<div class="background-image-container"></div>');
            $('.background-image-container').css('background-image', 'url(' + attrImageBG + ')');
        }
    });
}

inlineBG();
$(".intro-search-field").each(function () {
    var bannerLabel = $(this).children("label").length;
    if (bannerLabel > 0) {
        $(this).addClass("with-label");
    }
});
document.addEventListener('DOMContentLoaded', () => {
    console.log('Done!!!');
    const toggleButton = document.querySelector('#theme-toggle');
    const startOrderButton = document.querySelector('.action-button[data-action="start"]');
    const trackOrderButton = document.querySelector('.action-button[data-action="track"]');
    const manualOrderButton = document.querySelector('.action-button[data-action="manual"]');

    const aiMessageForm = document.querySelector('#ai-message-form');
    const aiInput = document.querySelector('#ai-user-message');
    const aiSendButton = document.querySelector('#ai-send-message');
    const aiQuickActions = document.querySelector('#ai-quick-actions');

    const aiConfig = window.GarconAIConfig || {};
    const allowOrdering = Boolean(aiConfig.allowOrder);

    const aiConversation = [];
    let conversationStarted = false;
    let manualModeOpen = false;
    let isAwaitingAiResponse = false;

    const changePhoneButton = document.querySelector('#change-phone');
    const header = document.querySelector('.header');
    const chatList = document.querySelector('.chat-list');

    const orderForm = document.querySelector('#order-form');
    const orderFormTrack = document.querySelector('#track-form');

    const otpForm = document.querySelector('#num-conf');

    const phoneInput = document.querySelector('#phone-input');
    const phoneInputTrack = document.querySelector('#phone-input-track');

    const submitPhoneButton = document.querySelector('#submit-phone');
    const submitPhoneButtonTrack = document.querySelector('#submit-phone-track');

    const resendBtn = document.querySelector("#sendAgain")
    let isConfirmButtonClicked = false;

    const order = document.querySelector('#order')

    // استفاده از کانتینرهای موجود در HTML به جای ساخت آنها با JS
    const restaurantsContainer = document.querySelector('#restaurants-container');
    const menuContainer = document.querySelector('#menu-container');
    const orderBackButton = document.querySelector('#order-back');



    function typeText(element, text, speed = 50) {
        element.innerHTML = ''; // Clear any existing text
        let i = 0;
        function type() {
            if (i < text.length) {
                element.innerHTML += text.charAt(i);
                i++;
                setTimeout(type, speed);
            }
        }
        type();
    }

    function scrollToBottom() {
        chatList.scrollTop = chatList.scrollHeight;
    }

    const savedTheme = localStorage.getItem('theme') || 'light'; // Default to light mode
    document.body.setAttribute('data-theme', savedTheme);

    function toggleTheme() {
        const currentTheme = document.body.getAttribute('data-theme');
        const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
        document.body.setAttribute('data-theme', newTheme);
        localStorage.setItem('theme', newTheme);
    }

    if (toggleButton) {
        toggleButton.addEventListener('click', toggleTheme);
    } else {
        // If button not present yet (e.g. rendered by Vue after DOMContentLoaded),
        // use event delegation so clicks still work when it appears.
        document.addEventListener('click', function (e) {
            var btn = e.target && e.target.closest ? e.target.closest('#theme-toggle') : null;
            if (btn) toggleTheme();
        });
    }

    if (startOrderButton) {
        if (!startOrderButton.hasAttribute('data-listener-added')) {
            console.log('script.js: Adding listener to start order button');
            startOrderButton.addEventListener('click', (e) => {
                e.preventDefault();
                console.log('script.js: Start order button clicked');
                if (header) header.classList.add('hidden');
                if (chatList) chatList.classList.remove('hidden');
                startOrder();
            });
        } else {
            console.log('script.js: Button already has listener (from modern-flow.js), skipping');
        }
    }

    function trackOrder() {
        if (startOrderButton) startOrderButton.classList.add('hidden');
        if (trackOrderButton) trackOrderButton.classList.add('hidden');

        const messageText = 'لطفا برای پیگیری سفارش خود ، شماره تلفن همراه خود را وارد کنید:';
        addMessageWithLoading(messageText, true, avatarPath);

        setTimeout(() => {
            orderFormTrack.classList.add('visible');
            submitPhoneButtonTrack.classList.remove('hidden');
            phoneInputTrack.classList.remove('hidden');
            scrollToBottom();
        }, 1500);
    }


    if (changePhoneButton) {
        changePhoneButton.addEventListener('click', (e) => {
            e.preventDefault();

            phoneNumberSent = false;

            if (orderForm) orderForm.classList.remove('hidden');
            if (otpForm) otpForm.classList.add('hidden');
            if (submitPhoneButton) submitPhoneButton.classList.remove('hidden');
            if (phoneInput) {
                phoneInput.classList.remove('hidden');
                phoneInput.value = '';
            }

            const otpMessages = document.querySelectorAll('.message.incoming');
            otpMessages.forEach(message => {
                if (message.querySelector('.container')) {
                    message.classList.add('del')
                    setTimeout(() => {
                        // message.innerHTML = '<div class="message-content" ><p class="text" style="0.5;padding: 3.7rem;color: #d80000c7;">این پیام توسط گارسون حذف شده است.</p></div>';
                    }, 500);
                }
            });

            if (typeof scrollToBottom === 'function') scrollToBottom();
            if (typeof showPhoneNumberMessage === 'function') showPhoneNumberMessage();
        });
    }

    function startOrder() {
        console.log('startOrder() called from script.js');
        if (startOrderButton) startOrderButton.classList.add('hidden');
        if (trackOrderButton) trackOrderButton.classList.add('hidden');
        const typingArea = document.querySelector('.typing-area');
        if (typingArea) typingArea.classList.add('hidden');

        if (typeof showSelectCounterMessage === 'function') {
            showSelectCounterMessage();
        }
    }

    function simulateLoading() {
        const messageText = ` سلام من دستیار هوشمند شما ، گارسون هستم و در فرایند ثبت سفارش به شما کمک خواهم کرد ، لطفا شماره تلفن همراه خود را وارد کنید:`;
        addMessageWithLoading(messageText, true, avatarPath);
    }

    if (phoneInput) {
        phoneInput.addEventListener('input', () => {
            phoneInput.value = phoneInput.value.replace(/\D/g, '');
        });
        
        phoneInput.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                sendPhoneNumber();
            }
        });
    }

    if (submitPhoneButton) {
        submitPhoneButton.addEventListener('click', sendPhoneNumber);
    }

    let phoneNumberSent = false;

    function sendPhoneNumber() {
        if (phoneNumberSent) return;

        const phoneNumber = phoneInput.value.trim();
        const phonePattern = /^09[0-9]{9}$/;

        if (phonePattern.test(phoneNumber)) {
            const newMessage = document.createElement('div');
            newMessage.classList.add('message', 'outgoing');

            const messageContent = document.createElement('div');
            messageContent.classList.add('message-content');

            const avatar = document.createElement('img');
            avatar.src = avatarPath;
            avatar.alt = 'User Image';
            avatar.classList.add('avatar');

            const text = document.createElement('p');
            text.classList.add('text');
            text.textContent = phoneNumber;

            messageContent.appendChild(avatar);
            messageContent.appendChild(text);
            newMessage.appendChild(messageContent);

            chatList.appendChild(newMessage);

            phoneInput.value = '';

            showOtpMessage();

            phoneNumberSent = true;

            scrollToBottom();
        } else {
            showNotification('لطفاً شماره تلفن معتبر وارد کنید. شماره باید با 09 شروع شود و 11 رقم داشته باشد.');
        }
    }

    if (submitPhoneButtonTrack) {
        submitPhoneButtonTrack.addEventListener('click', sendPhoneNumberTrack);
    }
    
    if (phoneInputTrack) {
        phoneInputTrack.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                sendPhoneNumberTrack();
            }
        });
    }

    let phoneNumberSentTrack = false;

    function sendPhoneNumberTrack() {
        if (phoneNumberSentTrack) return;

        const phoneNumber = phoneInputTrack.value.trim();
        const phonePattern = /^09[0-9]{9}$/;

        if (phonePattern.test(phoneNumber)) {
            const newMessage = document.createElement('div');
            newMessage.classList.add('message', 'outgoing');

            const messageContent = document.createElement('div');
            messageContent.classList.add('message-content');

            const avatar = document.createElement('img');
            avatar.src = avatarPath;
            avatar.alt = 'User Image';
            avatar.classList.add('avatar');

            const text = document.createElement('p');
            text.classList.add('text');
            text.textContent = phoneNumber;

            messageContent.appendChild(avatar);
            messageContent.appendChild(text);
            newMessage.appendChild(messageContent);

            chatList.appendChild(newMessage);

            phoneInputTrack.value = '';
            showOrderStatusMessage();

            phoneNumberSentTrack = true;
            scrollToBottom();
        } else {
            showNotification('لطفاً شماره تلفن معتبر وارد کنید. شماره باید با 09 شروع شود و 11 رقم داشته باشد.');
        }
    }

    function showOrderStatusMessage() {
        const orderStatusMessage = `
              <p>
                  <strong>طلای سفید</strong><br>
                  سفارش‌های شما: ...<br>
                  وضعیت سفارش شما: ...<br>
                  متشکر از صبر و شکیبایی شما.
              </p>`
            ;

        addMessageWithLoading(orderStatusMessage, true, avatarPath);
    }

    function startResendTimer() {
        const timerDisplay = document.createElement('span');
        timerDisplay.classList.add('timer');
        resendBtn.textContent = '';
        resendBtn.appendChild(timerDisplay);

        let timeLeft = 150;
        resendBtn.disabled = true;

        const countdown = setInterval(() => {
            updateTimerDisplay(timerDisplay, timeLeft);

            if (timeLeft <= 0) {
                clearInterval(countdown);
                resendBtn.textContent = 'ارسال دوباره کد';
                resendBtn.disabled = false;
            }

            timeLeft--;
        }, 1000);
    }

    function updateTimerDisplay(timerDisplay, timeLeft) {
        const minutes = Math.floor(timeLeft / 60);
        const seconds = timeLeft % 60;
        timerDisplay.textContent = `${minutes}:${seconds.toString().padStart(2, '0')}`;
    }

    if (resendBtn) {
        resendBtn.addEventListener('click', () => {
            if (!resendBtn.disabled) {
                showNotification('کد ارسال شد');
                startResendTimer(resendBtn);
            }
        });
    }

    function disableOtpForm(form) {
        const otpFields = form.querySelectorAll('.field');
        otpFields.forEach(field => {
            field.disabled = true; // غیرفعال کردن هر فیلد
        });

        const confirmButton = form.querySelector('.resend');
        if (confirmButton) {
            confirmButton.disabled = true; // غیرفعال کردن دکمه تایید
        }
    }

    function addMessageWithLoading(text, isIncoming = true, avatarSrc = avatarPath) {
        const newMessage = document.createElement('div');
        newMessage.classList.add('chat-message', isIncoming ? 'bot-message' : 'outgoing');

        const messageContent = document.createElement('div');
        messageContent.classList.add('message-content');

        const textElement = document.createElement('p');
        textElement.textContent = text;

        messageContent.appendChild(textElement);
        newMessage.appendChild(messageContent);

        const welcomeMessage = document.querySelector('.chat-message.bot-message');
        if (welcomeMessage) {
            welcomeMessage.parentNode.insertBefore(newMessage, welcomeMessage.nextSibling);
        } else {
            chatList.appendChild(newMessage);
        }

        // Trigger reflow to ensure animation plays
        newMessage.offsetHeight;

        scrollToBottom();
    }

    let currentOtpForm = null;

    function showOtpMessage() {
        const otpMessageText = 'پیامک ارسال شده را در فیلد پایین وارد کنید:';
        addMessageWithLoading(otpMessageText, true, avatarPath);

        const otpContainer = document.createElement('div');
        otpContainer.classList.add('container');

        const otpWrapper = document.createElement('div');
        otpWrapper.classList.add('wrapper');

        for (let i = 4; i >= 1; i--) {
            const input = document.createElement('input');
            input.type = 'text';
            input.classList.add('field', i.toString());
            input.maxLength = 1;
            otpWrapper.appendChild(input);
        }

        const confirmButton = document.createElement('button');
        confirmButton.classList.add('resend');
        confirmButton.innerHTML = 'تایید';

        otpContainer.appendChild(otpWrapper);
        otpContainer.appendChild(confirmButton);

        const autofillInput = document.createElement('input');
        autofillInput.type = 'text';
        autofillInput.autocomplete = 'one-time-code';
        autofillInput.inputMode = 'numeric';
        autofillInput.maxLength = 6;
        autofillInput.setAttribute('aria-hidden', 'true');
        autofillInput.tabIndex = -1;
        autofillInput.style.cssText = 'position:absolute;opacity:0;height:0;width:0;pointer-events:none;';
        otpContainer.appendChild(autofillInput);

        orderForm.classList.remove('visible');
        orderForm.classList.add('hidden');
        submitPhoneButton.classList.add('hidden');
        phoneInput.classList.add('hidden');
        otpForm.classList.remove('hidden');
        otpForm.style.display = "flex";

        setTimeout(() => {
            const lastMessage = chatList.lastChild;
            if (lastMessage) {
                lastMessage.appendChild(otpContainer);
            }
            initializeOtpFields();
            setupChatOtpAutofill(autofillInput, otpWrapper);
            scrollToBottom();

            confirmButton.addEventListener('click', () => {
                isConfirmButtonClicked = true;
                handleOtpConfirm();
            });
        }, 1500);
    }

    function setupChatOtpAutofill(autofillInput, otpWrapper) {
        if (!autofillInput || !otpWrapper) return;

        function distributeCode(rawCode) {
            const code = String(rawCode || '').replace(/\D/g, '').slice(0, 6);
            if (!code) return;

            const fields = otpWrapper.querySelectorAll('.field');
            if (!fields.length) return;

            const digits = code.length > fields.length ? code.slice(-fields.length) : code;
            fields.forEach((field, index) => {
                field.value = digits[index] || '';
            });

            if (digits.length >= fields.length) {
                handleOtpConfirm();
            }
        }

        autofillInput.addEventListener('input', () => distributeCode(autofillInput.value));

        if (window.OtpAutofill && typeof window.OtpAutofill.listenForOtpAutofill === 'function') {
            window.OtpAutofill.listenForOtpAutofill({
                onCode: (code) => {
                    autofillInput.value = code;
                    distributeCode(code);
                },
            });
        } else if ('OTPCredential' in window && navigator.credentials && navigator.credentials.get) {
            const controller = new AbortController();
            navigator.credentials.get({
                otp: { transport: ['sms'] },
                signal: controller.signal,
            }).then((credential) => {
                if (credential && credential.code) {
                    distributeCode(credential.code);
                }
            }).catch(() => {});
        }

        setTimeout(() => {
            if (typeof autofillInput.focus === 'function') {
                autofillInput.focus();
            }
        }, 100);
    }

    function initializeOtpFields() {
        const fields = document.querySelectorAll('.field');

        fields.forEach((field, index) => {
            if (index === fields.length - 1) {
                field.focus();
            }

            field.addEventListener('input', () => handleInputChange(field, index, fields));
            field.addEventListener('keydown', (e) => handleBackspace(e, field, index, fields));
            field.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' || isConfirmButtonClicked) {
                    handleOtpConfirm();
                }
            });
        });
    }

    function handleInputChange(field, index, fields) {
        // Move to previous field if current field is filled (معکوس کردن حرکت)
        if (field.value.length === field.maxLength) {
            const prevField = fields[index - 1];
            if (prevField) {
                prevField.focus();
            }
        }
    }

    function handleBackspace(e, field, index, fields) {
        if (e.key === 'Backspace' && field.value === '') {
            const nextField = fields[index + 1];
            if (nextField) {
                nextField.focus();
            }
        }
    }

    let isOtpVerifying = false;
    function handleOtpConfirm() {
        if (isOtpVerifying) return;

        isOtpVerifying = true;
        const otpFields = document.querySelectorAll('.field');
        let otpValue = '';
        let allFieldsFilled = true;

        otpFields.forEach(field => {
            otpValue += field.value;
            if (field.value.trim() === '') {
                allFieldsFilled = false;
            }
        });

        if (allFieldsFilled) {
            const otpMessages = document.querySelectorAll('.message.incoming');
            otpMessages.forEach(message => {
                // Check if the message is an OTP form
                if (message.querySelector('.container')) {
                    // Replace the OTP form with a deletion message
                    message.classList.add('del')
                    setTimeout(() => {
                        message.classList.remove('del')
                        message.innerHTML = '<div class="message-content" ><p class="text" style="padding: 4.3rem;color:#4CAF50;padding-top: 0rem;padding-bottom: 2.6rem;">شما با موفقیت وارد شدید.</p></div>';
                    }, 500);
                }
            });

            showSelectCounterMessage();

            if (currentOtpForm) {
                currentOtpForm.remove();
                currentOtpForm = null;
            }
        } else {
            showNotification('لطفاً تمامی فیلدهای OTP را پر کنید.');
        }

        setTimeout(() => {
            isOtpVerifying = false;
            isConfirmButtonClicked = false;
        }, 3000);
    }

    function endB() {
        order.classList.add('hidden');
        const buyC = document.querySelector('.buy-btn')
        buyC.classList.add('hidden')

        const messageText2 = "شما سفارش خود را با موفقیت ثبت کردید. هنگام آماده شدن غذا، ما به شما پیامک خواهیم داد.";
        addMessageWithLoading(messageText2, true, avatarPath);
    };

    function showSelectCounterMessage() {
        const messageText1 = "سفارش جدید میخوام";

        addMessageWithLoading(messageText1, false, avatarPath);


        // نمایش کانتینر مجموعه‌ها
        setTimeout(() => {
            restaurantsContainer.classList.remove('hidden');
            chatList.appendChild(restaurantsContainer);
            initSwiperOne();
        }, 500);
    }

    function initSwiperOne() {
        // اضافه کردن رویداد کلیک به قلب‌ها
        const hearts = document.querySelectorAll('.heart');
        hearts.forEach(heart => {
            heart.addEventListener('click', (e) => {
                e.target.closest('.heart').classList.toggle('liked');
            });
        });

        // اینجا رویداد کلیک کارت‌های order-button را اضافه می‌کنیم
        const orderButtons = document.querySelectorAll('#order-button');
        orderButtons.forEach(button => {
            button.addEventListener('click', function () {
                restaurantsContainer.classList.add('del2');  // اضافه کردن کلاس برای انیمیشن حذف

                setTimeout(() => {
                    orderBackButton.classList.remove('hidden');
                    restaurantsContainer.classList.add('hidden');
                    menuContainer.classList.remove('hidden');
                    chatList.appendChild(menuContainer);



                    document.querySelectorAll('.category').forEach(category => {
                        const allSliders = document.querySelectorAll('.slider');
                        allSliders[0].classList.add('active')

                        category.addEventListener('click', () => {
                            allSliders.forEach(slider => {
                                slider.style.display = 'none'; // پنهان کردن همه اسلایدها
                                slider.classList.remove('active')
                            });

                            const currentSlider = category.querySelector('.slider');
                            currentSlider.style.display = 'unset !important';
                            currentSlider.classList.add('active')
                        });
                    });

                    // کلیک روی دکمه بازگشت
                    orderBackButton.addEventListener('click', function () {
                        setTimeout(() => {
                            orderBackButton.classList.add('hidden');
                        }, 450);

                        menuContainer.classList.add('del2');  // اضافه کردن انیمیشن حذف برای بازگشت

                        setTimeout(() => {
                            menuContainer.classList.add('hidden');
                            menuContainer.classList.remove('del2');
                            restaurantsContainer.classList.remove('hidden');
                            restaurantsContainer.classList.remove('del2');
                        }, 450);
                    });
                }, 450);
            });
        });
    }

    const modalHTML = `
    <div class="modal-container">
      <div class="card-mo">
      <button class="exit-button">
        <svg height="20px" viewBox="0 0 384 512">
          <path
            d="M342.6 150.6c12.5-12.5 12.5-32.8 0-45.3s-32.8-12.5-45.3 0L192 210.7 86.6 105.4c-12.5-12.5-32.8-12.5-45.3 0s-12.5 32.8 0 45.3L146.7 256 41.4 361.4c-12.5 12.5-12.5 32.8 0 45.3s32.8 12.5 45.3 0L192 301.3 297.4 406.6c12.5 12.5 32.8 12.5 45.3 0s12.5-32.8 0-45.3L237.3 256 342.6 150.6z"
          ></path>
        </svg>
      </button>
        <div class="card-content-modal">
          <p class="card-heading">تایید سفارش</p>
          <div class="modal-control">
            <p class="card-description">
            ۱ عدد پیتزا فرانسوی
            </p>
          </div>
        </div>
        <div class="card-button-wrapper">
        <button class="card-button primary">تایید</button>
        <button class="card-button secondary">لغو</button>
  
        </div>
  
      </div>
    </div>
  `;

    // تابعی برای باز کردن modal
    function openModal() {
        // ایجاد یک عنصر div برای modal
        const modalContainer = document.createElement('div');
        modalContainer.innerHTML = modalHTML;

        // اضافه کردن modal به DOM
        document.body.appendChild(modalContainer);

        // بستن modal با کلیک روی دکمه exit
        const exitButton = modalContainer.querySelector('.exit-button');
        exitButton.addEventListener('click', closeModal);

        // همچنین بستن modal با کلیک روی دکمه Cancel
        const cancelButton = modalContainer.querySelector('.card-button.secondary');
        cancelButton.addEventListener('click', closeModal);

        const subButton = document.querySelector('.primary');
        subButton.addEventListener('click', subModal);
    }

    // تابعی برای بستن modal
    function closeModal() {
        const modalContainer = document.querySelector('.modal-container');
        if (modalContainer) {
            modalContainer.remove();
        }
    }
    document.addEventListener('click', (event) => {
        if (event.target.classList.contains('buy-btn')) {
            openModal();
        }
    });
    function subModal() {

        showNotification('سفارش شما با موفقیت ثبت شد.');
        closeModal()
    }
    function removeOldOtpForm() {
        const oldOtpContainer = document.querySelector('.container');

        if (oldOtpContainer) {
            oldOtpContainer.classList.add('del');

            setTimeout(() => {
                oldOtpContainer.remove();
                scrollToBottom();
            }, 500);
        }
    }

    function scrollToBottom() {
        chatList.scrollTop = chatList.scrollHeight;
    }

    function showPhoneNumberMessage() {

        removeOldOtpForm();

        const messageText = 'لطفا شماره تلفن همراه جدید خود را وارد کنید:';
        setTimeout(() => {
            addMessageWithLoading(messageText, true, avatarPath);
        }, 500);


    }

    function showNotification(message) {
        const existingNotification = document.querySelector('.notification');
        if (existingNotification) {
            existingNotification.remove();
        }

        const notification = document.createElement('div');
        notification.classList.add('notification');
        notification.textContent = message;

        document.body.appendChild(notification);

        setTimeout(() => {
            notification.remove();
        }, 3000);
    }

});

function showSlider(categoryId) {
    // پنهان کردن همه اسلایدرها
    document.querySelectorAll('.slider').forEach(slider => {
        slider.style.display = 'none';
    });

    // نمایش اسلایدر مورد نظر
    const slider = document.getElementById(categoryId);
    if (slider) {
        slider.style.display = 'block';
    }
}

function updateSummary() {
    // تابع به‌روزرسانی قیمت خلاصه سبد خرید
    // این تابع در کد اصلی پیاده‌سازی نشده بود
    console.log("Updating summary...");
    // محاسبه قیمت کل براساس تعداد اقلام
    let total = 0;
    document.querySelectorAll('.item').forEach(item => {
        const quantity = parseInt(item.querySelector('.quantity').textContent);
        const priceText = item.querySelector('.item-info p:last-child').textContent.trim();
        const price = parseInt(priceText.replace(/\D/g, ''));
        if (!isNaN(price)) {
            total += price * quantity;
        }
    });

    // به‌روزرسانی قیمت کل در خلاصه
    const totalElement = document.querySelector('.summary .total span');
    if (totalElement) {
        totalElement.textContent = `${total.toLocaleString()} ت`;
    }
}