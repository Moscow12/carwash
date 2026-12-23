<?php

namespace App\Services\Sms;

use App\Models\CarwashSetting;
use App\Models\CommunicationLog;

/** Sends a logged SMS and records what happened to it. */
class SmsDelivery
{
    public const INTERRUPTED = 'Interrupted before a reply came. It may still have been sent.';

    public function deliver(CommunicationLog $log): bool
    {
        // Claim it first, so the same message can never be sent (and charged) twice
        $claimed = CommunicationLog::whereKey($log->id)->where('status', 'pending')
            ->update(['status' => 'failed', 'error_message' => self::INTERRUPTED]);

        if ($claimed === 0) {
            return $log->fresh()?->status === 'sent';
        }

        try {
            SmsManager::forSettings(CarwashSetting::getForBusiness($log->business_id))->send($log->recipient, $log->body);
        } catch (SmsException $e) {
            CommunicationLog::whereKey($log->id)->update(['error_message' => $e->getMessage()]);

            return false;
        }

        CommunicationLog::whereKey($log->id)->update(['status' => 'sent', 'error_message' => null, 'sent_at' => now()]);

        return true;
    }
}
