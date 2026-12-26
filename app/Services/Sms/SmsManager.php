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

    /** Whether the business has SMS switched on and fully set up. */
    public static function isReady(?CarwashSetting $settings): bool
    {
        return $settings
            && $settings->sms_enabled
            && $settings->sms_api_key
            && $settings->sms_sender_id
            && array_key_exists((string) $settings->sms_provider, self::providers());
    }

    public static function forSettings(CarwashSetting $settings): SmsProvider
    {
        return self::make($settings->sms_provider, $settings->sms_api_key, $settings->sms_sender_id)
            ?? throw new SmsException(__('SMS is not fully set up for this business.'));
    }

    /** The provider with these credentials, or null when something is missing. */
    public static function make(?string $provider, ?string $apiKey, ?string $senderId): ?SmsProvider
    {
        $config = self::providers()[(string) $provider] ?? null;

        return $config && $apiKey && $senderId ? new $config['driver']($apiKey, $senderId, $config) : null;
    }
}
