<?php

namespace App\Console\Commands;

use App\Services\Sms\AdminSmsNotifier;
use Illuminate\Console\Command;

class NotifyExpiredLicenses extends Command
{
    protected $signature = 'subscriptions:notify-expired';

    protected $description = 'Text the platform admin about business licenses that have just expired.';

    public function handle(AdminSmsNotifier $notifier): int
    {
        $this->info("License expiry SMS sent: {$notifier->sendExpiredLicenses()}.");

        return self::SUCCESS;
    }
}
