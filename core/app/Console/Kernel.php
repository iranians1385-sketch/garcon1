<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{

    /**
     * The Artisan commands provided by your application.
     *
     * @var array
     */
    protected $commands = [
        'App\Console\Commands\QuickCronHourly',
        'App\Console\Commands\QuickCronDaily',
    ];

    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        $schedule->command('cron:quick-cron-hourly')->hourly();
        $schedule->command('cron:quick-cron-daily')->daily();
        $schedule->job(new \App\Jobs\ProcessLoyaltyBirthdayRewardsJob)->dailyAt('09:00');
        $schedule->command('garcon:build-daily-insights')->dailyAt('00:30')->timezone('Asia/Tehran');
        $schedule->command('garcon:measure-growth-actions')->dailyAt('00:45')->timezone('Asia/Tehran');
        $schedule->command('orders:send-alert-fallbacks')->everyMinute()->withoutOverlapping();
    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__ . '/Commands');

        require base_path('routes/console.php');
    }
}
