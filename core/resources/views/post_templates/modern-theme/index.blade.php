@extends('post_templates.layout')

@push('style_at_top')
    @if (current_language()->direction == 'rtl')
        <link rel="stylesheet" href="{{ asset('assets/post_templates/' . $theme . '/css/rtl.css') }}">
    @endif
    <link rel="stylesheet" href="{{ asset('assets/global/bootstrap/css/bootstrap.min.css') }}">

    <link rel="stylesheet" href="{{ asset('assets/global/css/font.css') }}">

    <link rel="stylesheet"
        href="{{ asset('assets/post_templates/' . $theme . '/css/style.css?ver=' . config('appinfo.version')) }}">
    <link rel="stylesheet"
        href="{{ asset('assets/post_templates/' . $theme . '/css/custom-modern.css?ver=' . config('appinfo.version')) }}">
    <link rel="stylesheet" href="{{ asset('assets/post_templates/' . $theme . '/lib/lightbox/lightgallery.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/post_templates/' . $theme . '/lib/node-waves/waves.min.css') }}">
    <style>
        .badge.suggested {
            background-color: #ffd700;
            color: #fff;
            right: 40px;
        }

        .badge.suggested i {
            color: #fff;
        }

        .badge.only.suggested {
            background-color: #ffd700;
            color: #fff;
            margin-right: 40px;
        }
    </style>

@endpush

