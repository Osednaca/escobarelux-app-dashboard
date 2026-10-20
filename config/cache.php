<?php

return [
    'default' => env('CACHE_STORE', 'file'),
    'limiter' => 'file',
    'prefix' => 'escobarelux_customer_cache_',
    'stores' => [
        'array' => ['driver' => 'array', 'serialize' => false],
        'file' => [
            'driver' => 'file',
            'path' => storage_path('framework/cache/data'),
            'lock_path' => storage_path('framework/cache/data'),
        ],
    ],
];
