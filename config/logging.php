<?php

use Monolog\Handler\NullHandler;

return [
    'default' => env('LOG_CHANNEL', 'single'),
    'channels' => [
        'single' => [
            'driver' => 'single',
            'path' => storage_path('logs/customer-platform.log'),
            'level' => 'warning',
            'replace_placeholders' => true,
        ],
        'null' => ['driver' => 'monolog', 'handler' => NullHandler::class],
    ],
];
