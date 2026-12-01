<?php

namespace App\Jobs;

use App\Models\LoyaltySetting;
use App\Models\RestaurantCustomer;
use App\Services\Loyalty\PointsService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Morilog\Jalali\Jalalian;

class ProcessLoyaltyBirthdayRewardsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(PointsService $pointsService): void
    {
        $today = Jalalian::now();
        $todayMonth = (int) $today->getMonth();
        $todayDay = (int) $today->getDay();

        RestaurantCustomer::query()
            ->whereNotNull('birthday')
            ->where(function ($q) {
                $q->whereNull('birthday_rewarded_at')
                    ->orWhereYear('birthday_rewarded_at', '<', now()->year);
            })
            ->chunkById(100, function ($customers) use ($pointsService, $todayMonth, $todayDay) {
                foreach ($customers as $customer) {
                    try {
                        $birthday = Jalalian::fromCarbon($customer->birthday);
                    } catch (\Throwable) {
                        continue;
                    }

                    if ((int) $birthday->getMonth() !== $todayMonth || (int) $birthday->getDay() !== $todayDay) {
                        continue;
                    }

                    $settings = LoyaltySetting::where('restaurant_id', $customer->restaurant_id)->first();
                    if (!$settings || !$settings->enabled || !$settings->birthday_enabled || $settings->birthday_bonus_points <= 0) {
                        continue;
                    }

                    $pointsService->credit(
                        $customer,
                        (int) $settings->birthday_bonus_points,
                        'birthday',
                        null,
                        'هدیه تولد'
                    );
                    $customer->birthday_rewarded_at = now();
                    $customer->save();
                }
            });
    }
}
