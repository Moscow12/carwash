<?php

namespace App\Jobs;

use App\Services\Sms\AdminSmsNotifier;
use Illuminate\Foundation\Bus\Dispatchable;

/** Dispatched after the response, so a new user never waits for the SMS provider and no queue worker is needed. */
class SendAdminSms
{
    use Dispatchable;

    public function __construct(public readonly string $message)
    {
    }

    public function handle(AdminSmsNotifier $notifier): void
    {
        $notifier->deliver($this->message);
    }
}
