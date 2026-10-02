<?php

namespace App\Providers;

use App\Infrastructure\Database\CoreMySqlConnector;
use Illuminate\Support\ServiceProvider;

final class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind('db.connector.mysql', CoreMySqlConnector::class);
    }
}
