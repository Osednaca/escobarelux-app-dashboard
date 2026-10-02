<?php

namespace Tests\Support;

use GuzzleHttp\Handler\MockHandler;
use Illuminate\Http\Client\Factory;

final class BlockedHttpFactory extends Factory
{
    protected function newPendingRequest()
    {
        return parent::newPendingRequest()->setHandler(new MockHandler);
    }
}
