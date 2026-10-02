<?php

namespace App\Infrastructure\Database;

use LogicException;

final class CoreDatabaseConfiguration
{
    public static function assertComplete(array $config): void
    {
        foreach (['database', 'username'] as $field) {
            if (! is_string($config[$field] ?? null) || trim($config[$field]) === '') {
                throw new LogicException('An explicit existing Core database name and database username are required.');
            }
        }
    }
}
