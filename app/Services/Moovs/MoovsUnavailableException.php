<?php

namespace App\Services\Moovs;

use RuntimeException;

final class MoovsUnavailableException extends RuntimeException
{
    public const ERROR_CODE = 'integration_unavailable';

    public const HTTP_STATUS = 503;

    public const RETRYABLE = true;

    public const RETRY_AFTER_SECONDS = 30;

    public function __construct()
    {
        parent::__construct('This integration is currently unavailable.');
    }
}
