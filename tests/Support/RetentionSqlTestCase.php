<?php

namespace Tests\Support;

use Composer\InstalledVersions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

abstract class RetentionSqlTestCase extends TripSqlTestCase
{
    public const RETENTION_MIGRATION = 'database/migrations/2026_10_02_000003_retain_core_trips_on_driver_deletion.php';

    protected Migration $retentionMigration;

    protected function setUp(): void
    {
        parent::setUp();
        try {
            $schema = $this->sql->getSchemaBuilder();
            $schema->table('users', fn (Blueprint $table) => $table->unsignedTinyInteger('profit_percentage')->nullable());
            $schema->table('trips', fn (Blueprint $table) => $table->decimal('profit_percentage', 5, 2)->nullable());
            $this->sql->table('users')->where('id', 1)->update(['profit_percentage' => 50]);
            $this->sql->table('trips')->where('id', 1)->update(['profit_percentage' => 33]);
            $schema->create('trip_status_events', function (Blueprint $table) {
                $table->id();
                $table->foreignId('trip_id')->constrained('trips')->cascadeOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('status');
            });
            $schema->create('trip_attachments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('trip_id')->constrained('trips')->cascadeOnDelete();
                $table->string('path');
            });
            $schema->create('trip_number_sequences', function (Blueprint $table) {
                $table->id();
                $table->string('sequence_key')->unique();
                $table->unsignedInteger('counter');
            });
            $this->sql->table('trip_status_events')->insert(['trip_id' => 1, 'user_id' => 1, 'status' => 'trip_complete']);
            $this->sql->table('trip_attachments')->insert(['trip_id' => 1, 'path' => 'synthetic-attachment']);
            $this->sql->table('trip_number_sequences')->insert(['sequence_key' => 'synthetic-driver-week', 'counter' => 30]);
            $this->retentionMigration = require InstalledVersions::getInstallPath('escobarelux/core').'/'.self::RETENTION_MIGRATION;
        } catch (\Throwable $exception) {
            $this->restoreBlockedDatabase();
            throw $exception;
        }
    }
}
