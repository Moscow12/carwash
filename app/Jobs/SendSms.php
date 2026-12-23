<?php

namespace App\Jobs;

use App\Models\CarwashSetting;
use App\Services\Sms\SmsException;
use App\Services\Sms\SmsManager;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\Log;

/**
 * Dispatched after the response, so the cashier never waits for the provider
 * and no queue worker is needed.
 */
class SendSms
{
    use Dispatchable;

    public function __construct(
        public readonly string $businessId,
        public readonly string $phone,
        public readonly string $message,
    ) {
    }

    public function handle(): void
    {
        try {
            SmsManager::forSettings(CarwashSetting::getForBusiness($this->businessId))
                ->send($this->phone, $this->message);
        } catch (SmsException $e) {
            Log::warning('SMS notification not sent: '.$e->getMessage(), ['business_id' => $this->businessId]);
        }
    }
}
