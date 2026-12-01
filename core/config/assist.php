<?php

/*
|--------------------------------------------------------------------------
| Garcon Assist — delegated access permission registry
|--------------------------------------------------------------------------
|
| This registry is the single source of truth for what a Community Partner
| (PR) may do inside a partner café workspace. Anything not listed under
| "allowed" (or explicitly granted from "restricted") is denied, and every
| permission matching "forbidden" is denied unconditionally — even if a
| grant row or template mistakenly contains it.
|
| Enforcement happens in App\Services\People\AssistPermissions and the
| EnsureAssistAccess middleware, never by hiding UI elements.
|
*/

return [
    // Assist session lifetime in minutes.
    'session_ttl_minutes' => (int) env('ASSIST_SESSION_TTL_MINUTES', 240),

    'allowed' => [
        'assist.cafe.profile.view' => 'مشاهده نمای کلی کافه',
        'assist.menu.view' => 'مشاهده منو',
        'assist.menu.category.manage' => 'مدیریت دسته‌بندی‌های منو',
        'assist.menu.item.manage' => 'مدیریت آیتم‌های منو',
        'assist.menu.image.manage' => 'مدیریت تصاویر منو',
        'assist.tables.view' => 'مشاهده میزها و کانترها',
        'assist.tables.manage' => 'مدیریت میزها و کانترها',
        'assist.orders.view' => 'مشاهده سفارش‌های عملیاتی',
        'assist.orders.status.update' => 'به‌روزرسانی وضعیت سفارش',
        'assist.settings.operational' => 'پیکربندی تنظیمات غیرمالی',
        'assist.reports.operational.view' => 'مشاهده گزارش‌های عملیاتی',
    ],

    /*
     * Restricted permissions are never part of a default template. They can
     * only be added to a grant explicitly by Garcon management, and Assist
     * exposes no endpoint for most of them (they exist here so attempts are
     * recognised and denied/logged rather than silently ignored).
     */
    'restricted' => [
        'assist.orders.cancel' => 'لغو سفارش',
        'assist.customers.view_masked' => 'مشاهده محدود اطلاعات مشتری',
        'assist.staff.view' => 'مشاهده کارکنان کافه',
        'assist.sms.send' => 'ارسال پیامک',
    ],

    /*
     * Forbidden: pattern => label. Patterns support a trailing ".*" wildcard.
     * These can never be granted to a Community Partner.
     */
    'forbidden' => [
        'finance.*' => 'حسابداری و مدیریت مالی',
        'transactions.*' => 'تراکنش‌ها',
        'payments.*' => 'پرداخت‌ها و درگاه پرداخت',
        'settlements.*' => 'تسویه‌حساب',
        'salary.*' => 'حقوق کارکنان',
        'subscription.*' => 'اشتراک و پرداخت پلتفرم',
        'sms_credit.*' => 'اعتبار پیامکی',
        'staff.manage' => 'مدیریت کارکنان',
        'staff.users.manage' => 'مدیریت حساب کارکنان',
        'staff.roles.manage' => 'مدیریت نقش‌ها و دسترسی‌ها',
        'ownership.*' => 'تغییر مالکیت کسب‌وکار',
        'security.*' => 'تنظیمات امنیتی و گذرواژه',
        'business.delete' => 'حذف دائمی کسب‌وکار',
        'data.delete' => 'حذف داده‌های تاریخی',
        'assist.grants.manage' => 'مدیریت دسترسی‌های Assist',
        'assist.permissions.escalate' => 'ارتقای دسترسی خود',
    ],

    'templates' => [
        'standard' => [
            'label' => 'همراه استاندارد',
            'permissions' => [
                'assist.cafe.profile.view',
                'assist.menu.view',
                'assist.menu.category.manage',
                'assist.menu.item.manage',
                'assist.menu.image.manage',
                'assist.tables.view',
                'assist.tables.manage',
                'assist.orders.view',
                'assist.orders.status.update',
                'assist.settings.operational',
                'assist.reports.operational.view',
            ],
        ],
        'menu_helper' => [
            'label' => 'کمک‌یار منو',
            'permissions' => [
                'assist.cafe.profile.view',
                'assist.menu.view',
                'assist.menu.category.manage',
                'assist.menu.item.manage',
                'assist.menu.image.manage',
                'assist.tables.view',
            ],
        ],
        'operations_helper' => [
            'label' => 'کمک‌یار عملیات',
            'permissions' => [
                'assist.cafe.profile.view',
                'assist.menu.view',
                'assist.tables.view',
                'assist.tables.manage',
                'assist.orders.view',
                'assist.orders.status.update',
                'assist.reports.operational.view',
            ],
        ],
    ],

    'relationship_statuses' => [
        'new' => 'همکار تازه',
        'growing' => 'رابطه در حال رشد',
        'healthy' => 'رابطه سالم',
        'needs_attention' => 'نیازمند توجه',
        'inactive' => 'رابطه غیرفعال',
    ],

    'journal_types' => [
        'friendly_conversation' => 'گفت‌وگوی دوستانه',
        'training' => 'آموزش',
        'problem_solving' => 'حل مسئله',
        'product_introduction' => 'معرفی قابلیت',
        'feedback' => 'دریافت بازخورد',
        'relationship' => 'ساختن رابطه',
    ],

    'journal_moods' => [
        'great' => 'عالی',
        'good' => 'خوب',
        'neutral' => 'معمولی',
        'tough' => 'سخت',
    ],

    'community_types' => [
        'win' => 'یه برد کوچیک',
        'shoutout' => 'قدردانی',
        'story' => 'داستان کافه',
        'discovery' => 'کشف تازه',
        'feedback' => 'بازخورد محصول',
    ],
];
