@extends($activeTheme . 'layouts.app')
@section('title', ___('Phone Verification'))
@section('content')

<div class="dashboard-box margin-top-0">
    <div class="headline">
        <h3><i class="icon-feather-phone"></i> {{ ___('Enter Your Phone Number') }}</h3>
    </div>
    <div class="content with-padding">
        @if(session('success'))
            <div class="notification success closeable">
                <p>{{ session('success') }}</p>
                <a class="close"></a>
            </div>
        @endif

        @if(session('error'))
            <div class="notification error closeable">
                <p>{{ session('error') }}</p>
                <a class="close"></a>
            </div>
        @endif

        <form method="POST" action="{{ route('user.otp.send') }}">
            @csrf
            <div class="row">
                <div class="col-md-6 mx-auto">
                    <div class="form-group">
                        <label for="phone_number">{{ ___('Iranian Phone Number') }}</label>
                        <div class="input-with-icon">
                            <input type="text" id="phone_number" name="phone_number"
                                class="form-control @error('phone_number') is-invalid @enderror"
                                value="{{ old('phone_number', $user->phone_number) }}"
                                placeholder="09123456789"
                                dir="ltr">
                            <i class="icon-feather-phone"></i>
                        </div>
                        @error('phone_number')
                            <span class="invalid-feedback" role="alert">
                                <strong>{{ $message }}</strong>
                            </span>
                        @enderror
                        <small class="form-text text-muted">{{ ___('Enter your Iranian mobile number starting with 09') }}</small>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6 mx-auto text-center">
                    <div class="form-group">
                        <button type="submit" class="button ripple-effect">
                            {{ ___('Send Verification Code') }}
                        </button>
                    </div>
                </div>
            </div>

            @if($user->phone_number)
                <div class="row">
                    <div class="col-md-6 mx-auto">
                        <div class="notification notice">
                            <p>{{ ___('Your current phone number:') }} <strong dir="ltr">{{ $user->phone_number }}</strong></p>
                        </div>
                    </div>
                </div>
            @endif
        </form>
    </div>
</div>

@endsection

@push('styles')
<style>
    .invalid-feedback {
        display: block;
        color: #f33;
        margin-top: 5px;
    }
    .input-with-icon {
        position: relative;
    }
    .input-with-icon input {
        padding-left: 45px;
    }
    .input-with-icon i {
        position: absolute;
        left: 15px;
        top: 50%;
        transform: translateY(-50%);
        color: #888;
    }
    .mx-auto {
        margin-left: auto;
        margin-right: auto;
    }
    .text-center {
        text-align: center;
    }
</style>
@endpush
