<?php

namespace App\Services\Sms\Providers;

use App\Services\Sms\SmsException;
use App\Services\Sms\SmsProvider;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/** Ghala SMS API: https://docs.ghala.io */
class GhalaProvider implements SmsProvider
{
    public function __construct(
        private readonly string $apiKey,
        private readonly string $senderId,
        private readonly array $config,
    ) {
    }

    /**
     * Each SMS is charged and a timed-out request may still have been
     * delivered, so this never retries.
     */
    public function send(string $phone, string $message): void
    {
        try {
            $response = Http::timeout((int) $this->config['timeout'])
                ->acceptJson()
                ->asJson()
                ->withToken($this->apiKey)
                ->post($this->config['base_url'].'/messages', [
                    'to' => [$phone],
                    'body' => $message,
                    'sender_id' => $this->senderId,
                ]);
        } catch (ConnectionException) {
            throw new SmsException(__('Could not get a response from Ghala. The message may still have been sent.'));
        }

        if (! $response->successful()) {
            throw new SmsException($response->json('message') ?? __('Ghala request failed (HTTP :status).', ['status' => $response->status()]));
        }

        // Ghala can accept the request yet skip the number (invalid, suppressed or duplicate)
        if (empty($response->json('messages'))) {
            throw new SmsException(__('Ghala did not send the message to this number.'));
        }
    }
}
