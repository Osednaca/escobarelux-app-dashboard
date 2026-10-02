<?php

namespace Tests\Feature;

use EscobareLux\Core\Models\Customer;
use Illuminate\Database\QueryException;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\Support\TripSqlTestCase;

final class TripSchemaTest extends TripSqlTestCase
{
    public function test_additive_definition_preserves_every_legacy_fixture_column_and_row_value(): void
    {
        $after = (array) $this->sql->table('trips')->find(1);
        $columns = $this->sql->getSchemaBuilder()->getColumns('trips');
        foreach ($this->legacyRow as $key => $value) {
            $this->assertSame($value, $after[$key], 'Legacy row changed: '.$key);
        }
        foreach ($this->legacyColumns as $column) {
            $this->assertSame($column, array_values(array_filter($columns, fn ($item) => $item['name'] === $column['name']))[0]);
        }
        $this->assertCount(count($this->legacyColumns) + 9, $columns);
        $this->assertSame(1, $this->sql->table('trips')->count());
        foreach (['customer_id', 'client_email', 'scheduled_at', 'ended_at', 'moovs_reservation_id',
            'moovs_status', 'moovs_synced_at', 'external_reference', 'metadata'] as $column) {
            $this->assertNull($after[$column], 'History must not be inferred: '.$column);
        }
    }

    public function test_driver_and_creator_foreign_keys_remain_unchanged_while_customer_is_set_null(): void
    {
        $foreignKeys = $this->sql->getSchemaBuilder()->getForeignKeys('trips');
        foreach ($this->legacyForeignKeys as $foreignKey) {
            $this->assertContains($foreignKey, $foreignKeys);
        }
        $customerKey = array_values(array_filter($foreignKeys, fn ($key) => $key['columns'] === ['customer_id']))[0];
        $this->assertSame('customers', $customerKey['foreign_table']);
        $this->assertSame(['id'], $customerKey['foreign_columns']);
        $this->assertSame('set null', $customerKey['on_delete']);
        $this->assertCount(count($this->legacyForeignKeys) + 1, $foreignKeys);
    }

    public static function invalidDrivers(): array
    {
        return [[null], [999]];
    }

    #[DataProvider('invalidDrivers')]
    public function test_required_existing_driver_constraint_is_not_relaxed(?int $driver): void
    {
        $this->expectException(QueryException::class);

        $row = $this->legacyRow;
        unset($row['id']);
        $row['user_id'] = $driver;
        $this->sql->table('trips')->insert($row);
    }

    public function test_missing_customer_is_rejected_without_touching_legacy_row(): void
    {
        try {
            $this->sql->table('trips')->where('id', 1)->update(['customer_id' => 999]);
            $this->fail('A nonexistent Customer must be rejected.');
        } catch (QueryException) {
            $this->assertNull($this->sql->table('trips')->find(1)->customer_id);
            $this->assertSame($this->legacyRow['client_name'], $this->sql->table('trips')->find(1)->client_name);
        }
    }

    public function test_customer_deletion_retains_trip_and_its_historical_contact_payment_and_schedule_snapshots(): void
    {
        $customer = Customer::create(['name' => 'Current synthetic profile', 'email' => 'current@example.test']);
        $this->sql->table('trips')->where('id', 1)->update([
            'customer_id' => $customer->id, 'client_email' => 'historic@example.test',
            'scheduled_at' => '2026-11-01 08:30:00', 'moovs_reservation_id' => 'synthetic-reservation',
        ]);
        $before = (array) $this->sql->table('trips')->find(1);
        $customer->delete();
        $after = (array) $this->sql->table('trips')->find(1);

        $this->assertSame(1, $this->sql->table('trips')->count());
        $this->assertNull($after['customer_id']);
        unset($before['customer_id'], $after['customer_id']);
        $this->assertSame($before, $after);
    }

