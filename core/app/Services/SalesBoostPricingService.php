<?php

namespace App\Services;

use Illuminate\Validation\ValidationException;

class SalesBoostPricingService
{
    public const DEFAULTS = [
        'enabled' => true,
        'base_rate' => 5000,
        'broadcast_min' => 3000,
        'broadcast_max' => null,
        'targeted_min' => 500,
        'targeted_max' => 1000,
        'filter_gender' => 500,
        'filter_venue_cafe' => 1000,
        'filter_venue_restaurant' => 1500,
        'filter_grade' => 2000,
        'filter_time_day' => 1000,
        'filter_time_night' => 2000,
        'filter_exclude_inactive' => 500,
        'link_surcharge' => 5000,
        'global_pool_size' => 16553,
    ];

    public function settings(): array
    {
        $value = fn (string $key, $default) => config("settings.sales_boost_{$key}", $default);

        return [
            'enabled' => (string) $value('enabled', '1') === '1',
            'base_rate' => max(0, (int) $value('base_rate', self::DEFAULTS['base_rate'])),
            'broadcast_min' => max(1, (int) $value('broadcast_min', self::DEFAULTS['broadcast_min'])),
            'broadcast_max' => $this->nullablePositiveInt($value('broadcast_max', null)),
            'targeted_min' => max(1, (int) $value('targeted_min', self::DEFAULTS['targeted_min'])),
            'targeted_max' => max(1, (int) $value('targeted_max', self::DEFAULTS['targeted_max'])),
            'filter_gender' => max(0, (int) $value('filter_gender', self::DEFAULTS['filter_gender'])),
            'filter_venue_cafe' => max(0, (int) $value('filter_venue_cafe', self::DEFAULTS['filter_venue_cafe'])),
            'filter_venue_restaurant' => max(0, (int) $value('filter_venue_restaurant', self::DEFAULTS['filter_venue_restaurant'])),
            'filter_grade' => max(0, (int) $value('filter_grade', self::DEFAULTS['filter_grade'])),
            'filter_time_day' => max(0, (int) $value('filter_time_day', self::DEFAULTS['filter_time_day'])),
            'filter_time_night' => max(0, (int) $value('filter_time_night', self::DEFAULTS['filter_time_night'])),
            'filter_exclude_inactive' => max(0, (int) $value('filter_exclude_inactive', self::DEFAULTS['filter_exclude_inactive'])),
            'link_surcharge' => max(0, (int) $value('link_surcharge', self::DEFAULTS['link_surcharge'])),
            'global_pool_size' => max(0, (int) $value('global_pool_size', self::DEFAULTS['global_pool_size'])),
        ];
    }

    public function normalizeFilters(array $filters): array
    {
        return [
            'gender' => in_array($filters['gender'] ?? null, ['male', 'female'], true) ? $filters['gender'] : null,
            'venue' => in_array($filters['venue'] ?? null, ['cafe', 'restaurant'], true) ? $filters['venue'] : null,
            'grade' => in_array($filters['grade'] ?? null, ['high', 'low'], true) ? $filters['grade'] : null,
            'time' => in_array($filters['time'] ?? null, ['day', 'night'], true) ? $filters['time'] : null,
            'exclude_inactive' => filter_var($filters['exclude_inactive'] ?? false, FILTER_VALIDATE_BOOLEAN),
        ];
    }

    public function calculate(int $audienceCount, array $filters, int $availableAudience, bool $includeLink = false): array
    {
        $settings = $this->settings();
        $filters = $this->normalizeFilters($filters);
        $targeted = collect($filters)->contains(fn ($value) => $value !== null && $value !== false);

        $minimum = $targeted ? $settings['targeted_min'] : $settings['broadcast_min'];
        $configuredMaximum = $targeted ? $settings['targeted_max'] : $settings['broadcast_max'];
        $maximum = min($availableAudience, $configuredMaximum ?: $availableAudience);

        if ($maximum < $minimum) {
            throw ValidationException::withMessages([
                'audience_count' => 'تعداد مخاطب در دسترس از حداقل مجاز این کمپین کمتر است.',
            ]);
        }

        if ($audienceCount < $minimum || $audienceCount > $maximum) {
            throw ValidationException::withMessages([
                'audience_count' => "تعداد مخاطب باید بین {$minimum} و {$maximum} نفر باشد.",
            ]);
        }

        $surcharges = $this->surcharges($filters, $settings);
        $linkSurcharge = $includeLink ? $settings['link_surcharge'] : 0;
        $unitPrice = $settings['base_rate'] + array_sum(array_column($surcharges, 'amount')) + $linkSurcharge;

        return [
            'filters' => $filters,
            'targeted' => $targeted,
            'minimum' => $minimum,
            'maximum' => $maximum,
            'base_rate' => $settings['base_rate'],
            'surcharges' => $surcharges,
            'include_link' => $includeLink,
            'link_surcharge' => $linkSurcharge,
            'unit_price' => $unitPrice,
            'total_price' => $audienceCount * $unitPrice,
        ];
    }

    public function limits(array $filters, int $availableAudience): array
    {
        $settings = $this->settings();
        $filters = $this->normalizeFilters($filters);
        $targeted = collect($filters)->contains(fn ($value) => $value !== null && $value !== false);
        $minimum = $targeted ? $settings['targeted_min'] : $settings['broadcast_min'];
        $configuredMaximum = $targeted ? $settings['targeted_max'] : $settings['broadcast_max'];

        return [
            'targeted' => $targeted,
            'minimum' => $minimum,
            'maximum' => min($availableAudience, $configuredMaximum ?: $availableAudience),
        ];
    }

    protected function surcharges(array $filters, array $settings): array
    {
        $items = [];

        if ($filters['gender']) {
            $items[] = ['key' => 'gender', 'amount' => $settings['filter_gender']];
        }
        if ($filters['venue']) {
            $items[] = [
                'key' => 'venue',
                'amount' => $settings['filter_venue_'.$filters['venue']],
            ];
        }
        if ($filters['grade']) {
            $items[] = ['key' => 'grade', 'amount' => $settings['filter_grade']];
        }
        if ($filters['time']) {
            $items[] = [
                'key' => 'time',
                'amount' => $settings['filter_time_'.$filters['time']],
            ];
        }
        if ($filters['exclude_inactive']) {
            $items[] = ['key' => 'exclude_inactive', 'amount' => $settings['filter_exclude_inactive']];
        }

        return $items;
    }

    protected function nullablePositiveInt($value): ?int
    {
        if ($value === null || $value === '' || (int) $value <= 0) {
            return null;
        }

        return (int) $value;
    }
}
