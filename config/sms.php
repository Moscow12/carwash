<?php

use App\Services\Sms\Providers\GhalaProvider;

return [

    /*
    |--------------------------------------------------------------------------
    | SMS Providers
    |--------------------------------------------------------------------------
    |
    | Every provider listed here can be chosen under Settings > SMS. To add
    | one, write a class implementing App\Services\Sms\SmsProvider and list it
    | here; no other code changes. Each business enters its own API key and
    | sender ID, so no credentials belong in this file.
    |
    | "driver" and "label" are required, "sender_hint" is optional help text.
    | The whole entry is passed to the driver as its config.
    |
    */

    'providers' => [
        'ghala' => [
            'label' => 'Ghala SMS',
            'driver' => GhalaProvider::class,
            'sender_hint' => 'Must be a sender ID approved in your Ghala account.',
            'base_url' => env('GHALA_BASE_URL', 'https://api.ghala.io/v1'),
            'timeout' => env('GHALA_HTTP_TIMEOUT', 30),
        ],
    ],

];
