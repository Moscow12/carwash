<?php

namespace App\Listeners;

use App\Models\User;
use Illuminate\Auth\Events\Login;

/**
 * Stamps last_login_at / last_login_ip on every successful sign-in,
 * whichever login form was used (including "remember me" re-logins).
 */
class RecordLastLogin
{
    public function handle(Login $event): void
    {
        if (! $event->user instanceof User) {
            return;
        }

        // saveQuietly + forceFill: no model events, and updated_at stays untouched.
        $event->user->timestamps = false;
        $event->user->forceFill([
            'last_login_at' => now(),
            'last_login_ip' => request()->ip(),
        ])->saveQuietly();
        $event->user->timestamps = true;
    }
}