@section('content')
    <div class="preloading">
        <div class="wrap-preload">
            <div class="cssload-loader"></div>
        </div>
    </div>
    <!-- .Preloading -->

    @if (\Session::get('quick_alert_message'))
        <div class="notification error margin-bottom-30">
            {{ \Session::get('quick_alert_message') }}
        </div>
    @endif

    <!-- Theme Toggle Button -->
    <button class="theme-toggle-floating" id="theme-toggle">
        <span class="material-symbols-outlined" id="light">light_mode</span>
    </button>

    <!-- Content  -->
    <div id="content">
        <!-- Welcome Screen (Step 1) -->
        <div class="step-container" id="welcome-screen">
            {{-- کاور / بنر مجموعه --}}
            @if (!empty($post->cover_image) && $post->cover_image != 'default.png')
                <div class="welcome-cover">
                    <img src="{{ asset('storage/restaurant/cover/' . $post->cover_image) }}" alt="{{ $post->title }}">
                </div>
            @endif

            <div class="welcome-content">
                {{-- لوگو مجموعه --}}
                @if ((!empty($post->main_image) && $post->main_image != 'default.png') || $menuDarkLogo)
                    <div class="welcome-image">
                        @if (!empty($post->main_image) && $post->main_image != 'default.png')
                            <img class="brand-logo-light" src="{{ asset('storage/restaurant/logo/' . $post->main_image) }}" alt="{{ $post->title }}">
                        @endif
                        @if ($menuDarkLogo)
                            <img class="brand-logo-dark" src="{{ $menuDarkLogo }}" alt="{{ $post->title }}">
                        @endif
                    </div>
                @endif

                <h1 class="welcome-title">{{ $post->title }}</h1>
                @if (!empty($post->sub_title))
                    <p class="welcome-subtitle">{{ $post->sub_title }}</p>
                @else
                    <p class="welcome-subtitle">سلام! 👋 به سامانه سفارش آنلاین خوش آمدید</p>
                @endif

                <div class="info-cards">
                    {{-- زمان کاری --}}
                    @if (!empty($post->timing))
                        <div class="info-card">
                            <span class="material-symbols-outlined">schedule</span>
                            <div>
                                <h4>زمان کاری</h4>
                                <p>{{ $post->timing }}</p>
                            </div>
                        </div>
                    @endif



                    {{-- آدرس --}}
                    @if (!empty($post->address))
                        <div class="info-card">
                            <span class="material-symbols-outlined">location_on</span>
                            <div>
                                <h4>آدرس</h4>
                                <p>{{ \Illuminate\Support\Str::limit($post->address, 50) }}</p>
                            </div>
                        </div>
                    @endif

                    {{-- تلفن تماس --}}
                    @if (!empty($post->phone))
                        <div class="info-card">
                            <span class="material-symbols-outlined">phone</span>
                            <div>
                                <h4>تماس با ما</h4>
                                <p dir="ltr">{{ $post->phone }}</p>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>



        <!-- Categories Screen (Step 2) -->
        <div class="step-container" id="restaurants-container">
            <div class="step-header">
                <h2 class="step-title">پیشخوان</h2>
            </div>

            <div class="categories-grid">
                @foreach ($post->menu_categories as $key => $category)
                    {{-- Break loop if category limit exceeded --}}
                    @if ($plan->settings->category_limit != '999' && $key >= $plan->settings->category_limit)
                        @break
                    @endif

                    <div class="category-card menu-category" data-catid="{{ $category->id }}">
                        <div class="category-image">
                            <img src="{{ asset('storage/menu/' . $category->image) }}" alt="{{ $category->name }}">
                        </div>
                        <div class="category-name">
                            {{ $category->name }}
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Menu Items Screen (Step 3) -->
        <div class="step-container" id="menu-container">
            <div class="step-header">
                <h2 class="step-title">منو</h2>
                <button class="back-btn" data-go-to="restaurants-container">
                    <span class="material-symbols-outlined">arrow_back</span>
                </button>
            </div>
            <section id="p_slider">
                <div class="sliders-container">

                    <div class="content-wrap">
                        @foreach ($post->menu_categories as $key => $category)
                            @if ($plan->settings->category_limit != '999' && $key >= $plan->settings->category_limit)
                                @break
                            @endif

                            @if (count($category->subcategories))
                                <div id="accordion{{ $category->id }}"
                                    class="accordion menu-category-item menu-category-{{ $category->id }}">
                                    @foreach ($category->subcategories as $subcategory)
                                        <div class="card">
                                            <div class="card-header collapsed waves-effect" data-toggle="collapse"
                                                href="#collapse{{ $subcategory->id }}">
                                                <a class="card-title">{{ $subcategory->name }}</a>
                                            </div>
                                            <div id="collapse{{ $subcategory->id }}" class="card-body collapse"
                                                data-parent="#accordion{{ $category->id }}">
                                                @include(
                                                    'post_templates.' . $theme . '.includes.menu-item',
                                                    [
                                                        'menus' => $subcategory->menus->where('active', '1'),
                                                    ]
                                                )
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif

                            <div class="card-body menu-category-item menu-category-{{ $category->id }}">
                                @include('post_templates.' . $theme . '.includes.menu-item', [
                                    'menus' => $category->menus->where('active', '1'),
                                ])
                            </div>
                        @endforeach
                    </div>

                </div>
            </section>

        </div>
        <!-- Action Buttons -->
        <div class="typing-area">
            <div class="typing-form">
                <div class="input-wrapper">
                    <!-- دکمه شروع سفارش -->
                    <button class="action-button" id="start-order-btn" data-action="start">شروع فرایند سفارش</button>
                </div>
            </div>
        </div>

    </div>
    <!-- .Content  -->
    {{-- Footer --}}
    {{-- <div class="bg-dark">
    <p class="text-center text-white py-2 m-0">&copy; {{ date('Y')  }} {{$post->title}}
        @if (!@$plan->settings->hide_branding)
            &nbsp; | &nbsp; <a class="text-white" href="{{ route('home') }}"
                               target="_blank">{{ ___('provided_by_call_bell') }}</a>
        @endif</p>
</div> --}}

    <!-- Bottom Panel  -->
    <div class="footer none" id="view-order-wrapper">
        <div class="clearfix"></div>
        <div class="order-footer">
            <div class="view-order">
                <div class="">
                    @if (current_language()->direction == 'rtl')
                        <span class="price"><span class="pelak" id="view-order-price"></span></span>
                        <div class="item text-right"><span class="pelak" id="view-order-quantity">1</span> {{ ___('Item(s)') }}
                        </div>
                    @else
                        <div class="item"><span class="pelak" id="view-order-quantity">1</span> {{ ___('Item(s)') }}
                        </div>
                        <span class="price"><span class="pelak" id="view-order-price"></span></span>
                    @endif
                </div>
                <button class="order-btn" id="viewOrderBtn">{{ ___('View Order') }} <i
                        class="icon-material-outline-keyboard-arrow-right"></i></button>
            </div>
        </div>
    </div>
    <!-- Bottom Panel  -->

    <!-- Customized Menu -->
    <div id="viewOrder" class="sidenav bottom">
        <div class="sidebar-header ">
            <button type="button" id="dismiss" class="btn mr-auto">
                <i class="icon-feather-x"></i>
            </button>
            <div class="navbar-heading">
                <h4>{{ ___('My Order') }}</h4>
            </div>

        </div>
        <div class="your-order-content mt-3">
            <form method="post" action="{{ route('restaurant.sendOrder', $post->id) }}" id="send-order-form"
                data-otp-send="{{ route('order.otp.send') }}" data-otp-verify="{{ route('order.otp.verify') }}"
                data-phone-trust="{{ route('order.phone.trust') }}" data-phone-forget="{{ route('order.phone.forget') }}">
                @csrf
                <div class="sidebar-wrapper">
                    <div class="section">
                        <div class="your-order-items"></div>
                    </div>
                    <div class="section3">
                        <div class="total-price">
                                <div class="grand-total">
                                    @if (current_language()->direction == 'rtl')
                                        <span class="your-order-price float-left"></span>
                                        <span class="float-right">{{ ___('Grand Total') }}</span>
                                    @else
                                        <span>{{ ___('Grand Total') }}</span><span class="float-right"><span
                                                class="your-order-price"></span></span>
                                    @endif
                                </div>
                            </div>
                    </div>
                    @if ($allow_order)
                        <div class="section">
                            <div class="col-text font-medium my-2 @if(current_language()->direction == 'rtl') text-right @endif">{{ ___('Ordering type') }}</div>
                            <div class="form-group">
                                <div class="form-line">
                                    <select name="ordering-type" id="ordering-type" class="form-control @if(current_language()->direction == 'rtl') text-right @endif" @if(current_language()->direction == 'rtl') dir="rtl" @endif required>
                                        @if ($allow_on_table)
                                            <option value="on-table">{{ ___('On table') }}</option>
                                        @endif
                                        @if ($allow_takeaway)
                                            <option value="takeaway">{{ ___('Takeaway') }}</option>
                                        @endif
                                        @if ($allow_delivery)
                                            <option value="delivery">
                                                {{ ___('Delivery') }}
                                                @if (@$postOptions->restaurant_delivery_charge)
                                                    (+ {{ price_symbol_format($postOptions->restaurant_delivery_charge) }}
                                                    )
                                                @endif
                                            </option>
                                        @endif
                                    </select>
                                </div>
                            </div>
                        </div>
                        @if ($allow_payment)
                            <div class="section py-0">
                                <div class="col-text font-medium my-2 @if(current_language()->direction == 'rtl') text-right @endif">{{ ___('Pay Via') }}</div>
                                <div class="form-group">
                                    <div class="form-line">
                                        <select name="pay_via" id="pay_via" class="form-control @if(current_language()->direction == 'rtl') text-right @endif" @if(current_language()->direction == 'rtl') dir="rtl" @endif required>
                                            <option value="pay_online">{{ ___('Pay Online') }}</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        @else
                            <input name="pay_via" id="pay_via" type="hidden" value="pay_on_counter">
                        @endif
                        <div class="section">
                            <div class="col-text font-medium my-2 @if(current_language()->direction == 'rtl') text-right @endif">{{ ___('Ordering For') }}</div>
                            <div class="form-group">
                                <div class="form-line">
                                    <input type="text" name="name" class="form-control @if(current_language()->direction == 'rtl') text-right @endif"
                                        placeholder="{{ ___('Your Name') }}" required @if(current_language()->direction == 'rtl') dir="rtl" @endif>
                                </div>
                            </div>
                            <div class="form-group" id="table-number-field">
                                <div class="form-line">
                                    <input type="number" name="table" class="form-control"
                                        placeholder="{{ ___('Table Number') }}">
                                </div>
                            </div>
                            <div class="form-group" id="phone-number-field">
                                <div class="form-line">
                                    <input type="tel" name="phone-number" id="phone-number-input" class="form-control @if(current_language()->direction == 'rtl') text-right @endif"
                                        style="direction: ltr;     font-family: 'pelak';" placeholder="{{ ___('Phone Number') }}"
                                        pattern="^(?:\+?98|0098|0)?9\d{9}$" inputmode="numeric" maxlength="13">
                                </div>
                            </div>
                            <div class="form-group" id="address-field">
                                <div class="form-line">
                                    <textarea class="form-control @if(current_language()->direction == 'rtl') text-right @endif" name="address" placeholder="{{ ___('Address') }}" rows="1" @if(current_language()->direction == 'rtl') dir="rtl" @endif></textarea>
                                </div>
                            </div>
                            <div class="form-group">
                                <div class="form-line">
                                    <textarea class="form-control @if(current_language()->direction == 'rtl') text-right @endif" name="message" placeholder="{{ ___('Message') }}" rows="1" @if(current_language()->direction == 'rtl') dir="rtl" @endif></textarea>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
                @if ($allow_order)
                    <!-- Bottom Panel  -->
                    <div class="footer footer-extras">
                        <div class="clearfix"></div>
                        <div class="section">
                            <small class="form-error"></small>
                            <button type="submit" class="btn btn-primary btn-block"
                                id="submit-order-button">{{ ___('Send Order') }}
                            </button>
                        </div>
                    </div>
                    <!-- Bottom Panel  -->
                @endif
            </form>
        </div>
        <div class="order-success-message none">
            <i class="icon-feather-check qr-success-icon"></i>
            <h4>{{ ___('Sent Successfully') }}</h4>
            <div class="pay-now-section" id="pay-now-section" style="display: none;">
                <p style="margin-bottom: 12px; color: #166534; font-weight: 600;">سفارش شما با موفقیت ثبت شد</p>
                <button type="button" class="pay-now-btn" id="pay-now-button">
                    <i class="icon-feather-credit-card"></i> پرداخت کنید
                </button>
            </div>
        </div>
    </div>
    <!--Customized Menu-->

    <!-- مودال تایید سفارش -->
    <div id="order-confirmation-modal" class="order-confirmation-modal">
        <div class="order-confirmation-content">
            <div class="order-confirmation-header">
                <h3>تایید سفارش</h3>
                <button type="button" class="btn-close-modal" id="close-confirmation-modal">
                    <i class="icon-feather-x"></i>
                </button>
            </div>
            <div class="order-confirmation-body">
                <div id="order-summary-content">
                    <!-- محتوای خلاصه سفارش اینجا نمایش داده می‌شود -->
                </div>

                <div class="otp-verification-section" id="otp-section" style="display: none;">
                    <h4 style="margin-bottom: 12px; font-size: 16px; font-weight: 600;">تایید شماره همراه</h4>
                    <p style="color: var(--subheading-color); font-size: 14px; margin-bottom: 16px;">
                        کد تایید به شماره <strong id="otp-phone-display"></strong> ارسال شد
                    </p>
                    <div class="otp-input-group">
                        <input type="text" id="otp-code-input" class="otp-input @if(current_language()->direction == 'rtl') text-right @endif" placeholder="کد 6 رقمی"
                            maxlength="6" inputmode="numeric" pattern="[0-9]{6}" autocomplete="one-time-code" enterkeyhint="done" @if(current_language()->direction == 'rtl') dir="rtl" @endif>
                    </div>
                    <button type="button" class="send-otp-btn" id="verify-otp-btn">تایید کد</button>
                    <button type="button" class="send-otp-btn" id="resend-otp-btn"
                        style="    background: var(--placeholder-color);margin-top: 8px;color: var(--secondary-color);">ارسال
                        مجدد کد</button>
                    <div id="otp-error" style="color: #ef4444; font-size: 14px; margin-top: 12px; display: none;"></div>
                </div>
            </div>
            <div class="order-confirmation-footer">
                <button type="button" class="btn-confirm" id="confirm-order-btn">تایید و ادامه</button>

                <button type="button" class="btn-cancel" id="cancel-order-btn">انصراف</button>
            </div>
        </div>
    </div>

    <!-- Customized Menu -->
    <div id="menuCustomize" class="sidenav bottom">
        <div class="sidebar-header">
            <button type="button" id="dismiss" class="btn mr-auto">
                <i class="icon-feather-x"></i>
            </button>
            <div class="navbar-heading">
                <h4></h4>
            </div>

        </div>
        <div class="sidebar-wrapper">
            <div class="section">
                <p class="mb-0 customize-item-description"></p>
            </div>
            <div class="line-separate mt-0"></div>
            <div id="menu-variants">
                <div>
                    <div class="section">
                        <div class="extras-heading">
                            <div class="title"></div>
                        </div>
                        <div class="menu-variant-option">
                            <div class="extras menu-extra-item">
                                <label for="checkbox0" class="extra-item-title mb-0"></label>
                                <div class="d-flex align-items-center">
                                    <div class="custom-control custom-radio mr-sm-2">
                                        <input type="radio" name="variant" class="custom-control-input"
                                            id="checkbox0">
                                        <label class="custom-control-label" for="checkbox0"></label>
                                    </div>
                                </div>
                            </div>
                            <div class="extras menu-extra-item">
                                <label for="checkbox1" class="extra-item-title mb-0"></label>
                                <div class="d-flex align-items-center">
                                    <div class="custom-control custom-radio mr-sm-2">
                                        <input type="radio" name="variant" class="custom-control-input"
                                            id="checkbox1">
                                        <label class="custom-control-label" for="checkbox1"></label>
                                    </div>
                                </div>
                            </div>
                            <div class="extras menu-extra-item">
                                <label for="checkbox2" class="extra-item-title mb-0"></label>
                                <div class="d-flex align-items-center">
                                    <div class="custom-control custom-radio mr-sm-2">
                                        <input type="radio" name="variant" class="custom-control-input"
                                            id="checkbox2">
                                        <label class="custom-control-label" for="checkbox2"></label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="line-separate mt-0"></div>
                </div>
            </div>
            <div class="section menu-extra-wrapper">
                <div class="extras-heading">
                    <div class="title">{{ ___('Extras') }}</div>
                    <small>{{ ___('Please select extra items') }}</small>
                </div>
                <div id="customize-extras">
                </div>
            </div>
        </div>
        <!-- Bottom Panel  -->
        <div class="footer footer-extras">
            <div class="clearfix"></div>
            <div class="section">
                <div class="row no-gutters">
                    <div class="col-3 p-r-10 d-flex justify-content-center align-items-center">
                        <div class="add-menu">
                            <div class="add-btn add-item-btn">
                                <div class="wrapper h-100">
                                    <div class="addition menu-order-quantity-decrease">
                                        <i class="icon-feather-minus"></i>
                                    </div>
                                    <div class="count">
                                        <span class="num" id="menu-order-quantity">1</span>
                                    </div>
                                    <div class="addition menu-order-quantity-increase">
                                        <i class="icon-feather-plus"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-9 p-l-10">
                        <button type="button" class="btn btn-primary btn-block"
                            id="add-order-button">{{ ___('Add') }} <span class="pelak"
                                id="order-price"></span></button>
                    </div>
                </div>
            </div>
        </div>
        <!-- Bottom Panel  -->
    </div>
    <!--Customized Menu-->

    @if (@$postOptions->allow_call_waiter)
        <div class="cw-floating-wrap">
            @include('partials.call-waiter-panel', [
                'post' => $post,
                'postOptions' => $postOptions,
                'source' => 'menu',
                'triggerClass' => 'cw-trigger-floating',
                'part' => 'trigger',
            ])
        </div>
        @include('partials.call-waiter-panel', [
            'post' => $post,
            'postOptions' => $postOptions,
            'source' => 'menu',
            'part' => 'modal',
        ])
        <style>
            .cw-floating-wrap {
                position: fixed;
                left: 1rem;
                bottom: 5.5rem;
                z-index: 1200;
            }
            .cw-trigger-floating {
                width: auto !important;
                min-width: 3.2rem;
                height: 3.2rem;
                border-radius: 999px !important;
                padding: 0 1rem !important;
                box-shadow: 0 10px 24px rgba(217, 119, 6, 0.35);
            }
            .cw-trigger-floating span {
                font-size: 0.82rem;
            }
        </style>
    @endif

    <div class="overlay"></div>

