<?php

namespace App\Mobile;

class MobileApiException extends \RuntimeException
{
    public function __construct(public string $errorCode, string $message, public int $status = 422, public bool $retryable = false, public array $details = [], public ?int $retryAfter = null)
    {
        parent::__construct($message);
    }
}
