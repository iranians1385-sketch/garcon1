<?php

namespace App\Services;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ZarinpalHttpClient
{
    protected static function apiBase(): string
    {
        return config('zarinpal.testing', false)
            ? 'https://sandbox.zarinpal.com'
            : 'https://payment.zarinpal.com';
    }

    /**
     * Zarinpal sits behind Cloudflare; Guzzle's default User-Agent often gets 504.
     */
    protected static function defaultHeaders(): array
    {
        return [
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
            'User-Agent' => 'curl/8.5.0',
        ];
    }

    public static function post(string $path, array $payload, array $extraHeaders = []): Response
    {
        $url = rtrim(self::apiBase(), '/') . '/' . ltrim($path, '/');
        $headers = array_merge(self::defaultHeaders(), $extraHeaders);
        $maxAttempts = 3;
        $lastResponse = null;

        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            try {
                $lastResponse = Http::withHeaders($headers)
                    ->connectTimeout(10)
                    ->timeout(45)
                    ->post($url, $payload);

                if (!$lastResponse->serverError() || $attempt === $maxAttempts) {
                    return $lastResponse;
                }

                Log::warning('Zarinpal HTTP server error, retrying', [
                    'url' => $url,
                    'attempt' => $attempt,
                    'status' => $lastResponse->status(),
                ]);
            } catch (\Throwable $exception) {
                Log::warning('Zarinpal HTTP exception, retrying', [
                    'url' => $url,
                    'attempt' => $attempt,
                    'error' => $exception->getMessage(),
                ]);

                if ($attempt === $maxAttempts) {
                    throw $exception;
                }
            }

            usleep(500000 * $attempt);
        }

        return $lastResponse;
    }

    public static function describeHttpFailure(?Response $response): string
    {
        if (!$response) {
            return 'پاسخی از زرین‌پال دریافت نشد.';
        }

        return match ($response->status()) {
            504 => 'سرور زرین‌پال در زمان مقرر پاسخ نداد. لطفاً چند لحظه بعد دوباره تلاش کنید.',
            502, 503 => 'درگاه زرین‌پال موقتاً در دسترس نیست. لطفاً دوباره تلاش کنید.',
            default => 'خطا در ارتباط با درگاه زرین‌پال (کد HTTP: ' . $response->status() . ').',
        };
    }
}
