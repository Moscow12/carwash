<?php

namespace App\Jobs;

use App\Models\CommunicationLog;
use App\Services\Sms\SmsDelivery;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\Log;

/** Sends an SMS that is already logged as pending. Running it twice still sends it once. */
class DeliverSms
{
    use Dispatchable;

    public function __construct(public readonly string $logId)
    {
    }

    public function handle(SmsDelivery $delivery): void
    {
        $log = CommunicationLog::find($this->logId);

        if ($log?->status === 'pending' && ! $delivery->deliver($log)) {
            Log::warning('SMS not sent: '.$log->fresh()?->error_message, ['business_id' => $log->business_id]);
        }
    }
}
