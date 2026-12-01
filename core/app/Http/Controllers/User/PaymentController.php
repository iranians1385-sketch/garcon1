<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Controllers\User\CheckoutController;
use App\Models\Order;
use App\Models\OrderAlertFallback;
use App\Models\Post;
use App\Models\PostOption;
use App\Models\Transaction;
use App\Services\Loyalty\LoyaltyOrderHook;
use App\Services\OrderOnlinePaymentService;
use App\Services\OrderPaymentCalculator;
use App\Services\OrderServiceFeeResolver;
use App\Services\SalesRepCommissionService;
use App\Services\ZarinpalHttpClient;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Request;
use Validator;
use App\Services\SmsCreditService;


class PaymentController extends Controller
{
    protected $activeTheme;

    /**
     * Constructor
     */
    public function __construct()
    {
        $this->activeTheme = active_theme();
    }

    /**
     * Process the payment
     *
     * @param  Transaction  $transaction
     */
    /**
     * Send Payment Request to Zarinpal (طبق مستندات رسمی)
     * 
     * @param Transaction $transaction
     * @return \Illuminate\Http\RedirectResponse
     */
    /**
     * Get Zarinpal API base URL based on sandbox mode
     */
    protected static function getZarinpalApiBase()
    {
        $isSandbox = config('zarinpal.testing', false);
        return $isSandbox 
            ? 'https://sandbox.zarinpal.com'
            : 'https://payment.zarinpal.com';
    }

