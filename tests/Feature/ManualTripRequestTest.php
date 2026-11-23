<?php

namespace Tests\Feature;

use App\Mobile\MobileUser;
use Carbon\Carbon;
use EscobareLux\Core\Models\Customer;
use EscobareLux\Core\Trips\ManualTripService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Validation\ValidationException;
use Tests\Support\MobileSqlTestCase;

final class ManualTripRequestTest extends MobileSqlTestCase
{
    private string $token;

    private int $customerId;

    protected function setUp(): void
    {
        parent::setUp();
        (require base_path('packages/core/database/migrations/2026_10_23_000003_create_mobile_vehicle_options.php'))->up();
        $this->sql->getSchemaBuilder()->create('trips', function (Blueprint $t) {
            $t->id();
            foreach (['user_id', 'created_by_user_id', 'customer_id', 'suv_id', 'passenger_count', 'carry_on_luggage', 'checked_luggage'] as $field) {
                $t->unsignedBigInteger($field)->nullable();
            }
            foreach (['trip_number', 'client_name', 'client_phone', 'client_email', 'created_via', 'trip_type', 'pickup_address', 'dropoff_address', 'current_status', 'payment_status', 'stops', 'assignment_status', 'date', 'pickup_time', 'dropoff_time', 'suv_number', 'payment_type', 'payment_method', 'metadata', 'flight_number', 'notes'] as $field) {
                $t->string($field)->nullable();
            }
            $t->decimal('base_fare', 10, 2);
            $t->decimal('total_amount', 10, 2);
            $t->decimal('tip_amount', 10, 2)->default(0);
            $t->dateTime('scheduled_at')->nullable();
            $t->timestamps();
        });
        $this->sql->getSchemaBuilder()->create('trip_number_sequences', function (Blueprint $t) {
            $t->string('sequence_key')->primary();
            $t->unsignedBigInteger('last_number');
            $t->timestamps();
        });
        $this->sql->table('trips')->insert(['id' => 50, 'trip_number' => 'DSP-0001', 'base_fare' => '123.45', 'total_amount' => '123.45']);
        (require base_path('packages/core/database/migrations/2026_10_23_000005_enable_manual_trip_requests.php'))->up();
        $this->sql->table('users')->insert([['id' => 11, 'name' => 'Synthetic', 'role' => 'customer'], ['id' => 12, 'name' => 'Admin', 'role' => 'admin']]);
        $customer = new Customer(['name' => 'Synthetic', 'source' => 'mobile_app', 'email' => 'synthetic@example.test']);
        $customer->user_id = 11;
        $customer->save();
        $this->customerId = $customer->id;
        $this->token = MobileUser::findOrFail(11)->createToken('test', ['mobile'])->plainTextToken;
        $this->sql->table('mobile_vehicle_options')->insert(['id' => 'suv_1', 'name' => 'Synthetic SUV', 'category' => 'suv', 'published' => true, 'available' => false]);
        $this->sql->table('trip_number_sequences')->insert(['sequence_key' => 'dispatch', 'last_number' => 88]);
    }

    private function payload(): array
    {
        $place = ['address' => 'Synthetic address', 'latitude' => null, 'longitude' => null, 'place_id' => null];

        return ['service_type' => 'point_to_point', 'scheduled_at' => '2099-01-01T09:00:00Z', 'timezone' => 'America/Los_Angeles', 'pickup' => $place, 'dropoff' => $place, 'vehicle_option_id' => 'suv_1', 'passenger_count' => 2, 'carry_on_luggage' => 1, 'checked_luggage' => 0, 'notes' => null];
    }

    private function submit(array $body = [], string $key = 'manual-synthetic-intent-01')
    {
        return $this->withToken($this->token)->withHeader('Idempotency-Key', $key)->postJson('/api/v1/trips/requests', $body ?: $this->payload());
    }

    public function test_request_is_canonical_unpriced_unassigned_and_idempotent(): void
    {
        $first = $this->submit()->assertCreated()->assertJsonPath('data.reservation_state', 'pending_quote')
            ->assertJsonPath('data.reservation_method', 'manual_request')->assertJsonPath('data.status.code', 'pending_quote')
            ->assertJsonPath('data.quoted_total', null)->assertJsonPath('data.pricing', null)
            ->assertJsonPath('data.requested_vehicle.available', false)->assertJsonPath('data.requested_vehicle.passenger_capacity', null)
            ->assertJsonPath('data.assigned_vehicle', null)->assertJsonPath('data.reference', 'MOB-0001');
        $id = (int) $first->json('data.id');
        $row = $this->sql->table('trips')->find($id);
        $this->assertSame($this->customerId, (int) $row->customer_id);
        $this->assertNull($row->user_id);
        $this->assertNull($row->suv_id);
        $this->assertNull($row->base_fare);
        $this->assertNull($row->total_amount);
        $this->assertSame('2099-01-01 09:00:00', $row->scheduled_at);
        $this->assertSame('2099-01-01', $row->date);
        $this->assertSame('01:00:00', $row->pickup_time);
        $this->submit()->assertCreated()->assertExactJson($first->json());
        $changed = $this->payload();
        $changed['notes'] = 'Changed';
        $this->submit($changed)->assertStatus(409)->assertJsonPath('error.code', 'idempotency_conflict');
        $this->assertSame(2, $this->sql->table('trips')->count());
        $this->assertSame(88, $this->sql->table('trip_number_sequences')->where('sequence_key', 'dispatch')->value('last_number'));
        $this->assertSame(123.45, $this->sql->table('trips')->where('id', 50)->value('base_fare'));
        $this->getJson('/api/v1/configuration')->assertOk()->assertJsonPath('data.capabilities.manual_reservation_requests', true)->assertJsonPath('data.contract_version', '1.1.0');
    }

