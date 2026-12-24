<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Shows every page in the language the user chose. Guests, and users who never chose,
 * get the language picked in this browser session, or else the app's default.
 */
class SetUserLocale
{
    public const SESSION_KEY = 'locale';

    public function handle(Request $request, Closure $next): Response
    {
        $chosen = $request->user()?->locale ?? ($request->hasSession() ? $request->session()->get(self::SESSION_KEY) : null);

        if (is_string($chosen) && array_key_exists($chosen, User::LANGUAGES)) {
            app()->setLocale($chosen);
        }

        return $next($request);
    }
}
