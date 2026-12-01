<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class SmsirSmsService
{
    public function send(?string $mobile, string $message): bool
    {
        $mobile = $this->normalizeIranianMobile($mobile);
        if (empty($mobile) || empty($message)) {
            return false;
        }

        $apiKey = config('smsir.api-key');
        $lineNumber = config('smsir.line-number');

        if (empty($apiKey)) {
            Log::warning('sms.ir API key is not configured.');
            return false;
        }

        if (empty($lineNumber)) {
            Log::warning('sms.ir line number is not configured.');
            return false;
        }

        try {
            $response = Http::withHeaders([
                'X-API-KEY' => $apiKey,
                'Accept' => 'application/json',
            ])
                ->timeout(15)
                ->asJson()
                ->post('https://api.sms.ir/v1/send/bulk', [
                    'lineNumber' => (int) $lineNumber,
                    'messageText' => $message,
                    'mobiles' => [$mobile],
                ]);

            $payload = $response->json();
            $apiStatus = (int) ($payload['status'] ?? 0);
            $messageIds = $payload['data']['messageIds'] ?? null;

            if ($response->successful() && $apiStatus === 1) {
                // 0 in messageIds means recipient is on advertising blacklist.
                if (is_array($messageIds) && in_array(0, $messageIds, true)) {
                    Log::warning('sms.ir SMS rejected: recipient blacklisted for ad line', [
                        'mobile' => $mobile,
                        'lineNumber' => $lineNumber,
                        'payload' => $payload,
                    ]);
                    return false;
                }

                Log::warning('sms.ir SMS queued/sent', [
                    'mobile' => $mobile,
                    'lineNumber' => $lineNumber,
                    'packId' => $payload['data']['packId'] ?? null,
                    'messageIds' => $messageIds,
                    'cost' => $payload['data']['cost'] ?? null,
                ]);
                return true;
            }

            Log::warning('sms.ir SMS send rejected', [
                'mobile' => $mobile,
                'lineNumber' => $lineNumber,
                'httpStatus' => $response->status(),
                'apiStatus' => $apiStatus,
                'apiMessage' => $payload['message'] ?? null,
                'body' => $response->body(),
            ]);
        } catch (\Throwable $exception) {
            Log::error('sms.ir SMS send failed: ' . $exception->getMessage(), [
                'mobile' => $mobile,
                'lineNumber' => $lineNumber,
                'exception' => $exception,
            ]);
        }

        return false;
    }

    /**
     * Send OTP/verify SMS via approved template (reaches advertising blacklist).
     */
    public function sendVerify(?string $mobile, string $code, ?int $templateId = null, ?string $paramName = null): bool
    {
        $mobile = $this->normalizeIranianMobile($mobile);
        $code = trim($code);
        if (empty($mobile) || $code === '') {
            return false;
        }

        $apiKey = config('smsir.api-key');
        $templateId = $templateId ?: (int) config('smsir.otp-template-id');
        $paramName = $paramName ?: (string) config('smsir.otp-param-name', 'CODE');

        if (empty($apiKey)) {
            Log::warning('sms.ir API key is not configured.');
            return false;
        }

        if ($templateId <= 0) {
            Log::warning('sms.ir OTP template id is not configured.');
            return false;
        }

        try {
            $response = Http::withHeaders([
                'X-API-KEY' => $apiKey,
                'Accept' => 'application/json',
            ])
                ->timeout(15)
                ->asJson()
                ->post('https://api.sms.ir/v1/send/verify', [
                    'mobile' => $mobile,
                    'templateId' => $templateId,
                    'parameters' => [
                        [
                            'name' => $paramName,
                            'value' => $code,
                        ],
                    ],
                ]);

            $payload = $response->json();
            $apiStatus = (int) ($payload['status'] ?? 0);

            if ($response->successful() && $apiStatus === 1) {
                Log::warning('sms.ir verify SMS queued/sent', [
                    'mobile' => $mobile,
                    'templateId' => $templateId,
                    'messageId' => $payload['data']['messageId'] ?? null,
                    'cost' => $payload['data']['cost'] ?? null,
                ]);
                return true;
            }

            Log::warning('sms.ir verify SMS rejected', [
                'mobile' => $mobile,
                'templateId' => $templateId,
                'httpStatus' => $response->status(),
                'apiStatus' => $apiStatus,
                'apiMessage' => $payload['message'] ?? null,
                'body' => $response->body(),
            ]);
        } catch (\Throwable $exception) {
            Log::error('sms.ir verify SMS failed: ' . $exception->getMessage(), [
                'mobile' => $mobile,
                'templateId' => $templateId,
                'exception' => $exception,
            ]);
        }

        return false;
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
