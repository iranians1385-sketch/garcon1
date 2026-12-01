<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Models\OrderAlertFallback;
use App\Models\Post;
use App\Services\SmsCreditService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class SendOrderAlertFallbacks extends Command
{
    private const MAX_ATTEMPTS = 3;
    private const RETRY_MINUTES = 5;

    protected $signature = 'orders:send-alert-fallbacks';

    protected $description = 'Send SMS backups for unseen new orders.';

    public function handle(SmsCreditService $smsCredits): int
    {
        $ids = OrderAlertFallback::query()
            ->whereNull('sent_at')
            ->whereNull('cancelled_at')
            ->where('due_at', '<=', now())
            ->where('attempts', '<', self::MAX_ATTEMPTS)
            ->orderBy('due_at')
            ->limit(100)
            ->pluck('id');

        foreach ($ids as $id) {
            $this->processAlert((int) $id, $smsCredits);
        }

        return self::SUCCESS;
    }

    private function processAlert(int $id, SmsCreditService $smsCredits): void
    {
        $candidate = OrderAlertFallback::query()->find($id);
        if (!$candidate) {
            return;
        }

        $order = Order::query()->find($candidate->order_id);
        if ($order && $order->status === 'unpaid') {
            if ($candidate->created_at && $candidate->created_at->lte(now()->subDay())) {
                $this->cancelPendingForOrder($candidate->order_id, 'Order remained unpaid for more than 24 hours.');
            } else {
                $candidate->due_at = now()->addMinutes(2);
                $candidate->last_error = 'Waiting for online payment.';
                $candidate->save();
            }
            return;
        }

        $alert = DB::transaction(function () use ($id) {
            $row = OrderAlertFallback::query()->lockForUpdate()->find($id);
            if (!$row
                || $row->sent_at
                || $row->cancelled_at
                || $row->attempts >= self::MAX_ATTEMPTS
                || $row->due_at->isFuture()
            ) {
                return null;
            }

            $row->attempts++;
            $row->save();

            return $row;
        });

        if (!$alert) {
            return;
        }

        if (!$order || $order->seen || $order->isJourneyCompleted()) {
            $this->cancelPendingForOrder($alert->order_id, 'Order was acknowledged or is no longer active.');
            return;
        }

        $restaurant = Post::query()->find($alert->restaurant_id);
        $owner = $smsCredits->ownerForRestaurant($restaurant);

        try {
            $sent = $smsCredits->sendBilled(
                $owner,
                $alert->mobile,
                sprintf('سفارش جدید #%d برای %s ثبت شده و هنوز دیده نشده است.', $order->id, $restaurant?->title ?? 'مجموعه'),
                [
                    'reason' => 'order_alert_fallback',
                    'restaurant_id' => $alert->restaurant_id,
                    'order_id' => $order->id,
                    'recipient_user_id' => $alert->recipient_user_id,
                ]
            );
        } catch (Throwable $exception) {
            Log::error('Order alert fallback SMS threw an exception.', [
                'fallback_id' => $alert->id,
                'order_id' => $alert->order_id,
                'recipient_user_id' => $alert->recipient_user_id,
                'error' => $exception->getMessage(),
            ]);

            $this->recordFailure($alert, 'SMS provider raised an exception.');
            return;
        }

        if (!$sent) {
            Log::warning('Order alert fallback SMS was not sent.', [
                'fallback_id' => $alert->id,
                'order_id' => $alert->order_id,
                'recipient_user_id' => $alert->recipient_user_id,
            ]);

            $this->recordFailure($alert, 'SMS provider or account credit prevented delivery.');
            return;
        }

        $alert->forceFill([
            'sent_at' => now(),
            'last_error' => null,
        ])->save();
    }

    private function recordFailure(OrderAlertFallback $alert, string $message): void
    {
        $alert->last_error = $message;
        if ($alert->attempts >= self::MAX_ATTEMPTS) {
            $alert->cancelled_at = now();
        } else {
            $alert->due_at = now()->addMinutes(self::RETRY_MINUTES);
        }
        $alert->save();
    }

    private function cancelPendingForOrder(int $orderId, string $reason): void
    {
        OrderAlertFallback::query()
            ->where('order_id', $orderId)
            ->whereNull('sent_at')
            ->whereNull('cancelled_at')
            ->update([
                'cancelled_at' => now(),
                'last_error' => $reason,
                'updated_at' => now(),
            ]);
    }
}
