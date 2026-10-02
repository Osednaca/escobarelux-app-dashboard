<?php

namespace EscobareLux\Core\Providers;

use EscobareLux\Core\Customers\CustomerCandidateLookup;
use EscobareLux\Core\Customers\Persistence\EloquentCustomerCandidateLookup;
use Illuminate\Support\ServiceProvider;

final class CoreServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../../config/core.php', 'core');
        $this->app->bind(CustomerCandidateLookup::class, EloquentCustomerCandidateLookup::class);
    }
}
