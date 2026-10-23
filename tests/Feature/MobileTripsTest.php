<?php

namespace Tests\Feature;

use App\Mobile\MobileUser;
use EscobareLux\Core\Models\Customer;
use Illuminate\Database\Schema\Blueprint;
use Tests\Support\MobileSqlTestCase;

final class MobileTripsTest extends MobileSqlTestCase
{
    private string $token;

    private string $customerId;

    protected function setUp(): void
    {
        parent::setUp();
        (require base_path('packages/core/database/migrations/2026_10_23_000003_create_mobile_vehicle_options.php'))->up();
        $this->sql->getSchemaBuilder()->create('trips', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('customer_id')->nullable();
            $t->unsignedBigInteger('user_id')->nullable();
            foreach (['trip_number', 'client_name', 'client_phone', 'client_email', 'created_via', 'trip_type',
                'pickup_address', 'dropoff_address', 'current_status', 'payment_status', 'stops', 'driver_notes', 'moovs_status', 'assignment_status'] as $field) {
                $t->string($field)->nullable();
            }
            $t->dateTime('scheduled_at')->nullable();
            $t->timestamps();
        });
        $this->sql->table('users')->insert(['id' => 11, 'name' => 'Synthetic', 'role' => 'customer']);
        $customer = new Customer(['name' => 'Synthetic', 'source' => 'mobile_app']);
        $customer->user_id = 11;
        $customer->save();
        $this->customerId = (string) $customer->id;
        $this->token = MobileUser::findOrFail(11)->createToken('test', ['mobile'])->plainTextToken;
    }

    private function trip(array $overrides = []): int
    {
        return $this->sql->table('trips')->insertGetId(array_replace([
            'customer_id' => $this->customerId, 'user_id' => 999, 'trip_number' => 'TEST',
            'client_name' => 'Synthetic', 'created_via' => 'whatsapp', 'trip_type' => 'airport',
            'current_status' => 'scheduled', 'payment_status' => 'Paid', 'pickup_address' => 'Synthetic pickup',
            'scheduled_at' => '2099-01-01 12:00:00', 'created_at' => '2026-01-01 00:00:00',
            'updated_at' => '2026-01-01 00:00:00', 'driver_notes' => 'PRIVATE', 'moovs_status' => 'RAW_PRIVATE',
        ], $overrides));
    }

    public function test_cross_channel_trips_are_customer_scoped_and_do_not_leak_raw_states(): void
    {
        $this->trip();
        $admin = $this->trip(['created_via' => 'dispatch', 'current_status' => 'on_my_way']);
        $this->trip(['customer_id' => null, 'user_id' => 11]);
        $other = $this->trip(['customer_id' => 999]);
        $this->withToken($this->token)->getJson('/api/v1/trips')->assertOk()->assertJsonCount(2, 'data')
            ->assertDontSee('PRIVATE')->assertDontSee('RAW_PRIVATE');
        $response = $this->withToken($this->token)->getJson('/api/v1/trips/'.$admin)->assertOk()
            ->assertJsonPath('data.source', 'admin')->assertJsonPath('data.status.code', 'driver_en_route')
            ->assertJsonPath('data.status.updated_at', null)->assertJsonPath('data.pricing', null)
            ->assertJsonPath('data.assigned_driver', null)->assertJsonPath('data.can_request_cancellation', false)
            ->assertJsonPath('data.reservation_state', 'unknown')
            ->assertJsonPath('data.scheduled_at', '2099-01-01T12:00:00Z');
        $this->assertCount(29, $response->json('data'));
        $this->withToken($this->token)->getJson('/api/v1/trips/'.$other)->assertNotFound();
        $this->withToken($this->token)->getJson('/api/v1/trips/'.$other.'/status')->assertNotFound();
    }

    public function test_scope_and_public_status_filters_handle_ambiguous_and_active_history(): void
    {
        $this->trip();
        $this->trip(['scheduled_at' => null, 'current_status' => 'provider_secret']);
        $this->trip(['scheduled_at' => '2020-01-01 00:00:00', 'current_status' => 'passenger_on_board']);
        $this->trip(['current_status' => 'document_uploaded']);
        $this->withToken($this->token)->getJson('/api/v1/trips?scope=upcoming')->assertOk()->assertJsonCount(2, 'data');
        $this->withToken($this->token)->getJson('/api/v1/trips?scope=history')->assertOk()->assertJsonCount(2, 'data');
        $this->withToken($this->token)->getJson('/api/v1/trips?status=completed')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.status.code', 'completed');
        $this->withToken($this->token)->getJson('/api/v1/trips?status=provider_secret')->assertUnprocessable();
    }

    public function test_catalog_is_published_data_and_preserves_unknown_capacities(): void
    {
        $this->withToken($this->token)->getJson('/api/v1/vehicles')->assertOk()->assertJsonCount(0, 'data');
        foreach ([false, true] as $published) {
            $this->sql->table('mobile_vehicle_options')->insert(['id' => $published ? 'visible' : 'hidden',
                'name' => 'Synthetic catalog', 'category' => 'suv', 'published' => $published,
                'created_at' => '2026-01-01 00:00:00']);
        }
        $this->withToken($this->token)->getJson('/api/v1/vehicles')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', 'visible')->assertJsonPath('data.0.passenger_capacity', null)
            ->assertJsonPath('data.0.available', false);
    }

    public function test_provider_writes_validate_then_fail_without_creating_trips(): void
    {
        $location = ['address' => 'Synthetic', 'latitude' => null, 'longitude' => null, 'place_id' => null];
        $quote = ['service_type' => 'airport', 'scheduled_at' => '2099-01-01T00:00:00Z',
            'timezone' => 'America/Los_Angeles', 'pickup' => $location, 'dropoff' => $location,
            'vehicle_option_id' => 'unconfigured', 'passenger_count' => 1, 'carry_on_luggage' => 0, 'checked_luggage' => 0];
        $this->withToken($this->token)->postJson('/api/v1/quotes', $quote)->assertStatus(503)
            ->assertJsonPath('error.code', 'integration_unavailable');
        $quote['pickup']['latitude'] = 30;
        $this->withToken($this->token)->postJson('/api/v1/quotes', $quote)->assertUnprocessable();
        $this->withToken($this->token)->postJson('/api/v1/trips', ['quote_id' => 'x'])->assertUnprocessable();
        foreach (['trips' => ['quote_id' => 'x'], 'payments/preparations' => ['purpose' => 'trip', 'quote_id' => 'x'],
            'product-purchases' => ['product_price_id' => 'p', 'payment_preparation_id' => 'x'],
            'coupons/validate' => ['code' => 'X', 'quote_id' => 'x']] as $path => $body) {
            $this->withToken($this->token)->withHeader('Idempotency-Key', 'synthetic-key-123456789')
                ->postJson('/api/v1/'.$path, $body)->assertStatus(503)->assertJsonPath('error.code', 'integration_unavailable');
            $this->withToken($this->token)->postJson('/api/v1/'.$path, $body + ['customer_id' => '999'])->assertUnprocessable();
        }
        $this->assertSame(0, $this->sql->table('trips')->count());
    }

    public function test_missing_operations_are_not_found_and_cancellation_checks_customer(): void
    {
        $own = $this->trip();
        $other = $this->trip(['customer_id' => 999]);
        foreach (['quotes/x', 'payments/preparations/x', 'reservation-operations/x', 'product-purchases/x',
            'trips/'.$own.'/cancellation-requests/x'] as $path) {
            $this->withToken($this->token)->getJson('/api/v1/'.$path)->assertNotFound();
        }
        $this->withToken($this->token)->withHeader('Idempotency-Key', 'synthetic-key-123456789')
            ->postJson('/api/v1/trips/'.$own.'/cancellation-requests', ['reason' => null])->assertStatus(503);
        $this->withToken($this->token)->postJson('/api/v1/trips/'.$other.'/cancellation-requests', ['reason' => null])->assertNotFound();
        $this->assertSame('scheduled', $this->sql->table('trips')->where('id', $own)->value('current_status'));
    }

    public function test_all_trip_operations_require_customer_authentication(): void
    {
        foreach (['vehicles', 'trips', 'trips/1', 'trips/1/status', 'quotes/x', 'payments/preparations/x',
            'reservation-operations/x', 'product-purchases/x', 'trips/1/cancellation-requests/x'] as $path) {
            $this->getJson('/api/v1/'.$path)->assertUnauthorized()->assertJsonPath('error.code', 'unauthenticated');
        }
        foreach (['quotes', 'trips', 'payments/preparations', 'coupons/validate', 'product-purchases',
            'trips/1/cancellation-requests'] as $path) {
            $this->postJson('/api/v1/'.$path, [])->assertUnauthorized();
        }
    }

    public function test_trip_cursor_is_bound_to_filters_and_does_not_repeat_rows(): void
    {
        $this->trip();
        $this->trip();
        $first = $this->withToken($this->token)->getJson('/api/v1/trips?limit=1')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('meta.has_more', true);
        $cursor = rawurlencode($first->json('meta.next_cursor'));
        $second = $this->withToken($this->token)->getJson('/api/v1/trips?limit=1&cursor='.$cursor)->assertOk()
            ->assertJsonPath('meta.has_more', false)->assertJsonPath('meta.next_cursor', null);
        $this->assertNotSame($first->json('data.0.id'), $second->json('data.0.id'));
        $this->withToken($this->token)->getJson('/api/v1/trips?scope=history&limit=1&cursor='.$cursor)
            ->assertUnprocessable()->assertJsonPath('error.code', 'invalid_cursor');
    }

    public function test_only_accepted_driver_assignments_expose_customer_contact_fields(): void
    {
        $this->sql->table('users')->insert(['id' => 999, 'name' => 'Synthetic driver', 'phone' => '+12135550100', 'role' => 'driver']);
        $accepted = $this->trip(['assignment_status' => 'accepted']);
        $pending = $this->trip(['assignment_status' => 'pending']);
        $this->withToken($this->token)->getJson('/api/v1/trips/'.$accepted)->assertOk()
            ->assertJsonPath('data.assigned_driver', ['name' => 'Synthetic driver', 'phone' => '+12135550100', 'photo_url' => null]);
        $this->withToken($this->token)->getJson('/api/v1/trips/'.$pending)->assertOk()->assertJsonPath('data.assigned_driver', null);
    }
}
