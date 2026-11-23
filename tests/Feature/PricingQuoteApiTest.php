<?php

namespace Tests\Feature;

use App\Pricing\Catalog\PricingCatalog;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Tests\Support\PricingQuoteSqlTestCase;

final class PricingQuoteApiTest extends PricingQuoteSqlTestCase
{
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
            ->assertJsonPath('data.pickup.address', 'Customer submitted origin')->json('data');
        $this->getJson('/api/v1/quotes/'.$quote['id'], ['Authorization' => 'Bearer '.$this->pricingToken])
            ->assertOk()->assertJsonPath('data', $quote)->assertDontSee('price_per_mile')->assertDontSee('snapshot');
        $stored = $this->sql->table('pricing_quotes')->first();
        $all = $stored->snapshot.$stored->request.$stored->public_quote;
        foreach (['Google enriched', '34.0123', '-118.4567', '90045', '32187', '1500', 'distance_miles_numerator'] as $private) {
            $this->assertStringNotContainsString($private, $all);
        }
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
        ])->assertDontSee('700');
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
}
