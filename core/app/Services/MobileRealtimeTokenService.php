<?php

namespace App\Services;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;

class MobileRealtimeTokenService
{
    public function issue(int $userId, int $ttlSeconds = 3600): string
    {
        $payload = [
            'uid' => $userId,
            'exp' => time() + $ttlSeconds,
            'jti' => (string) Str::uuid(),
        ];

        return Crypt::encryptString(json_encode($payload));
    }

    public function userIdFromToken(?string $token): ?int
    {
        if ($token === null || $token === '') {
            return null;
        }

        try {
            $decoded = json_decode(Crypt::decryptString($token), true, 8, JSON_THROW_ON_ERROR);
        } catch (\Throwable) {
            return null;
        }

        if (!is_array($decoded) || empty($decoded['uid']) || empty($decoded['exp'])) {
            return null;
        }

        if ((int) $decoded['exp'] < time()) {
            return null;
        }

        return (int) $decoded['uid'];
    }

    public function websocketUrl(): string
    {
        $configured = trim((string) config('services.mobile_realtime.public_ws_url', ''));
        if ($configured !== '') {
            return $configured;
        }

        $appUrl = rtrim((string) config('app.url'), '/');
        $scheme = str_starts_with($appUrl, 'https') ? 'wss' : 'ws';
        $host = parse_url($appUrl, PHP_URL_HOST) ?: 'localhost';
        $port = parse_url($appUrl, PHP_URL_PORT);
        $path = (string) config('services.mobile_realtime.path', '/mobile-ws');

        $authority = $host;
        if ($port) {
            $authority .= ':' . $port;
        }

        return $scheme . '://' . $authority . $path;
    }
}
