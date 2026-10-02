<?php

namespace Tests\Feature;

use Carbon\CarbonImmutable;
use EscobareLux\Core\Models\Customer;
use EscobareLux\Core\Trips\DeleteAccountRetainingTrips;
use EscobareLux\Core\Trips\DriverPercentageResolver;
use EscobareLux\Core\Trips\DriverRetentionSchema;
use Illuminate\Database\Schema\Blueprint;
use RuntimeException;
use Tests\Support\RetentionSqlTestCase;
use Tests\Support\SyntheticDriverAccount;

final class DriverRetentionTest extends RetentionSqlTestCase
{
    public function test_retention_definition_changes_only_driver_constraint_and_adds_empty_capture_columns(): void
    {
        $before = (array) $this->sql->table('trips')->find(1);
        $columns = $this->sql->getSchemaBuilder()->getColumns('trips');
        $indexes = $this->sql->getSchemaBuilder()->getIndexes('trips');
        $this->retentionMigration->up();
        (new DriverRetentionSchema)->assertReady($this->sql);
        $after = (array) $this->sql->table('trips')->find(1);

        foreach ($before as $name => $value) {
            $this->assertSame($value, $after[$name]);
        }
        $afterColumns = $this->sql->getSchemaBuilder()->getColumns('trips');
        foreach ($columns as $column) {
            $afterColumn = array_values(array_filter($afterColumns, fn ($item) => $item['name'] === $column['name']))[0];
            if ($column['name'] === 'user_id') {
                $column['nullable'] = true;
            }
            $this->assertSame($column, $afterColumn);
        }
        $this->assertSame($indexes, $this->sql->getSchemaBuilder()->getIndexes('trips'));
        $this->assertNull($after['driver_profit_percentage_at_deletion']);
        $this->assertNull($after['driver_deleted_at']);
    }

    public function test_deletion_captures_fresh_percentage_for_every_source_retaining_snapshots_children_and_counters(): void
    {
        $this->retentionMigration->up();
        $customer = Customer::create(['name' => 'Synthetic customer']);
        $row = (array) $this->sql->table('trips')->find(1);
        unset($row['id']);
        foreach (['admin', 'driver', 'mobile_app', 'moovs', 'api', 'whatsapp'] as $source) {
            // whatsapp is solely a synthetic stored-source retention case, not an integration.
            $row['created_via'] = $source;
            $row['customer_id'] = $source === 'mobile_app' ? $customer->id : null;
            $this->sql->table('trips')->insert($row);
        }
        $this->sql->table('users')->insert(['id' => 2, 'profit_percentage' => 60]);
        $row['user_id'] = 2;
        $this->sql->table('trips')->insert($row);
        $before = $this->sql->table('trips')->orderBy('id')->get()->map(fn ($trip) => (array) $trip)->all();
        $account = SyntheticDriverAccount::findOrFail(1);
        $this->assertSame(50, $account->profit_percentage);
        $this->sql->table('users')->where('id', 1)->update(['profit_percentage' => 200]);
        $events = [];
        SyntheticDriverAccount::deleting(function ($user) use (&$events) {
            $events[] = ['deleting', $user->profit_percentage];
        });
        SyntheticDriverAccount::deleted(function () use (&$events) {
            $events[] = ['deleted'];
        });
        CarbonImmutable::setTestNow('2026-10-02 12:00:00 UTC');
        try {
            $this->app->make(DeleteAccountRetainingTrips::class)->delete($account);
        } finally {
            CarbonImmutable::setTestNow();
        }

        $this->assertSame([['deleting', 200], ['deleted']], $events);
        $this->assertNull(SyntheticDriverAccount::find(1));
        $this->assertCount(8, $this->sql->table('trips')->get());
        foreach ($before as $historic) {
            $after = (array) $this->sql->table('trips')->find($historic['id']);
            if ($historic['user_id'] === 1) {
                $this->assertNull($after['user_id']);
                $this->assertNull($after['created_by_user_id']);
                $this->assertSame(200.0, (new DriverPercentageResolver)->resolve(false, null, $after['driver_profit_percentage_at_deletion'], $after['driver_deleted_at'])->percentage);
                $this->assertSame('2026-10-02 12:00:00', $after['driver_deleted_at']);
                foreach (['user_id', 'created_by_user_id', 'driver_profit_percentage_at_deletion', 'driver_deleted_at'] as $key) {
                    unset($historic[$key], $after[$key]);
                }
                $this->assertSame($historic, $after);
            } else {
                $historic['created_by_user_id'] = null;
                $this->assertSame($historic, $after);
            }
        }
        $event = $this->sql->table('trip_status_events')->first();
        $this->assertSame(1, $event->trip_id);
        $this->assertNull($event->user_id);
        $this->assertSame('trip_complete', $event->status);
        $this->assertSame('synthetic-attachment', $this->sql->table('trip_attachments')->first()->path);
        $this->assertSame(30, $this->sql->table('trip_number_sequences')->first()->counter);
    }

