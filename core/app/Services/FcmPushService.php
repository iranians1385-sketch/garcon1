<?php

namespace App\Services;

use App\Models\DeviceToken;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FcmPushService
{
    /**
     * Send a high-priority notification via FCM HTTP v1.
     *
     * Requires:
     * - config/services.php fcm.project_id
     * - storage/app/firebase/service-account.json (never commit)
     */
    public function sendToUser(int $userId, string $title, string $body, array $data = []): void
    {
        $tokens = DeviceToken::query()
            ->where('user_id', $userId)
            ->pluck('token');

        foreach ($tokens as $token) {
            $this->sendToToken($token, $title, $body, $data);
        }
    }

    public function sendToUsers(array $userIds, string $title, string $body, array $data = []): void
    {
        $tokens = DeviceToken::query()
            ->whereIn('user_id', array_values(array_unique(array_filter($userIds))))
            ->pluck('token');

        foreach ($tokens as $token) {
            $this->sendToToken($token, $title, $body, $data);
        }
    }

    public function sendToToken(string $token, string $title, string $body, array $data = []): bool
    {
        if (!config('services.fcm.enabled', false)) {
            return false;
        }

        $accessToken = $this->getAccessToken();
        $projectId = config('services.fcm.project_id');

        if (!$accessToken || !$projectId) {
            Log::warning('FCM not configured: missing access token or project_id.');
            return false;
        }

        $dataPayload = array_map('strval', array_merge($data, [
            'title' => $title,
            'body' => $body,
        ]));

        // Data-only payload ensures messaging service runs when the app
        // is backgrounded or killed, so native Telegram-style notifications render.
        $payload = [
            'message' => [
                'token' => $token,
                'data' => $dataPayload,
                'android' => [
                    'priority' => 'HIGH',
                    'ttl' => '86400s',
                ],
            ],
        ];

        $response = Http::withToken($accessToken)
            ->acceptJson()
            ->post("https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send", $payload);

        if ($response->failed()) {
            $this->deleteUnregisteredToken($token, $response->json());

            Log::error('FCM send failed', [
                'status' => $response->status(),
                'body' => $response->json(),
            ]);
            return false;
        }

        return true;
    }

    private function deleteUnregisteredToken(string $token, ?array $body): void
    {
        $errorCode = data_get($body, 'error.details.0.errorCode')
            ?? data_get($body, 'error.status');

        if ($errorCode !== 'UNREGISTERED') {
            return;
        }

        DeviceToken::query()
            ->where('token', $token)
            ->delete();
    }

    private function getAccessToken(): ?string
    {
        $path = storage_path('app/firebase/service-account.json');

        if (!is_readable($path)) {
            return null;
        }

        $serviceAccount = json_decode(file_get_contents($path), true);
        $now = time();

        $header = rtrim(strtr(base64_encode(json_encode(['alg' => 'RS256', 'typ' => 'JWT'])), '+/', '-_'), '=');
        $claim = rtrim(strtr(base64_encode(json_encode([
            'iss' => $serviceAccount['client_email'],
            'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
            'aud' => 'https://oauth2.googleapis.com/token',
            'iat' => $now,
            'exp' => $now + 3600,
        ])), '+/', '-_'), '=');

        $unsigned = "{$header}.{$claim}";
        openssl_sign($unsigned, $signature, $serviceAccount['private_key'], OPENSSL_ALGO_SHA256);
        $jwt = $unsigned . '.' . rtrim(strtr(base64_encode($signature), '+/', '-_'), '=');

        $response = Http::asForm()->post('https://oauth2.googleapis.com/token', [
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion' => $jwt,
        ]);

        return $response->json('access_token');
    }
}
