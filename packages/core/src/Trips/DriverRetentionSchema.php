<?php

namespace EscobareLux\Core\Trips;

use Illuminate\Database\Connection;
use RuntimeException;

final class DriverRetentionSchema
{
    public function legacyForeignKey(Connection $connection): array
    {
        $schema = $connection->getSchemaBuilder();
        $this->assertDriverType($connection, $this->column($schema->getColumns('trips'), 'user_id'), false);
        $this->assertDriverType($connection, $this->column($schema->getColumns('users'), 'id'), false);
        $foreignKey = $this->driverForeignKey($schema->getForeignKeys('trips'), 'cascade');
        foreach (['driver_profit_percentage_at_deletion', 'driver_deleted_at'] as $column) {
            if ($schema->hasColumn('trips', $column)) {
                throw new RuntimeException('Retention definition requires an audited pre-transition schema.');
            }
        }

        return $foreignKey;
    }

    public function assertReady(Connection $connection): void
    {
        $schema = $connection->getSchemaBuilder();
        $columns = $schema->getColumns('trips');
        $this->assertDriverType($connection, $this->column($columns, 'user_id'), true);
        $foreignKeys = $schema->getForeignKeys('trips');
        $this->driverForeignKey($foreignKeys, 'set null');
        $percentage = $this->column($columns, 'driver_profit_percentage_at_deletion');
        $time = $this->column($columns, 'driver_deleted_at');
        $validPercentage = match ($connection->getDriverName()) {
            'mysql' => $percentage['type_name'] === 'decimal' && strtolower($percentage['type']) === 'decimal(5,2)',
            'sqlite' => $percentage['type_name'] === 'numeric',
            default => false,
        };
        if (! $percentage['nullable'] || ! $time['nullable']
            || ! $validPercentage || $time['type_name'] !== 'datetime') {
            throw new RuntimeException('Verified retention capture columns are required before account deletion.');
        }
        // A second User cascade must not delete retained Trips or their audit children.
        foreach (['trips', 'trip_status_events', 'trip_attachments'] as $table) {
            if (! $schema->hasTable($table)) {
                continue;
            }
            foreach ($schema->getForeignKeys($table) as $foreignKey) {
                if ($foreignKey['foreign_table'] === 'users' && $foreignKey['on_delete'] === 'cascade') {
                    throw new RuntimeException('User cascade is unsafe for retained Trip history.');
                }
            }
        }
    }

    private function assertDriverType(Connection $connection, array $column, bool $nullable): void
    {
        $validType = match ($connection->getDriverName()) {
            'mysql' => $column['type_name'] === 'bigint' && str_contains(strtolower($column['type']), 'unsigned'),
            'sqlite' => $column['type_name'] === 'integer', // Synthetic memory fixtures only.
            default => false,
        };
        if (! $validType || $column['nullable'] !== $nullable) {
            throw new RuntimeException('Driver key type/nullability differs from the audited Core schema.');
        }
    }

    private function driverForeignKey(array $foreignKeys, string $deleteAction): array
    {
        $matches = array_values(array_filter($foreignKeys, fn ($key) => in_array('user_id', $key['columns'], true)));
        if (count($matches) !== 1 || $matches[0]['columns'] !== ['user_id']
            || $matches[0]['foreign_table'] !== 'users' || $matches[0]['foreign_columns'] !== ['id']
            || $matches[0]['on_delete'] !== $deleteAction) {
            throw new RuntimeException('Driver foreign key differs from the audited retention boundary.');
        }

        return $matches[0];
    }

    private function column(array $columns, string $name): array
    {
        foreach ($columns as $column) {
            if ($column['name'] === $name) {
                return $column;
            }
        }

        throw new RuntimeException('Required retention schema column is absent.');
    }
}
