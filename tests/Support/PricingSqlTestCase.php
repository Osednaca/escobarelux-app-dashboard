<?php

namespace Tests\Support;

use Composer\InstalledVersions;
use Illuminate\Database\Schema\Blueprint;

abstract class PricingSqlTestCase extends MobileSqlTestCase
{
    public const PRICING_MIGRATION = 'database/migrations/2026_11_23_000007_create_pricing_engine_tables.php';

    protected function setUp(): void
    {
        parent::setUp();
        $this->sql->getSchemaBuilder()->create('trips', function (Blueprint $table) {
            $table->id();
            $table->string('trip_number');
        });
        (require base_path('packages/core/database/migrations/2026_10_23_000003_create_mobile_vehicle_options.php'))->up();
        $this->sql->table('users')->insert([
            ['id' => 1, 'name' => 'Synthetic administrator', 'role' => 'admin'],
            ['id' => 2, 'name' => 'Synthetic customer', 'role' => 'customer'],
        ]);
        $this->sql->table('mobile_vehicle_options')->insert([
            ['id' => 'suv_1', 'name' => 'Synthetic SUV', 'category' => 'suv', 'published' => true],
            ['id' => 'private', 'name' => 'Unpublished', 'category' => 'private', 'published' => false],
        ]);
        $this->sql->table('trips')->insert(['id' => 1, 'trip_number' => 'SYNTHETIC-1']);
        (require InstalledVersions::getInstallPath('escobarelux/core').'/'.self::PRICING_MIGRATION)->up();
    }
}
