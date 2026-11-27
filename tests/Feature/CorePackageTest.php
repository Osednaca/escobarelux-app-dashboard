<?php

namespace Tests\Feature;

use Composer\InstalledVersions;
use EscobareLux\Core\Customers\CustomerCandidateLookup;
use EscobareLux\Core\Customers\Persistence\EloquentCustomerCandidateLookup;
use EscobareLux\Core\Models\Customer;
use EscobareLux\Core\Providers\CoreServiceProvider;
use EscobareLux\Core\Trips\DeleteAccountRetainingTrips;
use EscobareLux\Core\Trips\DriverPercentage;
use EscobareLux\Core\Trips\DriverPercentageResolver;
use EscobareLux\Core\Trips\DriverRetentionSchema;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\PackageManifest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\ServiceProvider;
use ReflectionClass;
use Tests\Support\CustomerSqlTestCase;
use Tests\Support\RetentionSqlTestCase;
use Tests\Support\TripSqlTestCase;
use Tests\TestCase;

final class CorePackageTest extends TestCase
{
    public function test_composer_mirror_autoload_and_package_discovery_load_the_provider(): void
    {
        $installedPath = InstalledVersions::getInstallPath('escobarelux/core');

        $this->assertSame('0.1.0', InstalledVersions::getPrettyVersion('escobarelux/core'));
        $this->assertSame(realpath(base_path('vendor/escobarelux/core')), realpath($installedPath));
        $this->assertNotSame(realpath(base_path('packages/core')), realpath($installedPath));
        $this->assertSame(
            realpath($installedPath.'/src/Providers/CoreServiceProvider.php'),
            realpath((new ReflectionClass(CoreServiceProvider::class))->getFileName()),
        );
        foreach ([
            Customer::class => 'src/Models/Customer.php',
            EloquentCustomerCandidateLookup::class => 'src/Customers/Persistence/EloquentCustomerCandidateLookup.php',
            DriverPercentage::class => 'src/Trips/DriverPercentage.php',
            DriverPercentageResolver::class => 'src/Trips/DriverPercentageResolver.php',
            DriverRetentionSchema::class => 'src/Trips/DriverRetentionSchema.php',
            DeleteAccountRetainingTrips::class => 'src/Trips/DeleteAccountRetainingTrips.php',
        ] as $class => $file) {
            $this->assertSame(realpath($installedPath.'/'.$file), realpath((new ReflectionClass($class))->getFileName()));
        }

        foreach ([
            'composer.json', 'config/core.php', 'src/Providers/CoreServiceProvider.php',
            'src/Models/Customer.php', 'src/Customers/Persistence/EloquentCustomerCandidateLookup.php',
            CustomerSqlTestCase::MIGRATION,
            TripSqlTestCase::TRIP_MIGRATION,
            RetentionSqlTestCase::RETENTION_MIGRATION,
            'database/migrations/2026_10_23_000002_create_mobile_engagement_tables.php',
            'database/migrations/2026_10_23_000003_create_mobile_vehicle_options.php',
            'database/migrations/2026_10_23_000004_create_mobile_auth_tables.php',
            'database/migrations/2026_10_23_000005_enable_manual_trip_requests.php',
            'database/migrations/2026_11_18_000006_create_mobile_push_campaigns.php',
            'src/Trips/ManualTripService.php',
            'src/Trips/DriverPercentage.php', 'src/Trips/DriverPercentageResolver.php',
            'src/Trips/DriverRetentionSchema.php', 'src/Trips/DeleteAccountRetainingTrips.php',
        ] as $file) {
            $this->assertSame(
                hash_file('sha256', base_path('packages/core/'.$file)),
                hash_file('sha256', $installedPath.'/'.$file),
                'The installed Composer mirror is stale: '.$file,
            );
        }

        $this->assertContains(CoreServiceProvider::class, $this->app->make(PackageManifest::class)->providers());
        $this->assertTrue($this->app->providerIsLoaded(CoreServiceProvider::class));
        $this->assertNotContains(CoreServiceProvider::class, require base_path('bootstrap/providers.php'));
        $this->assertInstanceOf(EloquentCustomerCandidateLookup::class, $this->app->make(CustomerCandidateLookup::class));
        $this->assertInstanceOf(DeleteAccountRetainingTrips::class, $this->app->make(DeleteAccountRetainingTrips::class));
        $this->assertSame(0, $this->app['db']->attempts);
        Http::assertNothingSent();
    }

