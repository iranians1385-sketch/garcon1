<?php

namespace App\Services\Insights;

class OpportunityGenerator
{
    /**
     * @param  array<int, array<string, mixed>>  $stars
     * @param  array<int, array<string, mixed>>  $weak
     * @param  array<int, array<string, mixed>>  $pairs
     * @return array<int, array<string, mixed>>
     */
    public function generate(array $stars, array $weak, array $pairs, string $confidence, array $inventory = []): array
    {
        $opportunities = [];
        $pairByItem = $this->indexPairs($pairs);

        foreach ($stars as $star) {
            if (count($opportunities) >= 5) {
                break;
            }

            $trend = $star['wow_change']['pct'] ?? $star['wow_pct'] ?? null;
            $pair = $pairByItem[$star['item_id']] ?? null;
            $share = (float) ($star['share_of_d7_revenue_pct'] ?? 0);

            if ($trend !== null && $trend <= -10) {
                $opportunities[] = $this->make(
                    'star-decline-'.$star['item_id'],
                    $star,
                    'star_decline',
                    sprintf('ستاره در حال افت: %s', $star['name']),
                    'این آیتم هنوز از پرفروش‌های ۷روز است ولی تعدادش نسبت به هفته قبل افت کرده.',
                    sprintf(
                        'فروش «%s» در ۷روز %.0f٪ نسبت به هفته قبل افت کرده (تعداد %d، درآمد %s، سهم %.1f٪).',
                        $star['name'],
                        $trend,
                        $star['qty_d7'],
                        number_format((float) $star['revenue_d7']),
                        $share
                    ),
                    'جایگاه منو، موجودی ساعات اوج و قیمت را چک کنید. تخفیف کور روی ستاره ندهید.',
                    sprintf('بازگشت فروش تعدادی ۷روزه «%s» به سطح هفته قبل (%d عدد) یا بهتر', $star['name'], $star['qty_prev7'] ?? 0),
                    'تخفیف عمیق روی آیتم پرفروش؛ آسیب به حاشیه',
                    $inventory
                );
                continue;
            }

            $action = $pair
                ? sprintf('با «%s» باندل/پیشنهاد همراه بسازید و در منو کنار هم دیده شود.', $pair['other_name'])
                : 'در منو و پیشنهاد گارسون بیشتر دیده شود؛ آپسل روی همین آیتم.';

            $trendText = $trend === null
                ? (string) ($star['wow_change']['change_type'] ?? 'unknown')
                : sprintf('%+.0f٪', $trend);

            $opportunities[] = $this->make(
                'star-grow-'.$star['item_id'],
                $star,
                'star_grow',
                sprintf('رشد ستاره: %s', $star['name']),
                'این آیتم موتور فروش ۷روز است؛ باید بیشتر دیده شود نه اینکه تخفیف بخورد.',
                sprintf(
                    '«%s» ستاره ۷روز است (تعداد %d، درآمد %s، سهم %.1f٪، روند %s).',
                    $star['name'],
                    $star['qty_d7'],
                    number_format((float) $star['revenue_d7']),
                    $share,
                    $trendText
                ),
                $action,
                sprintf('افزایش حداقل ۱۵٪ فروش تعدادی «%s» در ۷روز آینده (الان %d عدد)', $star['name'], $star['qty_d7']),
                'تخفیف بی‌دلیل روی ستاره',
                $inventory
            );
        }

        foreach ($weak as $item) {
            if (count($opportunities) >= 5) {
                break;
            }

            $qty30 = (int) ($item['qty_d30'] ?? 0);
            $qty7 = (int) ($item['qty_d7'] ?? 0);
            $pair = $pairByItem[$item['item_id']] ?? null;
            $share = (float) ($item['share_of_d7_revenue_pct'] ?? 0);

            if ($qty30 <= 1 && $qty7 === 0) {
                $opportunities[] = $this->make(
                    'weak-dead-'.$item['item_id'],
                    $item,
                    'weak_dead',
                    sprintf('خارج از تمرکز کمپین: %s', $item['name']),
                    'آیتمی که در عمل فروخته نمی‌شود نباید بودجه پیامک یا تخفیف بگیرد.',
                    sprintf('«%s» در ۳۰روز تقریباً فروشی نداشته (۷روز: %d، ۳۰روز: %d).', $item['name'], $qty7, $qty30),
                    'از تمرکز کمپین و تخفیف خارج شود تا بودجه روی ستاره‌ها بماند.',
                    'عدم صرف بودجه روی این آیتم در ۷روز آینده',
                    'تخفیف گسترده برای احیای آیتم مرده',
                    $inventory
                );
                continue;
            }

            $action = $pair
                ? sprintf('با ستاره «%s» جفت شود یا تست محدود پیشنهاد همراه.', $pair['other_name'])
                : 'تست محدود جایگاه/پیشنهاد گارسون؛ نه کمپین گسترده.';

            if ($confidence === 'low') {
                $action .= ' کیفیت snapshot پایین است؛ اول قیمت‌های تاریخی را چک کنید.';
            }

            $opportunities[] = $this->make(
                'weak-revive-'.$item['item_id'],
                $item,
                'weak_revive',
                sprintf('فعال‌سازی کم‌فروش: %s', $item['name']),
                'سابقه فروش دارد ولی الان کم دیده می‌شود؛ تست محدود بهتر از تخفیف کور است.',
                sprintf(
                    '«%s» کم‌فروش است (۷روز: %d، ۳۰روز: %d، درآمد ۷روز %s، سهم %.1f٪).',
                    $item['name'],
                    $qty7,
                    $qty30,
                    number_format((float) $item['revenue_d7']),
                    $share
                ),
                $action,
                sprintf('حداقل دو برابر شدن فروش ۷روزه «%s» (الان %d) یا تصمیم مستند به کنار گذاشتن', $item['name'], $qty7),
                'تخفیف عمیق بدون فرضیه',
                $inventory
            );
        }

        return array_slice($opportunities, 0, 5);
    }

