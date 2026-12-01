<?php

namespace App\Services;

use App\Models\Ingredient;
use App\Models\Menu;
use App\Models\Order;
use App\Models\Post;
use App\Models\PostView;
use App\Models\SalaryPayment;
use App\Models\SalesRepEarning;
use App\Models\SettlementRequest;
use App\Models\Transaction;
use App\Models\User;
use App\Models\WaiterCall;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;
use RuntimeException;

class UserOperationalDataResetService
{
    /**
     * @param  array<int>|null  $postIds
     * @param  array{reset_inventory?: bool}  $options
     */
    public function resetForUser(User $user, ?array $postIds = null, array $options = []): OperationalDataResetResult
    {
        $this->assertResettableUser($user);

        $resolvedPostIds = $this->resolvePostIds($user, $postIds);

        if ($resolvedPostIds === []) {
            throw new InvalidArgumentException(___('No restaurants found for operational data reset.'));
        }

        $resetInventory = (bool) ($options['reset_inventory'] ?? false);
        $staffIds = $this->collectStaffIds($resolvedPostIds);

        $counts = [
            'orders' => 0,
            'transactions' => 0,
            'settlements' => 0,
            'salary_payments' => 0,
            'waiter_calls' => 0,
            'post_views' => 0,
            'sales_rep_earnings' => 0,
            'staff_balances_reset' => 0,
        ];

        DB::transaction(function () use ($user, $resolvedPostIds, $staffIds, $resetInventory, &$counts) {
            $counts['settlements'] = $this->cancelAndDeleteSettlements($resolvedPostIds);
            $counts['salary_payments'] = SalaryPayment::whereIn('restaurant_id', $resolvedPostIds)->delete();

            $counts['orders'] = Order::whereIn('restaurant_id', $resolvedPostIds)->delete();

            $counts['transactions'] += Transaction::whereIn('post_id', $resolvedPostIds)->delete();

            if ($staffIds !== []) {
                $counts['transactions'] += Transaction::query()
                    ->whereIn('user_id', $staffIds)
                    ->where('transaction_type', 'salary_payment')
                    ->delete();

                $counts['staff_balances_reset'] = User::whereIn('id', $staffIds)->update(['balance' => 0]);
            }

            $counts['waiter_calls'] = WaiterCall::whereIn('restaurant_id', $resolvedPostIds)->delete();
            $counts['post_views'] = PostView::whereIn('post_id', $resolvedPostIds)->delete();

            if (Schema::hasTable('sales_rep_earnings')) {
                $counts['sales_rep_earnings'] = SalesRepEarning::whereIn('post_id', $resolvedPostIds)->delete();
            }

            Post::whereIn('id', $resolvedPostIds)->update(['wallet' => 0]);

            if ($resetInventory) {
                $this->resetInventory($resolvedPostIds);
            }
        });

        Log::info('Operational data reset completed', [
            'user_id' => $user->id,
            'post_ids' => $resolvedPostIds,
            'counts' => $counts,
            'reset_inventory' => $resetInventory,
        ]);

        return new OperationalDataResetResult($user->id, $resolvedPostIds, $counts);
    }

    private function assertResettableUser(User $user): void
    {
        if (in_array($user->user_type, ['admin', 'sales_rep'], true)) {
            throw new RuntimeException(___('Cannot reset operational data for this user type.'));
        }
    }

    /**
     * @param  array<int>|null  $postIds
     * @return array<int>
     */
    private function resolvePostIds(User $user, ?array $postIds): array
    {
        $ownedPostIds = Post::where('user_id', $user->id)->pluck('id')->map(fn ($id) => (int) $id)->all();

        if ($ownedPostIds === []) {
            return [];
        }

        if ($postIds === null) {
            return $ownedPostIds;
        }

        $requestedIds = array_values(array_unique(array_map('intval', $postIds)));
        $invalidIds = array_diff($requestedIds, $ownedPostIds);

        if ($invalidIds !== []) {
            throw new InvalidArgumentException(___('Restaurant does not belong to this user.'));
        }

        return $requestedIds;
    }

    /**
     * @param  array<int>  $postIds
     * @return array<int>
     */
    private function collectStaffIds(array $postIds): array
    {
        $staffIds = [];

        $posts = Post::whereIn('id', $postIds)->get(['id', 'user_ids']);

        foreach ($posts as $post) {
            $ids = json_decode($post->user_ids ?? '[]', true);

            if (! is_array($ids)) {
                continue;
            }

            foreach ($ids as $id) {
                $staffIds[] = (int) $id;
            }
        }

        return array_values(array_unique(array_filter($staffIds)));
    }

    /**
     * @param  array<int>  $postIds
     */
    private function cancelAndDeleteSettlements(array $postIds): int
    {
        $pendingSettlements = SettlementRequest::query()
            ->whereIn('post_id', $postIds)
            ->where('status', 'pending')
            ->get();

        foreach ($pendingSettlements as $settlement) {
            $restaurant = Post::find($settlement->post_id);

            if ($restaurant) {
                $restaurant->wallet = ($restaurant->wallet ?? 0) + (int) $settlement->amount;
                $restaurant->save();
            }
        }

        return SettlementRequest::whereIn('post_id', $postIds)->delete();
    }

    /**
     * @param  array<int>  $postIds
     */
    private function resetInventory(array $postIds): void
    {
        Ingredient::whereIn('post_id', $postIds)->update(['quantity' => 0]);
        Menu::whereIn('restaurant_id', $postIds)->update(['stock_quantity' => 0]);
    }
}
