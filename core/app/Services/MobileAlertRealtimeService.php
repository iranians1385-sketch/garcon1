<?php

namespace App\Services;

use App\Models\MobileAlertOutbox;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

class MobileAlertRealtimeService
{
    public function publish(array $userIds, string $type, string $title, string $body, array $payload = []): void
    {
        if (!config('services.mobile_realtime.enabled', true)) {
            return;
        }

        $ids = array_values(array_unique(array_filter(array_map('intval', $userIds))));
        if ($ids === []) {
            return;
        }

        $now = Carbon::now();
        $rows = [];

        foreach ($ids as $userId) {
            $rows[] = [
                'user_id' => $userId,
                'type' => $type,
                'title' => mb_substr($title, 0, 191),
                'body' => $body,
                'payload' => json_encode($payload, JSON_UNESCAPED_UNICODE),
                'created_at' => $now,
            ];
        }

        MobileAlertOutbox::query()->insert($rows);
    }

    public function prune(int $keepDays = 7): int
    {
        return MobileAlertOutbox::query()
            ->where('created_at', '<', Carbon::now()->subDays($keepDays))
            ->delete();
    }
}
