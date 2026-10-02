<?php

namespace Tests\Support;

use Illuminate\Database\DatabaseManager;
use RuntimeException;

final class BlockedDatabaseManager extends DatabaseManager
{
    public int $attempts = 0;

    public function connection($name = null)
    {
        $this->attempts++;

        throw new RuntimeException('Database connections are prohibited in the runtime foundation tests.');
    }

    public function build(array $config)
    {
        return $this->connection();
    }

    public function connectUsing(string $name, array $config, bool $force = false)
    {
        return $this->connection($name);
    }
}
