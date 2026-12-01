<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

class SmsService
{
    public function send(?string $mobile, string $message): bool
    {
        $driver = strtolower((string) config('sms.driver', 'kavenegar'));

        return match ($driver) {
            'smsir', 'sms.ir' => app(SmsirSmsService::class)->send($mobile, $message),
            'melipayamak', 'meli' => app(MelipayamakSmsService::class)->send($mobile, $message),
            'kavenegar' => app(KavenegarSmsService::class)->send($mobile, $message),
            default => $this->unsupportedDriver($driver),
        };
    }

    /**
     * Prefer provider verify/template for OTP when configured (reaches blacklist numbers).
     * Melipayamak advertising lines cannot reach blacklist — shared bodyId is required.
     */
    public function sendOtp(?string $mobile, string $code, ?string $fallbackMessage = null): bool
    {
        $driver = strtolower((string) config('sms.driver', 'kavenegar'));
        $code = trim((string) $code);

        if ($code === '') {
            return false;
        }

        if (in_array($driver, ['smsir', 'sms.ir'], true) && (int) config('smsir.otp-template-id') > 0) {
            return app(SmsirSmsService::class)->sendVerify($mobile, $code);
        }

        if (in_array($driver, ['melipayamak', 'meli'], true)) {
            $bodyId = (int) config('melipayamak.otp-body-id');
            if ($bodyId > 0) {
                return app(MelipayamakSmsService::class)->sendVerify($mobile, $code);
            }

            // Without shared/pattern bodyId, plain send falsely "succeeds" but never
            // reaches blacklist numbers (common for Iranian mobiles). Fail loudly.
            Log::warning('Melipayamak OTP requires MELIPAYAMAK_OTP_BODY_ID (shared service pattern).', [
                'mobile' => $mobile,
            ]);
            return false;
        }

        $message = $this->formatOtpForAutofill($code, $fallbackMessage);

        return $this->send($mobile, $message);
    }

    /**
     * Build OTP SMS text with domain-bound suffix for WebOTP / iOS autofill.
     */
    public function formatOtpForAutofill(string $code, ?string $prefix = null): string
    {
        $code = trim($code);
        $line = $prefix ?: "کد تایید: {$code}";

        if (! str_contains($line, $code)) {
            $line = rtrim($line) . " {$code}";
        }

        $host = $this->otpAutofillHost();
        if ($host === '') {
            return $line;
        }

        return rtrim($line) . "\n\n@{$host} #{$code}";
    }

    protected function otpAutofillHost(): string
    {
        $host = trim((string) config('sms.otp_autofill_host', ''));
        if ($host !== '') {
            return strtolower(ltrim($host, '@'));
        }

        $parsed = parse_url((string) config('app.url'), PHP_URL_HOST);
        if (is_string($parsed) && $parsed !== '' && ! $this->isLocalDevHost($parsed)) {
            return strtolower($parsed);
        }

        return 'garcon.pro';
    }

    protected function isLocalDevHost(string $host): bool
    {
        $host = strtolower($host);

        return in_array($host, ['localhost', '127.0.0.1', '::1'], true)
            || str_ends_with($host, '.local')
            || str_ends_with($host, '.test');
    }

    protected function unsupportedDriver(string $driver): bool
    {
        Log::warning('Unsupported SMS driver configured.', ['driver' => $driver]);

        return false;
    }
}
