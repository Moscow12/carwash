<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Logs out a signed-in user whose account was deactivated, on their next request.
 */
class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->isActive()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            $message = __('Your account has been deactivated. Please contact the administrator.');

            if ($request->expectsJson() || $request->hasHeader('X-Livewire')) {
                abort(403, $message);
            }

            return redirect()->route('admin.login')->withErrors(['email' => $message]);
        }

        return $next($request);
    }
}
