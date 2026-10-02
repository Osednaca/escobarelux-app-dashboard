<?php

namespace Tests\Feature;

use App\Infrastructure\Database\CoreDatabaseConfiguration;
use App\Infrastructure\Database\CoreMySqlConnector;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class CoreDatabaseConfigurationTest extends TestCase
{
    public static function incompleteConfigurations(): array
    {
        return [
            'missing both' => [[]],
            'missing name' => [['username' => 'synthetic_user']],
            'blank name' => [['database' => '', 'username' => 'synthetic_user']],
            'whitespace name' => [['database' => '  ', 'username' => 'synthetic_user']],
            'missing user' => [['database' => 'synthetic_existing_core']],
            'blank user' => [['database' => 'synthetic_existing_core', 'username' => '']],
            'whitespace user' => [['database' => 'synthetic_existing_core', 'username' => '  ']],
            'nonstring name' => [['database' => [], 'username' => 'synthetic_user']],
        ];
    }

    #[DataProvider('incompleteConfigurations')]
    public function test_incomplete_configuration_never_reaches_the_pdo_boundary(array $config): void
    {
        $connector = $this->spyConnector();

        try {
            $connector->connect($config);
            $this->fail('Incomplete Core configuration was accepted.');
        } catch (LogicException $exception) {
            $this->assertSame('An explicit existing Core database name and database username are required.', $exception->getMessage());
            $this->assertSame(0, $connector->pdoBoundaryAttempts);
        }
    }

    public function test_explicit_configuration_is_validated_without_creating_a_database(): void
    {
        CoreDatabaseConfiguration::assertComplete([
            'database' => 'synthetic_existing_core', 'username' => 'synthetic_user',
        ]);
        $connector = $this->spyConnector();

        try {
            $connector->connect([
                'database' => 'synthetic_existing_core', 'username' => 'synthetic_user',
                'host' => '127.0.0.1', 'port' => '3306',
            ]);
            $this->fail('The PDO spy did not stop the connection.');
        } catch (LogicException $exception) {
            $this->assertSame('Test spy stopped before PDO.', $exception->getMessage());
            $this->assertSame(1, $connector->pdoBoundaryAttempts);
        }
    }

    public function test_framework_connection_factory_uses_the_guarded_application_connector(): void
    {
        $connector = $this->app->make('db.factory')->createConnector(['driver' => 'mysql']);

        $this->assertInstanceOf(CoreMySqlConnector::class, $connector);
        $this->assertSame(0, $this->app['db']->attempts);
    }

    private function spyConnector(): CoreMySqlConnector
    {
        return new class extends CoreMySqlConnector
        {
            public int $pdoBoundaryAttempts = 0;

            public function createConnection($dsn, array $config, array $options)
            {
                $this->pdoBoundaryAttempts++;

                throw new LogicException('Test spy stopped before PDO.');
            }
        };
    }
}
