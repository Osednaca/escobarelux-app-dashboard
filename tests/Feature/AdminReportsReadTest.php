<?php

namespace Tests\Feature;

use App\Domain\Admin\Read\ReadFilters;
use App\Domain\Admin\Read\ReportsReadService;
use EscobareLux\Core\Models\Customer;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Tests\Support\AdminReadSqlTestCase;

final class AdminReportsReadTest extends AdminReadSqlTestCase
{
    public function test_amounts_report_groups_recorded_snapshots_exactly_without_fake_settlement(): void
    {
        $this->insertTrip(['date' => '2026-10-20', 'payment_status' => 'Pending', 'total_amount' => '0.10']);
        $this->insertTrip(['date' => '2026-10-20', 'payment_status' => 'Pending', 'total_amount' => '0.20']);
        $this->insertTrip(['date' => '2026-10-20', 'payment_status' => 'Unpaid', 'total_amount' => '12.34']);
        $this->insertTrip(['date' => '2026-10-20', 'payment_status' => 'Legacy manual state', 'total_amount' => '-0.05']);
        $before = $this->rows();
        $this->sql->enableQueryLog();
        $filters = ReadFilters::trips(['from' => '2026-10-20', 'to' => '2026-10-20']);
        $data = $this->app->make(ReportsReadService::class)->read('amounts', $filters);

        $this->assertSame('reports', $data['kind']);
        $this->assertSame('amounts', $data['report']);
        $this->assertSame('amounts', $data['result']['kind']);
        $this->assertSame('USD', $data['result']['currency']);
        $this->assertSame([
            ['paymentStatus' => 'Legacy manual state', 'tripCount' => 1, 'recordedTotalMinor' => -5],
            ['paymentStatus' => 'Pending', 'tripCount' => 2, 'recordedTotalMinor' => 30],
            ['paymentStatus' => 'Unpaid', 'tripCount' => 1, 'recordedTotalMinor' => 1234],
        ], $data['result']['items']);
        $this->assertSame($filters->toArray(), $data['result']['filters']);
        $this->assertOnlySelects();
        $this->assertSame($before, $this->rows());
        Http::assertNothingSent();
    }

    public function test_trips_report_reuses_the_exact_filtered_paginated_projection(): void
    {
        $this->insertTrip(['date' => '2026-10-20', 'current_status' => 'scheduled', 'client_name' => 'Selected snapshot']);
        $filters = ReadFilters::trips(['q' => 'Selected', 'source' => 'dispatch']);
        $result = $this->app->make(ReportsReadService::class)->read('trips', $filters)['result'];

        $this->assertSame('trips', $result['kind']);
        $this->assertSame(1, $result['pagination']['total']);
        $this->assertSame('Selected snapshot', $result['items'][0]['clientName']);
        $this->assertSame('Programado', $result['items'][0]['statusLabel']);
        $this->assertSame($filters->toArray(), $result['filters']);
    }

    public function test_customers_report_is_explicitly_lifetime_without_hidden_contact_linking_or_date_filter(): void
    {
        $customer = Customer::create(['name' => 'Current profile']);
        $this->sql->table('trips')->where('id', 1)->update(['customer_id' => $customer->id]);
        $filters = ReadFilters::trips(['q' => 'Current', 'from' => '2026-01-01', 'to' => '2026-01-02', 'source' => 'mobile_app']);
        $result = $this->app->make(ReportsReadService::class)->read('customers', $filters)['result'];

        $this->assertSame('customers', $result['kind']);
        $this->assertSame(1, $result['items'][0]['tripCount']);
        $this->assertSame(22025, $result['items'][0]['recordedTotalMinor']);
        $this->assertSame(['q' => 'Current', 'from' => null, 'to' => null, 'status' => null, 'source' => null], $result['filters']);
    }

    public function test_absent_period_records_return_empty_report_without_fixture_fallback(): void
    {
        $filters = ReadFilters::trips(['from' => '2026-01-01', 'to' => '2026-01-02']);
        $result = $this->app->make(ReportsReadService::class)->read('amounts', $filters)['result'];

        $this->assertSame([], $result['items']);
    }

    public function test_unimplemented_report_is_rejected_before_a_database_request(): void
    {
        $this->sql->enableQueryLog();
        try {
            $this->app->make(ReportsReadService::class)->read('memberships', ReadFilters::trips([]));
            $this->fail('Unavailable report was accepted.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('report', $exception->errors());
            $this->assertSame([], $this->sql->getQueryLog());
        }
    }

    private function rows(): array
    {
        return $this->sql->table('trips')->orderBy('id')->get()->map(fn ($row) => (array) $row)->all();
    }
}