    public function test_null_current_percentage_captures_valid_zero_instead_of_old_trip_backfill(): void
    {
        $this->retentionMigration->up();
        $this->sql->table('users')->where('id', 1)->update(['profit_percentage' => null]);
        $this->app->make(DeleteAccountRetainingTrips::class)->delete(SyntheticDriverAccount::findOrFail(1));
        $trip = $this->sql->table('trips')->find(1);
        $result = (new DriverPercentageResolver)->resolve(false, null, $trip->driver_profit_percentage_at_deletion, $trip->driver_deleted_at);

        $this->assertSame(0.0, $result->percentage);
        $this->assertSame(33, $trip->profit_percentage);
        $this->assertNotNull($trip->driver_deleted_at);
    }

    public function test_raw_sql_account_deletion_retains_history_but_earnings_remain_unknown_without_capture(): void
    {
        $this->retentionMigration->up();
        $this->sql->table('users')->where('id', 1)->delete();
        $trip = $this->sql->table('trips')->find(1);

        $this->assertNull($trip->user_id);
        $this->assertSame(33, $trip->profit_percentage);
        $this->assertNull($trip->driver_profit_percentage_at_deletion);
        $this->assertNull($trip->driver_deleted_at);
        $this->assertFalse((new DriverPercentageResolver)->resolve(false, null, $trip->driver_profit_percentage_at_deletion, $trip->driver_deleted_at)->isKnown());
        $this->assertSame(1, $this->sql->table('trip_status_events')->count());
        $this->assertSame(1, $this->sql->table('trip_attachments')->count());
    }

    public function test_service_rejects_old_cascade_schema_before_capture_or_delete(): void
    {
        try {
            $this->app->make(DeleteAccountRetainingTrips::class)->delete(SyntheticDriverAccount::findOrFail(1));
            $this->fail('Legacy cascade schema must not allow account deletion.');
        } catch (RuntimeException) {
            $this->assertNotNull(SyntheticDriverAccount::find(1));
            $this->assertSame(1, $this->sql->table('trips')->count());
            $this->assertFalse($this->sql->getSchemaBuilder()->hasColumn('trips', 'driver_deleted_at'));
        }
    }

    public function test_deleting_event_failure_rolls_back_capture_and_account_deletion(): void
    {
        $this->retentionMigration->up();
        SyntheticDriverAccount::deleting(fn () => throw new RuntimeException('Synthetic deletion failure'));
        try {
            $this->app->make(DeleteAccountRetainingTrips::class)->delete(SyntheticDriverAccount::findOrFail(1));
            $this->fail('Synthetic deletion failure must roll back.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Synthetic deletion failure', $exception->getMessage());
        }
        $trip = $this->sql->table('trips')->find(1);
        $this->assertNotNull(SyntheticDriverAccount::find(1));
        $this->assertSame(1, $trip->user_id);
        $this->assertNull($trip->driver_deleted_at);
        $this->assertNull($trip->driver_profit_percentage_at_deletion);
    }

    public function test_cancelled_model_delete_rolls_back_capture(): void
    {
        $this->retentionMigration->up();
        SyntheticDriverAccount::deleting(fn () => false);
        try {
            $this->app->make(DeleteAccountRetainingTrips::class)->delete(SyntheticDriverAccount::findOrFail(1));
            $this->fail('Cancelled deletion must roll back.');
        } catch (RuntimeException) {
            $this->assertNotNull(SyntheticDriverAccount::find(1));
            $this->assertNull($this->sql->table('trips')->find(1)->driver_deleted_at);
        }
    }

