<?php

/*
 * You can place your custom package configuration in here.
 */
return [

    /* Important Settings */

    // ======================================================================
    // never remove 'web', just put your middleware like auth or admin (if you have) here. eg: ['web','auth']
    'middlewares' => ['web'],
    // you can change default route from sms-admin to anything you want
    'route' => 'sms-admin',
    // SMS.ir Api Key (کلید وب‌سرویس از پنل برنامه‌نویسان)
    'api-key' => env('SMSIR_API_KEY'),
    // Your sms.ir line number
    'line-number' => env('SMSIR_LINE_NUMBER'),
    // OTP/verify template id from sms.ir panel (ارسال سریع) — required to reach blacklist numbers
    'otp-template-id' => env('SMSIR_OTP_TEMPLATE_ID'),
    // Parameter name inside the template, without # (e.g. CODE for #CODE#)
    'otp-param-name' => env('SMSIR_OTP_PARAM_NAME', 'CODE'),
    // ======================================================================
    // set true if you want log to the database
    'db-log' => env('SMSIR_DB_LOG', false),
    // if you don't want to include admin panel routes set this to false
    'panel-routes' => env('SMSIR_PANEL_ROUTES', false),
    /* Admin Panel Title */
    'title' => 'مدیریت پیامک ها',
    // How many log you want to show in sms-admin panel ?
    'in-page' => env('SMSIR_PANEL_IN_PAGE', true),
];
