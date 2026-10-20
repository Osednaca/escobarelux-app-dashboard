<?php

return [
    'defaults' => ['guard' => 'dashboard', 'passwords' => null],
    'guards' => ['dashboard' => ['driver' => 'session', 'provider' => 'core_users']],
    'providers' => ['core_users' => ['driver' => 'core-readonly']],
    'passwords' => [],
];