    public function test_deleted_event_failure_restores_account_links_children_and_capture_after_actual_delete(): void
    {
        $this->retentionMigration->up();
        SyntheticDriverAccount::deleted(fn () => throw new RuntimeException('Synthetic post-delete failure'));
        try {
            $this->app->make(DeleteAccountRetainingTrips::class)->delete(SyntheticDriverAccount::findOrFail(1));
            $this->fail('Post-delete failure must roll back actual account deletion.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Synthetic post-delete failure', $exception->getMessage());
        }
        $trip = $this->sql->table('trips')->find(1);
        $this->assertNotNull(SyntheticDriverAccount::find(1));
        $this->assertSame(1, $trip->user_id);
        $this->assertSame(1, $trip->created_by_user_id);
        $this->assertNull($trip->driver_deleted_at);
        $this->assertNull($trip->driver_profit_percentage_at_deletion);
        $this->assertSame(1, $this->sql->table('trip_status_events')->first()->user_id);
    }

    public function test_child_user_cascade_makes_deletion_fail_closed(): void
    {
        $this->retentionMigration->up();
        $this->sql->getSchemaBuilder()->table('trip_attachments', fn (Blueprint $table) => $table->foreignId('owner_id')->nullable()->constrained('users')->cascadeOnDelete());
        $this->sql->table('trip_attachments')->update(['owner_id' => 1]);
        try {
            $this->app->make(DeleteAccountRetainingTrips::class)->delete(SyntheticDriverAccount::findOrFail(1));
            $this->fail('User cascade must not remove Trip history.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('User cascade is unsafe', $exception->getMessage());
        }
        $this->assertNotNull(SyntheticDriverAccount::find(1));
        $this->assertSame(1, $this->sql->table('trip_attachments')->count());
        $this->assertNull($this->sql->table('trips')->find(1)->driver_deleted_at);
    }

    public function test_definition_refuses_unexpected_driver_delete_action_before_altering_schema(): void
    {
        $this->sql->getSchemaBuilder()->table('trips', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->foreign('user_id')->references('id')->on('users')->restrictOnDelete();
        });
        $this->sql->enableQueryLog();
        $this->sql->flushQueryLog();
        try {
            $this->retentionMigration->up();
            $this->fail('Unrecognized driver FK must reject.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('foreign key differs', $exception->getMessage());
        }
        foreach ($this->sql->getQueryLog() as $query) {
            $this->assertDoesNotMatchRegularExpression('/^\s*(alter|create|drop|update|delete|insert)\b/i', $query['query']);
        }
        $this->assertFalse($this->sql->getSchemaBuilder()->hasColumn('trips', 'driver_deleted_at'));
    }

    public function test_definition_refuses_unexpected_nullable_driver_before_any_transition(): void
    {
        $this->sql->getSchemaBuilder()->table('trips', fn (Blueprint $table) => $table->unsignedBigInteger('user_id')->nullable()->change());
        $this->sql->enableQueryLog();
        $this->sql->flushQueryLog();
        try {
            $this->retentionMigration->up();
            $this->fail('Drifted schema must reject.');
        } catch (RuntimeException) {
            $this->assertFalse($this->sql->getSchemaBuilder()->hasColumn('trips', 'driver_deleted_at'));
            foreach ($this->sql->getQueryLog() as $query) {
                $this->assertDoesNotMatchRegularExpression('/^\s*(alter|create|drop|update|delete|insert)\b/i', $query['query']);
            }
        }
    }

    public function test_down_refuses_before_sql_retaining_capture_and_foreign_key(): void
    {
        $this->retentionMigration->up();
        $this->sql->enableQueryLog();
        $this->sql->flushQueryLog();
        try {
            $this->retentionMigration->down();
            $this->fail('Destructive retention rollback must reject.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('rollback is disabled', $exception->getMessage());
        }
        $this->assertSame([], $this->sql->getQueryLog());
        (new DriverRetentionSchema)->assertReady($this->sql);
    }
}
