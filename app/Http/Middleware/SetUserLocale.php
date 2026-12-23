<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Shows the page in the user's language. Only put it on pages that are translated;
 * Livewire then keeps the same language for the page's later requests.
 */
class SetUserLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($user = $request->user()) {
            app()->setLocale($user->preferredLanguage());
        }

        return $next($request);
    }
}
