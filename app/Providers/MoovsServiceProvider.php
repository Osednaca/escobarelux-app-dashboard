<?php

namespace App\Providers;

use App\Services\Moovs\MoovsClient;
use App\Services\Moovs\UnavailableMoovsClient;
use Illuminate\Support\ServiceProvider;

final class MoovsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(MoovsClient::class, UnavailableMoovsClient::class);
    }
}
