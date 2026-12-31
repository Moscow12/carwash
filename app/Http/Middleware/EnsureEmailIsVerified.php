<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\Middleware\EnsureEmailIsVerified as Middleware;

/** The 'verified' middleware, except that accounts from before email verification are let through. */
class EnsureEmailIsVerified extends Middleware
{
    public function handle($request, Closure $next, $redirectToRoute = null)
    {
        if ($request->user() && ! $request->user()->mustVerifyEmailNow()) {
            return $next($request);
        }

        return parent::handle($request, $next, $redirectToRoute);
    }
}
