<?php

namespace App\Services;

use App\Models\Transaction;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class ZarinpalRefundService
{
    /**
     * @return array{success: bool, code: mixed, message: string, data: array}
     */
    public function refund(Transaction $paymentSource, int $amountRial, string $description): array
    {
        if ($amountRial <= 0) {
            throw new RuntimeException('مبلغ استرداد نامعتبر است.');
        }

        $merchantId = config('zarinpal.params.merchant-id');
        if (empty($merchantId)) {
            throw new RuntimeException('Merchant ID زرین‌پال تنظیم نشده است.');
        }

        $authority = $paymentSource->payment_id;
        if (empty($authority)) {
            throw new RuntimeException('شناسه پرداخت (Authority) برای استرداد یافت نشد.');
        }

        $details = $this->normalizeDetails($paymentSource->details);
        $sessionId = $details['ref_id'] ?? null;
        $accessToken = config('zarinpal.access_token');

        $extraHeaders = [];
        if (!empty($accessToken)) {
            $extraHeaders['Authorization'] = 'Bearer ' . $accessToken;
        }

        $payload = [
            'merchant_id' => $merchantId,
            'authority' => $authority,
            'amount' => $amountRial,
            'description' => mb_substr(trim($description), 0, 250, 'UTF-8'),
        ];

        if (!empty($sessionId)) {
            $payload['session_id'] = (string) $sessionId;
        }

        Log::info('Zarinpal Refund Request', [
            'transaction_id' => $paymentSource->id,
            'authority' => $authority,
            'session_id' => $sessionId,
            'amount_rial' => $amountRial,
        ]);

        try {
            $response = ZarinpalHttpClient::post('/pg/v4/payment/refund.json', $payload, $extraHeaders);
            $result = $response->json() ?? [];

            if (!$response->successful() || !is_array($result)) {
                $message = ZarinpalHttpClient::describeHttpFailure($response);

                Log::error('Zarinpal Refund HTTP Failed', [
                    'transaction_id' => $paymentSource->id,
                    'status' => $response->status(),
                    'body_snippet' => substr((string) $response->body(), 0, 200),
                ]);

                return [
                    'success' => false,
                    'code' => $response->status(),
                    'message' => $message,
                    'data' => [],
                ];
            }

            $code = $result['data']['code'] ?? ($result['errors']['code'] ?? null);
            $message = $result['data']['message'] ?? ($result['errors']['message'] ?? 'خطای نامشخص در استرداد');

            Log::info('Zarinpal Refund Response', [
                'transaction_id' => $paymentSource->id,
                'status_code' => $response->status(),
                'response' => $result,
            ]);

            $success = in_array((string) $code, ['100', '101'], true)
                || in_array((int) $code, [100, 101], true);

            return [
                'success' => $success,
                'code' => $code,
                'message' => (string) $message,
                'data' => is_array($result['data'] ?? null) ? $result['data'] : [],
            ];
        } catch (\Throwable $exception) {
            Log::error('Zarinpal Refund Exception', [
                'transaction_id' => $paymentSource->id,
                'error' => $exception->getMessage(),
            ]);

            throw new RuntimeException('خطا در ارتباط با زرین‌پال برای استرداد: ' . $exception->getMessage(), 0, $exception);
        }
    }

    /**
     * @param  mixed  $details
     */
    protected function normalizeDetails($details): array
    {
        if ($details instanceof \Illuminate\Support\Collection) {
            return $details->toArray();
        }

        if (is_object($details)) {
            return (array) $details;
        }

        return is_array($details) ? $details : [];
    }
}
