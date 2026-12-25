<?php

namespace App\Livewire\Sitepg;

use Illuminate\Support\Facades\Password;
use Livewire\Component;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class ForgotPassword extends Component
{
    public string $email = '';

    protected array $rules = [
        'email' => 'required|email',
    ];

    protected array $messages = [
        'email.required' => 'Please enter your email address.',
        'email.email' => 'Please enter a valid email address.',
    ];

    public function sendResetLink()
    {
        $this->validate();

        // Password::sendResetLink emails the reset link (or returns an error status).
        try {
            $status = Password::sendResetLink(['email' => $this->email]);
        } catch (TransportExceptionInterface $e) {
            report($e);

            // The token was saved before the mail failed; drop it so the user can retry without being throttled.
            if ($user = Password::getUser(['email' => $this->email])) {
                Password::deleteToken($user);
            }

            $this->addError('email', __('We could not send the email right now. Please try again later.'));
            return;
        }

        if ($status === Password::RESET_LINK_SENT) {
            session()->flash('status', __($status));
            $this->reset('email');
            return;
        }

        // INVALID_USER / throttled etc. — surface the translated message.
        $this->addError('email', __($status));
    }

    public function render()
    {
        return view('livewire.sitepg.forgot-password')
            ->layout('components.layouts.sitepg', ['title' => __('Forgot Password - BIMS')]);
    }
}