    public static function payWithZarinpal(Transaction $transaction)
    {
        $merchantId = config('zarinpal.params.merchant-id');

        if (empty($merchantId)) {
            Log::error('Zarinpal Payment: Merchant ID is empty');
            quick_alert_error('خطا: Merchant ID تنظیم نشده است.');
            return back()->withInput();
        }

        if ($transaction->totalAmount === null || (float) $transaction->totalAmount <= 0) {
            // سفارش با تخفیف ۱۰۰٪ / مبلغ صفر: درگاه لازم نیست
            if ($transaction->transaction_method === 'order') {
                if ($transaction->status !== Transaction::STATUS_SUCCESS) {
                    $transaction->status = Transaction::STATUS_SUCCESS;
                    $transaction->transaction_gatway = $transaction->transaction_gatway ?: 'loyalty';
                    $transaction->save();
                    self::paySuccess($transaction, $transaction->transaction_gatway ?: 'loyalty');
                }

                return redirect()->to(localized_route('order.status', $transaction->unique_code));
            }

            Log::error('Zarinpal Payment: Invalid amount', [
                'transaction_id' => $transaction->id,
                'totalAmount' => $transaction->totalAmount,
            ]);
            quick_alert_error('خطا: مبلغ نامعتبر است.');
            return back()->withInput();
        }

        // آماده‌سازی description
        $description = match ($transaction->transaction_method) {
            'order' => self::buildOrderPaymentDescription($transaction),
            OrderOnlinePaymentService::ADJUSTMENT_TRANSACTION_METHOD => sprintf(
                'مابه‌التفاوت سفارش #%s',
                $transaction->product_main ?? $transaction->product_id ?? $transaction->id
            ),
            default => "Payment for " . $transaction->product_name . " Plan (" . $transaction->frequency . ')',
        };

        $description = mb_substr(trim($description ?: 'پرداخت سفارش'), 0, 250, 'UTF-8');

        $payableAmountToman = self::getGatewayPayableAmount($transaction);

        // تبدیل تومان به ریال (طبق مستندات: amount باید به ریال باشد)
        $amountRial = (int) round($payableAmountToman * 10);
        if ($amountRial <= 0) {
            Log::error('Zarinpal Payment: Invalid amount after conversion', [
                'transaction_id' => $transaction->id,
                'totalAmount' => $transaction->totalAmount,
                'payable_amount_toman' => $payableAmountToman,
                'amount_rial' => $amountRial,
            ]);
            quick_alert_error('خطا: مبلغ نامعتبر است.');
            return back()->withInput();
        }

        // Callback URL طبق مستندات: باید دقیقاً همان دامنه‌ای باشد که در پنل ثبت شده
        $baseUrl = rtrim(config('app.url'), '/');
        $callbackUrl = $baseUrl . '/payment/zarinpal/callback';

        // آماده‌سازی Payload طبق مستندات رسمی
        $requestPayload = [
            'merchant_id' => $merchantId,
            'amount' => $amountRial, // Integer - مبلغ به ریال
            'callback_url' => $callbackUrl,
            'description' => $description,
        ];

        $apiBase = self::getZarinpalApiBase();
        $isSandbox = config('zarinpal.testing', false);

        Log::info('Zarinpal Payment Request (Official API)', [
            'transaction_id' => $transaction->id,
            'sandbox' => $isSandbox,
            'api_base' => $apiBase,
            'payload' => $requestPayload,
        ]);

        try {
            $response = ZarinpalHttpClient::post('/pg/v4/payment/request.json', $requestPayload);

            $result = $response->json();

            Log::info('Zarinpal Payment Response', [
                'transaction_id' => $transaction->id,
                'response' => $result,
                'status_code' => $response->status(),
            ]);

            if (!$response->successful() || !is_array($result)) {
                $errorMessage = ZarinpalHttpClient::describeHttpFailure($response);

                Log::error('Zarinpal Payment Request Failed', [
                    'transaction_id' => $transaction->id,
                    'error_code' => $response->status(),
                    'error_message' => $errorMessage,
                    'response' => $result,
                    'body_snippet' => substr((string) $response->body(), 0, 200),
                ]);

                quick_alert_error($errorMessage);
                return back()->withInput();
            }

            // بررسی پاسخ طبق مستندات
            if (isset($result['data']['code']) && $result['data']['code'] == 100 && isset($result['data']['authority'])) {
                $authority = $result['data']['authority'];
                
                // ذخیره Authority و مبلغ درخواست شده (قبل از redirect)
                $details = self::normalizeDetails($transaction->details);
                $details['request_amount_rial'] = $amountRial;
                $details['request_amount_toman'] = $payableAmountToman;

                $transaction->payment_id = $authority;
                $transaction->details = $details;
                $transaction->transaction_gatway = 'zarinpal';
                $transaction->save();

                // Redirect به درگاه زرین‌پال (بسته به حالت sandbox یا production)
                $apiBase = self::getZarinpalApiBase();
                $paymentUrl = $apiBase . '/pg/StartPay/' . $authority;

                Log::info('Zarinpal Payment Redirect', [
                    'transaction_id' => $transaction->id,
                    'authority' => $authority,
                    'payment_url' => $paymentUrl,
                    'callback_url' => $callbackUrl,
                    'sandbox' => config('zarinpal.testing', false),
                ]);

                return redirect()->away($paymentUrl);
            } else {
                // خطا در پاسخ
                $errorCode = $result['errors']['code'] ?? ($result['data']['code'] ?? 'unknown');
                $errorMessage = $result['errors']['message'] ?? ($result['data']['message'] ?? 'خطا در پرداخت');

                Log::error('Zarinpal Payment Request Failed', [
                    'transaction_id' => $transaction->id,
                    'error_code' => $errorCode,
                    'error_message' => $errorMessage,
                    'response' => $result,
                ]);

                quick_alert_error('خطا در پرداخت: ' . $errorMessage . ' (کد: ' . $errorCode . ')');
                return back()->withInput();
            }
        } catch (\Throwable $exception) {
            Log::error('Zarinpal Payment Request Exception', [
                'transaction_id' => $transaction->id,
                'error' => $exception->getMessage(),
                'trace' => $exception->getTraceAsString(),
            ]);
            quick_alert_error('پرداخت ناموفق بود. لطفاً دوباره تلاش کنید.');
            return back()->withInput();
        }
    }