    public function test_provider_fields_are_optional_and_nonunique_without_rewriting_internal_status_or_source(): void
    {
        $row = $this->legacyRow;
        unset($row['id']);
        $row['moovs_reservation_id'] = 'synthetic-shared-id';
        $row['moovs_status'] = 'synthetic-provider-status';
        $row['moovs_synced_at'] = '2026-10-02 13:00:00';
        $row['external_reference'] = 'synthetic-reference';
        $this->sql->table('trips')->insert([$row, $row]);

        $this->assertSame(2, $this->sql->table('trips')->where('moovs_reservation_id', 'synthetic-shared-id')->count());
        $this->assertSame(2, $this->sql->table('trips')->where('external_reference', 'synthetic-reference')->count());
        $trip = $this->sql->table('trips')->whereNotNull('moovs_reservation_id')->first();
        $this->assertSame('document_uploaded', $trip->current_status);
        $this->assertSame('dispatch', $trip->created_via);
        $this->assertSame('synthetic-provider-status', $trip->moovs_status);
        $this->assertSame('2026-10-02 13:00:00', $trip->moovs_synced_at);
        $this->assertNull($this->sql->table('trips')->find(1)->moovs_reservation_id);
    }

    public function test_json_metadata_and_explicit_utc_instants_do_not_replace_local_schedule_or_stops(): void
    {
        $metadata = ['synthetic' => true, 'operation' => ['reference' => 'example', 'attempt' => 2]];
        $this->sql->table('trips')->where('id', 1)->update([
            'metadata' => json_encode($metadata, JSON_THROW_ON_ERROR),
            'scheduled_at' => '2026-11-01 08:30:00', 'ended_at' => '2026-11-01 09:30:00',
        ]);
        $trip = $this->sql->table('trips')->find(1);

        $this->assertSame($metadata, json_decode($trip->metadata, true, flags: JSON_THROW_ON_ERROR));
        $this->assertSame('2026-11-01 08:30:00', $trip->scheduled_at);
        $this->assertSame('2026-11-01 09:30:00', $trip->ended_at);
        $this->assertSame($this->legacyRow['date'], $trip->date);
        $this->assertSame($this->legacyRow['pickup_time'], $trip->pickup_time);
        $this->assertSame($this->legacyRow['stops'], $trip->stops);
    }

    public function test_lookup_indexes_are_nonunique_and_keep_the_driver_source_composite(): void
    {
        $indexes = $this->sql->getSchemaBuilder()->getIndexes('trips');
        foreach (['customer_id', 'moovs_reservation_id', 'scheduled_at', 'external_reference', 'created_via', 'current_status'] as $column) {
            $index = array_values(array_filter($indexes, fn ($index) => $index['columns'] === [$column]));
            $this->assertCount(1, $index);
            $this->assertFalse($index[0]['unique']);
        }
        $composite = array_values(array_filter($indexes, fn ($index) => $index['name'] === 'trips_driver_source_index'));
        $this->assertCount(1, $composite);
        $this->assertSame(['user_id', 'created_via'], $composite[0]['columns']);
        $this->assertFalse($composite[0]['unique']);
    }

    public function test_legacy_insert_defaults_remain_and_do_not_require_new_provider_or_customer_fields(): void
    {
        $row = $this->legacyRow;
        unset($row['id'], $row['created_via'], $row['current_status'], $row['assignment_status'], $row['payment_status'], $row['tip_amount']);
        $id = $this->sql->table('trips')->insertGetId($row);
        $trip = $this->sql->table('trips')->find($id);

        $this->assertSame('driver', $trip->created_via);
        $this->assertSame('scheduled', $trip->current_status);
        $this->assertSame('pending', $trip->assignment_status);
        $this->assertSame('Unpaid', $trip->payment_status);
        $this->assertSame(0, $trip->tip_amount);
        $this->assertNull($trip->customer_id);
        $this->assertNull($trip->moovs_reservation_id);
    }

    public function test_down_refuses_before_sql_and_preserves_trip_definition_and_data(): void
    {
        $this->sql->enableQueryLog();
        $this->sql->flushQueryLog();
        try {
            $this->tripMigration->down();
            $this->fail('Destructive Trip rollback must reject.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('rollback is disabled', $exception->getMessage());
        }

        $this->assertSame([], $this->sql->getQueryLog());
        $this->assertNull($this->sql->table('trips')->find(1)->customer_id);
        $this->assertSame(1, $this->sql->table('trips')->count());
    }
}
