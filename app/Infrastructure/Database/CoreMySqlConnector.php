<?php

namespace App\Infrastructure\Database;

use Illuminate\Database\Connectors\MySqlConnector;

class CoreMySqlConnector extends MySqlConnector
{
    public function connect(array $config)
    {
        CoreDatabaseConfiguration::assertComplete($config);

        return parent::connect($config);
    }
}
