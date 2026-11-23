<?php

namespace Tests\Feature;

use App\Pricing\Catalog\PricingCatalog;
use App\Pricing\Quotes\QuoteService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Tests\Support\PricingQuoteSqlTestCase;

final class PricingQuoteApiTest extends PricingQuoteSqlTestCase
{
    protected function quotePayload(): array
    {
        $payload = parent::quotePayload();
        $payload['pickup']['address'] = 'Google enriched private address';
        $payload['dropoff']['address'] = 'Google enriched private address';

        return $payload;
    }

    private function quote(array $payload = [], ?string $key = null)
    {
        $headers = ['Authorization' => 'Bearer '.$this->pricingToken];
        if ($key !== null) {
            $headers['Idempotency-Key'] = $key;
        }

        return $this->postJson('/api/v1/quotes', $payload ?: $this->quotePayload(), $headers);
    }

    public function test_owned_quote_is_minor_unit_only_with_no_trip_or_provider_content_storage(): void
    {
        $quote = $this->quote()->assertCreated()->assertJsonPath('data.status', 'available')
            ->assertJsonPath('data.pricing.total', 14000)->assertJsonPath('data.pricing.fees', 0)
            ->assertJsonPath('data.vehicle.available', false)->assertJsonPath('data.service_hours', null)
            ->assertJsonPath('data.pickup.address', 'Google enriched private address')->json('data');
        $this->getJson('/api/v1/quotes/'.$quote['id'], ['Authorization' => 'Bearer '.$this->pricingToken])
            ->assertOk()->assertJsonPath('data', $quote)->assertDontSee('price_per_mile')->assertDontSee('snapshot');
        $stored = $this->sql->table('pricing_quotes')->first();
        $all = $stored->snapshot.$stored->request.$stored->public_quote;
        foreach (['34.0123', '-118.4567', '90045', '32187', '1500', 'distance_miles_numerator'] as $private) {
            $this->assertStringNotContainsString($private, $all);
        }
        $this->assertStringNotContainsString('Google enriched', $stored->snapshot);
        $snapshot = json_decode($stored->snapshot, true);
        $this->assertSame(700, $snapshot['legs'][0]['snapshot']['price_per_mile_minor']);
        $this->assertSame('google_verified_request_only', $snapshot['geography_provenance']);
        $this->assertSame(0, $this->sql->table('trips')->count());
        $this->assertSame(1, $this->sql->table('pricing_quotes')->count());
    }

    public function test_idempotent_replay_and_conflict_do_not_repeat_google_or_create_quotes(): void
    {
        $key = 'synthetic-pricing-intent-001';
        $first = $this->quote(key: $key)->assertCreated()->json();
        Http::assertSentCount(3);
        $this->quote(key: $key)->assertCreated()->assertExactJson($first);
        Http::assertSentCount(3);
        $this->quote(array_replace($this->quotePayload(), ['passenger_count' => 3]), $key)
            ->assertConflict()->assertJsonPath('error.code', 'idempotency_conflict');
        Http::assertSentCount(3);
        $this->assertSame(1, $this->sql->table('pricing_quotes')->count());
        $this->assertSame(1, $this->sql->table('mobile_idempotency')->count());
    }

    public function test_quotes_require_customer_auth_and_other_customers_cannot_read_them(): void
    {
        $this->postJson('/api/v1/quotes', $this->quotePayload())->assertUnauthorized();
        $id = $this->quote()->assertCreated()->json('data.id');
        $other = $this->customerToken(13);
        $this->getJson('/api/v1/quotes/'.$id, ['Authorization' => 'Bearer '.$other])->assertNotFound();
        $this->getJson('/api/v1/quotes/unknown', ['Authorization' => 'Bearer '.$this->pricingToken])->assertNotFound();
        $this->getJson('/api/v1/service-types')->assertUnauthorized();
        $this->getJson('/api/v1/vehicle-categories')->assertUnauthorized();
    }

