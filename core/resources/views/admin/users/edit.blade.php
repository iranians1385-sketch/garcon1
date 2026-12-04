@extends('admin.layouts.main')
@section('title', ___('Edit User'))
@section('content')
    <div class="row">
        <div class="col-lg-4 order-1 order-lg-0">
            @include('admin.users.userdetails')
        </div>
        <div class="col-lg-8 order-0 order-lg-1">
            <ul class="nav nav-pills flex-column flex-md-row mb-3">
                <li class="nav-item"><a class="nav-link active" href="javascript:void(0);"><i
                            class="icon-feather-user me-2"></i>{{ ___('Account details') }}</a></li>
                <li class="nav-item"><a class="nav-link" href="{{ route('admin.users.password', $user->id) }}"><i
                            class="icon-feather-lock me-2"></i>{{ ___('Password') }}</a></li>
            </ul>

            <form id="user-avatar-delete" class="d-none"
                  action="{{ route('admin.users.deleteAvatar', $user->id) }}" method="POST"
                  onsubmit='return confirm("{{___('Are you sure?').' \n' . ___('It will refresh the page.')}}")'>
                @csrf
                @method('DELETE')
            </form>

            <form action="{{ route('admin.users.update', $user->id) }}" method="POST"
                  enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <div class="quick-card card">
                    <div class="card-header">
                        <h5>{{ ___('Account details') }}</h5>
                    </div>
                    <div class="card-body">
                        <div class="d-flex align-items-center gap-4 mb-4">
                            <img src="{{ asset('storage/profile/'.$user->image) }}" alt="user-avatar"
                                 class="d-block rounded" height="100" width="100" id="uploadedAvatar">
                            <div class="button-wrapper">
                                <label for="upload" class="btn btn-primary me-2 mb-2" tabindex="0">
                                    <i class="fas fa-upload"></i>
                                    <span class="d-none d-sm-block ms-2">{{ ___('Upload new photo') }}</span>
                                    <input name="avatar" type="file" id="upload" hidden
                                           onchange="readURL(this,'uploadedAvatar')"
                                           accept="image/png, image/jpeg">
                                </label>
                                <button form="user-avatar-delete" class="btn btn-label-danger mb-2"><i
                                        class="fas fa-close"></i><span
                                        class="d-none d-sm-block ms-2">{{ ___('Remove') }}</span></button>

                                <p class="text-muted mb-0">{{ ___('Allowed JPG, JPEG or PNG.') }}</p>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-12">
                                <div class="mb-3">
                                    <label class="form-label">{{ ___('Fullname') }} *</label>
                                    <input type="text" name="name" class="form-control"
                                           value="{{ $user->name }}" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">{{ ___('Username') }} *</label>
                                    <input type="text" name="username" class="form-control"
                                           value="{{ $user->username }}" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">{{ ___('Email Address') }} *</label>
                                    <div class="input-group mb-3">
                                        <input type="email" name="email" class="form-control"
                                               value="{{ $user->email }}" required>
                                        <button class="btn btn-primary quick-open-slide-panel" type="button"
                                                title="{{ ___('Send Email') }}" data-tippy-placement="top"
                                                data-panel-id="send-email-panel"><i
                                                class="far fa-send"></i></button>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">{{ ___('Phone Number') }}</label>
                                    <input type="tel" name="phone_number" id="user_phone_number" class="form-control"
                                           value="{{ old('phone_number', $user->phone_number) }}"
                                           placeholder="09xxxxxxxxx">
                                    <small id="community_partner_phone_hint" class="form-text" style="{{ $user->user_type === 'community_partner' ? '' : 'display:none;' }}">
                                        برای نقش PR، شمارهٔ موبایل معتبر الزامی است.
                                    </small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">اعتبار پیامکی</label>
                                    <input type="number" name="sms_credit_balance" class="form-control" min="0"
                                           value="{{ old('sms_credit_balance', (int) ($user->sms_credit_balance ?? 0)) }}">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">{{ ___('User Type') }}</label>
                                    <select name="user_type" class="form-control" required id="user_type_select">
                                        <option
                                            value="user" {{ ($user->user_type == 'user') ? "selected" : "" }}>{{ ___('User') }}</option>
                                        <option
                                            value="admin" {{ ($user->user_type == 'admin') ? "selected" : "" }}>{{ ___('Admin') }}</option>
                                        <option
                                            value="sales_rep" {{ ($user->user_type == 'sales_rep') ? "selected" : "" }}>{{ ___('Sales Representative') }}</option>
                                        <option
                                            value="community_partner" {{ ($user->user_type == 'community_partner') ? "selected" : "" }}>{{ ___('Community Partner (PR)') }}</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">{{ ___('Account status') }} *</label>
                                    <select name="status" class="form-control" required>
                                        <option value="0" {{ ($user->status == '0') ? "selected" : "" }}>{{ ___('Ban') }}</option>
                                        <option value="1" {{ ($user->status == '1') ? "selected" : "" }}>{{ ___('Active') }}</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">{{ ___('Email status') }} *</label>
                                    <select name="email_status" class="form-control" required>
                                        <option value="0">{{ ___('Unverified') }}</option>
                                        <option value="1" {{ (!is_null($user->email_verified_at)) ? "selected" : "" }}>{{ ___('Verified') }}</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">{{ ___('Order Service Fee') }} (%)</label>
                                    <input type="number"
                                           name="order_service_fee_rate"
                                           class="form-control"
                                           value="{{ user_options($user->id, 'order_service_fee_rate') !== false ? user_options($user->id, 'order_service_fee_rate') : 5 }}"
                                           min="0"
                                           max="100"
                                           step="0.1">
                                    <small class="text-muted">{{ ___('Default is 5%. Applied to online payments and counter orders.') }}</small>
                                </div>
                            </div>
                            <div class="col-md-4" id="sales_rep_commission_field" style="{{ $user->user_type === 'sales_rep' ? '' : 'display:none;' }}">
                                <div class="mb-3">
                                    <label class="form-label">{{ ___('Commission Rate') }} (% {{ ___('of platform fee') }})</label>
                                    <input type="number"
                                           name="sales_rep_commission_rate"
                                           class="form-control"
                                           value="{{ user_options($user->id, 'sales_rep_commission_rate') !== false ? user_options($user->id, 'sales_rep_commission_rate') : 0 }}"
                                           min="0"
                                           max="100"
                                           step="0.1">
                                    <small class="text-muted">{{ ___('Example: 0.5 means 0.5% of the platform service fee per order.') }}</small>
                                </div>
                            </div>
                            <div class="col-md-4" id="owner_sales_rep_field" style="{{ $user->user_type === 'user' ? '' : 'display:none;' }}">
                                <div class="mb-3">
                                    <label class="form-label">{{ ___('Sales Representative') }}</label>
                                    <select name="sales_rep_id" class="form-control">
                                        <option value="">{{ ___('None') }}</option>
                                        @foreach($salesReps as $salesRep)
                                            <option value="{{ $salesRep->id }}" {{ (int) $user->sales_rep_id === (int) $salesRep->id ? 'selected' : '' }}>
                                                {{ $salesRep->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-8">
                                <div class="mb-3">
                                    <label class="form-label">{{ ___('Private Restaurant Themes') }}</label>
                                    <div class="form-control h-auto">
                                        @foreach($privateTemplates as $templateFolder => $templateName)
                                            <div class="form-check">
                                                <input class="form-check-input"
                                                       type="checkbox"
                                                       name="allowed_private_templates[]"
                                                       value="{{ $templateFolder }}"
                                                       id="private-template-{{ $templateFolder }}"
                                                       @checked(in_array($templateFolder, $allowedPrivateTemplates, true))>
                                                <label class="form-check-label" for="private-template-{{ $templateFolder }}">
                                                    {{ $templateName }}
                                                </label>
                                            </div>
                                        @endforeach
                                    </div>
                                    <small class="text-muted">{{ ___('Enabled themes will be available to this user when creating or editing restaurants.') }}</small>
                                </div>
                            </div>
                            <div class="col-md-12">
                                <div class="">
                                    <label class="form-label">{{ ___('Country') }} *</label>
                                    <select name="country" class="form-control" required>
                                        <option value="" selected disabled>{{ ___('Choose') }}</option>
                                        @foreach (countries() as $country)
                                            <option value="{{ $country->id }}"
                                                    @if ($country->code == @$user->country_code) selected @endif>
                                                {{ $country->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer">
                        <button class="btn btn-primary">{{ ___('Save Changes') }}</button>
                    </div>
                </div>
            </form>

            @if($user->user_type === 'user')
                <div class="quick-card card border-danger mt-4">
                    <div class="card-header bg-danger text-white">
                        <h5 class="mb-0 text-white">{{ ___('Danger Zone') }}</h5>
                    </div>
                    <div class="card-body">
                        <p class="text-muted mb-3">{{ ___('Reset operational data description') }}</p>
                        <button type="button"
                                class="btn btn-outline-danger"
                                data-bs-toggle="modal"
                                data-bs-target="#reset-operational-data-modal"
                                @if($userRestaurants->isEmpty()) disabled @endif>
                            {{ ___('Reset operational data') }}
                        </button>
                        @if($userRestaurants->isEmpty())
                            <p class="text-muted small mt-2 mb-0">{{ ___('No restaurants found for operational data reset.') }}</p>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </div>

    @if($user->user_type === 'user')
        <div class="modal fade" id="reset-operational-data-modal" tabindex="-1"
             aria-labelledby="reset-operational-data-modal-label" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form action="{{ route('admin.users.resetOperationalData', $user->id) }}" method="POST">
                        @csrf
                        <div class="modal-header">
                            <h5 class="modal-title" id="reset-operational-data-modal-label">
                                {{ ___('Reset operational data') }}
                            </h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"
                                    aria-label="{{ ___('Close') }}"></button>
                        </div>
                        <div class="modal-body">
                            <div class="alert alert-warning">
                                {{ ___('Reset operational data warning') }}
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="reset_post_id">{{ ___('Restaurant selection') }}</label>
                                <select name="post_id" id="reset_post_id" class="form-control">
                                    <option value="">{{ ___('All restaurants') }}</option>
                                    @foreach($userRestaurants as $restaurant)
                                        <option value="{{ $restaurant->id }}">{{ $restaurant->title }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" name="reset_inventory" value="1"
                                       id="reset_inventory">
                                <label class="form-check-label" for="reset_inventory">
                                    {{ ___('Also reset inventory stock quantities') }}
                                </label>
                            </div>
                            <div class="mb-0">
                                <label class="form-label" for="confirm_text">{{ ___('Reset operational data confirm') }}</label>
                                <input type="text" name="confirm_text" id="confirm_text" class="form-control"
                                       placeholder="RESET" required autocomplete="off">
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                {{ ___('Cancel') }}
                            </button>
                            <button type="submit" class="btn btn-danger">
                                {{ ___('Reset operational data') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    <div id="send-email-panel"
         class="slidePanel slidePanel-right">
        <div class="slidePanel-scrollable">
            <div>
                <div class="slidePanel-content">
                    <header class="slidePanel-header">
                        <div class="slidePanel-overlay-panel">
                            <div class="slidePanel-heading">
                                <h2>{{ ___('Send Mail to') }} {{ $user->email }}</h2>
                            </div>
                            <div class="slidePanel-actions">
                                <button form="slidepanel-inner-form" class="btn btn-icon btn-primary"
                                        title="{{___('Send')}}">
                                    <i class="icon-feather-check"></i>
                                </button>
                                <button class="btn btn-icon btn-default slidePanel-close"
                                        title="{{___('Close')}}">
                                    <i class="icon-feather-x"></i>
                                </button>
                            </div>
                        </div>
                    </header>
                    <div class="slidePanel-inner">
                        <form id="slidepanel-inner-form" action="{{ route('admin.users.sendmail', $user->id) }}"
                              method="POST">
                            @csrf
                            <div class="row">
                                <div class="col-lg-6">
                                    <div class="mb-3">
                                        <label class="form-label">{{ ___('Subject') }} *</label>
                                        <input type="subject" name="subject" class="form-control" required>
                                    </div>
                                </div>
                                <div class="col-lg-6">
                                    <div class="mb-3">
                                        <label class="form-label">{{ ___('Reply to') }} *</label>
                                        <input type="email" name="reply_to" class="form-control"
                                               value="{{ request()->user()->email }}" required>
                                    </div>
                                </div>
                            </div>
                            <textarea name="message" rows="10" class="form-control tiny-editor"></textarea>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @push('scripts_vendor')
        <script src="{{ asset('assets/admin/plugins/tinymce/tinymce.min.js') }}"></script>
    @endpush
    @push('scripts_at_top')
        <script type="text/javascript">
            "use strict";
            var QuickMenu = {"page": "users"};
        </script>
    @endpush
    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const userTypeSelect = document.getElementById('user_type_select');
                const commissionField = document.getElementById('sales_rep_commission_field');
                const ownerSalesRepField = document.getElementById('owner_sales_rep_field');
                const phoneInput = document.getElementById('user_phone_number');
                const partnerPhoneHint = document.getElementById('community_partner_phone_hint');

                if (!userTypeSelect) return;

                const syncUserTypeFields = () => {
                    const type = userTypeSelect.value;
                    if (commissionField) {
                        commissionField.style.display = type === 'sales_rep' ? '' : 'none';
                    }
                    if (ownerSalesRepField) {
                        ownerSalesRepField.style.display = type === 'user' ? '' : 'none';
                    }
                    if (phoneInput) {
                        phoneInput.required = type === 'community_partner';
                    }
                    if (partnerPhoneHint) {
                        partnerPhoneHint.style.display = type === 'community_partner' ? '' : 'none';
                    }
                };

                userTypeSelect.addEventListener('change', syncUserTypeFields);
                syncUserTypeFields();
            });
        </script>
    @endpush
@endsection
