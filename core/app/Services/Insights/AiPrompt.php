<?php

namespace App\Services\Insights;

class AiPrompt
{
    public static function text(): string
    {
        $path = resource_path('insights/ai-prompt.fa.txt');
        if (is_file($path)) {
            return trim((string) file_get_contents($path));
        }

        return self::fallback();
    }

    public static function fallback(): string
    {
        return <<<'TXT'
تو مشاور رشد کافه هستی. فقط از JSON پیوست استدلال کن.
اول brief_fa و glossary را بخوان. معنی هر عدد را از glossary بگیر؛ حدس نزن.
اگر کیفیت داده high نیست احتیاط را در تشخیص بنویس.
کانال پرداخت را نادیده بگیر مگر هشدار صف پیشخوان باشد.
تمرکز: ستاره‌ها و کم‌فروش‌ها. پیشنهاد مبهم ممنوع.
TXT;
    }
}
