<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Kavenegar\Laravel\Facade as KavenegarFacade;

class KavenegarSmsService
{
    private const SUCCESS_STATUSES = [1, 2, 4, 5, 10];

    public function send(?string $mobile, string $message): bool
    {
        $mobile = $this->normalizeIranianMobile($mobile);
        if (empty($mobile) || empty($message)) {
            return false;
        }

        $sender = config('kavenegar.sender');
        if (empty($sender)) {
            Log::warning('Kavenegar sender number is not configured.');
            return false;
        }

        if (extension_loaded('curl')) {
            return $this->sendViaSdk($sender, $mobile, $message);
        }

        return $this->sendViaHttp($sender, $mobile, $message);
    }

    protected function sendViaSdk(string $sender, string $mobile, string $message): bool
    {
        try {
            $result = KavenegarFacade::Send($sender, $mobile, $message);

            if (is_array($result) && count($result) > 0) {
                $entry = $result[0];
                $status = $entry->status ?? $entry->Status ?? null;
                $statusText = $entry->statustext ?? $entry->StatusText ?? 'Unknown';

                if (in_array((int) $status, self::SUCCESS_STATUSES, true)) {
                    Log::info('Kavenegar SMS queued/sent', [
                        'mobile' => $mobile,
                        'sender' => $sender,
                        'status' => $status,
                        'statusText' => $statusText,
                        'messageId' => $entry->messageid ?? $entry->MessageId ?? null,
                    ]);
                    return true;
                }

                Log::warning('Kavenegar SMS status unknown', [
                    'mobile' => $mobile,
                    'sender' => $sender,
                    'status' => $status,
                    'statusText' => $statusText,
                    'result' => $result,
                ]);

                return false;
            }

            Log::info('Kavenegar SMS sent (response format different)', [
                'mobile' => $mobile,
                'sender' => $sender,
                'result' => $result,
            ]);

            return true;
        } catch (\Throwable $exception) {
            Log::error('Kavenegar SMS send failed: ' . $exception->getMessage(), [
                'mobile' => $mobile,
                'sender' => $sender,
                'exception' => $exception,
            ]);
        }

        return false;
    }

    protected function sendViaHttp(string $sender, string $mobile, string $message): bool
    {
        $apiKey = config('kavenegar.apikey');
        if (empty($apiKey)) {
            Log::warning('Kavenegar API key is not configured.');
            return false;
        }

        try {
            $url = sprintf('https://api.kavenegar.com/v1/%s/sms/send.json', $apiKey);
            $response = Http::asForm()
                ->timeout(15)
                ->post($url, [
                    'receptor' => $mobile,
                    'sender' => $sender,
                    'message' => $message,
                ]);

            if (!$response->successful()) {
                Log::warning('Kavenegar HTTP SMS request failed', [
                    'mobile' => $mobile,
                    'sender' => $sender,
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
                return false;
            }

            $payload = $response->json();
            $entry = $payload['entries'][0] ?? null;
            $status = $entry['status'] ?? null;

            if (in_array((int) $status, self::SUCCESS_STATUSES, true)) {
                Log::info('Kavenegar HTTP SMS queued/sent', [
                    'mobile' => $mobile,
                    'sender' => $sender,
                    'status' => $status,
                    'statusText' => $entry['statustext'] ?? null,
                    'messageId' => $entry['messageid'] ?? null,
                ]);
                return true;
            }

            Log::warning('Kavenegar HTTP SMS status unknown', [
                'mobile' => $mobile,
                'sender' => $sender,
                'payload' => $payload,
            ]);
        } catch (\Throwable $exception) {
            Log::error('Kavenegar HTTP SMS send failed: ' . $exception->getMessage(), [
                'mobile' => $mobile,
                'sender' => $sender,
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