    public function test_valid_quote_survives_rate_changes_and_later_expires_without_repricing(): void
    {
        $created = $this->quote()->assertCreated()->json('data');
        $rate = $this->sql->table('vehicle_category_rates')->first();
        app(PricingCatalog::class)->save('rates', ['price_per_mile_minor' => 1700], 12, $rate->id);
        $this->getJson('/api/v1/quotes/'.$created['id'], ['Authorization' => 'Bearer '.$this->pricingToken])
            ->assertOk()->assertJsonPath('data.pricing.total', 14000)->assertJsonPath('data.status', 'available');
        $this->travel(16)->minutes();
        $this->getJson('/api/v1/quotes/'.$created['id'], ['Authorization' => 'Bearer '.$this->pricingToken])
            ->assertOk()->assertJsonPath('data.status', 'expired')->assertJsonPath('data.pricing.total', 14000);
        $this->travelBack();
    }

    public function test_public_catalog_exposes_no_rates_and_capabilities_keep_payments_closed(): void
    {
        $headers = ['Authorization' => 'Bearer '.$this->pricingToken];
        $this->getJson('/api/v1/service-types', $headers)->assertOk()->assertJsonCount(4, 'data')
            ->assertJsonPath('data.1.slug', 'airport')->assertDontSee('price_per_mile');
        $this->getJson('/api/v1/vehicle-categories', $headers)->assertOk()->assertJsonPath('data.0', [
            'id' => 'suv', 'name' => 'suv', 'available' => true, 'minimum_hours' => 3,
        ])->assertJsonMissingPath('data.0.price_per_mile_minor')
            ->assertJsonMissingPath('data.0.price_per_hour_minor')->assertJsonMissingPath('data.0.minimum_trip_minor')
            ->assertJsonMissingPath('data.0.rates')->assertJsonMissingPath('data.0.tiers')
            ->assertJsonMissingPath('data.0.zone_rates')->assertJsonMissingPath('data.0.snapshot');
        $this->getJson('/api/v1/configuration')->assertOk()->assertJsonPath('data.capabilities.quotes', true)
            ->assertJsonPath('data.capabilities.payments', false)->assertJsonPath('data.capabilities.reservations', false)
            ->assertJsonPath('data.contract_version', '1.2.0');
    }

    public function test_tampered_unsupported_or_unverified_inputs_fail_before_google(): void
    {
        foreach ([['total_price' => '0.01'], ['distance_meters' => 1], ['coupon_code' => 'FREE'],
            ['points_to_redeem' => 100], ['membership_id' => 'other'], ['package_id' => 'other'],
            ['stops' => [$this->quotePayload()['pickup']]], ['passenger_count' => '2'],
            ['pickup' => array_replace($this->quotePayload()['pickup'], ['place_id' => null])],
            ['passenger_count' => 7]] as $changes) {
            $this->quote(array_replace($this->quotePayload(), $changes))->assertUnprocessable();
        }
        Http::assertNothingSent();
        $this->assertSame(0, $this->sql->table('pricing_quotes')->count());
    }

    public function test_hourly_uses_configured_minimum_and_never_calls_routes(): void
    {
        $payload = array_replace($this->quotePayload(), ['service_type' => 'hourly', 'service_hours' => 5, 'dropoff' => null]);
        $this->quote($payload)->assertCreated()->assertJsonPath('data.pricing.total', 45000)->assertJsonPath('data.service_hours', 5);
        Http::assertSentCount(1);
        $this->quote(array_replace($payload, ['service_hours' => 2]))->assertUnprocessable();
        Http::assertNotSent(fn ($request) => str_contains($request->url(), 'routes.googleapis.com'));
    }

