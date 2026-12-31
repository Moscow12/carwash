<?php

namespace App\Support;

use App\Models\User;
use App\Notifications\EmailVerificationCode;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;

/**
 * Confirms an email address with a 6-digit code. An address is confirmed once: at registration, and again
 * only when it changes (User clears email_verified_at then). Signing in never asks for it again.
 */
class EmailVerification
{
    public const CODE_MINUTES = 15;

    public const RESEND_SECONDS = 60;

    /** Wrong tries before a code stops working, and in one hour over all codes */
    private const TRIES_PER_CODE = 5;

    private const TRIES_PER_HOUR = 20;

    /**
     * Send a new code, which replaces the earlier one. A mail failure is logged, not thrown: the account is saved
     * and the user can ask for a new code.
     */
    public static function send(User $user): bool
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        try {
            $user->notify(new EmailVerificationCode($code));
        } catch (Throwable $e) {
            report($e);

            return false;
        }

        Cache::put(self::key('code', $user), ['email' => $user->email, 'hash' => self::hash($code)], now()->addMinutes(self::CODE_MINUTES));
        RateLimiter::clear(self::key('tries', $user));
        RateLimiter::hit(self::key('sent', $user), self::RESEND_SECONDS);

        return true;
    }

    /** Whether a code was sent to the current address that can still be used. */
    public static function hasCode(User $user): bool
    {
        // A code for an earlier address does not confirm the new one
        return (Cache::get(self::key('code', $user))['email'] ?? null) === $user->email;
    }

    /** Confirm the address with the code. Returns what went wrong, or null when it is confirmed. */
    public static function verify(User $user, string $code): ?string
    {
        if (RateLimiter::tooManyAttempts(self::key('tries-hour', $user), self::TRIES_PER_HOUR)) {
            return __('Too many wrong codes. Please try again later.');
        }

        if (! self::hasCode($user)) {
            return __('This code has expired. Please request a new one.');
        }

        // Counted before comparing, so that tries sent at the same time count too
        RateLimiter::hit(self::key('tries-hour', $user), 3600);
        $tries = RateLimiter::hit(self::key('tries', $user), self::CODE_MINUTES * 60);

        if ($tries > self::TRIES_PER_CODE) {
            Cache::forget(self::key('code', $user));

            return __('Too many wrong codes. Please request a new one.');
        }

        if (! hash_equals(Cache::get(self::key('code', $user))['hash'] ?? '', self::hash($code))) {
            return __('This code is not correct. Please check the latest email.');
        }

        $user->markEmailAsVerified();
        event(new Verified($user));

        Cache::forget(self::key('code', $user));
        RateLimiter::clear(self::key('tries', $user));
        RateLimiter::clear(self::key('tries-hour', $user));

        return null;
    }

    /**
     * For someone who saves another person's account: send a code if the address is new,
     * and return a sentence to add to the "saved" message.
     */
    public static function sendIfNew(User $user): string
    {
        if ($user->hasVerifiedEmail() || ! ($user->wasRecentlyCreated || $user->wasChanged('email'))) {
            return '';
        }

        return ' '.(self::send($user)
            ? __('A verification code was sent to :email.', ['email' => $user->email])
            : __('The verification email could not be sent. The user can request a new one after signing in.'));
    }

    /** Seconds until another code may be requested; 0 when it may be requested now. */
    public static function waitSeconds(User $user): int
    {
        return RateLimiter::tooManyAttempts(self::key('sent', $user), 1) ? RateLimiter::availableIn(self::key('sent', $user)) : 0;
    }

    private static function hash(string $code): string
    {
        return hash_hmac('sha256', $code, (string) config('app.key'));
    }

    private static function key(string $name, User $user): string
    {
        return "verify-email-{$name}:".$user->getKey();
    }
}