    /**
     * @param  array<int, array<string, mixed>>  $pairs
     * @return array<int, array{other_name: string}>
     */
    protected function indexPairs(array $pairs): array
    {
        $index = [];
        foreach ($pairs as $pair) {
            $a = (int) $pair['item_id_a'];
            $b = (int) $pair['item_id_b'];
            if (!isset($index[$a])) {
                $index[$a] = ['other_name' => $pair['name_b']];
            }
            if (!isset($index[$b])) {
                $index[$b] = ['other_name' => $pair['name_a']];
            }
        }

        return $index;
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    protected function make(
        string $id,
        array $item,
        string $type,
        string $titleFa,
        string $typeMeaningFa,
        string $evidence,
        string $action,
        string $successMetric,
        string $risk,
        array $inventory = []
    ): array {
        $sample = (int) ($item['qty_d7'] ?? 0) + (int) ($item['qty_prev7'] ?? 0);
        if ($sample <= 0) {
            $sample = (int) ($item['qty_d30'] ?? 0);
        }
        $evidenceMeta = Evidence::of($sample);
        $blocked = [];
        foreach ($inventory['items'] ?? [] as $inv) {
            if ((int) ($inv['item_id'] ?? 0) === (int) $item['item_id'] && !empty($inv['stockout_risk'])) {
                $blocked[] = 'stockout_risk';
            }
        }
        $strengthScore = match ($evidenceMeta['evidence_strength']) {
            'high' => 4,
            'medium' => 3,
            'low' => 2,
            default => 1,
        };
        $impact = in_array($type, ['star_grow', 'star_decline'], true) ? 3 : 2;
        $actionable = $blocked === [] ? 1 : 0;
        $priority = (int) ($strengthScore * $impact * ($actionable === 1 ? 1 : 0.2));

        return [
            'id' => $id,
            'type' => $type,
            'item_id' => $item['item_id'],
            'item_name' => $item['name'],
            'title_fa' => $titleFa,
            'type_meaning_fa' => $typeMeaningFa,
            'why_fa' => $evidence,
            'what_to_do_fa' => $blocked !== [] ? 'موجودی محدود است؛ تبلیغ تهاجمی نکنید. '.$action : $action,
            'how_to_measure_fa' => $successMetric,
            'do_not_fa' => $risk,
            'evidence' => $evidence,
            'action' => $blocked !== [] ? 'موجودی محدود است؛ تبلیغ تهاجمی نکنید. '.$action : $action,
            'success_metric_7d' => $successMetric,
            'risk' => $risk,
            'qty_d7' => (int) ($item['qty_d7'] ?? 0),
            'wow_pct' => $item['wow_pct'] ?? null,
            'share_pct' => (float) ($item['share_of_d7_revenue_pct'] ?? 0),
            'priority' => $priority,
            'evidence_strength' => $evidenceMeta['evidence_strength'],
            'sample_size' => $evidenceMeta['sample_size'],
            'expected_impact' => $impact >= 3 ? 'medium' : 'low',
            'cost' => 'low',
            'required_data' => [],
            'blocked_by' => $blocked,
            'measurement_window_days' => 7,
        ];
    }
}
