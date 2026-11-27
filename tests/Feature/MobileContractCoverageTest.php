<?php

namespace Tests\Feature;

use EscobareLux\Core\Trips\ManualTripService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Tests\Support\MobileSqlTestCase;

final class MobileContractCoverageTest extends MobileSqlTestCase
{
    public function test_published_operations_have_real_http_responses_and_protected_routes_require_tokens(): void
    {
        foreach (['2026_10_23_000002_create_mobile_engagement_tables.php', '2026_10_23_000003_create_mobile_vehicle_options.php'] as $migration) {
            (require base_path('packages/core/database/migrations/'.$migration))->up();
        }
        $this->sql->getSchemaBuilder()->create('trips', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('customer_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('created_by_user_id')->nullable();
            $table->unsignedBigInteger('suv_id')->nullable();
            foreach (['passenger_count', 'carry_on_luggage', 'checked_luggage'] as $field) {
                $table->unsignedInteger($field)->nullable();
            }
            foreach (['trip_number', 'client_name', 'client_phone', 'client_email', 'created_via', 'trip_type', 'pickup_address', 'dropoff_address', 'current_status', 'payment_status', 'stops', 'metadata', 'date', 'pickup_time', 'dropoff_time', 'suv_number', 'payment_type', 'payment_method', 'flight_number', 'notes', 'assignment_status'] as $field) {
                $table->string($field)->nullable();
            }
            $table->decimal('base_fare', 10, 2)->default('100.00');
            $table->decimal('total_amount', 10, 2)->default('100.00');
            $table->decimal('tip_amount', 10, 2)->default('0.00');
            $table->dateTime('scheduled_at')->nullable();
            $table->timestamps();
        });
        (require base_path('packages/core/database/migrations/2026_10_23_000005_enable_manual_trip_requests.php'))->up();
        (require base_path('packages/core/database/migrations/2026_11_23_000007_create_pricing_engine_tables.php'))->up();
        $this->sql->getSchemaBuilder()->create('trip_number_sequences', function (Blueprint $table) {
            $table->string('sequence_key')->primary();
            $table->unsignedBigInteger('last_number');
            $table->timestamps();
        });
        $this->sql->table('mobile_vehicle_options')->insert(['id' => 'contract-vehicle', 'name' => 'Synthetic SUV', 'category' => 'suv', 'published' => true, 'available' => false]);
        preg_match_all('/\| `(GET|POST|PATCH|DELETE) (\/[^`]+)` \| `([^`]+)`/', file_get_contents(base_path('docs/mobile-api.md')), $matches, PREG_SET_ORDER);
        (require base_path('packages/core/database/migrations/2026_11_27_000008_create_black_card_tables.php'))->up();
        $this->assertCount(52, $matches);
        $expected = $actual = $records = [];
        $normalize = fn ($path) => preg_replace('/\{[^}]+\}/', '{}', $path);
        foreach ($matches as [, $method, $path, $operation]) {
            $expected[] = $method.' '.$normalize('/api/v1'.$path);
        }
        foreach (Route::getRoutes() as $route) {
            if (! str_starts_with($route->uri(), 'api/v1/')) {
                continue;
            }
            foreach (array_diff($route->methods(), ['HEAD']) as $method) {
                $actual[] = $method.' '.$normalize('/'.$route->uri());
            }
        }
        sort($expected);
        sort($actual);
        $this->assertSame($expected, $actual);
        $fixtures = json_decode(file_get_contents(base_path('docs/fixtures/mobile-api.json')), true, flags: JSON_THROW_ON_ERROR)['fixtures'];
        $requestFixtures = [];
        foreach ($fixtures as $fixture) {
            if ($fixture['direction'] === 'request' && $fixture['variant'] === 'default') {
                $requestFixtures[$fixture['operation_id']] = $fixture;
            }
        }
        $public = ['registerAccount', 'loginWithPassword', 'createPhoneChallenge', 'verifyPhone', 'createSocialChallenge', 'loginWithGoogle', 'loginWithApple', 'getConfiguration'];
        foreach ($matches as [, $method, $path, $operation]) {
            if (in_array($operation, $public, true)) {
                continue;
            }
            $uri = '/api/v1'.preg_replace('/\{[^}]+\}/', 'missing', $path);
            $response = $this->json($method, $uri);
            $response->assertUnauthorized()->assertJsonPath('error.code', 'unauthenticated');
            $records[] = $this->record($operation, $response, 'unauthenticated');
        }
        $registration = $this->postJson('/api/v1/auth/register', $requestFixtures['registerAccount']['value']);
        $registration->assertCreated();
        $records[] = $this->record('registerAccount', $registration);
        $token = $registration->json('data.access_token');
        $customer = $registration->json('data.customer.id');
        $tripId = $this->sql->table('trips')->insertGetId([
            'customer_id' => $customer, 'trip_number' => 'SYNTHETIC-1', 'client_name' => 'Contract test',
            'created_via' => 'dispatch', 'trip_type' => 'airport', 'pickup_address' => 'Synthetic pickup',
            'current_status' => 'scheduled', 'payment_status' => 'Paid', 'scheduled_at' => '2099-01-01 12:00:00',
            'created_at' => '2026-01-01 00:00:00', 'updated_at' => '2026-01-01 00:00:00',
        ]);
        $message = array_values(array_filter($fixtures, fn ($f) => $f['schema_name'] === 'AppInboxMessage' && $f['direction'] === 'dto'))[0]['value'];
        $this->sql->table('app_inbox_messages')->insert([
            'id' => 'contract-message', 'customer_id' => $customer, 'payload' => json_encode($message),
            'created_at' => '2026-01-01 00:00:00', 'updated_at' => '2026-01-01 00:00:00',
        ]);
        foreach ($matches as [, $method, $path, $operation]) {
            if (in_array($operation, ['registerAccount', 'logoutCurrentSession'], true)) {
                continue;
            }
            $fixture = $requestFixtures[$operation];
            $context = $fixture['context'] ?? $fixture['value'];
            $body = $fixture['schema_name'] === 'RequestContext' ? [] : $fixture['value'];
            if (in_array($operation, ['createQuote', 'requestManualTrip'], true)) {
                $body['scheduled_at'] = '2099-01-01T12:00:00Z';
            }
            if ($operation === 'requestManualTrip') {
                $body['vehicle_option_id'] = 'contract-vehicle';
            }
            $path = preg_replace_callback('/\{([^}]+)\}/', fn ($m) => match ($m[1]) {
                'trip_id' => (string) $tripId, 'message_id' => 'contract-message', default => 'missing',
            }, $path);
            $headers = array_diff_key($context['headers'] ?? [], ['Authorization' => true]);
            if (! in_array($operation, $public, true)) {
                $headers['Authorization'] = 'Bearer '.$token;
            }
            $query = $context['query'] ?? [];
            unset($query['cursor']);
            $response = $this->json($method, '/api/v1'.$path.($query ? '?'.http_build_query($query) : ''), $body, $headers);
            $this->assertContains($response->status(), [200, 201, 204, 404, 422, 503], $operation.': '.$response->getContent());
            if (in_array($operation, ['loginWithPassword', 'getAuthIdentity', 'getCustomerProfile', 'updateCustomerProfile', 'getConfiguration', 'listVehicleOptions', 'listServiceTypes', 'listPricingVehicleCategories', 'listTrips', 'getTrip', 'getTripStatus', 'listInboxMessages', 'getInboxMessage', 'markInboxMessageRead', 'listProducts', 'listPromotions', 'listMemberships', 'listPackages', 'listLoyaltyTransactions', 'listEligiblePopups'], true)) {
                $this->assertSame(200, $response->status(), $operation.': '.$response->getContent());
            }
            if ($operation === 'resolvePlace') {
                // The isolated fixture has no Google key: prove the controlled
                // unavailable response without invoking any provider transport.
                $response->assertStatus(503)->assertJsonPath('error.code', 'pricing_unavailable');
            }
            $records[] = $this->record($operation, $response);
            if ($operation === 'requestManualTrip') {
                $response->assertCreated()->assertJsonPath('data.reservation_state', 'pending_quote');
                $id = (int) $response->json('data.id');
                $adminId = $this->sql->table('users')->insertGetId(['name' => 'Synthetic contract admin', 'role' => 'admin']);
                $service = new ManualTripService;
                $service->quote($this->sql, $id, $adminId, 12550);
                $quoted = $this->getJson('/api/v1/trips/'.$id, ['Authorization' => 'Bearer '.$token])->assertOk()
                    ->assertJsonPath('data.quoted_total.amount_minor', 12550)->assertJsonPath('data.reservation_state', 'pending_confirmation');
                $records[] = $this->record('getTrip', $quoted, 'manual_quoted');
                $service->confirm($this->sql, $id, $adminId);
                $confirmed = $this->getJson('/api/v1/trips/'.$id, ['Authorization' => 'Bearer '.$token])->assertOk()
                    ->assertJsonPath('data.reservation_state', 'confirmed')->assertJsonPath('data.reservation_method', 'manual_request');
                $records[] = $this->record('getTrip', $confirmed, 'manual_confirmed');
            }
        }
        $logout = $this->postJson('/api/v1/auth/logout', [], ['Authorization' => 'Bearer '.$token]);
        $logout->assertNoContent();
        $records[] = $this->record('logoutCurrentSession', $logout);
        $this->getJson('/api/v1/auth/me', ['Authorization' => 'Bearer '.$token])->assertUnauthorized();
        Http::assertNothingSent();
        if ($output = getenv('MOBILE_CONTRACT_OUTPUT')) {
            file_put_contents($output, json_encode($records, JSON_THROW_ON_ERROR));
        }
    }

    private function record(string $operation, $response, string $scenario = 'runtime'): array
    {
        return ['operation_id' => $operation, 'scenario' => $scenario, 'status' => $response->status(),
            'body' => $response->status() === 204 ? null : json_decode($response->getContent(), flags: JSON_THROW_ON_ERROR),
            'correlation' => $response->headers->get('X-Correlation-ID')];
    }
}
