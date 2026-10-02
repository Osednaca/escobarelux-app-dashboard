<?php

namespace EscobareLux\Core\Trips;

final readonly class DriverPercentage
{
    public function __construct(public ?float $percentage, public ?string $source) {}

    public function isKnown(): bool
    {
        return $this->percentage !== null;
    }
}
