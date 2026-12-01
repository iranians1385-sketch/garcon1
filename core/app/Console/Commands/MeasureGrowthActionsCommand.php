<?php

namespace App\Console\Commands;

use App\Services\Insights\GrowthActionMeasurer;
use Illuminate\Console\Command;

class MeasureGrowthActionsCommand extends Command
{
    protected $signature = 'garcon:measure-growth-actions
                            {--restaurant= : Limit to one restaurant id}';

    protected $description = 'Fill 7-day results for executed growth actions';

    public function handle(GrowthActionMeasurer $measurer): int
    {
        $restaurantId = $this->option('restaurant') ? (int) $this->option('restaurant') : null;
        $measured = $measurer->measureDue($restaurantId);
        $this->info("Measured {$measured} growth action(s).");

        return self::SUCCESS;
    }
}
