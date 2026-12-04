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
    'session_ttl_minutes' => (int) env('ASSIST_SESSION_TTL_MINUTES', 60),

    'allowed' => [
        'assist.cafe.profile.view' => 'مشاهده اطلاعات پایه مجموعه',
        'assist.menu.view' => 'مشاهده منو',
        'assist.menu.category.manage' => 'افزودن و ویرایش دسته‌های منو',
        'assist.menu.item.manage' => 'افزودن و ویرایش آیتم‌ها و تصاویر منو',
        'assist.tables.view' => 'مشاهده میزها',
        'assist.tables.manage' => 'افزودن و ویرایش میزها و وضعیت سالن',
        'assist.orders.view' => 'مشاهده اطلاعات عملیاتی سفارش',
        'assist.orders.status.update' => 'تغییر وضعیت عملیاتی سفارش',
        'assist.settings.operational' => 'تغییر توضیح، ساعت کاری، نشانی و رنگ منو',
        'assist.loyalty.view' => 'مشاهده محدود باشگاه مشتریان با اطلاعات ماسک‌شده',
        'assist.inventory.view' => 'مشاهده موجودی و گزارش انبار',
        'assist.inventory.manage' => 'مدیریت عملیاتی موجودی بدون حذف یا اطلاعات مالی',
        'assist.access.roles.manage.limited' => 'انتساب نقش عملیاتی امن به کارکنان همین مجموعه',
    ],

    'restricted' => [],

    /*
     * Forbidden: pattern => label. Patterns support a trailing ".*" wildcard.
     * These can never be granted to a Community Partner.
     */
    'forbidden' => [
        'finance.*' => 'حسابداری و مدیریت مالی',
        'transactions.*' => 'تراکنش‌ها',
        'payments.*' => 'پرداخت‌ها و درگاه پرداخت',
        'settlements.*' => 'تسویه‌حساب',
        'reports.*' => 'گزارش‌ها',
        'analytics.*' => 'تحلیل و آمار حساس',
        'customers.*' => 'اطلاعات مشتریان',
        'loyalty.*' => 'باشگاه مشتریان',
        'orders.customer.*' => 'اطلاعات مشتریان در سفارش‌ها',
        'orders.customers.*' => 'اطلاعات مشتریان در سفارش‌ها',
        'salary.*' => 'حقوق کارکنان',
        'subscription.*' => 'اشتراک و پرداخت پلتفرم',
        'sms_credit.*' => 'اعتبار پیامکی',
        'staff.*' => 'اطلاعات و مدیریت کارکنان',
        'staff.manage' => 'مدیریت کارکنان',
        'staff.users.manage' => 'مدیریت حساب کارکنان',
        'staff.roles.manage' => 'مدیریت نقش‌ها و دسترسی‌ها',
        'ownership.*' => 'تغییر مالکیت کسب‌وکار',
        'security.*' => 'تنظیمات امنیتی و گذرواژه',
        'business.delete' => 'حذف دائمی کسب‌وکار',
        'data.delete' => 'حذف داده‌های تاریخی',
        'assist.orders.cancel' => 'لغو سفارش',
        'assist.inventory.ingredient.delete' => 'حذف مواد اولیه',
        'assist.inventory.cost.view' => 'مشاهده قیمت خرید و بهای تمام‌شده',
        'assist.inventory.suppliers.view' => 'مشاهده اطلاعات تأمین‌کنندگان',
        'assist.loyalty.customer.identity.view' => 'مشاهده هویت کامل اعضای باشگاه',
        'assist.loyalty.customer.export' => 'خروجی اطلاعات اعضای باشگاه',
        'assist.loyalty.sms.send' => 'ارسال پیامک باشگاه',
        'assist.access.roles.define' => 'تعریف یا ویرایش نقش‌ها',
        'assist.access.users.create' => 'ساخت حساب کارکنان',
        'assist.access.users.delete' => 'حذف حساب کارکنان',
        'assist.customers.*' => 'اطلاعات مشتریان',
        'assist.staff.*' => 'اطلاعات و عملیات کارکنان',
        'assist.sms.*' => 'ارسال پیامک از طرف مجموعه',
        'assist.reports.*' => 'گزارش‌های مالی یا عملیاتی',
        'assist.grants.manage' => 'مدیریت دسترسی‌های Assist',
        'assist.permissions.escalate' => 'ارتقای دسترسی خود',
    ],

    'templates' => [
        'basic_support' => [
            'label' => 'مشاهده و راهنمایی',
            'description' => 'دیدن اطلاعات مجموعه، منو و میزها؛ بدون تغییر تنظیمات یا سفارش‌ها.',
            'permissions' => [
                'assist.cafe.profile.view',
                'assist.menu.view',
                'assist.tables.view',
            ],
        ],
        'standard' => [
            'label' => 'همراه عملیات مجموعه',
            'description' => 'کمک کامل عملیاتی در منو، میز، وضعیت سفارش و تنظیمات عمومی؛ بدون مالی و اطلاعات مشتری.',
            'permissions' => [
                'assist.cafe.profile.view',
                'assist.menu.view',
                'assist.menu.category.manage',
                'assist.menu.item.manage',
                'assist.tables.view',
                'assist.tables.manage',
                'assist.orders.view',
                'assist.orders.status.update',
                'assist.settings.operational',
                'assist.loyalty.view',
                'assist.inventory.view',
                'assist.inventory.manage',
                'assist.access.roles.manage.limited',
            ],
        ],
        'menu_helper' => [
            'label' => 'همیار منو',
            'description' => 'مشاهده و ویرایش منو و تصاویر؛ بدون دسترسی به سفارش‌ها.',
            'permissions' => [
                'assist.cafe.profile.view',
                'assist.menu.view',
                'assist.menu.category.manage',
                'assist.menu.item.manage',
                'assist.tables.view',
            ],
        ],
        'operations_helper' => [
            'label' => 'همیار سالن و سفارش',
            'description' => 'مدیریت میزها و تغییر وضعیت سفارش؛ بدون تغییر منو یا تنظیمات.',
            'permissions' => [
                'assist.cafe.profile.view',
                'assist.tables.view',
                'assist.tables.manage',
                'assist.orders.view',
                'assist.orders.status.update',
            ],
        ],
        'custom' => [
            'label' => 'دسترسی سفارشی',
            'description' => 'فقط مجوزهای مشخص‌شده در انتخاب موردی پایین فعال می‌شوند.',
            'permissions' => [],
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
        'story' => 'داستان مجموعه',
        'discovery' => 'کشف تازه',
        'feedback' => 'بازخورد محصول',
    ],
];
