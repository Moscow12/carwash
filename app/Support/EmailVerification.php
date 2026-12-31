<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;

/**
 * Sends the "confirm your email address" link. An address is confirmed once: at registration, and again
 * only when it changes (User clears email_verified_at then). Signing in never asks for it again.
 */
class EmailVerification
{
    public const RESEND_SECONDS = 60;

    /** Send the link. A mail failure is logged, not thrown: the account is saved and the user can ask for a new link. */
    public static function send(User $user): bool
    {
        try {
            $user->sendEmailVerificationNotification();
        } catch (Throwable $e) {
            report($e);

            return false;
        }

        RateLimiter::hit(self::key($user), self::RESEND_SECONDS);

        return true;
    }

    /**
     * For someone who saves another person's account: send the link if the address is new,
     * and return a sentence to add to the "saved" message.
     */
    public static function sendIfNew(User $user): string
    {
        if ($user->hasVerifiedEmail() || ! ($user->wasRecentlyCreated || $user->wasChanged('email'))) {
            return '';
        }

        return ' '.(self::send($user)
            ? __('A verification link was sent to :email.', ['email' => $user->email])
            : __('The verification email could not be sent. The user can request a new one after signing in.'));
    }

    /** Seconds until another link may be requested; 0 when it may be requested now. */
    public static function waitSeconds(User $user): int
    {
        return RateLimiter::tooManyAttempts(self::key($user), 1) ? RateLimiter::availableIn(self::key($user)) : 0;
    }

    private static function key(User $user): string
    {
        return 'verify-email:'.$user->getKey();
    }
}
