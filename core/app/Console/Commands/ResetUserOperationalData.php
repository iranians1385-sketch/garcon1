<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\UserOperationalDataResetService;
use Illuminate\Console\Command;
use InvalidArgumentException;
use RuntimeException;

class ResetUserOperationalData extends Command
{
    protected $signature = 'user:reset-operational-data
                            {user_id : The owner user ID}
                            {--post-id= : Reset only a specific restaurant/post ID}
                            {--reset-inventory : Also reset ingredient and menu stock quantities to zero}
                            {--force : Skip interactive confirmation}';

    protected $description = 'Reset operational data (orders, transactions, settlements, reports) while keeping restaurants and menus';

    public function handle(UserOperationalDataResetService $resetService): int
    {
        $user = User::find($this->argument('user_id'));

        if (! $user) {
            $this->error('User not found.');

            return self::FAILURE;
        }

        $postIds = null;
        if ($this->option('post-id') !== null) {
            $postIds = [(int) $this->option('post-id')];
        }

        if (! $this->option('force')) {
            $scope = $postIds
                ? sprintf('restaurant #%d', $postIds[0])
                : 'all restaurants owned by this user';

            $this->warn('This will permanently delete operational data for: '.$scope);
            $this->line('User: '.$user->name.' (#'.$user->id.')');

            if (! $this->confirm('Do you want to continue?')) {
                $this->info('Cancelled.');

                return self::SUCCESS;
            }

            $confirmText = $this->ask('Type RESET to confirm');

            if (strtoupper(trim((string) $confirmText)) !== 'RESET') {
                $this->error('Confirmation failed. Type RESET exactly.');

                return self::FAILURE;
            }
        }

        try {
            $result = $resetService->resetForUser($user, $postIds, [
                'reset_inventory' => (bool) $this->option('reset-inventory'),
            ]);
        } catch (InvalidArgumentException|RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info($result->summaryMessage());
        $this->table(
            ['Metric', 'Count'],
            collect($result->counts)->map(fn ($value, $key) => [$key, $value])->values()->all()
        );

        return self::SUCCESS;
    }
}
