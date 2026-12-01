<?php

return [
    'params' => [
        'merchant-id' => env('ZARINPAL_MERCHANT_ID'),

        // Leave it empty if you're passing the callback url when doing the request
        'callback-url' => env('ZARINPAL_CALLBACK_URL'),

        // A summary of your product or application, if needed
        'description' => env('ZARINPAL_DESCRIPTION', 'Garcon Payment'),
    ],

    // Set to true if you are in the development environment
    'testing' => (bool) env('ZARINPAL_SANDBOX', false),

    // Required for partial refunds on some Zarinpal accounts (from merchant panel)
    'access_token' => env('ZARINPAL_ACCESS_TOKEN'),
];
