<?php

namespace App\Support;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Js;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Exceptions\PublicPropertyNotFoundException;
use Livewire\Mechanisms\HandleComponents\HandleComponents;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * What a user is told when something fails. Database and code errors never reach the screen:
 * the user gets a plain message with a short code, and the log viewer has the full error under that code.
 */
class FriendlyError
{
    /** Log a caught error and return the text that is safe to show. */
    public static function message(Throwable $e): string
    {
        if ($e instanceof ValidationException) {
            return $e->getMessage();
        }

        if (self::writtenForUsers($e)) {
            Log::warning($e->getMessage(), ['exception' => $e]);

            return $e->getMessage();
        }

        if ($e instanceof ModelNotFoundException) {
            Log::warning($e->getMessage(), ['exception' => $e]);

            return __('This record was not found. Please refresh the page.');
        }

        if (! self::isUnexpected($e)) {
            return $e->getMessage() ?: self::text();
        }

        app(ExceptionHandler::class)->report($e);

        return self::text();
    }

    public static function text(): string
    {
        return __('Something went wrong and we could not finish. Please try again. If it happens again, give support this code: :code', ['code' => self::code()]);
    }

    /** Messages thrown by our own code, such as "only 5 left", are meant to be read by the user. */
    private static function writtenForUsers(Throwable $e): bool
    {
        return ! $e instanceof \Error && ! $e instanceof \ErrorException && ! $e instanceof \PDOException
            && str_starts_with($e->getFile(), app_path().DIRECTORY_SEPARATOR);
    }

    /** One code per request; it is written next to the error in the log. */
    public static function code(): string
    {
        if (! Context::hasHidden('error_code')) {
            Context::addHidden('error_code', 'E-'.Str::upper(Str::random(6)));
        }

        return Context::getHidden('error_code');
    }

    /** Off in tests, so that they still see the real error; FRIENDLY_ERRORS=false shows it to a developer. */
    public static function enabled(): bool
    {
        return (bool) config('app.friendly_errors');
    }

    /** Errors that Laravel or Livewire do not already answer in a proper way (form errors, 403, 404, sign in...). */
    public static function isUnexpected(Throwable $e): bool
    {
        foreach ([ValidationException::class, HttpExceptionInterface::class, HttpResponseException::class, AuthorizationException::class, AuthenticationException::class,
            ModelNotFoundException::class, TokenMismatchException::class, PublicPropertyNotFoundException::class] as $answered) {
            if ($e instanceof $answered) {
                return false;
            }
        }

        return true;
    }

    /** An uncaught error in a Livewire action: log it, keep the page and what was typed, and show a message. */
    public static function handleLivewire(object $component, Throwable $e, callable $stopPropagation): void
    {
        // While the page itself is being drawn there is nothing to keep; the error page answers that
        $inAction = collect($e->getTrace())->contains(fn ($frame) => ($frame['class'] ?? '') === HandleComponents::class
            && in_array($frame['function'], ['callMethods', 'updateProperties'], true));

        if (! self::enabled() || ! $inAction || ! self::isUnexpected($e)) {
            return;
        }

        $message = self::message($e);
        $stopPropagation();
        $component->js(self::toast($message));
    }

    /** Plain JavaScript, because the public pages and the dashboards do not share a layout or a toast library. */
    private static function toast(string $message): string
    {
        return '(() => { document.getElementById("app-error")?.remove(); const box = document.createElement("div"); box.id = "app-error"; box.setAttribute("role", "alert");'
            .' box.style.cssText = "position:fixed;top:16px;left:50%;transform:translateX(-50%);z-index:99999;width:min(480px,calc(100vw - 32px));display:flex;gap:12px;align-items:flex-start;padding:14px 16px;border-radius:10px;background:#fff;color:#7f1d1d;border:1px solid #fca5a5;border-left:5px solid #dc2626;box-shadow:0 10px 30px rgba(0,0,0,.2);font-size:15px;line-height:1.45";'
            .' const text = document.createElement("div"); text.style.flex = "1"; text.textContent = '.Js::from($message).';'
            .' const close = document.createElement("button"); close.type = "button"; close.textContent = "×"; close.setAttribute("aria-label", '.Js::from(__('Close')).');'
            .' close.style.cssText = "border:0;background:none;color:inherit;font-size:22px;line-height:1;cursor:pointer"; close.onclick = () => box.remove();'
            .' box.append(text, close); document.body.append(box); })()';
    }
}
