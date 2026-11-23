<?php

namespace App\Pricing\Engine;

use RuntimeException;

/** Safe domain failure; no provider payloads or customer inputs in the message. */
final class PricingException extends RuntimeException
{
    public function __construct(public readonly string $errorCode, public readonly string $field, string $message)
    {
        parent::__construct($message);
    }
}
