@extends($activeTheme . 'layouts.app')
@section('title', ___('Verify OTP Code'))
@section('content')

<div class="dashboard-box margin-top-0">
    <div class="headline">
        <h3><i class="icon-feather-check-circle"></i> {{ ___('Enter Verification Code') }}</h3>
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

        <div class="notification notice">
            <p>{{ ___('A verification code has been sent to your phone number:') }} <strong dir="ltr">{{ $phone_number }}</strong></p>
        </div>

        <!-- نمایش کد OTP در محیط توسعه -->
        @if(isset($dev_otp))
            <div class="notification warning">
                <p><strong>{{ ___('Development Mode - OTP Code:') }}</strong> {{ $dev_otp }}</p>
                <p>{{ ___('In production, this code will be sent via SMS') }}</p>
            </div>
        @endif

        <form method="POST" action="{{ route('user.otp.verify.submit') }}">
            @csrf
            <div class="row">
                <div class="col-md-6 mx-auto">
                    <div class="form-group">
                        <label for="otp_code">{{ ___('Verification Code') }}</label>
                        <input type="text" id="otp_code" name="otp_code"
                            class="form-control @error('otp_code') is-invalid @enderror"
                            value="{{ old('otp_code') }}"
                            placeholder="------"
                            maxlength="6"
                            inputmode="numeric"
                            pattern="[0-9]*"
                            autocomplete="one-time-code"
                            dir="ltr">
                        @error('otp_code')
                            <span class="invalid-feedback" role="alert">
                                <strong>{{ $message }}</strong>
                            </span>
                        @enderror
                        <small class="form-text text-muted">{{ ___('Enter the 6-digit code sent to your phone') }}</small>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6 mx-auto text-center">
                    <div class="form-group">
                        <button type="submit" class="button ripple-effect">
                            {{ ___('Verify') }}
                        </button>

                        <a href="{{ route('user.otp.resend') }}" class="button dark ripple-effect mt-2">
                            {{ ___('Resend Code') }}
                        </a>

                        <a href="{{ route('user.otp.phone') }}" class="button gray ripple-effect mt-2">
                            {{ ___('Change Phone Number') }}
                        </a>
                    </div>
                </div>
            </div>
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
    .mx-auto {
        margin-left: auto;
        margin-right: auto;
    }
    .text-center {
        text-align: center;
    }
    .mt-2 {
        margin-top: 10px;
    }
</style>
@endpush

@push('scripts')
<script src="{{ asset('assets/global/js/otp-autofill.js') }}"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        var input = document.getElementById('otp_code');
        if (!input) return;

        input.focus();

        if (window.OtpAutofill) {
            window.OtpAutofill.attachOtpAutofill(input, function(code) {
                if (code.length === 6 && input.form) {
                    input.form.requestSubmit();
                }
            });
        }
    });
</script>
@endpush