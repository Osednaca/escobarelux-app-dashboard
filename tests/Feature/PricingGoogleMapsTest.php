<?php

namespace Tests\Feature;

use App\Services\GoogleMaps\GoogleMapsService;
use App\Services\GoogleMaps\GoogleMapsUnavailable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class PricingGoogleMapsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['mobile.google_places_key' => 'synthetic-key-not-for-production']);
    }

    public function test_verified_place_components_replace_client_geography_and_normalize_zip(): void
    {
        Http::fake(['places.googleapis.com/*' => Http::response($this->place('origin', '00123-4567'))]);
        $resolved = (new GoogleMapsService)->resolve(['place_id' => 'origin', 'address' => 'Untrusted',
            'latitude' => 1, 'longitude' => 2, 'zip_code' => '99999']);
        $this->assertSame(['place_id' => 'origin', 'address' => 'Verified address', 'latitude' => 34,
            'longitude' => -118.2, 'zip_code' => '00123', 'country' => 'US'], $resolved);
        Http::assertSent(fn ($request) => $request->method() === 'GET'
            && $request->url() === 'https://places.googleapis.com/v1/places/origin'
            && $request->hasHeader('X-Goog-FieldMask', 'id,formattedAddress,location,addressComponents')
            && $request->hasHeader('X-Goog-Api-Key', 'synthetic-key-not-for-production'));
    }

    public function test_missing_or_invalid_zip_does_not_invent_zone_membership(): void
    {
        Http::fake(['places.googleapis.com/*' => Http::sequence()
            ->push($this->place('missing', null))->push($this->place('invalid', 'invalid'))]);
        $maps = new GoogleMapsService;
        $this->assertNull($maps->resolve(['place_id' => 'missing'])['zip_code']);
        $this->assertNull($maps->resolve(['place_id' => 'invalid'])['zip_code']);
    }

    public function test_routes_use_drive_place_ids_and_preserve_independent_return_distance(): void
    {
        Http::fake([
            'places.googleapis.com/*' => fn ($request) => Http::response($this->place(basename($request->url()))),
            'routes.googleapis.com/*' => Http::sequence()
                ->push(['routes' => [['distanceMeters' => 32187, 'duration' => '1500.5s']]])
                ->push(['routes' => [['distanceMeters' => 35406, 'duration' => '1600s']]]),
        ]);
        $maps = new GoogleMapsService;
        $first = $maps->leg(['place_id' => 'origin'], ['place_id' => 'destination']);
        $again = $maps->leg(['place_id' => 'origin'], ['place_id' => 'destination']);
        $back = $maps->leg(['place_id' => 'destination'], ['place_id' => 'origin']);
        $this->assertSame(32187, $first['distance_meters']);
        $this->assertSame(1501, $first['duration_seconds']);
        $this->assertSame($first, $again);
        $this->assertSame(35406, $back['distance_meters']);
        Http::assertSentCount(4); // Two details, one independent route in each direction.
        Http::assertSent(fn ($request) => $request->url() === 'https://routes.googleapis.com/directions/v2:computeRoutes'
            && $request->method() === 'POST' && $request['travelMode'] === 'DRIVE'
            && $request['routingPreference'] === 'TRAFFIC_UNAWARE'
            && $request['origin']['placeId'] === 'destination'
            && $request['destination']['placeId'] === 'origin'
            && $request->hasHeader('X-Goog-FieldMask', 'routes.distanceMeters,routes.duration'));
    }

    public function test_new_request_instance_does_not_reuse_provider_content(): void
    {
        Http::fake(['places.googleapis.com/*' => Http::response($this->place('origin'))]);
        (new GoogleMapsService)->resolve(['place_id' => 'origin']);
        (new GoogleMapsService)->resolve(['place_id' => 'origin']);
        Http::assertSentCount(2);
    }

    #[DataProvider('invalidPlaces')]
    public function test_unverified_or_foreign_place_is_unavailable(array $changes): void
    {
        Http::fake(['places.googleapis.com/*' => Http::response(array_replace($this->place('origin'), $changes))]);
        $this->expectException(GoogleMapsUnavailable::class);
        (new GoogleMapsService)->resolve(['place_id' => 'origin']);
    }

    public static function invalidPlaces(): iterable
    {
        yield 'wrong id' => [['id' => 'another-place']];
        yield 'missing address' => [['formattedAddress' => null]];
        yield 'blank address' => [['formattedAddress' => '  ']];
        yield 'missing coordinates' => [['location' => null]];
        yield 'string coordinates' => [['location' => ['latitude' => '34', 'longitude' => '-118']]];
        yield 'coordinates bounds' => [['location' => ['latitude' => 100, 'longitude' => 20]]];
        yield 'missing components' => [['addressComponents' => null]];
        yield 'missing country' => [['addressComponents' => []]];
        yield 'foreign country' => [['addressComponents' => [['types' => ['country'], 'shortText' => 'CA']]]];
    }

    #[DataProvider('invalidRoutes')]
    public function test_invalid_or_missing_routes_never_fabricate_distance(array $routes): void
    {
        Http::fake([
            'places.googleapis.com/*' => fn ($request) => Http::response($this->place(basename($request->url()))),
            'routes.googleapis.com/*' => Http::response(['routes' => $routes]),
        ]);
        $this->expectException(GoogleMapsUnavailable::class);
        (new GoogleMapsService)->leg(['place_id' => 'origin'], ['place_id' => 'destination']);
    }

    public static function invalidRoutes(): iterable
    {
        yield 'no route' => [[]];
        yield 'missing distance' => [[['duration' => '10s']]];
        yield 'negative distance' => [[['distanceMeters' => -1, 'duration' => '10s']]];
        yield 'float distance' => [[['distanceMeters' => 10.5, 'duration' => '10s']]];
        yield 'numeric string distance' => [[['distanceMeters' => '100', 'duration' => '10s']]];
        yield 'distance out of bound' => [[['distanceMeters' => 10000001, 'duration' => '10s']]];
        yield 'missing duration' => [[['distanceMeters' => 100]]];
        yield 'malformed duration' => [[['distanceMeters' => 100, 'duration' => '10 minutes']]];
        yield 'negative duration' => [[['distanceMeters' => 100, 'duration' => '-10s']]];
    }

    public function test_missing_key_or_place_id_does_not_call_google(): void
    {
        Http::fake();
        foreach ([null, '', ' '] as $id) {
            try {
                (new GoogleMapsService)->resolve(['place_id' => $id, 'latitude' => 34, 'longitude' => -118]);
                $this->fail('Unverified coordinates were accepted.');
            } catch (GoogleMapsUnavailable $exception) {
                $this->assertNull($exception->getPrevious());
            }
        }
        config(['mobile.google_places_key' => null]);
        try {
            (new GoogleMapsService)->resolve(['place_id' => 'origin']);
            $this->fail('Unconfigured Google was used.');
        } catch (GoogleMapsUnavailable $exception) {
            $this->assertNull($exception->getPrevious());
        }
        Http::assertNothingSent();
    }

    public function test_provider_errors_strip_payload_credentials_and_exception_causes(): void
    {
        Http::fake(['places.googleapis.com/*' => Http::sequence()
            ->push(['error' => ['message' => 'private provider payload']], 429)
            ->push('not-json', 200)]);
        foreach (range(1, 2) as $_) {
            try {
                (new GoogleMapsService)->resolve(['place_id' => 'origin']);
                $this->fail('Provider failure was accepted.');
            } catch (GoogleMapsUnavailable $exception) {
                $this->assertSame('Verified road geography is temporarily unavailable.', $exception->getMessage());
                $this->assertNull($exception->getPrevious());
            }
        }
        Http::assertSentCount(2); // No automatic retries, even on quota failures.
        Http::fake(['places.googleapis.com/*' => fn () => throw new ConnectionException('credential and address')]);
        try {
            (new GoogleMapsService)->resolve(['place_id' => 'origin']);
            $this->fail('Connection error was accepted.');
        } catch (GoogleMapsUnavailable $exception) {
            $this->assertStringNotContainsString('credential', $exception->getMessage());
            $this->assertNull($exception->getPrevious());
        }
    }

    private function place(string $id, ?string $zip = '90045'): array
    {
        $components = [['types' => ['country'], 'shortText' => 'US', 'longText' => 'United States']];
        if ($zip !== null) {
            $components[] = ['types' => ['postal_code'], 'longText' => $zip];
        }

        return ['id' => $id, 'formattedAddress' => 'Verified address',
            'location' => ['latitude' => 34.0, 'longitude' => -118.2], 'addressComponents' => $components];
    }
}
