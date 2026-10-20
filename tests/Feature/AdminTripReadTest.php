<?php

namespace Tests\Feature;

use App\Domain\Admin\Read\ReadFilters;
use App\Domain\Admin\Read\TripReadService;
use App\Domain\Admin\Read\TripStatusLabels;
use EscobareLux\Core\Models\Customer;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\AdminReadSqlTestCase;

final class AdminTripReadTest extends AdminReadSqlTestCase
{
    public function test_trip_projection_preserves_snapshots_raw_states_money_and_ambiguous_local_schedule(): void
    {
        $customer = Customer::create(['name' => 'New current profile', 'email' => 'new@example.test']);
        $this->sql->table('trips')->where('id', 1)->update(['customer_id' => $customer->id,
            'client_email' => 'historic@example.test', 'user_id' => null,
            'pickup_address' => 'Historic pickup', 'dropoff_address' => 'Historic destination',
            'trip_type' => 'LAX Pickup', 'metadata' => '{"secret":"do-not-serialize"}']);
        $before = (array) $this->sql->table('trips')->find(1);
        $this->sql->enableQueryLog();
        $trip = (new TripReadService)->find('1');

        $this->assertSame('1', $trip['id']);
        $this->assertSame('DSP-1500', $trip['tripNumber']);
        $this->assertSame((string) $customer->id, $trip['customerId']);
        $this->assertSame('Historic synthetic customer', $trip['clientName']);
        $this->assertSame('historic@example.test', $trip['clientEmail']);
        $this->assertSame('dispatch', $trip['source']);
        $this->assertSame('document_uploaded', $trip['currentStatus']);
        $this->assertSame('Documento cargado', $trip['statusLabel']);
        $this->assertSame('accepted', $trip['assignmentStatus']);
        $this->assertSame('Paid', $trip['paymentStatus']);
        $this->assertSame('Historic method', $trip['paymentMethod']);
        $this->assertSame(20025, $trip['baseFareMinor']);
        $this->assertSame(2000, $trip['tipMinor']);
        $this->assertSame(22025, $trip['totalMinor']);
        $this->assertSame('2026-11-01', $trip['serviceDate']);
        $this->assertSame('01:30', $trip['pickupTime']);
        $this->assertNull($trip['dropoffTime']);
        $this->assertNull($trip['scheduledAt']);
        $this->assertNull($trip['endedAt']);
        $this->assertNull($trip['moovsReservationId']);
        foreach (['user_id', 'metadata', 'notes', 'driver_notes', 'payment_link_url', 'stripe_payment_link_id',
            'stripe_checkout_session_id', 'completion_document_path', 'driver_profit_percentage_at_deletion'] as $private) {
            $this->assertArrayNotHasKey($private, $trip);
        }
        $this->assertOnlySelects();
        $this->assertSame($before, (array) $this->sql->table('trips')->find(1));
        Http::assertNothingSent();
    }

    public function test_server_filters_use_local_service_date_raw_source_and_grouped_search(): void
    {
        $match = $this->insertTrip(['date' => '2026-11-01', 'pickup_time' => '01:45:00', 'client_name' => 'Target snapshot',
            'current_status' => 'scheduled', 'created_via' => 'dispatch', 'scheduled_at' => '2026-11-02 07:00:00']);
        $this->insertTrip(['date' => '2026-11-02', 'client_name' => 'Target snapshot', 'current_status' => 'scheduled']);
        $this->insertTrip(['date' => '2026-11-01', 'client_name' => 'Target snapshot', 'current_status' => 'scheduled', 'created_via' => 'driver']);
        $filters = ReadFilters::trips(['q' => 'Target', 'from' => '2026-11-01', 'to' => '2026-11-01',
            'status' => 'scheduled', 'source' => 'dispatch']);
        $data = (new TripReadService)->page($filters);

        $this->assertSame([(string) $match], array_column($data['items'], 'id'));
        $this->assertSame('Programado', $data['items'][0]['statusLabel']);
        $this->assertSame('2026-11-02T07:00:00Z', $data['items'][0]['scheduledAt']);
        $this->assertSame('2026-11-01', $data['items'][0]['serviceDate']);
        $this->assertSame($filters->toArray(), $data['filters']);
        $this->assertSame([], (new TripReadService)->page(ReadFilters::trips(['q' => "' OR 1=1 --"]))['items']);
    }

    public function test_pagination_uses_stable_latest_service_time_and_id_order(): void
    {
        foreach (range(1, 27) as $index) {
            $this->insertTrip(['date' => '2026-11-01', 'pickup_time' => '02:00:00', 'trip_number' => 'DUPLICATE-SNAPSHOT']);
        }
        $data = (new TripReadService)->page(ReadFilters::trips(['page' => 2]));

        $this->assertSame(['3', '2', '1'], array_column($data['items'], 'id'));
        $this->assertSame(['page' => 2, 'perPage' => 25, 'total' => 28, 'lastPage' => 2], $data['pagination']);
        $this->assertSame('trips', $data['kind']);
    }

    public function test_nullable_links_unknown_stored_values_and_absent_ids_are_honest(): void
    {
        $id = $this->insertTrip(['created_via' => 'legacy-import', 'current_status' => 'legacy-unknown',
            'payment_status' => 'Historic settlement', 'moovs_reservation_id' => 'existing-provider-reference']);
        $reader = new TripReadService;
        $row = $reader->find((string) $id);

        $this->assertNull($row['customerId']);
        $this->assertSame('legacy-import', $row['source']);
        $this->assertSame('legacy-unknown', $row['currentStatus']);
        $this->assertSame('Estado desconocido', $row['statusLabel']);
        $this->assertSame('Historic settlement', $row['paymentStatus']);
        $this->assertSame('existing-provider-reference', $row['moovsReservationId']);
        $this->assertNull($reader->find('999'));
        $this->sql->flushQueryLog();
        $this->sql->enableQueryLog();
        $this->assertNull($reader->find('0 OR 1=1'));
        $this->assertSame([], $this->sql->getQueryLog());
        Http::assertNothingSent();
    }

    public static function invalidTripFilters(): array
    {
        return [[['status' => 'confirmed']], [['source' => 'untrusted']], [['from' => '2026-10-01']],
            [['to' => '2026-10-31']], [['from' => '2026-02-30', 'to' => '2026-03-01']],
            [['from' => '2026-11-01', 'to' => '2026-10-01']],
            [['from' => '2025-01-01', 'to' => '2026-01-03']]];
    }

    #[DataProvider('invalidTripFilters')]
    public function test_invalid_trip_filters_are_rejected_before_any_read_query(array $input): void
    {
        $this->sql->enableQueryLog();
        try {
            ReadFilters::trips($input);
            $this->fail('Invalid Trip filters were accepted.');
        } catch (ValidationException) {
            $this->assertSame([], $this->sql->getQueryLog());
        }
    }

    public function test_all_operational_labels_keep_scheduled_distinct_from_reservation_confirmation(): void
    {
        $this->assertSame(['scheduled', 'on_my_way', 'on_location', 'passenger_on_board', 'trip_complete', 'document_uploaded'],
            array_keys(TripStatusLabels::VALUES));
        $this->assertNotContains('Confirmado', array_values(TripStatusLabels::VALUES));
        $filters = ReadFilters::trips(['from' => '', 'to' => '', 'status' => '', 'source' => '']);
        $this->assertSame(['q' => '', 'from' => null, 'to' => null, 'status' => null, 'source' => null], $filters->toArray());
    }
}
