<?php

return [
    'support_phone' => env('MOBILE_SUPPORT_PHONE'),
    'currencies' => ['USD'],
    'cursor_ttl' => 3600,
    'google_places_key' => env('GOOGLE_API_KEY'),
    // Deliberate switch: the app starts push registration only when this and FCM are ready.
    'push_enabled' => (bool) env('MOBILE_PUSH_ENABLED', false),
    'assistant' => [
        'webhook_url' => env('N8N_ASSISTANT_WEBHOOK_URL'),
        'auth_header' => env('N8N_ASSISTANT_AUTH_HEADER', 'X-Escobarelux-Assistant-Key'),
        'secret' => env('N8N_ASSISTANT_SECRET'),
        'timeout' => (int) env('N8N_ASSISTANT_TIMEOUT', 25),
    ],
];
