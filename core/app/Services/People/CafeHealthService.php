<?php

namespace App\Services\People;

use App\Models\AssistGrant;
use App\Models\PrJournalEntry;

/**
 * Human-centred relationship health for a café.
 *
 * Deliberately returns a warm state + a short human reason instead of a
 * numeric score: relationships are not reduced to a number.
 */
class CafeHealthService
{
    /**
     * @return array{key:string,label:string,reason:string,tone:string}
     */
    public function forGrant(AssistGrant $grant): array
    {
        $last = $grant->last_interaction_at;
        $openHelp = PrJournalEntry::query()
            ->where('restaurant_id', $grant->restaurant_id)
            ->where('needs_help', true)
            ->where('created_at', '>=', now()->subDays(30))
            ->exists();

        if ($grant->relationship_status === 'inactive') {
            return $this->state('inactive', 'رابطه غیرفعال', 'مدتیه از این مجموعه خبری نیست؛ شاید یه سر زدن دوستانه خوب باشه.', 'muted');
        }

        if ($openHelp) {
            return $this->state('needs_attention', 'نیازمند توجه', 'این مجموعه یه کمک ناتمام داره که منتظر پیگیریه.', 'attention');
        }

        if ($last === null) {
            return $this->state('new', 'تازه با ما آشنا شده', 'هنوز اولین دیدار ثبت نشده؛ یه آشنایی گرم شروع خوبیه.', 'new');
        }

        if ($last->lt(now()->subDays(21))) {
            return $this->state('needs_attention', 'نیازمند توجه', 'بیش از سه هفته‌ست سر نزدیم؛ یه حال‌وپرس ساده می‌تونه رابطه رو زنده نگه داره.', 'attention');
        }

        if ($grant->relationship_status === 'growing' || $last->gt(now()->subDays(7))) {
            return $this->state('growing', 'رابطه در حال رشد', 'تازه‌ها با هم در تماس بودیم و رابطه داره گرم‌تر می‌شه.', 'growing');
        }

        return $this->state('healthy', 'رابطه سالم', 'رابطه با این مجموعه در مسیر خوبیه.', 'healthy');
    }

    private function state(string $key, string $label, string $reason, string $tone): array
    {
        return ['key' => $key, 'label' => $label, 'reason' => $reason, 'tone' => $tone];
    }
}
