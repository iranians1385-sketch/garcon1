<?php

namespace App\Services\Insights;

class SignalEngine
{
    /**
     * @param  array<string, mixed>  $payloadParts
     * @return array<int, array<string, mixed>>
     */
    public function detect(array $payloadParts): array
    {
        $signals = [];
        $sales = $payloadParts['sales'] ?? [];
        $items = $payloadParts['items'] ?? [];
        $hourly = $payloadParts['hourly_sales'] ?? [];
        $customers = $payloadParts['customers'] ?? [];
        $inventory = $payloadParts['inventory'] ?? [];
        $basket = $payloadParts['basket'] ?? [];

        $wow = $sales['revenue_wow'] ?? null;
        if (($wow['change_type'] ?? '') === 'pct' && ($wow['pct'] ?? 0) <= -20 && ($sales['d7']['orders'] ?? 0) >= 5) {
            $signals[] = $this->signal('revenue_decline', 'sales', null, [
                'wow_pct' => $wow['pct'],
                'd7_revenue' => $sales['d7']['revenue'] ?? 0,
            ], (int) ($sales['d7']['orders'] ?? 0));
        }

        foreach ($items['stars'] ?? [] as $star) {
            $sample = (int) ($star['qty_d7'] ?? 0);
            $change = $star['wow_change'] ?? MetricChange::compare((float) $star['qty_d7'], (float) ($star['qty_prev7'] ?? 0));
            if (($change['change_type'] ?? '') === 'pct' && ($change['pct'] ?? 0) <= -10) {
                $signals[] = $this->signal('star_decline', 'item', (int) $star['item_id'], [
                    'name' => $star['name'],
                    'qty_d7' => $star['qty_d7'],
                    'wow' => $change,
                ], $sample);
            } elseif (
                ($change['change_type'] ?? '') === 'new_activity'
                || (($change['change_type'] ?? '') === 'pct' && ($change['pct'] ?? 0) > 10)
            ) {
                $signals[] = $this->signal('star_growth', 'item', (int) $star['item_id'], [
                    'name' => $star['name'],
                    'qty_d7' => $star['qty_d7'],
                    'share_pct' => $star['share_of_d7_revenue_pct'] ?? 0,
                    'wow' => $change,
                ], $sample);
            }
        }

        foreach ($items['weak'] ?? [] as $weak) {
            $sample = (int) ($weak['qty_d7'] ?? 0) + (int) ($weak['qty_prev7'] ?? 0);
            if ($sample <= 0) {
                $sample = (int) ($weak['qty_d30'] ?? 0);
            }
            if ($sample <= 0) {
                continue;
            }
            $signals[] = $this->signal('weak_item', 'item', (int) $weak['item_id'], [
                'name' => $weak['name'],
                'flag' => $weak['flag'] ?? null,
                'qty_d7' => $weak['qty_d7'] ?? 0,
            ], $sample);
        }

        foreach ($basket['actionable_pairs'] ?? [] as $pair) {
            $signals[] = $this->signal('pair_opportunity', 'pair', (int) $pair['item_id_a'], [
                'name_a' => $pair['name_a'],
                'name_b' => $pair['name_b'],
                'count' => $pair['count'],
                'attach_rate_pct' => $pair['attach_rate_pct'],
            ], (int) $pair['count']);
        }

        if (($hourly['peak_status'] ?? '') === 'ok' && !empty($hourly['peak'])) {
            $signals[] = $this->signal('peak_hour', 'hour', (int) $hourly['peak']['hour'], [
                'hour' => $hourly['peak']['hour'],
                'orders' => $hourly['peak']['orders'],
            ], (int) $hourly['peak']['orders']);
        }

        $atRisk = $customers['at_risk'] ?? [];
        if (count($atRisk) > 0) {
            $highValue = array_filter($atRisk, fn ($row) => ($row['lifetime_spend'] ?? 0) >= 500000);
            $signals[] = $this->signal('customer_at_risk', 'customer_set', null, [
                'count' => count($atRisk),
            ], count($atRisk));
            if ($highValue) {
                $signals[] = $this->signal('customer_high_value_at_risk', 'customer_set', null, [
                    'count' => count($highValue),
                ], count($highValue));
            }
        }

        foreach ($inventory['items'] ?? [] as $inv) {
            if (!empty($inv['stockout_risk'])) {
                $signals[] = $this->signal('stockout_risk', 'item', (int) $inv['item_id'], [
                    'name' => $inv['name'] ?? null,
                    'available_qty' => $inv['available_qty'] ?? null,
                ], 1, 'medium');
            }
        }

        return $signals;
    }

    /**
     * @param  array<string, mixed>  $evidence
     * @return array<string, mixed>
     */
    protected function signal(
        string $type,
        string $entityType,
        ?int $entityId,
        array $evidence,
        int $sampleSize,
        ?string $forceStrength = null
    ): array {
        $meta = Evidence::of($sampleSize);

        return [
            'type' => $type,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'evidence' => $evidence,
            'sample_size' => $meta['sample_size'],
            'confidence' => $forceStrength ?? $meta['evidence_strength'],
        ];
    }
}
