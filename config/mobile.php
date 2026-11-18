<?php

return [
    'support_phone' => env('MOBILE_SUPPORT_PHONE'),
    'currencies' => ['USD'],
    'cursor_ttl' => 3600,
    'google_places_key' => env('GOOGLE_API_KEY'),
    // Deliberate switch: the app starts push registration only when this and FCM are ready.
    'push_enabled' => (bool) env('MOBILE_PUSH_ENABLED', false),
];
