<?php

namespace App\Providers;

use App\Auth\ReadOnlyCoreUserProvider;
use App\Infrastructure\Database\CoreMySqlConnector;
use App\Mobile\MobileToken;
use App\Mobile\MobileVerificationGateway;
use App\Mobile\UnavailableVerificationGateway;
use App\Policies\DashboardAccessPolicy;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\Sanctum;

final class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(MobileVerificationGateway::class, UnavailableVerificationGateway::class);
        $this->app->bind('db.connector.mysql', CoreMySqlConnector::class);
    }

    public function boot(): void
    {
        Sanctum::usePersonalAccessTokenModel(MobileToken::class);
        Auth::provider('core-readonly', fn ($app) => new ReadOnlyCoreUserProvider($app['db'], $app['hash']));
        Gate::define('access-dashboard', [DashboardAccessPolicy::class, 'view']);
    }
}
