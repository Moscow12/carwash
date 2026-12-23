<?php

namespace App\Console\Commands;

use App\Models\CarwashSetting;
use App\Services\Sms\RentalSmsNotifier;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class SendRentalReminders extends Command
{
    /** When the daily check last ran, shown to owners so they notice if the server's scheduler is off. */
    public const LAST_RUN = 'rental-sms:last-run';

    protected $signature = 'rental:sms-reminders';

    protected $description = 'Text tenants whose contract ends soon or has just ended.';

    public function handle(RentalSmsNotifier $notifier): int
    {
        $count = CarwashSetting::where('sms_enabled', true)->whereNotNull('rental_sms')->get()
            ->sum(fn ($settings) => $notifier->sendContractReminders($settings));

        Cache::forever(self::LAST_RUN, now()->toIso8601String());
        $this->info("Contract SMS handled: {$count}.");

        return self::SUCCESS;
    }
}