@endsection

@push('style_at_top')
    <style>
        .welcome-image .brand-logo-dark {
            display: none;
        }

        [data-theme="dark"] .welcome-image .brand-logo-light {
            display: none;
        }

        [data-theme="dark"] .welcome-image .brand-logo-dark {
            display: block;
        }
    </style>
@endpush

@push('scripts_at_bottom')
    <script>
        // const avatarPath = {{ asset('storage/logo/cb.png') }};
        const avatarPath = "{{ asset('storage/logo/call-button.png') }}";

        $('.user-lang-switcher').on('click', '.dropdown-item', function(e) {
            e.preventDefault();
            var code = $(this).data('code');
            if (code != null) {
                $('#user-lang').html(code.toUpperCase());
                $.cookie('Quick_user_lang_code', code, {
                    path: '/'
                });
                location.reload();
            }
        });
    </script>
    <script src="{{ asset('assets/global/bootstrap/js/bootstrap.min.js') }}"></script>
    <script src="{{ asset('assets/global/js/jquery.lazyload.min.js') }}"></script>
    <script src="{{ asset('assets/global/js/tippy.all.min.js') }}"></script>
    <script src="{{ asset('assets/global/js/jquery.cookie.min.js') }}"></script>
    <script src="{{ asset('assets/global/js/md5.min.js') }}"></script>
    <script src="{{ asset('assets/post_templates/' . $theme . '/lib/lightbox/lightgallery.min.js') }}"></script>
    <script src="{{ asset('assets/post_templates/' . $theme . '/lib/node-waves/waves.min.js') }}"></script>
    <script src="{{ asset('assets/global/js/otp-autofill.js') }}"></script>
    <script src="{{ asset('assets/post_templates/' . $theme . '/js/modern-flow.js?ver=' . config('appinfo.version')) }}">
    </script>
        <script>
            (function(){
                // Normalize Persian/Arabic-Indic digits to ASCII 0-9
                function normalizeDigits(str){
                    if(!str) return str;
                    // Persian digits \u06F0-\u06F9
                    str = str.replace(/[\u06F0-\u06F9]/g, function(c){
                        return String.fromCharCode(c.charCodeAt(0) - 0x06F0 + 48);
                    });
                    // Arabic-Indic digits \u0660-\u0669
                    str = str.replace(/[\u0660-\u0669]/g, function(c){
                        return String.fromCharCode(c.charCodeAt(0) - 0x0660 + 48);
                    });
                    return str;
                }

                function bindNormalize(el){
                    if(!el) return;
                    el.addEventListener('input', function(e){
                        var pos = this.selectionStart;
                        var before = this.value;
                        var after = normalizeDigits(before);
                        if(after !== before){
                            this.value = after;
                            try{ this.setSelectionRange(pos, pos); }catch(err){}
                        }
                    });
                    if(el.form){
                        el.form.addEventListener('submit', function(){
                            el.value = normalizeDigits(el.value);
                        });
                    }
                }

                document.addEventListener('DOMContentLoaded', function(){
                    var phoneEls = Array.prototype.slice.call(document.querySelectorAll('input[type=tel], input[name*=phone]'));
                    phoneEls.forEach(bindNormalize);
                    var otp = document.getElementById('otp-code-input');
                    if(otp) bindNormalize(otp);

                    if (otp && window.OtpAutofill) {
                        window.OtpAutofill.attachOtpAutofill(otp, function(code) {
                            if (code.length === 6) {
                                var verifyBtn = document.getElementById('verify-otp-btn');
                                if (verifyBtn) verifyBtn.click();
                            }
                        });
                    }

                    var sendOrderForm = document.getElementById('send-order-form');
                    if(sendOrderForm){
                        sendOrderForm.addEventListener('submit', function(){
                            phoneEls.forEach(function(el){ el.value = normalizeDigits(el.value); });
                            if(otp) otp.value = normalizeDigits(otp.value);
                        });
                    }
                });
            })();
        </script>
@endpush
