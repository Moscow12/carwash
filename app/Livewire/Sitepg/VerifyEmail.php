<?php

namespace App\Livewire\Sitepg;

use App\Support\EmailVerification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Component;

/** Where a signed-in user waits until their email address is confirmed; a mistyped address can be corrected here. */
class VerifyEmail extends Component
{
    public string $email = '';

    public function mount(): void
    {
        $this->email = Auth::user()->email;
    }

    public function resend(): void
    {
        $user = Auth::user();

        if ($user->hasVerifiedEmail()) {
            return;
        }

        if ($seconds = EmailVerification::waitSeconds($user)) {
            $this->addError('resend', __('Please wait :seconds seconds before requesting another email.', ['seconds' => $seconds]));

            return;
        }

        $this->sendLink();
    }

    public function changeEmail(): void
    {
        $user = Auth::user();

        if ($user->hasVerifiedEmail()) {
            return;
        }

        $data = $this->validate(['email' => 'required|email:rfc|max:200|unique:users,email,'.$user->id]);

        if ($data['email'] === $user->email) {
            $this->addError('email', __('This is already your email address.'));

            return;
        }

        // A separate, looser limit, so that a typo can be corrected right after registering
        $key = 'change-unverified-email:'.$user->id;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('email', __('Too many changes. Please try again later.'));

            return;
        }
        RateLimiter::hit($key, 3600);

        $user->update(['email' => $data['email']]);
        $this->sendLink();
    }

    private function sendLink(): void
    {
        $user = Auth::user();

        EmailVerification::send($user)
            ? session()->flash('success', __('A verification link was sent to :email.', ['email' => $user->email]))
            : $this->addError('resend', __('We could not send the email right now. Please try again later.'));
    }

    public function render()
    {
        return view('livewire.sitepg.verify-email', ['user' => Auth::user()])
            ->layout('components.layouts.sitepg', ['title' => __('Verify Your Email - BIMS')]);
    }
}
