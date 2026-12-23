<?php

namespace App\Services\Sms;

use App\Models\CarwashSetting;

/**
 * Turns a business's SMS settings into the provider it chose from config/sms.php.
 */
class SmsManager
{
    /**
     * @return array<string, array<string, mixed>>
     */
    public static function providers(): array
    {
        return config('sms.providers', []);
    }

    public static function forSettings(CarwashSetting $settings): SmsProvider
    {
        $config = self::providers()[(string) $settings->sms_provider] ?? null;

        if (! $config || ! $settings->sms_api_key || ! $settings->sms_sender_id) {
            throw new SmsException('SMS is not fully set up for this business.');
        }

        return new $config['driver']($settings->sms_api_key, $settings->sms_sender_id, $config);
    }
}
