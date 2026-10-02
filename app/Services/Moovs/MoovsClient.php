<?php

namespace App\Services\Moovs;

interface MoovsClient
{
    public function isAvailable(): bool;

    /** @throws MoovsUnavailableException */
    public function assertReady(): void;
}
