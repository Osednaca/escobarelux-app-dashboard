<?php

namespace Tests\Feature;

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
            foreach (['trip_number', 'client_name', 'client_phone', 'client_email', 'created_via', 'trip_type', 'pickup_address', 'dropoff_address', 'current_status', 'payment_status', 'stops'] as $field) {
                $table->string($field)->nullable();
            }
            $table->dateTime('scheduled_at')->nullable();
            $table->timestamps();
        });
        preg_match_all('/\| `(GET|POST|PATCH|DELETE) (\/[^`]+)` \| `([^`]+)`/', file_get_contents(base_path('docs/mobile-api.md')), $matches, PREG_SET_ORDER);
        $this->assertCount(45, $matches);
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
            if ($operation === 'createQuote') {
                $body['scheduled_at'] = '2099-01-01T12:00:00Z';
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
            if (in_array($operation, ['loginWithPassword', 'getAuthIdentity', 'getCustomerProfile', 'updateCustomerProfile', 'getConfiguration', 'listVehicleOptions', 'listTrips', 'getTrip', 'getTripStatus', 'listInboxMessages', 'getInboxMessage', 'markInboxMessageRead', 'listProducts', 'listPromotions', 'listMemberships', 'listPackages', 'listLoyaltyTransactions', 'listEligiblePopups'], true)) {
                $this->assertSame(200, $response->status(), $operation.': '.$response->getContent());
            }
            $records[] = $this->record($operation, $response);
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
