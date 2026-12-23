<?php

namespace App\Services\Sms;

interface SmsProvider
{
    /**
     * @param  array<string, mixed>  $config  The provider's entry in config/sms.php
     */
    public function __construct(string $apiKey, string $senderId, array $config);

    /**
     * Send one text message to one phone number.
     *
     * @throws SmsException when the provider did not accept the message
     */
    public function send(string $phone, string $message): void;
}
