<?php

namespace Tests\Feature;

use EscobareLux\Core\Customers\ContactNormalizer;
use EscobareLux\Core\Customers\CustomerCandidateLookup;
use EscobareLux\Core\Customers\CustomerMatcher;
use EscobareLux\Core\Customers\MatchStatus;
use EscobareLux\Core\Models\Customer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use PDO;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\Support\BlockedDatabaseManager;
use Tests\Support\CustomerSqlTestCase;
use Tests\Support\MemoryOnlyDatabaseManager;

final class CustomerPersistenceTest extends CustomerSqlTestCase
{
    public function test_customers_can_exist_without_accounts_or_contacts(): void
    {
        $first = Customer::create(['name' => 'Synthetic guest']);
        $second = Customer::create(['name' => 'Another guest']);

        $this->assertSame(2, Customer::count());
        foreach ([$first->fresh(), $second->fresh()] as $customer) {
            $this->assertNull($customer->user_id);
            $this->assertNull($customer->email);
            $this->assertNull($customer->phone);
            $this->assertNull($customer->normalized_email);
            $this->assertNull($customer->normalized_phone);
            $this->assertSame('en', $customer->preferred_language);
        }
    }

    public function test_model_saves_raw_contacts_and_derives_keys_without_accepting_account_or_key_inputs(): void
    {
        $customer = Customer::create([
            'name' => 'Synthetic customer', 'email' => ' Alex.Example+VIP@EXAMPLE.TEST ',
            'phone' => ' +12135550123 ', 'user_id' => 987,
            'normalized_email' => 'forged@example.test', 'normalized_phone' => '+19999999999',
        ])->fresh();

        $this->assertSame(' Alex.Example+VIP@EXAMPLE.TEST ', $customer->email);
        $this->assertSame(' +12135550123 ', $customer->phone);
        $this->assertSame('alex.example+vip@example.test', $customer->normalized_email);
        $this->assertSame('+12135550123', $customer->normalized_phone);
        $this->assertNull($customer->user_id);
        $customer->forceFill(['normalized_email' => 'forged@example.test']);
        $customer->saveQuietly();
        $this->assertSame('alex.example+vip@example.test', $customer->fresh()->normalized_email);
    }

    public function test_changing_and_clearing_contacts_removes_prior_lookup_keys(): void
    {
        $lookup = $this->app->make(CustomerCandidateLookup::class);
        $customer = Customer::create(['name' => 'Synthetic', 'email' => 'old@example.test', 'phone' => '+12135550123']);
        $customer->update(['email' => ' NEW@EXAMPLE.TEST ', 'phone' => '+12135550124']);

        $this->assertSame([], iterator_to_array($lookup->findByContacts('old@example.test', '+12135550123')));
        $found = iterator_to_array($lookup->findByContacts('new@example.test', '+12135550124'));
        $this->assertCount(1, $found);
        $this->assertSame((string) $customer->id, $found[0]->id);

        $customer->update(['email' => " \t", 'phone' => '2135550123']);
        $this->assertNull($customer->fresh()->normalized_email);
        $this->assertNull($customer->fresh()->normalized_phone);
        $this->assertSame('2135550123', $customer->phone);
        $customer->fill(['email' => null, 'phone' => null])->saveQuietly();
        $this->assertNull($customer->fresh()->email);
        $this->assertNull($customer->fresh()->phone);
        $this->assertSame([], iterator_to_array($lookup->findByContacts('new@example.test', '+12135550124')));
    }

    public function test_optional_business_fields_and_provider_ids_do_not_assume_provider_uniqueness(): void
    {
        $fields = [
            'name' => 'Synthetic', 'preferred_language' => 'es', 'birthday' => '1990-05-20',
            'source' => 'admin', 'last_trip_at' => '2026-10-02 12:00:00',
            'moovs_customer_id' => 'synthetic-moovs', 'stripe_customer_id' => 'synthetic-stripe',
        ];
        $customer = Customer::create($fields)->fresh();
        Customer::create($fields);

        $this->assertSame('es', $customer->preferred_language);
        $this->assertSame('1990-05-20', $customer->birthday->toDateString());
        $this->assertSame('2026-10-02 12:00:00', $customer->last_trip_at->format('Y-m-d H:i:s'));
        $this->assertSame('admin', $customer->source);
        $this->assertSame(2, Customer::where('moovs_customer_id', 'synthetic-moovs')->count());
        $this->assertSame(2, Customer::where('stripe_customer_id', 'synthetic-stripe')->count());
    }

