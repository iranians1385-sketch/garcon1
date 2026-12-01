<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

class LandingPlansSeeder extends Seeder
{
    public function run(): void
    {
        if (Plan::query()->exists()) {
            return;
        }

        $plans = [
            [
                'name' => 'پایه',
                'description' => 'منوی دیجیتال QR و سفارش‌گیری آنلاین — مناسب کافه و مجموعه‌های کوچک.',
                'monthly_price' => 3900000,
                'annual_price' => 39000000,
                'lifetime_price' => 0,
                'recommended' => 'no',
                'position' => 1,
                'settings' => [
                    'category_limit' => 20,
                    'menu_limit' => 50,
                    'scan_limit' => 1000,
                    'allow_ordering' => 1,
                    'hide_branding' => 0,
                    'advertisements' => 1,
                    'custom_features' => null,
                ],
            ],
            [
                'name' => 'استاندارد',
                'description' => 'کنترل میز، پرداخت آنلاین و رهگیری سفارش برای سالن و مطبخ.',
                'monthly_price' => 6900000,
                'annual_price' => 69000000,
                'lifetime_price' => 0,
                'recommended' => 'yes',
                'position' => 2,
                'settings' => [
                    'category_limit' => 50,
                    'menu_limit' => 150,
                    'scan_limit' => 5000,
                    'allow_ordering' => 1,
                    'hide_branding' => 1,
                    'advertisements' => 0,
                    'custom_features' => null,
                ],
            ],
            [
                'name' => 'حرفه‌ای',
                'description' => 'حسابداری، گزارش‌های فروش و مدیریت کارکنان در یک پنل یکپارچه.',
                'monthly_price' => 9900000,
                'annual_price' => 99000000,
                'lifetime_price' => 0,
                'recommended' => 'no',
                'position' => 3,
                'settings' => [
                    'category_limit' => 999,
                    'menu_limit' => 999,
                    'scan_limit' => 999,
                    'allow_ordering' => 1,
                    'hide_branding' => 1,
                    'advertisements' => 0,
                    'custom_features' => null,
                ],
            ],
            [
                'name' => 'سازمانی',
                'description' => 'چندشعبه، استقرار سفارشی و پشتیبانی اختصاصی برای مجموعه‌های بزرگ.',
                'monthly_price' => 0,
                'annual_price' => 0,
                'lifetime_price' => 0,
                'recommended' => 'no',
                'position' => 4,
                'settings' => [
                    'category_limit' => 999,
                    'menu_limit' => 999,
                    'scan_limit' => 999,
                    'allow_ordering' => 1,
                    'hide_branding' => 1,
                    'advertisements' => 0,
                    'custom_features' => null,
                ],
            ],
        ];

        foreach ($plans as $plan) {
            Plan::create([
                'name' => $plan['name'],
                'description' => $plan['description'],
                'translations' => (object) [
                    'fa' => (object) [
                        'name' => $plan['name'],
                        'description' => $plan['description'],
                    ],
                ],
                'monthly_price' => $plan['monthly_price'],
                'annual_price' => $plan['annual_price'],
                'lifetime_price' => $plan['lifetime_price'],
                'settings' => (object) $plan['settings'],
                'recommended' => $plan['recommended'],
                'position' => $plan['position'],
                'status' => 1,
            ]);
        }
    }
}
