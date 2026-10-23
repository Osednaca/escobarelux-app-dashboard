<?php

namespace Tests\Support;

use Illuminate\Database\Schema\Blueprint;

abstract class MobileSqlTestCase extends CustomerSqlTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->sql->getSchemaBuilder()->table('users', function (Blueprint $table) {
            $table->string('name')->default('Synthetic customer');
            $table->string('email')->nullable()->unique();
            $table->string('password')->nullable();
            $table->string('role')->default('driver');
            $table->string('phone')->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->timestamps();
        });
        (require base_path('packages/core/database/migrations/2026_10_23_000004_create_mobile_auth_tables.php'))->up();
        config(['hashing.bcrypt.rounds' => 4]);
    }
}
