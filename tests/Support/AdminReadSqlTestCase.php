<?php

namespace Tests\Support;

use Illuminate\Database\Schema\Blueprint;

abstract class AdminReadSqlTestCase extends RetentionSqlTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        try {
            $this->retentionMigration->up();
            $this->sql->getSchemaBuilder()->table('trips', function (Blueprint $table) {
                $table->text('pickup_address')->nullable();
                $table->text('dropoff_address')->nullable();
                $table->string('trip_type')->nullable();
            });
        } catch (\Throwable $exception) {
            $this->restoreBlockedDatabase();
            throw $exception;
        }
    }

    protected function insertTrip(array $overrides = []): int
    {
        $row = $this->legacyRow;
        unset($row['id']);

        return $this->sql->table('trips')->insertGetId(array_replace($row, $overrides));
    }

    protected function assertOnlySelects(): void
    {
        foreach ($this->sql->getQueryLog() as $query) {
            $this->assertMatchesRegularExpression('/^select\b/i', $query['query']);
        }
        $this->assertSame(0, $this->memoryManager->rejectedRequests);
    }
}
