<?php

namespace App\Services\Ghala;

use App\Models\CarwashSetting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Thin wrapper around the Ghala SMS API (https://docs.ghala.io). The API key
 * and sender ID belong to each business and come from its SMS settings.
 */
class GhalaClient
{
    public function __construct(
        private readonly string $apiKey,
        private readonly string $senderId,
    ) {
    }

    public static function fromSettings(CarwashSetting $settings): self
    {
        if ($settings->sms_provider !== 'ghala' || ! $settings->sms_api_key || ! $settings->sms_sender_id) {
            throw new GhalaException('Ghala SMS is not configured for this business.');
        }

        return new self($settings->sms_api_key, $settings->sms_sender_id);
    }

    /**
     * Send one text to up to 1,000 numbers. Each SMS part is charged, and a
     * timed-out request may still have been delivered, so this never retries.
     *
     * @param  string|array<int, string>  $to
     * @return array Ghala's response: job_id, status, messages, invalid, suppressed, duplicates, parts, charged_minor
     */
    public function send(string|array $to, string $body): array
    {
        try {
            $response = Http::timeout((int) config('services.ghala.timeout', 30))
                ->acceptJson()
                ->asJson()
                ->withToken($this->apiKey)
                ->post(config('services.ghala.base_url').'/messages', [
                    'to' => array_values((array) $to),
                    'body' => $body,
                    'sender_id' => $this->senderId,
                ]);
        } catch (ConnectionException) {
            throw new GhalaException('Could not get a response from Ghala. The message may still have been sent.');
        }

        $data = $response->json();
        $data = is_array($data) ? $data : [];

        if (! $response->successful()) {
            throw new GhalaException($data['message'] ?? 'Ghala request failed (HTTP '.$response->status().').', $data);
        }

        // Ghala can accept the request yet skip numbers (invalid, suppressed or duplicate)
        if (empty($data['messages'])) {
            throw new GhalaException('Ghala did not send the message to any number.', $data);
        }

        return $data;
    }
}
