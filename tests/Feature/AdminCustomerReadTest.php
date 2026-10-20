<?php

namespace Tests\Feature;

use App\Domain\Admin\Read\CustomerReadService;
use App\Domain\Admin\Read\ReadFilters;
use EscobareLux\Core\Models\Customer;
use Illuminate\Support\Facades\Http;
use Tests\Support\AdminReadSqlTestCase;

final class AdminCustomerReadTest extends AdminReadSqlTestCase
{
    public function test_empty_customer_table_does_not_infer_identities_from_trip_snapshots(): void
    {
        $this->sql->enableQueryLog();
        $data = (new CustomerReadService)->page(ReadFilters::customers([]));

        $this->assertSame('customers', $data['kind']);
        $this->assertSame([], $data['items']);
        $this->assertSame(['page' => 1, 'perPage' => 25, 'total' => 0, 'lastPage' => 1], $data['pagination']);
        $this->assertOnlySelects();
        $this->assertSame(1, $this->sql->table('trips')->count());
        $this->assertSame(0, Customer::count());
        Http::assertNothingSent();
    }

    public function test_projections_aggregate_only_explicit_customer_links_and_preserve_all_source_rows(): void
    {
        $customer = Customer::create(['name' => 'Current synthetic profile', 'email' => 'shared@example.test', 'phone' => '+12135550123']);
        $other = Customer::create(['name' => 'Other profile', 'email' => 'shared@example.test', 'phone' => '+12135550123']);
        $this->sql->table('customers')->where('id', $customer->id)->update(['user_id' => 1, 'last_trip_at' => '2026-11-01 18:00:00']);
        $this->insertTrip(['customer_id' => $customer->id, 'total_amount' => '0.10', 'date' => '2026-11-01']);
        $this->insertTrip(['customer_id' => $customer->id, 'total_amount' => '0.20', 'date' => '2026-11-03']);
        $this->insertTrip(['client_email' => 'shared@example.test', 'total_amount' => '99.99']);
        $before = $this->sourceRows();
        $this->sql->enableQueryLog();

        $reader = new CustomerReadService;
        $item = $reader->find((string) $customer->id);
        $this->assertSame((string) $customer->id, $item['id']);
        $this->assertSame('Current synthetic profile', $item['name']);
        $this->assertTrue($item['hasAccount']);
        $this->assertSame(2, $item['tripCount']);
        $this->assertSame(30, $item['recordedTotalMinor']);
        $this->assertSame('2026-11-03', $item['lastServiceDate']);
        $this->assertSame('2026-11-01T18:00:00Z', $item['lastTripAt']);
        $this->assertSame(0, $reader->find((string) $other->id)['tripCount']);
        $this->assertSame(0, $reader->find((string) $other->id)['recordedTotalMinor']);
        $this->assertNull($reader->find((string) $other->id)['lastTripAt']);
        $this->assertSame(['id', 'name', 'email', 'phone', 'preferredLanguage', 'source', 'hasAccount',
            'lastTripAt', 'tripCount', 'recordedTotalMinor', 'lastServiceDate'], array_keys($item));
        $this->assertOnlySelects();
        $this->assertSame($before, $this->sourceRows());
        Http::assertNothingSent();
    }

    public function test_search_is_bounded_and_parameterized_for_name_email_and_phone(): void
    {
        Customer::create(['name' => 'Alpha customer', 'email' => 'alpha@example.test', 'phone' => '+12135550123']);
        Customer::create(['name' => 'Beta customer', 'email' => 'beta@example.test']);
        $reader = new CustomerReadService;
        foreach ([' Alpha ', 'alpha@example.test', '5550123'] as $search) {
            $data = $reader->page(ReadFilters::customers(['q' => $search]));
            $this->assertSame('Alpha customer', $data['items'][0]['name']);
            $this->assertSame(1, $data['pagination']['total']);
            $this->assertSame(trim($search), $data['filters']['q']);
        }
        $this->assertSame([], $reader->page(ReadFilters::customers(['q' => "' OR 1=1 --"]))['items']);
    }

    public function test_server_pagination_has_stable_name_id_order_and_a_real_total(): void
    {
        foreach (range(1, 27) as $index) {
            Customer::create(['name' => 'Same name']);
        }
        $data = (new CustomerReadService)->page(ReadFilters::customers(['page' => '2', 'per_page' => '25']));

        $this->assertSame(['26', '27'], array_column($data['items'], 'id'));
        $this->assertSame(['page' => 2, 'perPage' => 25, 'total' => 27, 'lastPage' => 2], $data['pagination']);
        $this->assertSame(['q' => '', 'from' => null, 'to' => null, 'status' => null, 'source' => null], $data['filters']);
    }

    public function test_invalid_ids_do_not_query_and_nonexistent_id_is_null(): void
    {
        $reader = new CustomerReadService;
        $this->sql->enableQueryLog();
        foreach (['0', '01', '1 OR 1=1', '-1', str_repeat('1', 21)] as $id) {
            $this->assertNull($reader->find($id));
        }
        $this->assertSame([], $this->sql->getQueryLog());
        $this->assertNull($reader->find('999'));
        $this->assertOnlySelects();
    }

    private function sourceRows(): array
    {
        $snapshot = [];
        foreach (['users', 'customers', 'trips', 'trip_status_events', 'trip_attachments', 'trip_number_sequences'] as $table) {
            $snapshot[$table] = $this->sql->table($table)->orderBy('id')->get()->map(fn ($row) => (array) $row)->all();
        }

        return $snapshot;
    }
}