    /**
     * Handle Callback from Zarinpal (طبق مستندات رسمی)
     * 
     * Callback URL: http://www.yoursite.ir/?Authority=A0000000000000000000000000000wwOGYpd&Status=OK
     * 
     * @param  Request  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public static function zarinpalCallback(Request $request)
    {
        Log::info('Zarinpal Callback ENTRY', [
            'request_url' => $request->fullUrl(),
            'request_query' => $request->query(),
            'request_path' => $request->path(),
            'ip' => $request->ip(),
        ]);

        // خواندن Authority و Status از query string (طبق مستندات)
        $authority = $request->query('Authority') ?? $request->query('authority');
        $status = $request->query('Status') ?? $request->query('status');

        if (empty($authority) || empty($status)) {
            Log::error('Zarinpal Callback Missing Params', [
                'authority' => $authority,
                'status' => $status,
                'query' => $request->query(),
            ]);
            quick_alert_error('پارامترهای تراکنش ناقص است.');
            return redirect('/');
        }

        // پیدا کردن تراکنش با Authority (که در request ذخیره شده)
        $transaction = Transaction::where('payment_id', $authority)
            ->orderByDesc('id')
            ->first();

        if (!$transaction) {
            Log::error('Zarinpal Callback: Transaction not found', [
                'authority' => $authority,
            ]);
            quick_alert_error('تراکنش یافت نشد.');
            return redirect('/');
        }

        $transaction->refresh();
        $orderIds = json_decode($transaction->order_ids, true) ?: [];

        // بررسی Status: اگر OK نباشد، تراکنش لغو شده
        if ($status !== 'OK') {
            Log::info('Zarinpal Callback Status NOK', [
                'transaction_id' => $transaction->id,
                'status' => $status,
                'authority' => $authority,
            ]);

            self::markTransactionFailed($transaction, $authority, $orderIds);
            quick_alert_error('پرداخت لغو شد.');
            return redirect()->route('payment.cancel', ['transaction' => $transaction->id]);
        }

        // بررسی Merchant ID
        $merchantId = config('zarinpal.params.merchant-id');
        if (empty($merchantId)) {
            Log::error('Zarinpal Verify: Merchant ID is empty', [
                'transaction_id' => $transaction->id,
            ]);
            quick_alert_error('خطا: Merchant ID تنظیم نشده است.');
            return redirect()->route('payment.cancel', ['transaction' => $transaction->id]);
        }

        // دریافت مبلغ درخواست شده (که در request ذخیره شده)
        $details = self::normalizeDetails($transaction->details);
        $verifyAmount = isset($details['request_amount_rial'])
            ? (int) $details['request_amount_rial']
            : 0;

        if ($verifyAmount <= 0) {
            Log::error('Zarinpal Verify: request_amount_rial missing or invalid', [
                'transaction_id' => $transaction->id,
                'details' => $details,
            ]);

            self::markTransactionFailed($transaction, $authority, $orderIds);
            quick_alert_error('خطا در تایید تراکنش: مبلغ یافت نشد.');
            return redirect()->route('payment.cancel', ['transaction' => $transaction->id]);
        }

        // آماده‌سازی Payload برای Verify (طبق مستندات)
        $verifyPayload = [
            'merchant_id' => $merchantId,
            'amount' => $verifyAmount, // Integer - مبلغ به ریال (همان مقدار request)
            'authority' => $authority,
        ];

        $apiBase = self::getZarinpalApiBase();
        $isSandbox = config('zarinpal.testing', false);

        Log::info('Zarinpal Verify Request (Official API)', [
            'transaction_id' => $transaction->id,
            'authority' => $authority,
            'verify_amount' => $verifyAmount,
            'sandbox' => $isSandbox,
            'api_base' => $apiBase,
            'payload' => $verifyPayload,
        ]);

        $verifyCode = null;
        $refId = null;

        try {
            $response = ZarinpalHttpClient::post('/pg/v4/payment/verify.json', $verifyPayload);

            $result = $response->json();

            Log::info('Zarinpal Verify Response', [
                'transaction_id' => $transaction->id,
                'response' => $result,
                'status_code' => $response->status(),
            ]);

            if (!$response->successful() || !is_array($result)) {
                Log::error('Zarinpal Verify HTTP Failed', [
                    'transaction_id' => $transaction->id,
                    'authority' => $authority,
                    'status' => $response->status(),
                    'body_snippet' => substr((string) $response->body(), 0, 200),
                ]);
                self::markTransactionFailed($transaction, $authority, $orderIds);
                quick_alert_error(ZarinpalHttpClient::describeHttpFailure($response));
                return redirect()->route('payment.cancel', ['transaction' => $transaction->id]);
            }

            $verifyCode = $result['data']['code'] ?? null;
            $refId = $result['data']['ref_id'] ?? null;
        } catch (\Throwable $exception) {
            Log::error('Zarinpal Verify Exception', [
                'transaction_id' => $transaction->id,
                'authority' => $authority,
                'error' => $exception->getMessage(),
                'trace' => $exception->getTraceAsString(),
            ]);
            self::markTransactionFailed($transaction, $authority, $orderIds);
            quick_alert_error('خطا در تایید تراکنش. لطفاً دوباره تلاش کنید.');
            return redirect()->route('payment.cancel', ['transaction' => $transaction->id]);
        }

        // بررسی نتیجه Verify (طبق مستندات: code = 100 موفق، code = 101 قبلاً verify شده)
        if (in_array($verifyCode, [100, 101], true)) {
            // تراکنش موفق
            $transaction->transaction_gatway = 'zarinpal';
            $transaction->payment_id = $authority;
            $transaction->status = Transaction::STATUS_SUCCESS;
            
            // ذخیره ref_id اگر موجود باشد
            if ($refId) {
                $details['ref_id'] = $refId;
                $transaction->details = $details;
            }
            
            $transaction->save();

            // به‌روزرسانی تراکنش‌های مرتبط (در صورت وجود)
            if (!empty($orderIds)) {
                Transaction::whereIn('product_main', $orderIds)
                    ->where('id', '!=', $transaction->id)
                    ->update([
                        'transaction_gatway' => 'zarinpal',
                        'payment_id' => $authority,
                        'status' => Transaction::STATUS_SUCCESS,
                    ]);
            }

            // پردازش موفقیت پرداخت
            if ($transaction->transaction_method === 'order') {
                PaymentController::paySuccess($transaction);
            } elseif ($transaction->transaction_method === OrderOnlinePaymentService::ADJUSTMENT_TRANSACTION_METHOD) {
                app(OrderOnlinePaymentService::class)->processAdjustmentPaymentSuccess($transaction);
                quick_alert_success('پرداخت مابه‌التفاوت با موفقیت انجام شد.');
            } else {
                CheckoutController::updateUserPlan($transaction);
                quick_alert_success('پرداخت موفقیت‌آمیز بود.');
            }

            Log::info('Zarinpal Payment Success', [
                'transaction_id' => $transaction->id,
                'authority' => $authority,
                'ref_id' => $refId,
                'verify_code' => $verifyCode,
            ]);

            return redirect()->to(localized_route('order.status', $transaction->unique_code));
        }

        // تراکنش ناموفق
        Log::error('Zarinpal Verify Failed', [
            'transaction_id' => $transaction->id,
            'authority' => $authority,
            'verify_code' => $verifyCode,
            'response' => $result ?? null,
        ]);

        self::markTransactionFailed($transaction, $authority, $orderIds);

        $errorMessage = $result['data']['message'] ?? $result['errors']['message'] ?? 'تراکنش نامعتبر است.';
        $errorCode = $verifyCode ?? 'unknown';
        quick_alert_error('خطا در تایید تراکنش: ' . $errorMessage . ' (کد: ' . $errorCode . ')');

        return redirect()->route('payment.cancel', ['transaction' => $transaction->id]);
    }



    public function failed(Transaction $transaction)
    {
        return view('payment.failed', compact('transaction'));
    }



    /**
     * Display the page
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function index(Transaction $transaction)
    {
        $restaurant_id = $transaction->user_id;
        $post = Post::find($restaurant_id);
        if ($post && $post->user->status == 1) {

            /* check user's plan is enabled */
            $plan = $post->user->plan();
            if ($plan->status) {

                $postOptions = post_options($post->id);
                $theme = $postOptions->restaurant_template;

                /* Update currency */
                config(['settings.currency_sign' => @$postOptions->currency_sign]);
                config(['settings.currency_pos' => @$postOptions->currency_pos]);
                config(['settings.currency_code' => @$postOptions->currency_code]);

                $paymentGateways = [];

                foreach (['paypal', 'stripe', 'razorpay', 'mollie', 'paytm', 'paystack', 'payumoney', 'iyzico', 'midtrans', 'paytabs', 'telr', 'ccavenue'] as $gateway) {
                    if (@$postOptions->{'restaurant_' . $gateway . '_install'}) {
                        $paymentGateways[] = (object) [
                            'id' => $gateway,
                            'payment_folder' => $gateway,
                            'payment_title' => $postOptions->{'restaurant_' . $gateway . '_title'} ?? ucfirst($gateway),
                        ];
                    }
                }
                /* 2checkout */
                if (@$postOptions->restaurant_2checkout_install) {
                    $paymentGateways[] = (object) [
                        'id' => 'two_checkout',
                        'payment_folder' => 'two_checkout',
                        'payment_title' => @$postOptions->restaurant_2checkout_title ?? '2Checkout'
                    ];
                }

                return view('post_templates.payment', compact(
                    'transaction',
                    'post',
                    'postOptions',
                    'theme',
                    'plan',
                    'paymentGateways'
                ));
            }
        }

        abort(404);
    }

    /**
     * Handle Payment
     *
     * @param  Request  $request
     * @param  Transaction  $transaction
     */
    public function pay(Request $request, Transaction $transaction)
    {
        $restaurant_id = $transaction->user_id;
        $post = Post::find($restaurant_id);
        if ($post && $post->user->status == 1) {

            /* check user's plan is enabled */
            $plan = $post->user->plan();
            if ($plan->status) {

                $paymentController = __NAMESPACE__ . '\PaymentMethods\\'
                    . str_replace(
                        ' ',
                        '',
                        ucwords(
                            str_replace('_', ' ', $request->get('payment_method'))
                        )
                    )
                    . 'Controller';
                return $paymentController::pay($transaction);
            }
        }

        abort(404);
    }

    /**
     * After payment success
     *
     * @param  Transaction  $transaction
     * @param  string  $paymentGateway
     */
    public static function paySuccess(Transaction $transaction, string $paymentGateway = 'zarinpal')
    {
        $orderIds = json_decode($transaction->order_ids, true);

        // اطمینان از اینکه `order_ids` به درستی به آرایه تبدیل شده است
        if (is_string($orderIds)) {
            $orderIds = json_decode($orderIds, true);
        }

        if (!is_array($orderIds)) {
            $orderIds = [];
        }


        $orderIds = array_values(array_filter($orderIds, fn ($id) => is_numeric($id)));
        $walletCreditedNow = false;

        DB::transaction(function () use ($transaction, $orderIds, &$walletCreditedNow, $paymentGateway) {
            $lockedTransaction = Transaction::whereKey($transaction->id)->lockForUpdate()->first();

            if (!$lockedTransaction) {
                return;
            }

            if (!empty($orderIds)) {
                $orders = Order::whereIn('id', $orderIds)->with('restaurant')->get();
                foreach ($orders as $order) {
                    $initialStatus = 'pending';
                    if ($order->restaurant) {
                        $steps = $order->restaurant->getOrderJourneySteps($order->getJourneyType());
                        if (!empty($steps) && !empty($steps[0]['step_key'])) {
                            $initialStatus = $steps[0]['step_key'];
                        }
                    }

                    $order->is_paid = 1;
                    $order->payment_gateway = $paymentGateway;
                    $order->status = $initialStatus;
                    $order->save();

                    try {
                        app(LoyaltyOrderHook::class)->earnIfEligible($order->fresh());
                    } catch (\Throwable $exception) {
                        Log::warning('Loyalty earn after online payment failed', [
                            'order_id' => $order->id,
                            'message' => $exception->getMessage(),
                        ]);
                    }
                }
            }

            $details = self::normalizeDetails($lockedTransaction->details);
            if (!empty($details['wallet_credited_at'])) {
                return;
            }

            $restaurant = Post::whereKey($lockedTransaction->post_id)->lockForUpdate()->first();
            if (!$restaurant) {
                Log::error('Online payment wallet credit failed: restaurant not found', [
                    'transaction_id' => $lockedTransaction->id,
                    'post_id' => $lockedTransaction->post_id,
                ]);
                return;
            }

            $creditAmount = (float) $lockedTransaction->totalAmount;
            if (abs($creditAmount) >= 1) {
                $restaurant->wallet = ((float) ($restaurant->wallet ?? 0)) + $creditAmount;
                $restaurant->save();
                $walletCreditedNow = true;
            }

            $details['wallet_credited_at'] = now()->toIso8601String();
            $details['wallet_credit_amount_toman'] = $creditAmount;
            $details['wallet_credit_restaurant_id'] = $restaurant->id;
            $lockedTransaction->details = $details;
            $lockedTransaction->save();
        });

        if ($walletCreditedNow) {
            $transaction->refresh();
            static::creditSalesRepCommissionForTransaction($transaction, $orderIds);
        }

        $whatsappUrl = optional($transaction->details)->whatsapp_url ?? null;
        if (!empty($whatsappUrl)) {
            session()->flash('whatsapp_url', $whatsappUrl);
        }

        $customerPhone = optional($transaction->details)->phone ?? null;
        if (!empty($customerPhone)) {
            $invoiceUrl = localized_route('order.status', $transaction->unique_code);
            $relatedTransactionIds = Transaction::whereIn('product_main', $orderIds)
                ->pluck('id')
                ->toArray();
            $relatedTransactionIds[] = $transaction->id;
            $relatedTransactionIds = array_unique($relatedTransactionIds);
            sort($relatedTransactionIds);
            $transactionCode = implode(' و ', $relatedTransactionIds);
            $smsMessage = "پرداخت سفارش شما با شناسه تراکنش {$transactionCode} با موفقیت انجام شد.\nفاکتور شما: {$invoiceUrl}";
            static::sendSmsNotification($customerPhone, $smsMessage, $transaction);
        }

        quick_alert_success('پرداخت موفقیت‌آمیز بود.');
    }

    /**
     * Dispatch SMS after successful online payment.
     */
    protected static function sendSmsNotification(?string $mobile, string $message, ?Transaction $transaction = null): void
    {
        if (empty($mobile) || empty($message)) {
            return;
        }

        try {
            $restaurant = $transaction?->post_id ? Post::find($transaction->post_id) : null;
            $owner = app(SmsCreditService::class)->ownerForRestaurant($restaurant);
            $sent = app(SmsCreditService::class)->sendBilled($owner, $mobile, $message, [
                'reason' => 'payment',
                'restaurant_id' => $restaurant?->id,
            ]);
            if (!$sent) {
                Log::warning('Payment SMS send returned false', [
                    'mobile' => $mobile,
                ]);
            }
        } catch (\Throwable $exception) {
            Log::error('Payment SMS send failed: ' . $exception->getMessage(), [
                'mobile' => $mobile,
            ]);
        }
    }

    /**
     * Handle payment cancellation
     *
     * @param  Transaction  $transaction
     * @return \Illuminate\Http\RedirectResponse
     */
    public function cancel(Transaction $transaction)
    {
        $orderIds = json_decode($transaction->order_ids, true) ?? [];

        $originalPaymentId = $transaction->payment_id;

        $transaction->transaction_gatway = 'zarinpal';
        $transaction->status = Transaction::STATUS_CANCEL;
        $transaction->transaction_type = 'cancel';
        $transaction->payment_id = null;
        $transaction->save();

        if (!empty($orderIds)) {
            $relatedTransactions = Transaction::whereIn('product_main', $orderIds)
                ->where('id', '!=', $transaction->id)
                ->get();

            foreach ($relatedTransactions as $related) {
                $related->transaction_gatway = 'zarinpal';
                $related->status = Transaction::STATUS_CANCEL;
                $related->transaction_type = 'cancel';
                $related->payment_id = null;
                $related->save();
            }

            Order::whereIn('id', $orderIds)->update([
                'status' => 'unpaid',
                'is_paid' => false,
                'payment_gateway' => 'zarinpal',
            ]);

            OrderAlertFallback::query()
                ->whereIn('order_id', $orderIds)
                ->whereNull('sent_at')
                ->whereNull('cancelled_at')
                ->update([
                    'cancelled_at' => now(),
                    'last_error' => 'Online payment was cancelled.',
                    'updated_at' => now(),
                ]);
        }

        if (!empty($originalPaymentId)) {
            $duplicateTransactions = Transaction::where('payment_id', $originalPaymentId)
                ->where('id', '!=', $transaction->id)
                ->get();

            foreach ($duplicateTransactions as $duplicate) {
                $duplicate->transaction_gatway = 'zarinpal';
                $duplicate->status = Transaction::STATUS_CANCEL;
                $duplicate->transaction_type = 'cancel';
                $duplicate->payment_id = null;
                $duplicate->save();
            }
        }

        quick_alert_error('پرداخت لغو شد.');

        $post = $transaction->post ?? Post::find($transaction->post_id);

        if ($post) {
            $user = $post->user;
            $plan = $user ? $user->plan() : null;

            if ($user && $user->status == 1 && $plan && ($plan->status ?? false)) {
                return redirect()->route('publicView', ['slug' => $post->slug]);
            }
        }

        return redirect()->to(localized_route('order.status', $transaction->unique_code));
    }

    /**
     * Credit sales rep commission from platform service fees on successful online payment.
     */
    protected static function creditSalesRepCommissionForTransaction(Transaction $transaction, array $orderIds): void
    {
        if (empty($orderIds) || empty($transaction->post_id)) {
            return;
        }

        $restaurant = Post::find($transaction->post_id);
        if (!$restaurant) {
            return;
        }

        $details = self::normalizeDetails($transaction->details);
        $feeRate = OrderServiceFeeResolver::rateFromTransactionDetails($details)
            ?? OrderServiceFeeResolver::rateForUser($restaurant->user_id);

        /** @var SalesRepCommissionService $commissionService */
        $commissionService = app(SalesRepCommissionService::class);
        $orders = Order::whereIn('id', $orderIds)->get();

        foreach ($orders as $order) {
            $orderAmount = (float) ($order->price ?? 0);
            if ($orderAmount <= 0) {
                $orderAmounts = $details['order_amounts'] ?? [];
                if (isset($orderAmounts[$order->id])) {
                    $orderAmount = (float) $orderAmounts[$order->id];
                }
            }

            if ($orderAmount <= 0) {
                continue;
            }

            $platformFee = OrderPaymentCalculator::serviceFeeToman($orderAmount, $feeRate);
            $commissionService->creditForOrderFee(
                $restaurant,
                $order,
                $platformFee,
                'online',
                $transaction->id
            );
        }
    }

    /**
     * Normalize transaction details to an array.
     */
    protected static function normalizeDetails($details): array
    {
        if ($details instanceof \Illuminate\Support\Collection) {
            return $details->toArray();
        }

        if (is_object($details)) {
            return (array) $details;
        }

        if (is_array($details)) {
            return $details;
        }

        return [];
    }

    protected static function isOrderLikeTransaction(Transaction $transaction): bool
    {
        return in_array($transaction->transaction_method, [
            'order',
            OrderOnlinePaymentService::ADJUSTMENT_TRANSACTION_METHOD,
        ], true);
    }

    /**
     * Add the platform service fee only to the gateway charge for menu orders.
     */
    protected static function getGatewayPayableAmount(Transaction $transaction): float
    {
        $amount = (float) $transaction->totalAmount;

        if (!self::isOrderLikeTransaction($transaction)) {
            return $amount;
        }

        $details = self::normalizeDetails($transaction->details);
        $feeRate = OrderServiceFeeResolver::rateFromTransactionDetails($details)
            ?? OrderServiceFeeResolver::rateForUser($transaction->user_id);

        return OrderPaymentCalculator::gatewayPayableToman($amount, $feeRate);
    }

    /**
     * Update transaction and related orders when payment fails.
     */
    protected static function markTransactionFailed(Transaction $transaction, ?string $authority = null, array $orderIds = []): void
    {
        $transaction->transaction_gatway = 'zarinpal';
        if (!empty($authority)) {
            $transaction->payment_id = $authority;
        }
        $transaction->status = Transaction::STATUS_FAILED;
        $transaction->save();

        if (!empty($orderIds)) {
            Transaction::whereIn('product_main', $orderIds)
                ->where('id', '!=', $transaction->id)
                ->update([
                    'transaction_gatway' => 'zarinpal',
                    'payment_id' => $authority,
                    'status' => Transaction::STATUS_FAILED,
                ]);
        }
    }

    /**
     * Build Zarinpal description for order transactions.
     */
    protected static function buildOrderPaymentDescription(Transaction $transaction): string
    {
        $restaurantName = optional($transaction->post)->title ?? $transaction->product_name ?? 'سفارش';
        $description = 'پرداخت برای ' . trim($restaurantName);

        $orderIds = json_decode($transaction->order_ids, true) ?? [];
        if (!empty($orderIds)) {
            $reference = '#' . implode('، #', $orderIds);
            $description .= ' (شناسه سفارش‌ها: ' . $reference . ')';
        } else {
            $description .= ' (شناسه تراکنش: #' . $transaction->id . ')';
        }

        if (empty($orderIds)) {
            return mb_substr($description, 0, 250, 'UTF-8');
        }

        $orders = Order::with(['items.menu', 'items.itemExtras.extra'])
            ->whereIn('id', $orderIds)
            ->get();

        $itemSummaries = [];
        foreach ($orders as $order) {
            foreach ($order->items as $item) {
                $itemName = $item->menu?->getOriginal('name')
                    ?? $item->menu?->name
                    ?? $item->item_name
                    ?? 'آیتم';

                $summary = $item->quantity . 'x ' . trim($itemName);

                $extras = $item->itemExtras
                    ->map(function ($extra) {
                        $title = $extra->extra?->getOriginal('title') ?? $extra->extra?->title;
                        return $title ? trim($title) : null;
                    })
                    ->filter()
                    ->unique()
                    ->implode('، ');

                if (!empty($extras)) {
                    $summary .= ' (افزودنی‌ها: ' . $extras . ')';
                }

                $itemSummaries[] = $summary;
            }
        }

        $itemSummaries = array_slice(array_unique($itemSummaries), 0, 3);

        if (!empty($itemSummaries)) {
            $description .= ' | جزئیات: ' . implode(' | ', $itemSummaries);
        }

        return mb_substr($description, 0, 250, 'UTF-8');
    }
}
