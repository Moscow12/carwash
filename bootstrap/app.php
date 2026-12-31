<?php

use App\Support\FriendlyError;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Livewire\Exceptions\PublicPropertyNotFoundException;
use Psr\Log\LogLevel;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo('/admin/login');

        $middleware->web(append: [
            \App\Http\Middleware\SetUserLocale::class,
            // Kick out users whose account has been deactivated, even mid-session.
            \App\Http\Middleware\EnsureUserIsActive::class,
        ]);
        $middleware->alias([
            'verified' => \App\Http\Middleware\EnsureEmailIsVerified::class,
            'role' => \App\Http\Middleware\RoleMiddleware::class,
            'business.access' => \App\Http\Middleware\BusinessAccessMiddleware::class,
            'module' => \App\Http\Middleware\EnsureModuleAccess::class,
            'not-rental-only' => \App\Http\Middleware\EnsureNotRentalOnly::class,
            'subscription.active' => \App\Http\Middleware\EnsureActiveSubscription::class,
        ]);

        // Pesapal calls these endpoints directly with no Laravel session/CSRF token.
        $middleware->validateCsrfTokens(except: [
            'subscriptions/ipn',
            'subscriptions/callback',
        ]);

        // Trust all proxies (needed for cPanel/shared hosting)
        $middleware->trustProxies(at: '*');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // A Livewire request for a property the page doesn't have: a bot, or a tab left open since before an update.
        // Keep it in the log with its sender, but answer "page expired" (Livewire then offers a refresh), not a 500.
        $exceptions->level(PublicPropertyNotFoundException::class, LogLevel::WARNING);
        $exceptions->context(fn (Throwable $e) => $e instanceof PublicPropertyNotFoundException
            ? ['ip' => request()->ip(), 'user_agent' => request()->userAgent(), 'referer' => request()->headers->get('referer')]
            : []);
        $exceptions->render(fn (PublicPropertyNotFoundException $e) => config('app.debug') ? null : response('', 419));

        // Everything else that nobody caught: the user gets a plain message with a code, the log gets the error with that code.
        $exceptions->context(fn () => ['error_code' => FriendlyError::code()]);
        $exceptions->render(function (Throwable $e, Request $request) {
            if (! FriendlyError::enabled() || ! FriendlyError::isUnexpected($e)) {
                return null;
            }

            return $request->expectsJson() && ! $request->hasHeader('X-Livewire')
                ? response()->json(['message' => FriendlyError::text()], 500)
                : response()->view('errors.500', [], 500);
        });
    })->create();
