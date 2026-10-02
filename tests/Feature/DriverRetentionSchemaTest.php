<?php

namespace Tests\Feature;

use EscobareLux\Core\Trips\DriverRetentionSchema;
use Illuminate\Database\Connection;
use Illuminate\Database\Schema\Builder;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class DriverRetentionSchemaTest extends TestCase
{
    public static function mysqlKeyTypes(): array
    {
        return [['bigint unsigned', true], ['bigint(20) unsigned', true], ['bigint', false], ['int unsigned', false]];
    }

    #[DataProvider('mysqlKeyTypes')]
    public function test_preflight_accepts_only_audited_mysql_unsigned_bigint_metadata(string $type, bool $valid): void
    {
        $key = ['name' => 'user_id', 'type_name' => str_starts_with($type, 'bigint') ? 'bigint' : 'int', 'type' => $type, 'nullable' => false];
        $foreignKey = ['name' => 'trips_user_id_foreign', 'columns' => ['user_id'], 'foreign_table' => 'users', 'foreign_columns' => ['id'], 'on_delete' => 'cascade', 'on_update' => 'restrict'];
        $schema = $this->createMock(Builder::class);
        $schema->method('getColumns')->willReturnCallback(fn ($table) => [$table === 'trips' ? $key : array_replace($key, ['name' => 'id'])]);
        $schema->method('getForeignKeys')->willReturn([$foreignKey]);
        $schema->method('hasColumn')->willReturn(false);
        $connection = $this->createMock(Connection::class);
        $connection->method('getSchemaBuilder')->willReturn($schema);
        $connection->method('getDriverName')->willReturn('mysql');
        if (! $valid) {
            $this->expectException(RuntimeException::class);
        }

        $actual = (new DriverRetentionSchema)->legacyForeignKey($connection);
        if ($valid) {
            $this->assertSame($foreignKey, $actual);
        }
    }
}
