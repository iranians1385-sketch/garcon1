<?php

namespace App\Console\Commands;

use App\Services\Loyalty\TierService;
use Illuminate\Console\Command;

class LoyaltyRecalculateTiers extends Command
{
    protected $signature = 'loyalty:recalculate-tiers
        {--restaurant= : Only this restaurant (post) id}
        {--no-rebuild : Do not rebuild lifetime_points from the ledger, only re-place tiers}';

    protected $description = 'Rebuild lifetime earned points from the ledger and re-place non-locked customers into point-based tiers (idempotent).';

    public function handle(TierService $tiers): int
    {
        $restaurantId = $this->option('restaurant') ? (int) $this->option('restaurant') : null;
        $stats = $tiers->recalculateAll($restaurantId, !$this->option('no-rebuild'));

        $this->info(sprintf(
            'Customers checked: %d, lifetime points updated: %d, tiers changed: %d (manual/locked tiers untouched).',
            $stats['customers'], $stats['points_updated'], $stats['tiers_changed']
        ));

        return self::SUCCESS;
    }
}