    public function test_round_trip_quotes_two_directed_legs_and_requires_return_schedule(): void
    {
        $payload = array_replace($this->quotePayload(), ['service_type' => 'round_trip', 'return_leg' => [
            'pickup' => $this->quotePayload()['dropoff'], 'dropoff' => $this->quotePayload()['pickup'],
            'scheduled_at' => '2099-01-01T15:00:00Z',
        ]]);
        $this->quote($payload)->assertCreated()->assertJsonPath('data.pricing.total', 28000)
            ->assertJsonPath('data.return_leg.scheduled_at', '2099-01-01T15:00:00Z');
        Http::assertSentCount(4);
        unset($payload['return_leg']);
        $this->quote($payload)->assertUnprocessable();
    }

    public function test_unconfigured_categories_or_services_never_use_another_category_price(): void
    {
        $rate = $this->sql->table('vehicle_category_rates')->first();
        app(PricingCatalog::class)->deactivate('rates', $rate->id, 12);
        $this->quote()->assertUnprocessable()->assertJsonPath('error.code', 'quote_unavailable');
        $this->getJson('/api/v1/configuration')->assertOk()->assertJsonPath('data.capabilities.quotes', false);
        Http::assertNothingSent();
    }

    public function test_google_failure_never_persists_a_zero_or_partial_quote(): void
    {
        $this->geographyFailure = true;
        $this->quote()->assertStatus(503)->assertJsonPath('error.code', 'pricing_unavailable')
            ->assertDontSee('sensitive-provider-content')->assertDontSee('synthetic-pricing-secret');
        $this->assertSame(0, $this->sql->table('pricing_quotes')->count());
    }

    public function test_revision_change_during_maps_rejects_quote_and_rolls_back_idempotency(): void
    {
        $this->pricingRevisionRace = true;
        $this->quote(key: 'synthetic-revision-race-001')->assertConflict()->assertJsonPath('error.code', 'quote_unavailable');
        $this->assertSame(0, $this->sql->table('pricing_quotes')->count());
        $this->assertSame(0, $this->sql->table('mobile_idempotency')->count());
    }

    public function test_quote_rate_limit_has_retry_after_and_does_not_call_provider(): void
    {
        RateLimiter::hit('mobile-pricing:'.$this->pricingCustomerId, 60);
        for ($i = 1; $i < 20; $i++) {
            RateLimiter::hit('mobile-pricing:'.$this->pricingCustomerId, 60);
        }
        $this->quote()->assertStatus(429)->assertHeader('Retry-After')->assertJsonPath('error.code', 'rate_limited');
        Http::assertNothingSent();
    }

    public function test_resolve_returns_only_canonical_location_to_authenticated_customers(): void
    {
        $this->getJson('/api/v1/places/resolve?place_id=origin')->assertUnauthorized();
        Http::assertNothingSent();
        $headers = ['Authorization' => 'Bearer '.$this->pricingToken];
        $this->getJson('/api/v1/places/resolve?place_id=origin&language=es', $headers)->assertOk()
            ->assertJsonPath('data', ['place_id' => 'origin', 'address' => 'Google enriched private address',
                'latitude' => 34.0123, 'longitude' => -118.4567])
            ->assertJsonStructure(['meta' => ['correlation_id']])->assertHeader('Cache-Control', 'no-store, private')
            ->assertDontSee('90045')->assertDontSee('synthetic-pricing-secret');
        $this->assertSame(0, $this->sql->table('pricing_quotes')->count());
        Http::assertSentCount(1);
        $this->getJson('/api/v1/places/resolve?place_id=bad%20id', $headers)->assertUnprocessable();
        $this->getJson('/api/v1/places/resolve?place_id=origin&language=fr', $headers)->assertUnprocessable();
        Http::assertSentCount(1);
    }

    public function test_resolution_failure_and_rate_limit_are_safe_and_do_not_call_routes(): void
    {
        $headers = ['Authorization' => 'Bearer '.$this->pricingToken];
        $this->geographyFailure = true;
        $this->getJson('/api/v1/places/resolve?place_id=origin', $headers)->assertStatus(503)
            ->assertJsonPath('error.code', 'pricing_unavailable')->assertDontSee('sensitive-provider-content')
            ->assertDontSee('synthetic-pricing-secret');
        for ($attempt = 0; $attempt < 30; $attempt++) {
            RateLimiter::hit('mobile-pricing-places:'.$this->pricingCustomerId, 60);
        }
        $this->getJson('/api/v1/places/resolve?place_id=origin', $headers)->assertStatus(429)
            ->assertJsonPath('error.code', 'rate_limited')->assertHeader('Retry-After');
        Http::assertSentCount(1);
        Http::assertNotSent(fn ($request) => str_contains($request->url(), 'routes.googleapis.com'));
    }