    public function test_nonexistent_account_is_rejected_by_the_database_foreign_key(): void
    {
        $this->expectException(QueryException::class);

        (new Customer(['name' => 'Synthetic']))->forceFill(['user_id' => 999])->save();
    }

    public function test_one_account_cannot_be_associated_with_two_customers(): void
    {
        $this->sql->table('users')->insert(['id' => 1]);
        (new Customer(['name' => 'First']))->forceFill(['user_id' => 1])->save();
        $this->expectException(QueryException::class);

        (new Customer(['name' => 'Second']))->forceFill(['user_id' => 1])->save();
    }

    public function test_deleting_account_fixture_retains_customer_and_nulls_the_association(): void
    {
        $this->sql->table('users')->insert(['id' => 1]);
        $customer = new Customer(['name' => 'Synthetic']);
        $customer->forceFill(['user_id' => 1])->save();
        $this->sql->table('users')->where('id', 1)->delete();

        $this->assertSame(1, Customer::count());
        $this->assertNull($customer->fresh()->user_id);
        $this->assertSame('Synthetic', $customer->fresh()->name);
    }

    public function test_shared_contacts_remain_distinct_and_all_candidates_are_returned(): void
    {
        foreach (range(1, 4) as $number) {
            Customer::create(['name' => 'Synthetic '.$number, 'email' => 'SHARED@EXAMPLE.TEST', 'phone' => '+12135550123']);
        }
        $lookup = $this->app->make(CustomerCandidateLookup::class);
        $found = iterator_to_array($lookup->findByContacts('shared@example.test', null));
        $result = (new CustomerMatcher($lookup))->match((new ContactNormalizer)->normalize('shared@example.test', '+12135550123'));

        $this->assertCount(4, $found);
        $this->assertCount(4, array_unique(array_map(fn ($candidate) => $candidate->id, $found)));
        $this->assertSame(MatchStatus::Ambiguous, $result->status);
        $this->assertNull($result->customerId);
        $this->assertSame(4, Customer::count());
    }

    public function test_crossed_contacts_match_both_rows_instead_of_filtering_one_or_combining_identities(): void
    {
        Customer::create(['name' => 'First', 'email' => 'first@example.test', 'phone' => '+12135550123']);
        Customer::create(['name' => 'Second', 'email' => 'second@example.test', 'phone' => '+12135550124']);
        $lookup = $this->app->make(CustomerCandidateLookup::class);
        $found = iterator_to_array($lookup->findByContacts('first@example.test', '+12135550124'));
        $result = (new CustomerMatcher($lookup))->match((new ContactNormalizer)->normalize('first@example.test', '+12135550124'));

        $this->assertCount(2, $found);
        $this->assertSame(MatchStatus::Ambiguous, $result->status);
        $this->assertNull($result->customerId);
        $this->assertSame(2, Customer::count());
    }

    public function test_phone_only_and_unique_sql_matches_use_string_identifiers(): void
    {
        $customer = Customer::create(['name' => 'Synthetic', 'email' => 'unique@example.test', 'phone' => '+12135550123']);
        $lookup = $this->app->make(CustomerCandidateLookup::class);
        $found = iterator_to_array($lookup->findByContacts(null, '+12135550123'));
        $result = (new CustomerMatcher($lookup))->match((new ContactNormalizer)->normalize('unique@example.test', '+12135550123'));

        $this->assertCount(1, $found);
        $this->assertSame((string) $customer->id, $found[0]->id);
        $this->assertSame(MatchStatus::Matched, $result->status);
        $this->assertSame((string) $customer->id, $result->customerId);
    }

    public function test_absent_lookup_contacts_execute_no_query_even_when_customers_exist(): void
    {
        Customer::create(['name' => 'Synthetic']);
        $this->sql->enableQueryLog();
        $this->sql->flushQueryLog();
        $found = iterator_to_array($this->app->make(CustomerCandidateLookup::class)->findByContacts(null, null));

        $this->assertSame([], $found);
        $this->assertSame([], $this->sql->getQueryLog());
    }

