<?php

namespace App\Services\GoogleMaps;

/** Deliberately excludes provider payloads, credential-bearing requests and causes. */
final class GoogleMapsUnavailable extends \RuntimeException
{
    public function __construct()
    {
        parent::__construct('Verified road geography is temporarily unavailable.');
    }
}
