<?php

namespace App\Services\Moovs;

final class MoovsTripService
{
    public function __construct(private readonly MoovsClient $client) {}

    public function isAvailable(): bool
    {
        return $this->client->isAvailable();
    }

    public function assertReady(): void
    {
        $this->client->assertReady();
    }
}
