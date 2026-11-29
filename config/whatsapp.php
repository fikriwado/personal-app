<?php

return [

    /*
    |--------------------------------------------------------------------------
    | WhatsApp Gateway (GOWA)
    |--------------------------------------------------------------------------
    |
    | Client configuration for go-whatsapp-web-multidevice. The base URL points
    | to the GOWA server, while basic auth must match APP_BASIC_AUTH there.
    |
    */

    'enabled' => (bool) env('GOWA_ENABLED', false),

    'base_url' => rtrim((string) env('GOWA_BASE_URL', 'http://127.0.0.1:3000'), '/'),

    'basic_auth' => env('GOWA_BASIC_AUTH'),

    'device_id' => env('GOWA_DEVICE_ID'),

    'timeout' => (int) env('GOWA_TIMEOUT', 15),

    'webhook_secret' => env('GOWA_WEBHOOK_SECRET'),

];