    public function test_quote_and_confirmation_are_explicit_admin_transitions_and_replay_receipt_is_immutable(): void
    {
        $receipt = $this->submit()->assertCreated();
        $id = (int) $receipt->json('data.id');
        $service = new ManualTripService;
        try {
            $service->confirm($this->sql, $id, 12);
            $this->fail('Unquoted confirmation must fail');
        } catch (ValidationException) {
        }
        try {
            $service->quote($this->sql, $id, 11, 12345);
            $this->fail('Customer cannot quote');
        } catch (ValidationException) {
        }
        $quoted = $service->quote($this->sql, $id, 12, 12345);
        $this->assertSame('pending_confirmation', $quoted->reservation_state);
        $this->withToken($this->token)->getJson('/api/v1/trips/'.$id)->assertOk()->assertJsonPath('data.quoted_total.amount_minor', 12345)->assertJsonPath('data.status.code', 'pending_confirmation');
        $confirmed = $service->confirm($this->sql, $id, 12);
        $this->assertSame('confirmed', $confirmed->reservation_state);
        $this->assertSame('Unpaid', $confirmed->payment_status);
        $this->assertSame($confirmed->metadata, $service->confirm($this->sql, $id, 12)->metadata);
        $this->submit()->assertCreated()->assertExactJson($receipt->json());
        $this->withToken($this->token)->getJson('/api/v1/trips/'.$id)->assertOk()->assertJsonPath('data.reservation_state', 'confirmed')->assertJsonPath('data.moovs_reservation_id', null)->assertJsonPath('data.payment_status', 'pending');
    }

    public function test_invalid_inputs_have_no_trip_number_or_idempotency_side_effects(): void
    {
        foreach ([['customer_id' => '999'], ['amount_minor' => 1], ['payment_preparation_id' => 'p'], ['scheduled_at' => '2000-01-01T00:00:00Z'], ['vehicle_option_id' => 'missing'], ['passenger_count' => '2'], ['service_hours' => 2], ['pickup' => ['address' => 'Synthetic', 'latitude' => 10, 'longitude' => null, 'place_id' => null]]] as $change) {
            $this->submit(array_replace($this->payload(), $change))->assertUnprocessable();
        }
        $this->assertSame(1, $this->sql->table('trips')->count());
        $this->assertSame(0, $this->sql->table('mobile_idempotency')->count());
        $this->assertSame(0, $this->sql->table('trip_number_sequences')->where('sequence_key', 'mobile')->count());
        $this->flushHeaders()->postJson('/api/v1/trips/requests', $this->payload())->assertUnauthorized();
    }

    public function test_hourly_request_retains_hours_without_inventing_dropoff_or_capacity(): void
    {
        $body = array_replace($this->payload(), ['service_type' => 'hourly', 'service_hours' => 3, 'dropoff' => null]);
        $this->submit($body)->assertCreated()->assertJsonPath('data.service_hours', 3)->assertJsonPath('data.dropoff', null);
    }

    public function test_receipt_recovery_after_pickup_and_pending_filters_are_safe(): void
    {
        $first = $this->submit()->assertCreated();
        $this->withToken($this->token)->getJson('/api/v1/trips?status=pending_quote')->assertOk()->assertJsonCount(1, 'data');
        $this->withToken($this->token)->getJson('/api/v1/trips?status=scheduled')->assertOk()->assertJsonCount(0, 'data');
        $this->travelTo(Carbon::parse('2100-01-01T00:00:00Z'));
        try {
            $this->submit()->assertCreated()->assertExactJson($first->json());
            $this->submit($this->payload(), 'new-intent-after-pickup')->assertUnprocessable();
            $this->assertSame(2, $this->sql->table('trips')->count());
        } finally {
            $this->travelBack();
        }
    }

    public function test_published_known_capacity_and_quote_limits_are_enforced(): void
    {
        $this->sql->table('mobile_vehicle_options')->where('id', 'suv_1')->update(['passenger_capacity' => 1]);
        $this->submit()->assertUnprocessable();
        $this->sql->table('mobile_vehicle_options')->where('id', 'suv_1')->update(['passenger_capacity' => null]);
        $id = (int) $this->submit()->assertCreated()->json('data.id');
        foreach ([0, -1, 10000000000] as $amount) {
            try {
                (new ManualTripService)->quote($this->sql, $id, 12, $amount);
                $this->fail('An invalid amount must fail');
            } catch (ValidationException) {
            }
        }
        $this->assertNull($this->sql->table('trips')->find($id)->total_amount);
        $this->assertSame('pending_quote', $this->sql->table('trips')->find($id)->reservation_state);
    }
}
