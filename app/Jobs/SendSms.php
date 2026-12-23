<?php

namespace App\Jobs;

use App\Models\CommunicationLog;
use App\Services\Sms\SmsDelivery;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\Log;

/**
 * Dispatched after the response, so the cashier never waits for the provider
 * and no queue worker is needed. The message appears in the customer's history.
 */
class SendSms
{
    use Dispatchable;

    public function __construct(
        public readonly string $businessId,
        public readonly string $phone,
        public readonly string $message,
        public readonly ?string $customerId = null,
    ) {
    }

    public function handle(SmsDelivery $delivery): void
    {
        $log = CommunicationLog::create([
            'business_id' => $this->businessId,
            'customer_id' => $this->customerId,
            'channel' => 'sms',
            'recipient' => $this->phone,
            'body' => $this->message,
            'status' => 'pending',
        ]);

        if (! $delivery->deliver($log)) {
            Log::warning('SMS notification not sent: '.$log->fresh()?->error_message, ['business_id' => $this->businessId]);
        }
    }
}
