<?php

return [
    // Preview is client rendered. Never start or call an SSR service.
    'ssr' => ['enabled' => false],
    'devtools' => ['enabled' => false],
    'pages' => [
        'ensure_pages_exist' => true,
        'paths' => [resource_path('js/Pages')],
        'extensions' => ['tsx'],
    ],
];
