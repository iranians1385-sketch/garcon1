<?php

namespace App\Services;

use App\Models\Post;
use App\Models\SmsCreditLedger;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SmsCreditService
{
    public const SIGNUP_DEFAULT_CREDITS = 97;

    public function charsPerUnit(): int
    {
        return max(1, (int) (config('settings.sms_chars_per_unit') ?: 64));
    }

    public function lowBalanceThreshold(): int
    {
        $threshold = (int) (config('settings.sms_low_balance_threshold') ?: 400);

        return max(0, $threshold);
    }

    public function otpIsFree(): bool
    {
        $value = config('settings.sms_otp_free', '1');

        return $value === true || $value === 1 || $value === '1';
    }

    public function segmentsFor(string $message): int
    {
        $length = mb_strlen($message, 'UTF-8');
        if ($length <= 0) {
            return 0;
        }

        return (int) ceil($length / $this->charsPerUnit());
    }

    public function ownerForRestaurant(?Post $restaurant): ?User
    {
        if (!$restaurant) {
            return null;
        }

        $owner = User::find($restaurant->user_id);
        if (!$owner) {
            return null;
        }

        return $owner;
    }

    public function balance(User $owner): int
    {
        return (int) ($owner->sms_credit_balance ?? 0);
    }

    public function hasCredits(User $owner, int $need = 1): bool
    {
        return $this->balance($owner) >= max(1, $need);
    }

    public function estimateCampaignCost(int $audienceCount, string $template): int
    {
        $segments = $this->segmentsFor($template);
        if ($audienceCount < 1 || $segments < 1) {
            return 0;
        }

        return $audienceCount * $segments;
    }

    public function sendBilled(?User $owner, ?string $mobile, string $message, array $meta = []): bool
    {
        if (!$owner || $mobile === null || trim($mobile) === '' || trim($message) === '') {
            return false;
        }

        $need = $this->segmentsFor($message);
        if ($need < 1) {
            return false;
        }

        $chars = mb_strlen($message, 'UTF-8');
        $shouldWarn = false;
        $warnOwner = null;

        $sent = DB::transaction(function () use ($owner, $mobile, $message, $meta, $need, $chars, &$shouldWarn, &$warnOwner) {
            $locked = User::whereKey($owner->id)->lockForUpdate()->first();
            if (!$locked) {
                return false;
            }

            $balance = (int) ($locked->sms_credit_balance ?? 0);
            if ($balance < $need) {
                Log::info('SMS blocked: insufficient credit', [
                    'user_id' => $locked->id,
                    'need' => $need,
                    'balance' => $balance,
                    'reason' => $meta['reason'] ?? 'send',
                ]);

                return false;
            }

            $ok = app(SmsService::class)->send($mobile, $message);
            if (!$ok) {
                return false;
            }

            $newBalance = $balance - $need;
            $locked->sms_credit_balance = $newBalance;
            if ($newBalance === 0 && !$locked->sms_depleted_notified_at) {
                $locked->sms_depleted_notified_at = now();
            }

            $threshold = $this->lowBalanceThreshold();
            if ($newBalance <= $threshold && !$locked->sms_low_balance_notified_at) {
                $locked->sms_low_balance_notified_at = now();
                $shouldWarn = true;
                $warnOwner = $locked;
            }

            $locked->save();

            SmsCreditLedger::create([
                'user_id' => $locked->id,
                'restaurant_id' => $meta['restaurant_id'] ?? null,
                'delta' => -$need,
                'balance_after' => $newBalance,
                'segments' => $need,
                'chars' => $chars,
                'reason' => $meta['reason'] ?? 'send',
                'meta' => $meta ?: null,
            ]);

            return true;
        });

        if ($shouldWarn && $warnOwner) {
            $this->sendLowBalanceWarning($warnOwner);
        }

        return (bool) $sent;
    }

    public function sendOtp(?string $mobile, string $code, ?string $fallbackMessage = null, ?Post $restaurant = null): bool
    {
        if ($this->otpIsFree() || !$restaurant) {
            return app(SmsService::class)->sendOtp($mobile, $code, $fallbackMessage);
        }

        $message = $fallbackMessage ?: ('کد تایید: '.$code);
        $owner = $this->ownerForRestaurant($restaurant);
        $need = $this->segmentsFor($message);
        if (!$owner || !$this->hasCredits($owner, $need)) {
            return false;
        }

        $ok = app(SmsService::class)->sendOtp($mobile, $code, $fallbackMessage);
        if (!$ok) {
            return false;
        }

        $this->deductAfterSend($owner, $message, [
            'reason' => 'otp',
            'restaurant_id' => $restaurant->id,
        ]);

        return true;
    }


    public function grantSignupCredits(User $owner): int
    {
        $target = self::SIGNUP_DEFAULT_CREDITS;
        $current = $this->balance($owner);
        if ($current >= $target) {
            return $current;
        }

        return $this->setBalance($owner, $target, 'signup_grant', [
            'source' => 'registration',
            'granted' => $target,
        ]);
    }
    public function addCredits(User $owner, int $amount, string $reason = 'charge', array $meta = []): int
    {
        $amount = max(0, $amount);
        if ($amount === 0) {
            return $this->balance($owner);
        }

        return DB::transaction(function () use ($owner, $amount, $reason, $meta) {
            $locked = User::whereKey($owner->id)->lockForUpdate()->first();
            if (!$locked) {
                return 0;
            }

            $newBalance = (int) ($locked->sms_credit_balance ?? 0) + $amount;
            $locked->sms_credit_balance = $newBalance;
            if ($newBalance > 0) {
                $locked->sms_depleted_notified_at = null;
            }
            if ($newBalance > $this->lowBalanceThreshold()) {
                $locked->sms_low_balance_notified_at = null;
            }
            $locked->save();

            SmsCreditLedger::create([
                'user_id' => $locked->id,
                'restaurant_id' => $meta['restaurant_id'] ?? null,
                'delta' => $amount,
                'balance_after' => $newBalance,
                'segments' => $amount,
                'chars' => 0,
                'reason' => $reason,
                'meta' => $meta ?: null,
            ]);

            return $newBalance;
        });
    }

    public function setBalance(User $owner, int $balance, string $reason = 'admin_adjust', array $meta = []): int
    {
        $balance = max(0, $balance);

        return DB::transaction(function () use ($owner, $balance, $reason, $meta) {
            $locked = User::whereKey($owner->id)->lockForUpdate()->first();
            if (!$locked) {
                return 0;
            }

            $current = (int) ($locked->sms_credit_balance ?? 0);
            $delta = $balance - $current;
            $locked->sms_credit_balance = $balance;
            if ($balance > 0) {
                $locked->sms_depleted_notified_at = null;
            } elseif ($balance === 0 && !$locked->sms_depleted_notified_at) {
                $locked->sms_depleted_notified_at = now();
            }
            if ($balance > $this->lowBalanceThreshold()) {
                $locked->sms_low_balance_notified_at = null;
            }
            $locked->save();

            SmsCreditLedger::create([
                'user_id' => $locked->id,
                'restaurant_id' => $meta['restaurant_id'] ?? null,
                'delta' => $delta,
                'balance_after' => $balance,
                'segments' => abs($delta),
                'chars' => 0,
                'reason' => $reason,
                'meta' => $meta ?: null,
            ]);

            return $balance;
        });
    }

    public function notifyProvider(string $message): bool
    {
        $phone = (string) (config('settings.sms_provider_notify_phone') ?: '09020479012');
        $phone = trim($phone);
        if ($phone === '' || trim($message) === '') {
            return false;
        }

        try {
            return app(SmsService::class)->send($phone, $message);
        } catch (\Throwable $exception) {
            Log::warning('SMS provider notify failed', [
                'error' => $exception->getMessage(),
            ]);

            return false;
        }
    }

    public function renderTemplate(?string $template, array $vars): string
    {
        $text = $template ?: '';
        foreach ($vars as $key => $value) {
            $text = str_replace('{'.$key.'}', (string) $value, $text);
        }

        return $text;
    }

    public function snapshot(User $owner): array
    {
        return [
            'balance' => $this->balance($owner),
            'charsPerUnit' => $this->charsPerUnit(),
            'threshold' => $this->lowBalanceThreshold(),
            'otpFree' => $this->otpIsFree(),
        ];
    }

    protected function deductAfterSend(User $owner, string $message, array $meta = []): void
    {
        $need = $this->segmentsFor($message);
        if ($need < 1) {
            return;
        }

        $chars = mb_strlen($message, 'UTF-8');
        $shouldWarn = false;
        $warnOwner = null;

        DB::transaction(function () use ($owner, $meta, $need, $chars, &$shouldWarn, &$warnOwner) {
            $locked = User::whereKey($owner->id)->lockForUpdate()->first();
            if (!$locked) {
                return;
            }

            $balance = (int) ($locked->sms_credit_balance ?? 0);
            $newBalance = max(0, $balance - $need);
            $locked->sms_credit_balance = $newBalance;
            if ($newBalance === 0 && !$locked->sms_depleted_notified_at) {
                $locked->sms_depleted_notified_at = now();
            }
            if ($newBalance <= $this->lowBalanceThreshold() && !$locked->sms_low_balance_notified_at) {
                $locked->sms_low_balance_notified_at = now();
                $shouldWarn = true;
                $warnOwner = $locked;
            }
            $locked->save();

            SmsCreditLedger::create([
                'user_id' => $locked->id,
                'restaurant_id' => $meta['restaurant_id'] ?? null,
                'delta' => -$need,
                'balance_after' => $newBalance,
                'segments' => $need,
                'chars' => $chars,
                'reason' => $meta['reason'] ?? 'otp',
                'meta' => $meta ?: null,
            ]);
        });

        if ($shouldWarn && $warnOwner) {
            $this->sendLowBalanceWarning($warnOwner);
        }
    }

    protected function sendLowBalanceWarning(User $owner): void
    {
        $phone = trim((string) ($owner->phone_number ?? ''));
        if ($phone === '') {
            return;
        }

        $template = (string) (config('settings.sms_low_balance_message')
            ?: 'اعتبار پیامکی مجموعه شما به {balance} پیامک رسیده است. لطفاً از پنل، درخواست شارژ ثبت کنید.');

        $message = $this->renderTemplate($template, [
            'balance' => (int) ($owner->sms_credit_balance ?? 0),
            'name' => $owner->name ?: '',
        ]);

        try {
            app(SmsService::class)->send($phone, $message);
        } catch (\Throwable $exception) {
            Log::warning('SMS low-balance warning failed', [
                'user_id' => $owner->id,
                'error' => $exception->getMessage(),
            ]);
        }
    }
}
