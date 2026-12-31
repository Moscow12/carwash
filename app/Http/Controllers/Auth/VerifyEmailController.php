<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Opens the emailed link. No sign-in is needed, because the link is often opened on another device;
 * the signature and the hash of the current address prove that it is the one we sent.
 */
class VerifyEmailController extends Controller
{
    public function __invoke(Request $request, string $id, string $hash): RedirectResponse
    {
        $user = $request->hasValidSignature() ? User::find($id) : null;

        // The hash no longer matches once the address has been changed again
        if (! $user || ! hash_equals(sha1($user->getEmailForVerification()), $hash)) {
            return $this->redirect($request->user(), 'error', __('This verification link is invalid or has expired. Please sign in and request a new one.'));
        }

        if (! $user->hasVerifiedEmail() && $user->markEmailAsVerified()) {
            event(new Verified($user));
        }

        return $this->redirect($request->user()?->is($user) ? $user : null, 'success', __('Your email address has been verified.'));
    }

    private function redirect(?User $signedIn, string $type, string $message): RedirectResponse
    {
        return redirect()->route($signedIn ? 'verification.notice' : 'site.login')->with($type, $message);
    }
}
