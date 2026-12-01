<?php

namespace App\Services\Insights;

class BasketAnalytics
{
    /**
     * @param  array<int, array<string, mixed>>  $orderBaskets  list of unique item_ids per paid order in window
     * @return array<string, mixed>
     */
    public function build(array $orderBaskets, array $itemNames = []): array
    {
        $minPair = (int) config('growth_insights.pair_min_support', 3);
        $minTriplet = (int) config('growth_insights.triplet_min_support', 3);
        $n = count($orderBaskets);
        $sizes = array_map('count', $orderBaskets);
        sort($sizes);

        $pairs = [];
        $triplets = [];
        $itemOrders = [];

        foreach ($orderBaskets as $ids) {
            $ids = array_values(array_unique($ids));
            sort($ids);
            foreach ($ids as $id) {
                $itemOrders[$id] = ($itemOrders[$id] ?? 0) + 1;
            }
            $count = count($ids);
            for ($i = 0; $i < $count; $i++) {
                for ($j = $i + 1; $j < $count; $j++) {
                    $key = $ids[$i].'-'.$ids[$j];
                    $pairs[$key] = $pairs[$key] ?? ['item_id_a' => $ids[$i], 'item_id_b' => $ids[$j], 'count' => 0];
                    $pairs[$key]['count']++;
                }
                for ($j = $i + 1; $j < $count; $j++) {
                    for ($k = $j + 1; $k < $count; $k++) {
                        $key = $ids[$i].'-'.$ids[$j].'-'.$ids[$k];
                        $triplets[$key] = $triplets[$key] ?? [
                            'item_id_a' => $ids[$i],
                            'item_id_b' => $ids[$j],
                            'item_id_c' => $ids[$k],
                            'count' => 0,
                        ];
                        $triplets[$key]['count']++;
                    }
                }
            }
        }

        $pairRows = [];
        foreach ($pairs as $pair) {
            $support = $n > 0 ? $pair['count'] / $n : 0;
            $evidence = Evidence::of($pair['count']);
            $aOrders = $itemOrders[$pair['item_id_a']] ?? 0;
            $bOrders = $itemOrders[$pair['item_id_b']] ?? 0;
            $attach = $aOrders > 0 ? round(($pair['count'] / $aOrders) * 100, 1) : 0.0;
            $lift = null;
            if ($n >= 20 && $aOrders > 0 && $bOrders > 0) {
                $lift = round(($pair['count'] * $n) / ($aOrders * $bOrders), 2);
            }
            $pairRows[] = [
                'item_id_a' => $pair['item_id_a'],
                'item_id_b' => $pair['item_id_b'],
                'name_a' => $itemNames[$pair['item_id_a']] ?? (string) $pair['item_id_a'],
                'name_b' => $itemNames[$pair['item_id_b']] ?? (string) $pair['item_id_b'],
                'count' => $pair['count'],
                'support_pct' => round($support * 100, 1),
                'attach_rate_pct' => $attach,
                'lift' => $lift,
                'confidence' => $evidence['evidence_strength'],
                'sample_size' => $pair['count'],
                'evidence_strength' => $evidence['evidence_strength'],
            ];
        }
        usort($pairRows, fn ($a, $b) => $b['count'] <=> $a['count']);

        $tripletRows = [];
        foreach ($triplets as $triplet) {
            if ($triplet['count'] < $minTriplet) {
                continue;
            }
            $tripletRows[] = $triplet + [
                'name_a' => $itemNames[$triplet['item_id_a']] ?? (string) $triplet['item_id_a'],
                'name_b' => $itemNames[$triplet['item_id_b']] ?? (string) $triplet['item_id_b'],
                'name_c' => $itemNames[$triplet['item_id_c']] ?? (string) $triplet['item_id_c'],
                'sample_size' => $triplet['count'],
                'evidence_strength' => Evidence::strength($triplet['count']),
            ];
        }
        usort($tripletRows, fn ($a, $b) => $b['count'] <=> $a['count']);

        $avg = $n > 0 ? round(array_sum($sizes) / $n, 2) : 0.0;
        $median = 0.0;
        if ($n > 0) {
            $mid = (int) floor(($n - 1) / 2);
            $median = $n % 2 ? (float) $sizes[$mid] : round(($sizes[$mid] + $sizes[$mid + 1]) / 2, 2);
        }

        $strongPairs = array_values(array_filter($pairRows, fn ($row) => $row['count'] >= $minPair));
        $attachRates = [];
        foreach ($strongPairs as $row) {
            $attachRates[] = [
                'item_id' => $row['item_id_a'],
                'attached_item_id' => $row['item_id_b'],
                'name' => $row['name_a'],
                'attached_name' => $row['name_b'],
                'attach_rate_pct' => $row['attach_rate_pct'],
                'count' => $row['count'],
                'evidence_strength' => $row['evidence_strength'],
            ];
        }

        return [
            'avg_items_per_order' => $avg,
            'median_items_per_order' => $median,
            'order_count' => $n,
            'common_pairs' => array_slice($pairRows, 0, 8),
            'actionable_pairs' => array_slice($strongPairs, 0, 5),
            'attach_rates' => array_slice($attachRates, 0, 8),
            'common_triplets' => array_slice($tripletRows, 0, 3),
            'min_support' => $minPair,
            'sample' => Evidence::of($n),
            'meaning_fa' => 'جفت با نمونه کمتر از حداقل support فقط گزارش می‌شود و پیشنهاد قوی نیست.',
        ];
    }
}
