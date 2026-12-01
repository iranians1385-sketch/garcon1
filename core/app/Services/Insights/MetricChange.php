<?php

namespace App\Services\Insights;

class MetricChange
{
    /**
     * @return array{change_type: string, previous: float, current: float, pct: float|null}
     */
    public static function compare(float $current, float $previous): array
    {
        $current = round($current, 2);
        $previous = round($previous, 2);

        if ($previous == 0.0 && $current == 0.0) {
            return [
                'change_type' => 'flat',
                'previous' => 0.0,
                'current' => 0.0,
                'pct' => null,
            ];
        }

        if ($previous == 0.0) {
            return [
                'change_type' => 'new_activity',
                'previous' => 0.0,
                'current' => $current,
                'pct' => null,
            ];
        }

        return [
            'change_type' => 'pct',
            'previous' => $previous,
            'current' => $current,
            'pct' => round((($current - $previous) / $previous) * 100, 1),
        ];
    }
}
