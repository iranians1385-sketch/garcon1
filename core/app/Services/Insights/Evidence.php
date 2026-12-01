<?php

namespace App\Services\Insights;

class Evidence
{
    public static function strength(int $sampleSize): string
    {
        $sample = config('growth_insights.sample', []);
        $insufficient = (int) ($sample['insufficient_max'] ?? 4);
        $low = (int) ($sample['low_max'] ?? 19);
        $medium = (int) ($sample['medium_max'] ?? 49);

        if ($sampleSize <= $insufficient) {
            return $sampleSize <= 0 ? 'insufficient' : 'insufficient';
        }
        if ($sampleSize <= $low) {
            return 'low';
        }
        if ($sampleSize <= $medium) {
            return 'medium';
        }

        return 'high';
    }

    /**
     * @return array{sample_size: int, evidence_strength: string}
     */
    public static function of(int $sampleSize): array
    {
        $size = max(0, $sampleSize);

        return [
            'sample_size' => $size,
            'evidence_strength' => self::strength($size),
        ];
    }
}
