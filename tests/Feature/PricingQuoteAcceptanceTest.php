<?php

namespace Tests\Feature;

use App\Pricing\Catalog\PricingCatalog;
use EscobareLux\Core\Pricing\AcceptedQuotePrice;
use EscobareLux\Core\Trips\ManualTripService;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Tests\Support\PricingQuoteSqlTestCase;

final class PricingQuoteAcceptanceTest extends PricingQuoteSqlTestCase
{
    private function offer(array $payload = []): array
    {
        $body = $payload ?: $this->quotePayload();
        $quote = $this->postJson('/api/v1/quotes', $body, ['Authorization' => 'Bearer '.$this->pricingToken])
            ->assertCreated()->json('data');

        return [$body + ['quote_id' => $quote['id']], $quote];
    }

    private function accept(array $body, string $key = 'synthetic-accepted-price-001', ?string $token = null)
    {
        return $this->postJson('/api/v1/trips/requests', $body, [
            'Authorization' => 'Bearer '.($token ?? $this->pricingToken), 'Idempotency-Key' => $key,
        ]);
    }

    public function test_acceptance_creates_one_priced_pending_canonical_trip_without_payment_or_provider(): void
    {
        [$body, $quote] = $this->offer();
        Http::assertSentCount(3);
        $response = $this->accept($body)->assertCreated()->assertJsonPath('data.reservation_state', 'pending_confirmation')
            ->assertJsonPath('data.status.code', 'pending_confirmation')->assertJsonPath('data.reservation_method', 'manual_request')
            ->assertJsonPath('data.quote_id', $quote['id'])->assertJsonPath('data.pricing.total', 14000)
            ->assertJsonPath('data.quoted_total.amount_minor', 14000)->assertJsonPath('data.payment_status', 'pending')
            ->assertJsonPath('data.assigned_driver', null)->assertJsonPath('data.return_leg', null);
        $trip = $this->sql->table('trips')->find($response->json('data.id'));
        $this->assertSame('mobile_app', $trip->created_via);
        $this->assertSame('Unpaid', $trip->payment_status);
        $this->assertNull($trip->user_id);
        $this->assertNull($trip->suv_id);
        $this->assertEquals('140.00', $trip->total_amount);
        $this->assertEquals('0.00', $trip->tip_amount);
        $meta = json_decode($trip->metadata, true);
        $this->assertSame(11, $meta['pricing_quote']['accepted_by']);
        $this->assertArrayNotHasKey('quoted_by', $meta['manual_reservation']);
        $this->assertArrayNotHasKey('distance_meters', $meta['pricing_quote']['snapshot']);
        $stored = $this->sql->table('pricing_quotes')->where('uuid', $quote['id'])->first();
        $this->assertSame((int) $trip->id, (int) $stored->accepted_trip_id);
        $this->assertSame('accepted', $stored->status);
        $this->assertSame(1, $this->sql->table('trips')->count());
        $this->assertSame(1, (int) $this->sql->table('trip_number_sequences')->where('sequence_key', 'mobile')->value('last_number'));
        Http::assertSentCount(3);
    }

    public function test_replay_is_exact_after_expiry_but_new_intent_cannot_reuse_quote(): void
    {
        [$body] = $this->offer();
        $first = $this->accept($body)->assertCreated()->json();
        $this->travel(16)->minutes();
        try {
            $this->accept($body)->assertCreated()->assertExactJson($first);
            $this->accept($body, 'synthetic-accepted-price-002')->assertConflict()->assertJsonPath('error.code', 'quote_already_used');
        } finally {
            $this->travelBack();
        }
        $this->assertSame(1, $this->sql->table('trips')->count());
        $this->assertSame(1, $this->sql->table('mobile_idempotency')->count());
        Http::assertSentCount(3);
    }