    public function test_contacts_have_nonunique_indexes_and_account_has_a_unique_index(): void
    {
        $indexes = $this->sql->getSchemaBuilder()->getIndexes('customers');
        foreach (['normalized_email', 'normalized_phone', 'moovs_customer_id', 'stripe_customer_id', 'user_id'] as $column) {
            $index = array_values(array_filter($indexes, fn ($index) => $index['columns'] === [$column]));
            $this->assertCount(1, $index);
            $this->assertSame($column === 'user_id', $index[0]['unique']);
        }
    }

    public function test_down_rejects_before_sql_and_retains_existing_fixture_data(): void
    {
        $customer = Customer::create(['name' => 'Synthetic']);
        $this->sql->enableQueryLog();
        $this->sql->flushQueryLog();
        try {
            $this->customerMigration->down();
            $this->fail('Destructive Customer rollback must reject.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('rollback is disabled', $exception->getMessage());
        }

        $this->assertSame([], $this->sql->getQueryLog());
        $this->assertSame($customer->name, $customer->fresh()->name);
    }

    public static function prohibitedConnections(): array
    {
        return [[null], ['mysql'], ['unknown'], ['sqlite'], [MemoryOnlyDatabaseManager::NAME.'::read']];
    }

    #[DataProvider('prohibitedConnections')]
    public function test_memory_manager_rejects_default_and_any_other_name(?string $name): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('connectors are disabled');

        DB::connection($name);
    }

    public static function prohibitedEscapes(): array
    {
        return [['build'], ['connectUsing'], ['reconnect'], ['db.connection'], ['model_mysql'], ['pdo_reconnect']];
    }

    #[DataProvider('prohibitedEscapes')]
    public function test_on_demand_or_reconnection_paths_cannot_escape_memory_only_policy(string $method): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('connectors are disabled');

        match ($method) {
            'build' => DB::build(['driver' => 'mysql', 'database' => 'prohibited']),
            'connectUsing' => DB::connectUsing(MemoryOnlyDatabaseManager::NAME, ['driver' => 'mysql']),
            'reconnect' => DB::reconnect(MemoryOnlyDatabaseManager::NAME),
            'db.connection' => $this->app->make('db.connection'),
            'model_mysql' => Customer::on('mysql')->first(),
            'pdo_reconnect' => $this->sql->reconnect(),
        };
    }

    public function test_fixture_database_has_no_file_and_enforces_foreign_keys(): void
    {
        $this->assertSame('sqlite', $this->sql->getPdo()->getAttribute(PDO::ATTR_DRIVER_NAME));
        $this->assertSame('', $this->sql->select('PRAGMA database_list')[0]->file);
        $this->assertSame(1, (int) $this->sql->getPdo()->query('PRAGMA foreign_keys')->fetchColumn());
        $this->assertSame('mysql', config('database.default'));
        $this->assertSame([MemoryOnlyDatabaseManager::NAME], array_keys($this->memoryManager->getConnections()));
        $this->assertSame(['customers', 'users'], array_column($this->sql->getSchemaBuilder()->getTables(), 'name'));
        Http::assertNothingSent();
    }

    public function test_cleanup_restores_model_state_and_a_new_foundation_boot_stays_blocked(): void
    {
        Customer::create(['name' => 'Before refresh', 'email' => 'FIRST@EXAMPLE.TEST']);
        $this->restoreBlockedDatabase();
        $this->assertSame($this->app['db'], Model::getConnectionResolver());
        $this->assertSame($this->app['events'], Model::getEventDispatcher());
        $this->refreshApplication();
        $this->assertInstanceOf(BlockedDatabaseManager::class, $this->app['db']);
        $this->assertSame(0, $this->app['db']->attempts);
        $this->assertNull(config('core.connection'));
        $this->get('/up')->assertOk();
        Http::assertNothingSent();

        $this->installMemoryFixtures();
        $customer = Customer::create(['name' => 'After refresh', 'email' => 'SECOND@EXAMPLE.TEST'])->fresh();
        $this->assertSame('second@example.test', $customer->normalized_email);
        $this->assertSame(1, Customer::count());
    }
}
