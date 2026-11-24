<?php

namespace App\Services\GoogleMaps;

/** Deliberately excludes provider payloads, credential-bearing requests and causes. */
final class GoogleMapsUnavailable extends \RuntimeException
{
    public readonly array $diagnostics;

    public function __construct(array $diagnostics = [])
    {
        $this->diagnostics = GoogleMapsDiagnostics::sanitize($diagnostics);
        parent::__construct('Verified road geography is temporarily unavailable.');
    }

    /** Trace arguments may contain transport objects; never persist them. */
    public function __serialize(): array
    {
        return ['message' => $this->getMessage(), 'diagnostics' => $this->diagnostics];
    }

    public function __unserialize(array $data): void
    {
        $this->message = 'Verified road geography is temporarily unavailable.';
        $this->diagnostics = GoogleMapsDiagnostics::sanitize(is_array($data['diagnostics'] ?? null) ? $data['diagnostics'] : []);
    }
}
