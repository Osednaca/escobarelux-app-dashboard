<?php

namespace Tests\Feature;

use App\Domain\Admin\Read\OverviewReadService;
use App\Domain\Admin\Read\ReadFilters;
use Carbon\CarbonImmutable;
use EscobareLux\Core\Models\Customer;
use Illuminate\Support\Facades\Http;
use Tests\Support\AdminReadSqlTestCase;

final class AdminOverviewReadTest extends AdminReadSqlTestCase
{
    private mixed $previousTime;

    protected function setUp(): void
    {
        parent::setUp();
        $this->previousTime = CarbonImmutable::getTestNow();
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-10-21 06:30:00', 'UTC'));
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow($this->previousTime);
        parent::tearDown();
    }

    public function test_empty_real_period_uses_los_angeles_calendar_defaults_and_no_fake_metrics(): void
    {
        $this->sql->enableQueryLog();
        $data = $this->app->make(OverviewReadService::class)->read(ReadFilters::trips([]));

        $this->assertSame('overview', $data['kind']);
        $this->assertSame('2026-09-21', $data['filters']['from']);
        $this->assertSame('2026-10-20', $data['filters']['to']);
        $this->assertSame(['tripCount' => 0, 'customerCount' => 0, 'unlinkedTripCount' => 0,
            'completedTripCount' => 0, 'recordedTotalMinor' => 0, 'currency' => 'USD'], $data['summary']);
        $this->assertSame([], $data['statuses']);
        $this->assertSame([], $data['recentTrips']);
        $this->assertSame([], $data['upcomingTrips']);
        $this->assertOnlySelects();
        Http::assertNothingSent();
    }

    public function test_period_aggregates_use_exact_recorded_amounts_linkage_and_operational_completion(): void
    {
        $customer = Customer::create(['name' => 'Linked current identity']);
        Customer::create(['name' => 'Identity without a period trip']);
        $this->insertTrip(['date' => '2026-10-20', 'current_status' => 'scheduled', 'total_amount' => '10.01']);
        $this->insertTrip(['date' => '2026-09-21', 'current_status' => 'on_my_way', 'total_amount' => '0.20', 'customer_id' => $customer->id]);
        $this->insertTrip(['date' => '2026-10-15', 'current_status' => 'trip_complete', 'total_amount' => '3.10', 'customer_id' => $customer->id]);
        $this->insertTrip(['date' => '2026-10-15', 'current_status' => 'document_uploaded', 'total_amount' => '0.05']);
        $this->insertTrip(['date' => '2026-09-20', 'total_amount' => '700.00']);
        $this->insertTrip(['date' => '2026-10-21', 'current_status' => 'scheduled', 'total_amount' => '800.00']);
        $before = $this->rows();
        $this->sql->enableQueryLog();
        $data = $this->app->make(OverviewReadService::class)->read(ReadFilters::trips([]));

        $this->assertSame(['tripCount' => 4, 'customerCount' => 2, 'unlinkedTripCount' => 2,
            'completedTripCount' => 2, 'recordedTotalMinor' => 1336, 'currency' => 'USD'], $data['summary']);
        $this->assertSame(4, array_sum(array_column($data['statuses'], 'count')));
        $this->assertCount(4, $data['recentTrips']);
        $this->assertSame('2026-10-20', $data['recentTrips'][0]['serviceDate']);
        $this->assertSame('2026-10-21', $data['upcomingTrips'][1]['serviceDate']);
        $this->assertOnlySelects();
        $this->assertSame($before, $this->rows());
    }

    public function test_future_feed_is_bounded_after_database_status_filter_and_ignores_retrospective_range(): void
    {
        foreach (range(1, 30) as $index) {
            $this->insertTrip(['date' => '2026-10-21', 'current_status' => $index % 2 ? 'trip_complete' : 'document_uploaded']);
        }
        $expected = [];
        foreach (range(1, 7) as $index) {
            $expected[] = (string) $this->insertTrip(['date' => '2026-10-22', 'current_status' => 'scheduled']);
        }
        $data = $this->app->make(OverviewReadService::class)->read(ReadFilters::trips(['from' => '2026-09-01', 'to' => '2026-09-30']));

        $this->assertSame(0, $data['summary']['tripCount']);
        $this->assertSame(array_slice($expected, 0, 5), array_column($data['upcomingTrips'], 'id'));
        $this->assertSame([], $data['recentTrips']);
        foreach ($data['upcomingTrips'] as $trip) {
            $this->assertSame('Programado', $trip['statusLabel']);
            $this->assertNull($trip['scheduledAt']);
        }
    }

    public function test_recent_feed_and_counts_share_grouped_search_source_and_status_filters(): void
    {
        foreach (range(1, 7) as $index) {
            $this->insertTrip(['date' => '2026-10-10', 'client_name' => 'Selected contact', 'created_via' => 'mobile_app', 'current_status' => 'scheduled']);
        }
        $this->insertTrip(['date' => '2026-10-10', 'client_name' => 'Selected contact', 'created_via' => 'driver', 'current_status' => 'scheduled']);
        $data = $this->app->make(OverviewReadService::class)->read(ReadFilters::trips(['q' => 'Selected', 'source' => 'mobile_app', 'status' => 'scheduled']));

        $this->assertSame(7, $data['summary']['tripCount']);
        $this->assertCount(5, $data['recentTrips']);
        $this->assertSame(['8', '7', '6', '5', '4'], array_column($data['recentTrips'], 'id'));
        $this->assertSame([['value' => 'scheduled', 'label' => 'Programado', 'count' => 7]], $data['statuses']);
    }

    private function rows(): array
    {
        return $this->sql->table('trips')->orderBy('id')->get()->map(fn ($row) => (array) $row)->all();
    }
}
