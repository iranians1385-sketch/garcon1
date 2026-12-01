<?php

namespace App\Console\Commands;

use App\Models\Post;
use App\Services\Loyalty\CustomerService;
use Illuminate\Console\Command;

class BackfillLoyaltyCustomers extends Command
{
    protected $signature = 'loyalty:backfill {restaurant_id?}';

    protected $description = 'Backfill restaurant customers from historical orders';

    public function handle(CustomerService $customerService): int
    {
        $restaurantId = $this->argument('restaurant_id');
        $restaurants = $restaurantId
            ? Post::whereKey($restaurantId)->get()
            : Post::query()->get();

        $total = 0;
        foreach ($restaurants as $restaurant) {
            $count = $customerService->syncFromHistoricalOrders((int) $restaurant->id);
            $customerService->ensureDefaultSettings((int) $restaurant->id);
            $this->info("Restaurant #{$restaurant->id}: synced {$count} order rows");
            $total += $count;
        }

        $this->info("Done. Processed {$total} order rows.");
        return self::SUCCESS;
    }
}
