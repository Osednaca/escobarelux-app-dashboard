<?php

return [
    'credentials' => env('GOOGLE_APPLICATION_CREDENTIALS') ?: storage_path('app/private/google-service-account.json'),
    'calendar' => [
        'id' => env('GOOGLE_CALENDAR_ID') ?: null,
        'timezone' => env('GOOGLE_CALENDAR_TIMEZONE') ?: 'America/Los_Angeles',
        'default_duration_minutes' => (int) (env('GOOGLE_CALENDAR_DEFAULT_DURATION_MINUTES') ?: 90),
        'credentials' => env('GOOGLE_CALENDAR_CREDENTIALS') ?: null,
    ],
    'firebase' => [
        'project_id' => env('FIREBASE_PROJECT_ID') ?: null,
        // Falls back to google.credentials when the same service account has the FCM role.
        'credentials' => env('FIREBASE_CREDENTIALS') ?: null,
    ],
];