    public function test_foreign_or_expired_quotes_never_allocate_a_number_or_leave_intents(): void
    {
        [$body, $quote] = $this->offer();
        $other = $this->customerToken(13);
        $this->accept($body, token: $other)->assertNotFound();
        $this->sql->table('pricing_quotes')->where('uuid', $quote['id'])->update(['expires_at' => now('UTC')->format('Y-m-d H:i:s')]);
        $this->accept($body)->assertConflict()->assertJsonPath('error.code', 'quote_expired');
        $this->assertSame(0, $this->sql->table('trips')->count());
        $this->assertSame(0, $this->sql->table('trip_number_sequences')->count());
        $this->assertSame(0, $this->sql->table('mobile_idempotency')->count());
        Http::assertSentCount(3);
    }

    public function test_changed_booking_intent_or_price_fields_cannot_change_an_offer(): void
    {
        [$body] = $this->offer();
        foreach ([['scheduled_at' => '2099-01-01T10:00:00Z'], ['vehicle_option_id' => 'other'],
            ['passenger_count' => 3], ['carry_on_luggage' => 2], ['flight_number' => 'CHANGED'],
            ['pickup' => array_replace($body['pickup'], ['address' => 'Another address'])],
            ['dropoff' => array_replace($body['dropoff'], ['place_id' => 'another-place'])]] as $index => $change) {
            $this->accept(array_replace($body, $change), 'synthetic-tamper-intent-'.str_pad((string) $index, 3, '0', STR_PAD_LEFT))
                ->assertConflict()->assertJsonPath('error.code', 'quote_unavailable');
        }
        $this->accept($body + ['total_amount' => '0.01'])->assertUnprocessable();
        $this->accept($body + ['payment_preparation_id' => 'fake'])->assertUnprocessable();
        $this->assertSame(0, $this->sql->table('trips')->count());
        $this->assertSame(0, $this->sql->table('mobile_idempotency')->count());
        Http::assertSentCount(3);
    }

