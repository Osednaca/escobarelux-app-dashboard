<?php

namespace Tests\Support;

use Composer\InstalledVersions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

abstract class TripSqlTestCase extends CustomerSqlTestCase
{
    public const TRIP_MIGRATION = 'database/migrations/2026_10_02_000002_extend_core_trips_for_customers.php';

    protected Migration $tripMigration;

    protected array $legacyRow;

    protected array $legacyColumns;

    protected array $legacyForeignKeys;

    protected function setUp(): void
    {
        parent::setUp();
        try {
            // A bounded synthetic structure, not replayed Dispatch migration history.
            $this->sql->getSchemaBuilder()->create('trips', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('created_via', 20)->default('driver');
                $table->date('date');
                $table->string('trip_number');
                $table->string('suv_number');
                $table->string('client_name');
                $table->time('pickup_time');
                $table->time('dropoff_time')->nullable();
                $table->string('client_phone');
                $table->string('payment_type');
                $table->string('payment_method');
                $table->string('payment_recipient')->nullable();
                $table->string('payment_status')->default('Unpaid');
                $table->text('payment_link_url')->nullable();
                $table->string('stripe_payment_link_id')->nullable();
                $table->string('stripe_checkout_session_id')->nullable();
                $table->decimal('base_fare', 10, 2);
                $table->decimal('tip_amount', 10, 2)->default(0);
                $table->decimal('total_amount', 10, 2);
                $table->string('assignment_status')->default('pending');
                $table->string('current_status')->default('scheduled');
                $table->json('stops')->nullable();
                $table->text('notes')->nullable();
                $table->text('driver_notes')->nullable();
                $table->timestamps();
                $table->index(['user_id', 'created_via'], 'trips_driver_source_index');
            });
            $this->sql->table('users')->insert(['id' => 1]);
            $this->sql->table('trips')->insert([
                'id' => 1, 'user_id' => 1, 'created_by_user_id' => 1,
                'created_via' => 'dispatch', 'date' => '2026-11-01', 'trip_number' => 'DSP-1500',
                'suv_number' => 'SYNTHETIC-1', 'client_name' => 'Historic synthetic customer',
                'client_phone' => '+12135550123', 'pickup_time' => '01:30:00', 'dropoff_time' => null,
                'payment_type' => 'Historic type', 'payment_method' => 'Historic method',
                'payment_recipient' => 'Historic recipient', 'payment_status' => 'Paid',
                'payment_link_url' => 'https://example.test/synthetic-payment',
                'stripe_payment_link_id' => 'synthetic-link', 'stripe_checkout_session_id' => 'synthetic-session',
                'base_fare' => '200.25', 'tip_amount' => '20.00', 'total_amount' => '220.25',
                'assignment_status' => 'accepted', 'current_status' => 'document_uploaded',
                'stops' => '[{"address":"Synthetic stop"}]', 'notes' => 'Historical reservation note',
                'driver_notes' => 'Historical driver note', 'created_at' => '2026-10-01 12:00:00',
                'updated_at' => '2026-10-01 12:00:00',
            ]);
            $this->legacyRow = (array) $this->sql->table('trips')->find(1);
            $this->legacyColumns = $this->sql->getSchemaBuilder()->getColumns('trips');
            $this->legacyForeignKeys = $this->sql->getSchemaBuilder()->getForeignKeys('trips');
            $this->tripMigration = require InstalledVersions::getInstallPath('escobarelux/core').'/'.self::TRIP_MIGRATION;
            $this->tripMigration->up();
        } catch (\Throwable $exception) {
            $this->restoreBlockedDatabase();
            throw $exception;
        }
    }
}
