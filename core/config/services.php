<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme' => 'https',
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'facebook' => [
        'client_id' => env('FACEBOOK_CLIENT_ID'),
        'client_secret' => env('FACEBOOK_CLIENT_SECRET'),
        'redirect' => env('APP_URL') . '/auth/facebook/callback',
    ],

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('APP_URL') . '/auth/google/callback'
    ],

    'fcm' => [
        'project_id' => env('FCM_PROJECT_ID'),
        'enabled' => env('FCM_ENABLED', false),
    ],

    'mobile_realtime' => [
        'enabled' => env('MOBILE_REALTIME', true),
        'host' => env('MOBILE_WS_HOST', '127.0.0.1'),
        'port' => (int) env('MOBILE_WS_PORT', 8091),
        'path' => env('MOBILE_WS_PATH', '/mobile-ws'),
        'public_ws_url' => env('MOBILE_WS_PUBLIC_URL', ''),
        'token_ttl' => (int) env('MOBILE_WS_TOKEN_TTL', 3600),
        'poll_ms' => (int) env('MOBILE_WS_POLL_MS', 1000),
        'keep_days' => (int) env('MOBILE_WS_KEEP_DAYS', 7),
    ],


    // Waiter voice assistant (on-device Vosk + Shenava/شنوا ONNX). Leave empty to serve from /assets/voice/.
    'voice_assistant' => [
        'model_url' => env('VOICE_MODEL_URL'),
        'model_version' => env('VOICE_MODEL_VERSION', 'fa-small-0.42'),
        'shenava_url' => env('SHENAVA_MODEL_URL'),
        'shenava_version' => env('SHENAVA_MODEL_VERSION', 'koochik-ctc-v1.0'),
    ],

    'gisoo' => [
        'enabled' => env('GISOO_ENABLED', false),
        'base_url' => env('GISOO_BASE_URL', 'https://gisoo.pro/api'),
        'api_key' => env('GISOO_API_KEY'),
        'model' => env('GISOO_MODEL', 'DeepSeek-V4.1-Flash'),
        'timeout' => (int) env('GISOO_TIMEOUT', 8),
        'ca_bundle' => env('GISOO_CA_BUNDLE'),
    ],
];