    public function test_tariff_changes_do_not_reprice_and_admin_confirm_preserves_accepted_amount(): void
    {
        [$body] = $this->offer();
        $rate = $this->sql->table('vehicle_category_rates')->first();
        app(PricingCatalog::class)->save('rates', ['price_per_mile_minor' => 1700], 12, $rate->id);
        $tripId = (int) $this->accept($body)->assertCreated()->json('data.id');
        try {
            app(ManualTripService::class)->quote($this->sql, $tripId, 12, 99999);
            $this->fail('Administrator repriced an accepted quote.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('amount_minor', $exception->errors());
        }
        $confirmed = app(ManualTripService::class)->confirm($this->sql, $tripId, 12);
        $this->assertSame('confirmed', $confirmed->reservation_state);
        $this->assertSame('Unpaid', $confirmed->payment_status);
        $this->assertEquals('140.00', $confirmed->total_amount);
        $this->assertEquals('140.00', app(ManualTripService::class)->confirm($this->sql, $tripId, 12)->total_amount);
        Http::assertSentCount(3);
    }

    public function test_round_trip_returns_two_immutable_legs_in_one_pending_request(): void
    {
        $payload = array_replace($this->quotePayload(), ['service_type' => 'round_trip', 'return_leg' => [
            'pickup' => $this->quotePayload()['dropoff'], 'dropoff' => $this->quotePayload()['pickup'],
            'scheduled_at' => '2099-01-01T16:00:00Z',
        ]]);
        [$body] = $this->offer($payload);
        $trip = $this->accept($body)->assertCreated()->assertJsonPath('data.service_type', 'round_trip')
            ->assertJsonPath('data.return_leg.scheduled_at', '2099-01-01T16:00:00Z')
            ->assertJsonPath('data.pricing.total', 28000)->json('data');
        $stored = $this->sql->table('trips')->find($trip['id']);
        $snapshot = json_decode($stored->metadata, true)['pricing_quote']['snapshot'];
        $this->assertSame(['outbound', 'return'], array_column($snapshot['legs'], 'kind'));
        $this->assertSame(1, $this->sql->table('trips')->count());
        Http::assertSentCount(4);
    }

    public function test_accepted_trip_uses_normalized_stored_intent_and_keeps_nonprice_notes(): void
    {
        $payload = $this->quotePayload();
        $payload['pickup']['latitude'] = 35;
        $payload['pickup']['longitude'] = -117;
        [$body] = $this->offer($payload);
        $body['pickup']['latitude'] = 36;
        $body['pickup']['longitude'] = -116;
        $this->accept($body + ['notes' => 'Customer provided note'])->assertCreated()
            ->assertJsonPath('data.pickup.latitude', null)->assertJsonPath('data.pickup.longitude', null)
            ->assertJsonPath('data.notes', 'Customer provided note');
        $meta = json_decode($this->sql->table('trips')->first()->metadata, true);
        $this->assertNull($meta['manual_reservation']['pickup']['latitude']);
        $this->assertNull($meta['manual_reservation']['pickup']['longitude']);
    }

    public function test_core_guard_rejects_strip_marker_missing_link_and_money_edits_but_allows_other_metadata(): void
    {
        [$body] = $this->offer();
        $id = (int) $this->accept($body)->assertCreated()->json('data.id');
        $trip = $this->sql->table('trips')->find($id);
        $values = ['metadata' => $trip->metadata, 'base_fare' => (string) $trip->base_fare,
            'total_amount' => (string) $trip->total_amount, 'tip_amount' => (string) $trip->tip_amount];
        $extra = json_decode($trip->metadata, true);
        $extra['calendar'] = ['state' => 'pending'];
        AcceptedQuotePrice::assertUnchanged($this->sql, $id, $trip->metadata, array_replace($values, ['metadata' => $extra]));
        foreach ([['base_fare' => '0.01'], ['total_amount' => '0.01'], ['tip_amount' => '1.00'],
            ['metadata' => '{}'], ['metadata' => ['pricing_quote' => ['id' => 'another']]]] as $change) {
            try {
                AcceptedQuotePrice::assertUnchanged($this->sql, $id, $trip->metadata, array_replace($values, $change));
                $this->fail('An immutable accepted amount or marker was changed.');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('pricing_quote', $exception->errors());
            }
        }
        $this->sql->table('pricing_quotes')->where('accepted_trip_id', $id)->update(['accepted_trip_id' => null]);
        $this->expectException(ValidationException::class);
        AcceptedQuotePrice::assertUnchanged($this->sql, $id, $trip->metadata, $values);
    }

    public function test_legacy_manual_request_and_quote_remain_available(): void
    {
        $id = (int) $this->accept($this->quotePayload())->assertCreated()
            ->assertJsonPath('data.reservation_state', 'pending_quote')->assertJsonPath('data.pricing', null)->json('data.id');
        $quoted = app(ManualTripService::class)->quote($this->sql, $id, 12, 12345);
        $this->assertSame('pending_confirmation', $quoted->reservation_state);
        $this->assertEquals('123.45', $quoted->total_amount);
        $this->assertFalse(AcceptedQuotePrice::marked($quoted->metadata));
        Http::assertNothingSent();
    }

    public function test_failure_after_trip_insert_rolls_back_trip_number_quote_and_intent(): void
    {
        [$body] = $this->offer();
        $this->sql->listen(function ($event) {
            if (str_starts_with($event->sql, 'update "pricing_quotes"') && in_array('accepted', $event->bindings, true)) {
                throw new \RuntimeException('Synthetic persistence failure after canonical Trip creation.');
            }
        });
        $this->accept($body)->assertStatus(503);
        $this->assertSame(0, $this->sql->table('trips')->count());
        $this->assertSame(0, $this->sql->table('trip_number_sequences')->count());
        $this->assertSame(0, $this->sql->table('mobile_idempotency')->count());
        $quote = $this->sql->table('pricing_quotes')->first();
        $this->assertSame('available', $quote->status);
        $this->assertNull($quote->accepted_trip_id);
        Http::assertSentCount(3);
    }
}
