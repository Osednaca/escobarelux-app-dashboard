<?php

namespace App\Providers;

use App\Auth\ReadOnlyCoreUserProvider;
use App\Infrastructure\Database\CoreMySqlConnector;
use App\Policies\DashboardAccessPolicy;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

final class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind('db.connector.mysql', CoreMySqlConnector::class);
    }

    public function boot(): void
    {
        Auth::provider('core-readonly', fn ($app) => new ReadOnlyCoreUserProvider($app['db'], $app['hash']));
        Gate::define('access-dashboard', [DashboardAccessPolicy::class, 'view']);
    }
}
