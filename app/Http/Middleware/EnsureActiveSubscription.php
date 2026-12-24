<?php

namespace App\Http\Middleware;

use App\Models\BusinessSubscription;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveSubscription
{
    /** Routes an owner/staff user must always be able to reach, even while lapsed. */
    private const ALLOWED_ROUTES = ['owner.subscription', 'owner.settings'];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user) {
            return redirect()->route('admin.login');
        }

        // Admins are not gated by tenant subscription status.
        if ($user->role === 'admin') {
            return $next($request);
        }

        if ($request->routeIs(...self::ALLOWED_ROUTES)) {
            return $next($request);
        }

        $business = $user->assignedBusinesses()->first();

        if (!$business) {
            return $next($request);
        }

        $subscription = BusinessSubscription::getForBusiness($business->id);

        if ($subscription->isActive()) {
            if ($subscription->isExpiringSoon() && !$request->routeIs('owner.subscription')) {
                $days = $subscription->daysUntilExpiry();
                $date = ['date' => $subscription->expires_at->translatedFormat('M j, Y')];

                session()->flash('subscription_warning', $days === 0
                    ? __('Your subscription expires today (:date). Renew now to avoid interruption.', $date)
                    : trans_choice('Your subscription expires in :count day (:date). Renew now to avoid interruption.|Your subscription expires in :count days (:date). Renew now to avoid interruption.', $days, $date));
            }

            return $next($request);
        }

        // Staff who can't manage billing would only hit a 403 on the subscription page, so tell them who can fix it
        if (! $user->can('manage_subscription')) {
            abort(403, __('Your business subscription has lapsed. Please ask the business owner to renew it.'));
        }

        session()->flash('error', __('Your business subscription has lapsed. Please renew to continue.'));

        return redirect()->route('owner.subscription');
    }
}
