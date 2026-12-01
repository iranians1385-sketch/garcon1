<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Default SMS Driver
    |--------------------------------------------------------------------------
    |
    | Supported: "kavenegar", "smsir", "melipayamak"
    |
    */
    'driver' => env('SMS_DRIVER', 'kavenegar'),

    /*
    |--------------------------------------------------------------------------
    | OTP SMS Autofill Host
    |--------------------------------------------------------------------------
    |
    | Domain appended to OTP SMS for WebOTP / iOS autofill (@host #code).
    | Defaults to garcon.pro when empty (production domain).
    |
    */
    'otp_autofill_host' => env('SMS_OTP_AUTOFILL_HOST', 'garcon.pro'),
];
