<?php

namespace App\Notifications;

use App\Models\User;
use App\Support\EmailVerification;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\HtmlString;

/** The code that confirms an email address. Sent at once, not queued, so that a failure can be shown to the user. */
class EmailVerificationCode extends Notification
{
    public function __construct(public string $code) {}

    /** @return array<int, string> */
    public function via(User $user): array
    {
        return ['mail'];
    }

    public function toMail(User $user): MailMessage
    {
        return (new MailMessage)
            ->subject(__(':code is your verification code', ['code' => $this->code]))
            ->greeting(__('Hello :name,', ['name' => $user->name]))
            ->line(__('Sign in and enter this code to confirm that this is your email address:'))
            ->line(new HtmlString('<strong style="font-size: 32px; letter-spacing: 6px;">'.$this->code.'</strong>'))
            ->line(__('The code expires in :minutes minutes. Do not share it with anyone.', ['minutes' => EmailVerification::CODE_MINUTES]))
            ->line(__('If you did not expect this email, you can ignore it.'));
    }
}
