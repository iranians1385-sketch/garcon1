<?php

return [
    // Console API token from https://console.melipayamak.com
    'api-token' => env('MELIPAYAMAK_API_TOKEN'),

    // Dedicated / shared sender line number
    'from' => env('MELIPAYAMAK_FROM'),

    // Optional shared-service pattern id for OTP (ارسال خدماتی)
    'otp-body-id' => env('MELIPAYAMAK_OTP_BODY_ID'),
];
