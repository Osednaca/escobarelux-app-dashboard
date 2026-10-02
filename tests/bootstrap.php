<?php

use Tests\Support\IsolatedRuntime;

require dirname(__DIR__).'/vendor/autoload.php';

// Refuse an unguarded invocation rather than silently using ambient capabilities.
if (filter_var(ini_get('allow_url_fopen'), FILTER_VALIDATE_BOOLEAN)) {
    throw new RuntimeException('Run PHPUnit with allow_url_fopen=0.');
}

foreach (['curl_exec', 'curl_multi_exec', 'fsockopen', 'pfsockopen', 'stream_socket_client'] as $function) {
    if (function_exists($function)) {
        throw new RuntimeException('Run PHPUnit with network function disabled: '.$function);
    }
}

IsolatedRuntime::prepare();
