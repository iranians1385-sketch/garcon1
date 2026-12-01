<?php

namespace App\Console\Commands;

use App\Models\Post;
use App\Services\Insights\DailyInsightBuilder;
use Carbon\Carbon;
use Illuminate\Console\Command;

class BuildDailyInsightsCommand extends Command
{
    protected $signature = 'garcon:build-daily-insights
                            {--date= : Report date Y-m-d (default: yesterday in Asia/Tehran)}
                            {--restaurant= : Restaurant / post id}';

    protected $description = 'Build daily CS insight packages from paid order truth';

    public function handle(DailyInsightBuilder $builder): int
    {
        $tz = 'Asia/Tehran';
        $date = $this->option('date')
            ? Carbon::parse((string) $this->option('date'), $tz)->toDateString()
            : Carbon::now($tz)->subDay()->toDateString();

        $restaurantId = $this->option('restaurant');
        $ids = $restaurantId
            ? [(int) $restaurantId]
            : Post::query()->orderBy('id')->pluck('id')->map(fn ($id) => (int) $id)->all();

        if (empty($ids)) {
            $this->warn('No restaurants found.');

            return self::SUCCESS;
        }

        $built = 0;
        foreach ($ids as $id) {
            try {
                $builder->persist($id, $date);
                $built++;
                $this->line("Built insight for restaurant #{$id} ({$date})");
            } catch (\Throwable $exception) {
                $this->error("Restaurant #{$id}: ".$exception->getMessage());
            }
        }

        $this->info("Done. {$built} package(s) upserted.");

        return self::SUCCESS;
    }
}
