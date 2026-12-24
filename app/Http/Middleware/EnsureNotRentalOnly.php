<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps rental-only accounts (every business module is Rental) out of product/stock
 * and people management. The sidebar hides these links via User::canAccessRoute().
 */
class EnsureNotRentalOnly
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->isRentalOnly()) {
            session()->flash('error', __('This section is not available for rental businesses.'));

            return redirect()->route('owner.dashboard');
        }

        return $next($request);
    }
}
