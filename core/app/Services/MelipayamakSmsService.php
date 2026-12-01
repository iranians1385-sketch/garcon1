<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class MelipayamakSmsService
{
    private const ADVANCED_URL = 'https://console.melipayamak.com/api/send/advanced';
    private const SHARED_URL = 'https://console.melipayamak.com/api/send/shared';
    private const STATUS_URL = 'https://console.melipayamak.com/api/receive/status';

    /**
     * Delivery codes that mean the SMS will not reach the handset
     * (advertising blacklist / rejected / not sent).
     */
    private const FAILED_STATUS_CODES = [-1, 2, 8, 11, 13, 14, 15, 16, 100];

    public function send(?string $mobile, string $message): bool
    {
        $mobile = $this->normalizeIranianMobile($mobile);
        if (empty($mobile) || empty($message)) {
            return false;
        }

        $token = config('melipayamak.api-token');
        $from = config('melipayamak.from');

        if (empty($token)) {
            Log::warning('Melipayamak API token is not configured.');
            return false;
        }

        if (empty($from)) {
            Log::warning('Melipayamak sender number is not configured.');
            return false;
        }

        try {
            // Console "advanced" requires `to` as string[].
            $response = Http::timeout(15)
                ->acceptJson()
                ->asJson()
                ->post(self::ADVANCED_URL . '/' . $token, [
                    'from' => (string) $from,
                    'to' => [$mobile],
                    'text' => $message,
                ]);

            $payload = $response->json();
            $recIds = $payload['recIds'] ?? null;
            $recId = is_array($recIds) ? ($recIds[0] ?? null) : ($payload['recId'] ?? null);
            $status = $payload['status'] ?? null;

            if (!$response->successful() || !$this->isSuccessfulRecId($recId)) {
                Log::warning('Melipayamak SMS send rejected', [
                    'mobile' => $mobile,
                    'from' => $from,
                    'httpStatus' => $response->status(),
                    'recId' => $recId,
                    'status' => $status,
                    'body' => $response->body(),
                ]);
                return false;
            }

            // Advertising 5000 lines often accept+charge but never deliver to blacklist.
            if (!$this->wasDeliveredOrQueued((string) $token, (string) $recId)) {
                Log::warning('Melipayamak SMS accepted by API but not delivered (likely blacklist)', [
                    'mobile' => $mobile,
                    'from' => $from,
                    'recId' => (string) $recId,
                    'status' => $status,
                ]);
                return false;
            }

            Log::info('Melipayamak SMS queued/sent', [
                'mobile' => $mobile,
                'from' => $from,
                'recId' => (string) $recId,
                'status' => $status,
            ]);
            return true;
        } catch (\Throwable $exception) {
            Log::error('Melipayamak SMS send failed: ' . $exception->getMessage(), [
                'mobile' => $mobile,
                'from' => $from,
                'exception' => $exception,
            ]);
        }

        return false;
    }

    /**
     * Send OTP via Melipayamak shared/pattern service (reaches advertising blacklist).
     */
    public function sendVerify(?string $mobile, string $code, ?int $bodyId = null): bool
    {
        $mobile = $this->normalizeIranianMobile($mobile);
        $code = trim($code);
        if (empty($mobile) || $code === '') {
            return false;
        }

        $token = config('melipayamak.api-token');
        $bodyId = $bodyId ?: (int) config('melipayamak.otp-body-id');

        if (empty($token)) {
            Log::warning('Melipayamak API token is not configured.');
            return false;
        }

        if ($bodyId <= 0) {
            Log::warning('Melipayamak OTP body id is not configured. Shared/pattern SMS is required to reach blacklist numbers.');
            return false;
        }

        try {
            $response = Http::timeout(15)
                ->acceptJson()
                ->asJson()
                ->post(self::SHARED_URL . '/' . $token, [
                    'to' => $mobile,
                    'bodyId' => $bodyId,
                    'args' => [$code],
                ]);

            $payload = $response->json();
            $recId = $payload['recId'] ?? null;
            $status = $payload['status'] ?? null;

            if ($response->successful() && $this->isSuccessfulRecId($recId)) {
                Log::info('Melipayamak shared OTP queued/sent', [
                    'mobile' => $mobile,
                    'bodyId' => $bodyId,
                    'recId' => (string) $recId,
                    'status' => $status,
                ]);
                return true;
            }

            Log::warning('Melipayamak shared OTP rejected', [
                'mobile' => $mobile,
                'bodyId' => $bodyId,
                'httpStatus' => $response->status(),
                'recId' => $recId,
                'status' => $status,
                'body' => $response->body(),
            ]);
        } catch (\Throwable $exception) {
            Log::error('Melipayamak shared OTP failed: ' . $exception->getMessage(), [
                'mobile' => $mobile,
                'bodyId' => $bodyId,
                'exception' => $exception,
            ]);
        }

        return false;
    }

    /**
     * Poll Melipayamak delivery status. Returns false when clearly not delivered.
     */
    protected function wasDeliveredOrQueued(string $token, string $recId): bool
    {
        // Give the gateway a moment to finalize status.
        usleep(1500000);

        for ($attempt = 0; $attempt < 3; $attempt++) {
            try {
                $response = Http::timeout(10)
                    ->acceptJson()
                    ->asJson()
                    ->post(self::STATUS_URL . '/' . $token, [
                        'recIds' => [$recId],
                    ]);

                $payload = $response->json() ?? [];
                $code = $payload['resultsAsCode'][0] ?? null;
                $label = $payload['results'][0] ?? null;

                Log::info('Melipayamak delivery status', [
                    'recId' => $recId,
                    'code' => $code,
                    'label' => $label,
                    'attempt' => $attempt + 1,
                ]);

                if ($code === null) {
                    return true; // unknown — don't block on missing status payload
                }

                $code = (int) $code;

                // Still queued / accepted by telecom — treat as OK.
                if (in_array($code, [0, 1, 3, 4, 5, 6, 7, 10], true)) {
                    return true;
                }

                if (in_array($code, self::FAILED_STATUS_CODES, true)) {
                    // -1 can briefly appear while pending; retry a couple times.
                    if ($code === -1 && $attempt < 2) {
                        usleep(1500000);
                        continue;
                    }
                    return false;
                }

                // Unknown positive-ish code: accept.
                return $code > 0;
            } catch (\Throwable $exception) {
                Log::warning('Melipayamak status check failed: ' . $exception->getMessage(), [
                    'recId' => $recId,
                ]);
                return true; // don't fail the send solely because status API is down
            }
        }

        return false;
    }

    protected function isSuccessfulRecId(mixed $recId): bool
    {
        if ($recId === null || $recId === '' || $recId === false) {
            return false;
        }

        // Melipayamak returns negative / small error codes when send fails.
        if (is_numeric($recId) && (float) $recId <= 0) {
            return false;
        }

        return true;
    }

    protected function normalizeIranianMobile(?string $mobile): ?string
    {
        if (empty($mobile)) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $mobile);

        if (Str::startsWith($digits, '0098')) {
            $digits = substr($digits, 4);
        } elseif (Str::startsWith($digits, '98')) {
            $digits = substr($digits, 2);
        }

        if (Str::startsWith($digits, '9') && strlen($digits) === 10) {
            $digits = '0' . $digits;
        }

        if (!preg_match('/^09\d{9}$/', $digits)) {
            return null;
        }

        return $digits;
    }
}