    public function test_shared_defaults_keep_service_time_separate_from_host_time_and_database(): void
    {
        $this->assertSame('America/Los_Angeles', config('core.service_timezone'));
        $this->assertNull(config('core.connection'));
        $this->assertSame('UTC', config('app.timezone'));
        $this->assertSame('mysql', config('database.default'));
        $this->assertSame(['mysql'], array_keys(config('database.connections')));
        $this->assertSame(0, $this->app['db']->attempts);
    }

    public function test_host_configuration_wins_without_replacing_host_connection_defaults(): void
    {
        config(['core' => ['service_timezone' => 'America/Bogota', 'connection' => 'existing-core', 'host_option' => true]]);

        $this->app->register(CoreServiceProvider::class, true);

        $this->assertSame('America/Bogota', config('core.service_timezone'));
        $this->assertSame('existing-core', config('core.connection'));
        $this->assertTrue(config('core.host_option'));
        $this->assertSame('mysql', config('database.default'));
        $this->assertSame('UTC', config('app.timezone'));
        $this->assertSame(0, $this->app['db']->attempts);
        Http::assertNothingSent();
    }

    public function test_registering_and_booting_core_adds_no_host_routes_commands_or_migration_paths(): void
    {
        $hostConfiguration = [];
        foreach (['app', 'database', 'auth', 'cache', 'session', 'queue'] as $key) {
            $hostConfiguration[$key] = config($key);
        }
        $kernel = $this->app->make(Kernel::class);
        $commands = array_keys($kernel->all());
        $routes = $this->app['router']->getRoutes()->getRoutes();
        $migrator = $this->app->make('migrator');

        $this->assertSame([], $migrator->paths());
        // Host preview routes are registered but gated; Core must add none.
        $this->assertSame(['up', 'preview/admin/{section?}', 'admin/login', 'admin/login', '/', 'admin/logout', 'admin/products', 'admin/products/plans', 'admin/products/plans/{plan}', 'admin/products/assignments', 'admin/products/assignments/{assignment}/usage', 'admin/products/assignments/{assignment}/cancel', 'admin/trips/{trip}/quote', 'admin/trips/{trip}/confirm', 'admin/trips/{trip}/calendar-sync', 'admin/campaigns/push', 'admin/campaigns/push/audience', 'admin/campaigns/push/customers', 'admin/campaigns/inbox', 'admin/campaigns/inbox/audience', 'admin/campaigns/inbox/customers', 'admin/pricing/places/resolve', 'admin/pricing/places', 'admin/pricing/simulator', 'admin/pricing/{resource?}', 'admin/pricing/{resource}', 'admin/pricing/{resource}/{id}', 'admin/pricing/{resource}/{id}', 'admin/{section?}'], array_values(array_filter(array_map(fn ($route) => $route->uri(), $routes), fn ($uri) => ! str_starts_with($uri, 'api/v1/'))));
        $this->app->register(CoreServiceProvider::class, true);

        foreach ($hostConfiguration as $key => $value) {
            $this->assertSame($value, config($key), 'Core changed host configuration: '.$key);
        }
        $this->assertSame($routes, $this->app['router']->getRoutes()->getRoutes());
        $this->assertSame($commands, array_keys($kernel->all()));
        $this->assertSame([], $migrator->paths());
        $this->assertSame([], ServiceProvider::pathsToPublish(CoreServiceProvider::class));
        $this->assertFileExists(base_path('packages/core/'.CustomerSqlTestCase::MIGRATION));
        $this->assertFileExists(base_path('packages/core/'.TripSqlTestCase::TRIP_MIGRATION));
        $this->assertFileExists(base_path('packages/core/'.RetentionSqlTestCase::RETENTION_MIGRATION));
        $this->assertSame(0, $this->app['db']->attempts);
        Http::assertNothingSent();
    }
}
