<?php

namespace Tests\Feature;

use App\Services\GoogleMaps\GoogleMapsService;
use App\Services\GoogleMaps\GoogleMapsUnavailable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class GoogleMapsDiagnosticsTest extends TestCase
{
    private const CORRELATION = 'e88ac655-9cb5-4d24-ac33-7842418a5593';

    private const SECRET = 'SECRET-key-address-place-coordinate-provider-header';

    protected function setUp(): void
    {
        parent::setUp();
        config(['mobile.google_places_key' => self::SECRET]);
        request()->attributes->set('mobile_correlation', self::CORRELATION);
        request()->headers->set('X-Correlation-ID', self::SECRET);
        Log::spy();
    }

    #[DataProvider('providerFailures')]
    public function test_provider_http_diagnostics_are_bounded_and_emitted_once(string $operation, int $status, string $providerStatus, string $reason): void
    {
        $this->fake($operation, ['error' => ['message' => self::SECRET, 'status' => $providerStatus,
            'details' => [['@type' => 'type.googleapis.com/google.rpc.ErrorInfo', 'domain' => 'googleapis.com',
                'reason' => $reason, 'metadata' => ['secret' => self::SECRET]]]]], $status);
        $failure = $this->failure(fn () => $this->providerCall($operation));
        $this->assertDiagnostic($failure, $operation, 'provider_http', $status, $providerStatus, $reason);
        Http::assertSentCount($operation === 'compute_routes' ? 3 : 1);
    }

    public static function providerFailures(): iterable
    {
        yield 'service disabled' => ['place_details', 403, 'PERMISSION_DENIED', 'SERVICE_DISABLED'];
        yield 'key service restriction' => ['compute_routes', 403, 'PERMISSION_DENIED', 'API_KEY_SERVICE_BLOCKED'];
        yield 'observed route access denied' => ['compute_routes', 403, 'PERMISSION_DENIED', 'ACCESS_DENIED'];
        yield 'quota' => ['autocomplete', 429, 'RESOURCE_EXHAUSTED', 'RESOURCE_QUOTA_EXCEEDED'];
    }

    public function test_unknown_provider_codes_and_other_error_detail_types_are_not_logged(): void
    {
        $this->fake('place_details', ['error' => ['status' => self::SECRET, 'message' => self::SECRET,
            'details' => [['@type' => 'type.googleapis.com/google.rpc.LocalizedMessage',
                'domain' => 'googleapis.com', 'reason' => 'SERVICE_DISABLED', 'message' => self::SECRET],
                ['@type' => 'type.googleapis.com/google.rpc.ErrorInfo', 'domain' => self::SECRET, 'reason' => self::SECRET]]]], 403);
        $failure = $this->failure(fn () => $this->providerCall('place_details'));
        $this->assertDiagnostic($failure, 'place_details', 'provider_http', 403);
    }

    public function test_known_reason_does_not_require_or_record_a_provider_domain(): void
    {
        $this->fake('compute_routes', ['error' => ['status' => 'PERMISSION_DENIED', 'message' => self::SECRET,
            'details' => [['@type' => 'type.googleapis.com/google.rpc.ErrorInfo',
                'domain' => self::SECRET, 'reason' => 'ACCESS_DENIED']]]], 403);
        $failure = $this->failure(fn () => $this->providerCall('compute_routes'));
        $this->assertDiagnostic($failure, 'compute_routes', 'provider_http', 403, 'PERMISSION_DENIED', 'ACCESS_DENIED');
    }

    public function test_transport_exception_content_and_previous_cause_are_discarded(): void
    {
        Http::fake(['places.googleapis.com/*' => fn () => throw new ConnectionException(self::SECRET)]);
        $failure = $this->failure(fn () => $this->providerCall('place_details'));
        $this->assertDiagnostic($failure, 'place_details', 'transport');
    }

    #[DataProvider('invalidResponses')]
    public function test_invalid_responses_log_operation_and_shape_category_only(string $operation, mixed $body): void
    {
        $this->fake($operation, $body);
        $failure = $this->failure(fn () => $this->providerCall($operation));
        $this->assertDiagnostic($failure, $operation, 'invalid_response', 200);
    }

    public static function invalidResponses(): iterable
    {
        yield 'invalid JSON' => ['place_details', 'not-json-secret-provider-body'];
        yield 'malformed suggestions' => ['autocomplete', ['suggestions' => 'not-an-array']];
        yield 'missing fields' => ['place_details', ['id' => 'private-origin']];
        yield 'foreign country' => ['place_details', self::place('private-origin', 'CA')];
        yield 'invalid coordinates' => ['place_details', array_replace(self::place('private-origin'), ['location' => ['latitude' => '34', 'longitude' => -118]])];
        yield 'no route' => ['compute_routes', ['routes' => []]];
        yield 'missing road distance' => ['compute_routes', ['routes' => [['duration' => '10s']]]];
        yield 'malformed duration' => ['compute_routes', ['routes' => [['distanceMeters' => 100, 'duration' => 'ten seconds']]]];
    }

    public function test_missing_key_failure_is_not_logged_again_by_transport_catch(): void
    {
        config(['mobile.google_places_key' => null]);
        Http::fake();
        $failure = $this->failure(fn () => $this->providerCall('place_details'));
        $this->assertDiagnostic($failure, 'place_details', 'configuration');
        Http::assertNothingSent();
    }

    public function test_invalid_place_id_diagnostic_does_not_include_input_or_call_provider(): void
    {
        Http::fake();
        $failure = $this->failure(fn () => (new GoogleMapsService)->resolve(['place_id' => self::SECRET.' invalid']));
        $this->assertDiagnostic($failure, 'place_details', 'configuration');
        Http::assertNothingSent();
    }

    public function test_invalid_correlation_attribute_is_replaced_without_using_headers(): void
    {
        request()->attributes->set('mobile_correlation', self::SECRET);
        $this->fake('place_details', [], 503);
        $failure = $this->failure(fn () => $this->providerCall('place_details'));
        $this->assertTrue(Str::isUuid($failure->diagnostics['correlation_id']));
        $this->assertSame(request()->attributes->get('mobile_correlation'), $failure->diagnostics['correlation_id']);
        $this->assertStringNotContainsString(self::SECRET, json_encode($failure->diagnostics));
        Log::shouldHaveReceived('warning')->once()->with('google_maps.failure', $failure->diagnostics);
    }

    public function test_without_request_binding_a_fresh_correlation_is_safe(): void
    {
        $original = $this->app->make('request');
        $this->app->forgetInstance('request');
        try {
            $this->fake('place_details', [], 503);
            $failure = $this->failure(fn () => $this->providerCall('place_details'));
            $this->assertTrue(Str::isUuid($failure->diagnostics['correlation_id']));
            Log::shouldHaveReceived('warning')->once()->with('google_maps.failure', $failure->diagnostics);
        } finally {
            $this->app->instance('request', $original);
        }
    }

    public function test_log_sink_failure_does_not_mask_public_exception(): void
    {
        Log::shouldReceive('warning')->once()->andThrow(new \RuntimeException(self::SECRET));
        $this->fake('place_details', [], 403);
        $failure = $this->failure(fn () => $this->providerCall('place_details'));
        $this->assertSame('provider_http', $failure->diagnostics['category']);
    }

    public function test_serialized_exception_omits_trace_arguments_even_when_php_collects_them(): void
    {
        $previous = ini_set('zend.exception_ignore_args', '0');
        try {
            $this->fake('place_details', ['error' => ['status' => 'PERMISSION_DENIED', 'message' => self::SECRET]], 403);
            $failure = $this->failure(fn () => $this->providerCall('place_details'));
            $serialized = serialize($failure);
            $this->assertStringNotContainsString(self::SECRET, $serialized);
            $this->assertStringNotContainsString('trace', $serialized);
            $this->assertStringNotContainsString('private-origin', $serialized);
            $restored = unserialize($serialized, ['allowed_classes' => [GoogleMapsUnavailable::class]]);
            $this->assertSame($failure->diagnostics, $restored->diagnostics);
            $this->assertSame($failure->getMessage(), $restored->getMessage());
            $this->assertNull($restored->getPrevious());
            Log::shouldHaveReceived('warning')->once();
        } finally {
            ini_set('zend.exception_ignore_args', $previous);
        }
    }

    public function test_success_does_not_emit_failure_events(): void
    {
        $this->fake('compute_routes', ['routes' => [['distanceMeters' => 32187, 'duration' => '1500s']]]);
        $this->assertSame(32187, $this->providerCall('compute_routes')['distance_meters']);
        Log::shouldNotHaveReceived('warning');
        Http::assertSentCount(3);
    }

    private function assertDiagnostic(GoogleMapsUnavailable $failure, string $operation, string $category,
        ?int $status = null, string $providerStatus = 'UNKNOWN', string $reason = 'UNKNOWN'): void
    {
        $expected = ['correlation_id' => self::CORRELATION, 'operation' => $operation, 'category' => $category,
            'http_status' => $status, 'provider_status' => $providerStatus, 'provider_reason' => $reason];
        $this->assertSame($expected, $failure->diagnostics);
        $this->assertStringNotContainsString(self::SECRET, json_encode($expected));
        Log::shouldHaveReceived('warning')->once()->with('google_maps.failure', Mockery::on(fn ($context) => $context === $expected));
    }

    private function failure(callable $operation): GoogleMapsUnavailable
    {
        try {
            $operation();
            $this->fail('Expected a controlled Google failure.');
        } catch (GoogleMapsUnavailable $failure) {
            $this->assertSame('Verified road geography is temporarily unavailable.', $failure->getMessage());
            $this->assertNull($failure->getPrevious());
            $this->assertStringNotContainsString(self::SECRET, serialize($failure));

            return $failure;
        }
    }

    private function providerCall(string $operation): array
    {
        $maps = new GoogleMapsService;

        return match ($operation) {
            'autocomplete' => $maps->autocomplete('private-address', 'en'),
            'place_details' => $maps->resolve(['place_id' => 'private-origin']),
            default => $maps->leg(['place_id' => 'private-origin'], ['place_id' => 'private-destination']),
        };
    }

    private function fake(string $operation, mixed $body, int $status = 200): void
    {
        Http::fake([
            'places.googleapis.com/v1/places:autocomplete' => Http::response($body, $status, ['X-Private' => self::SECRET]),
            'places.googleapis.com/v1/places/*' => fn ($request) => $operation === 'place_details'
                ? Http::response($body, $status, ['X-Private' => self::SECRET]) : Http::response(self::place(basename($request->url()))),
            'routes.googleapis.com/*' => Http::response($body, $status, ['X-Private' => self::SECRET]),
        ]);
    }

    private static function place(string $id, string $country = 'US'): array
    {
        return ['id' => $id, 'formattedAddress' => 'private-address',
            'location' => ['latitude' => 34, 'longitude' => -118], 'addressComponents' => [
                ['types' => ['country'], 'shortText' => $country],
                ['types' => ['postal_code'], 'longText' => '90045'],
            ]];
    }
}
