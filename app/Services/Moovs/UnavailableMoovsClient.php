<?php

namespace App\Services\Moovs;

final class UnavailableMoovsClient implements MoovsClient
{
    public function isAvailable(): bool
    {
        return false;
    }

    public function assertReady(): void
    {
        throw new MoovsUnavailableException;
    }
}