    public function test_valid_place_ids_cannot_quote_different_operational_addresses_on_any_leg(): void
    {
        $base = $this->quotePayload();
        $round = array_replace($base, ['service_type' => 'round_trip', 'return_leg' => [
            'pickup' => $base['dropoff'], 'dropoff' => $base['pickup'], 'scheduled_at' => '2099-01-01T15:00:00Z',
        ]]);
        $hourly = array_replace($base, ['service_type' => 'hourly', 'service_hours' => 5]);
        $cases = [[$base, 'pickup.address'], [$base, 'dropoff.address'], [$hourly, 'pickup.address'],
            [$hourly, 'dropoff.address'], [$round, 'return_leg.pickup.address'], [$round, 'return_leg.dropoff.address']];
        foreach ($cases as [$payload, $field]) {
            data_set($payload, $field, 'Different distant customer-entered destination');
            $this->quote($payload)->assertUnprocessable()->assertJsonPath('error.code', 'validation_failed')
                ->assertJsonStructure(['error' => ['details' => [$field]]]);
        }
        Http::assertNotSent(fn ($request) => str_contains($request->url(), 'routes.googleapis.com'));
        $this->assertSame(0, $this->sql->table('pricing_quotes')->count());
        $this->assertSame(0, $this->sql->table('trips')->count());
    }

    public function test_resolved_address_accepts_only_deterministic_case_and_whitespace_normalization(): void
    {
        $payload = $this->quotePayload();
        $payload['pickup']['address'] = "  GOOGLE   enriched\nprivate address  ";
        $payload['dropoff']['address'] = "Google enriched\tprivate address";
        $this->quote($payload)->assertCreated()->assertJsonPath('data.pricing.total', 14000);
        $this->assertSame(1, $this->sql->table('pricing_quotes')->count());
    }

    public function test_resolved_coordinates_echoed_by_client_are_never_durable_quote_or_acceptance_intent(): void
    {
        $headers = ['Authorization' => 'Bearer '.$this->pricingToken];
        $resolved = $this->getJson('/api/v1/places/resolve?place_id=origin', $headers)->assertOk()->json('data');
        $payload = $this->quotePayload();
        $payload['pickup'] = $resolved;
        $payload['dropoff'] = array_replace($resolved, ['place_id' => 'destination']);
        $this->quote($payload)->assertCreated()->assertJsonPath('data.pickup.latitude', null)
            ->assertJsonPath('data.pickup.longitude', null)->assertJsonPath('data.dropoff.latitude', null);
        $stored = $this->sql->table('pricing_quotes')->first();
        foreach ([$stored->request, $stored->public_quote, $stored->snapshot] as $json) {
            $this->assertStringNotContainsString('34.0123', $json);
            $this->assertStringNotContainsString('-118.4567', $json);
        }
        $round = array_replace($payload, ['service_type' => 'round_trip', 'return_leg' => [
            'pickup' => $payload['dropoff'], 'dropoff' => $payload['pickup'], 'scheduled_at' => '2099-01-01T15:00:00Z',
        ]]);
        $intent = QuoteService::intent($round);
        foreach (['pickup', 'dropoff', 'return_leg.pickup', 'return_leg.dropoff'] as $field) {
            $this->assertNull(data_get($intent, $field.'.latitude'));
            $this->assertNull(data_get($intent, $field.'.longitude'));
        }
        $this->assertSame(QuoteService::fingerprint($intent), QuoteService::fingerprint(QuoteService::intent($intent)));
    }
}
