<?php

namespace Tests\Support;

use Illuminate\Database\Connectors\ConnectionFactory;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\SQLiteConnection;
use PDO;
use RuntimeException;

final class MemoryOnlyDatabaseManager extends DatabaseManager
{
    public const NAME = 'customer_test_memory';

    private SQLiteConnection $memory;

    public int $rejectedRequests = 0;

    public function __construct($app, ConnectionFactory $factory)
    {
        parent::__construct($app, $factory);

        // No caller/configuration can provide a DSN, filename, host or credential.
        $pdo = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $databases = $pdo->query('PRAGMA database_list')->fetchAll(PDO::FETCH_ASSOC);
        if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'sqlite'
            || count($databases) !== 1 || $databases[0]['name'] !== 'main' || $databases[0]['file'] !== '') {
            throw new RuntimeException('Only an anonymous SQLite memory database is permitted.');
        }
        $pdo->exec('PRAGMA foreign_keys=ON');
        if ((int) $pdo->query('PRAGMA foreign_keys')->fetchColumn() !== 1) {
            throw new RuntimeException('SQL fixtures require enforced foreign keys.');
        }

        $this->memory = new SQLiteConnection($pdo, ':memory:', '', [
            'driver' => 'sqlite', 'database' => ':memory:', 'name' => self::NAME,
        ]);
        $this->memory->setEventDispatcher($app['events']);
        $this->memory->setReconnector(fn () => $this->reject());
        $this->connections[self::NAME] = $this->memory;
    }

    public function connection($name = null)
    {
        if ($name !== self::NAME) {
            $this->reject();
        }

        return $this->memory;
    }

    public function build(array $config)
    {
        $this->reject();
    }

    public function connectUsing(string $name, array $config, bool $force = false)
    {
        $this->reject();
    }

    public function reconnect($name = null)
    {
        $this->reject();
    }

    protected function makeConnection($name)
    {
        $this->reject();
    }

    public function close(): void
    {
        $this->memory->disconnect();
        $this->connections = [];
    }

    private function reject(): never
    {
        $this->rejectedRequests++;

        throw new RuntimeException('Only the explicit customer_test_memory connection is permitted; connectors are disabled.');
    }
}
