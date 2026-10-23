<?php

return [
    // Native bearer authentication only; the dashboard retains its separate session.
    'routes' => false,
    'stateful' => [],
    'guard' => [],
    'expiration' => null,
    'token_prefix' => '',
];
