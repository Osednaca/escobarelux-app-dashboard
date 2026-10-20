<?php

namespace Tests\Support;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Http\Client\Factory;

final class IsolatedRuntime
{
    private static string $temporaryRoot;

    public static function prepare(): void
    {
        self::$temporaryRoot = sys_get_temp_dir().'/escobarelux-customer-tests-'.bin2hex(random_bytes(8));

        foreach (['environment', 'bootstrap', 'framework/cache', 'framework/sessions', 'framework/views', 'logs'] as $directory) {
            mkdir(self::$temporaryRoot.'/'.$directory, 0700, true);
        }

        $values = [
            'APP_ENV' => 'testing',
            'APP_DEBUG' => 'false',
            'APP_KEY' => 'base64:'.base64_encode(str_repeat('test', 8)),
            'APP_URL' => 'http://localhost',
            'DASHBOARD_PREVIEW_ENABLED' => 'false',
            'CACHE_STORE' => 'array',
            'SESSION_DRIVER' => 'array',
            'LOG_CHANNEL' => 'null',
            'DB_DATABASE' => '',
            'DB_USERNAME' => '',
            'DB_PASSWORD' => '',
        ];

        foreach (['CONFIG', 'EVENTS', 'PACKAGES', 'ROUTES', 'SERVICES'] as $cache) {
            $values['APP_'.$cache.'_CACHE'] = self::$temporaryRoot.'/bootstrap/'.strtolower($cache).'.php';
        }

        foreach ($values as $key => $value) {
            $_ENV[$key] = $_SERVER[$key] = $value;
            putenv($key.'='.$value);
        }
    }

    public static function application(): Application
    {
        $app = require dirname(__DIR__, 2).'/bootstrap/app.php';
        $app->useEnvironmentPath(self::$temporaryRoot.'/environment');
        $app->useStoragePath(self::$temporaryRoot);

        if (DIRECTORY_SEPARATOR === '\\') {
            $app->addAbsoluteCachePathPrefix(substr(self::$temporaryRoot, 0, 3));
        }

        // Extenders survive service-provider registration and wrap the first resolution,
        // including a resolution during boot. No connector is reached for any name.
        $app->extend('db', fn ($manager, $container) => new BlockedDatabaseManager(
            $container, $container->make('db.factory'),
        ));

        $app->extend(Factory::class, function () {
            $factory = new BlockedHttpFactory;

            // Explicit handler avoids Guzzle's network-handler discovery under disabled
            // curl/socket functions. Stray requests still throw before this handler runs.
            $factory->preventStrayRequests();

            return $factory;
        });

        $app->make(Kernel::class)->bootstrap();
        // Test-only stores; production sessions/limiting always use host-local files.
        $app['config']->set(['session.driver' => 'array', 'cache.limiter' => 'array']);

        return $app;
    }
}
