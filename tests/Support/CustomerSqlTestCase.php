<?php

namespace Tests\Support;

use Composer\InstalledVersions;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\ConnectionResolverInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\SQLiteConnection;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

abstract class CustomerSqlTestCase extends TestCase
{
    public const MIGRATION = 'database/migrations/2026_10_02_000001_create_core_customers_table.php';

    protected ?MemoryOnlyDatabaseManager $memoryManager = null;

    protected SQLiteConnection $sql;

    protected Migration $customerMigration;

    private BlockedDatabaseManager $previousManager;

    private ?ConnectionResolverInterface $previousResolver;

    private ?Dispatcher $previousDispatcher;

    private mixed $previousCoreConnection;

    protected function setUp(): void
    {
        parent::setUp();
        try {
            $this->installMemoryFixtures();
        } catch (\Throwable $exception) {
            $this->restoreBlockedDatabase();
            throw $exception;
        }
    }

    protected function installMemoryFixtures(): void
    {
        $this->assertInstanceOf(BlockedDatabaseManager::class, $this->app['db']);
        $this->assertSame(0, $this->app['db']->attempts);
        $this->assertSame('mysql', config('database.default'));
        Http::assertNothingSent();

        $this->previousManager = $this->app['db'];
        $this->previousResolver = Model::getConnectionResolver();
        $this->previousDispatcher = Model::getEventDispatcher();
        $this->previousCoreConnection = config('core.connection');
        $this->memoryManager = new MemoryOnlyDatabaseManager($this->app, $this->app['db.factory']);
        $this->app->instance('db', $this->memoryManager);
        Model::setConnectionResolver($this->memoryManager);
        config(['core.connection' => MemoryOnlyDatabaseManager::NAME]);
        Facade::clearResolvedInstance('db');
        Facade::clearResolvedInstance('db.schema');

        $this->sql = $this->memoryManager->connection(MemoryOnlyDatabaseManager::NAME);
        $this->sql->getSchemaBuilder()->create('users', fn (Blueprint $table) => $table->id());
        $this->customerMigration = require InstalledVersions::getInstallPath('escobarelux/core').'/'.self::MIGRATION;
        $this->customerMigration->up();
    }

    protected function restoreBlockedDatabase(): void
    {
        if ($this->memoryManager === null) {
            return;
        }

        $this->memoryManager->close();
        $this->memoryManager = null;
        $this->app->instance('db', $this->previousManager);
        config(['core.connection' => $this->previousCoreConnection]);
        Facade::clearResolvedInstance('db');
        Facade::clearResolvedInstance('db.schema');
        Model::clearBootedModels();
        $this->previousResolver === null
            ? Model::unsetConnectionResolver() : Model::setConnectionResolver($this->previousResolver);
        $this->previousDispatcher === null
            ? Model::unsetEventDispatcher() : Model::setEventDispatcher($this->previousDispatcher);
    }

    protected function tearDown(): void
    {
        try {
            $this->restoreBlockedDatabase();
        } finally {
            parent::tearDown();
        }
    }
}
