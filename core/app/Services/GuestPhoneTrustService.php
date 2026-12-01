<?php

namespace App\Services;

use App\Models\GuestPhoneToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Cookie as SymfonyCookie;

class GuestPhoneTrustService
{
    public const COOKIE_NAME = 'garcon_guest_phone';

    public const TTL_DAYS = 90;

    public function issue(string $phone, ?Request $request = null): SymfonyCookie
    {
        $request = $request ?? request();

        $this->revokeRequestToken($request);

        $plain = Str::random(64);
        $hash = hash('sha256', $plain);
        $expiresAt = now()->addDays(self::TTL_DAYS);

        GuestPhoneToken::create([
            'phone' => $phone,
            'token_hash' => $hash,
            'user_agent_hash' => $this->userAgentHash($request),
            'expires_at' => $expiresAt,
            'last_used_at' => now(),
        ]);

        return $this->makeCookie($plain, self::TTL_DAYS * 24 * 60);
    }

    public function resolve(?Request $request = null): ?string
    {
        $request = $request ?? request();
        $plain = $request->cookie(self::COOKIE_NAME);

        if (!is_string($plain) || $plain === '') {
            return null;
        }

        $token = GuestPhoneToken::query()
            ->where('token_hash', hash('sha256', $plain))
            ->where('expires_at', '>', now())
            ->first();

        if (!$token) {
            return null;
        }

        $token->forceFill(['last_used_at' => now()])->save();

        return $token->phone;
    }

    public function isVerifiedFor(string $phone, ?Request $request = null): bool
    {
        if (
            (bool) session('order_phone_verified_' . $phone)
            && session('order_verified_phone') === $phone
        ) {
            return true;
        }

        $trusted = $this->resolve($request);
        if ($trusted && $trusted === $phone) {
            $this->markSessionVerified($phone);

            return true;
        }

        return false;
    }

    public function markSessionVerified(string $phone): void
    {
        session([
            'order_phone_verified_' . $phone => true,
            'order_verified_phone' => $phone,
        ]);
    }

    public function clearSessionVerified(?string $phone = null): void
    {
        $phone = $phone ?: session('order_verified_phone');
        $keys = ['order_verified_phone'];
        if ($phone) {
            $keys[] = 'order_phone_verified_' . $phone;
        }
        session()->forget($keys);
    }

    public function touch(?Request $request = null): void
    {
        $request = $request ?? request();
        $plain = $request->cookie(self::COOKIE_NAME);

        if (!is_string($plain) || $plain === '') {
            return;
        }

        $token = GuestPhoneToken::query()
            ->where('token_hash', hash('sha256', $plain))
            ->where('expires_at', '>', now())
            ->first();

        if (!$token) {
            return;
        }

        $token->forceFill([
            'expires_at' => now()->addDays(self::TTL_DAYS),
            'last_used_at' => now(),
        ])->save();

        Cookie::queue($this->makeCookie($plain, self::TTL_DAYS * 24 * 60));
    }

    public function revoke(?Request $request = null): SymfonyCookie
    {
        $request = $request ?? request();
        $this->revokeRequestToken($request);
        $this->clearSessionVerified();

        return $this->forgetCookie();
    }

    public function forgetCookie(): SymfonyCookie
    {
        return Cookie::forget(self::COOKIE_NAME);
    }

    private function revokeRequestToken(Request $request): void
    {
        $plain = $request->cookie(self::COOKIE_NAME);
        if (!is_string($plain) || $plain === '') {
            return;
        }

        GuestPhoneToken::query()
            ->where('token_hash', hash('sha256', $plain))
            ->delete();
    }

    private function userAgentHash(Request $request): ?string
    {
        $ua = (string) $request->userAgent();

        return $ua !== '' ? hash('sha256', $ua) : null;
    }

    private function makeCookie(string $plain, int $minutes): SymfonyCookie
    {
        return cookie(
            self::COOKIE_NAME,
            $plain,
            $minutes,
            '/',
            config('session.domain'),
            (bool) config('session.secure'),
            true,
            false,
            'lax'
        );
    }
}
