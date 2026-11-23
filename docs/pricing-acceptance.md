# Accepting a fixed quote with administrator review

`POST /api/v1/trips/requests` retains its existing 201 Trip response. Without
`quote_id` it still creates an unpriced `pending_quote` request. With `quote_id`
it consumes an owned, valid offer into the **same canonical Trips table** at
`pending_confirmation`. A required Idempotency-Key covers both paths.

Acceptance matches the quote's normalized booking intent: service, schedules,
timezone, vehicle preference, locations/Place IDs, return leg, capacity, duration
and flight details. No client money fields are accepted. Coordinates have no
pricing authority and normalize to null. Customer notes may be supplied separately
because they do not change price. No Google call, payment preparation, charge,
driver assignment or calendar event occurs during acceptance.

One short transaction locks the owned quote, rejects expiry or prior consumption,
creates the existing manual Trip, applies the stored USD amount and links its ID
back to the quote. The sequence number, Trip, quote consumption and idempotency
receipt commit together. A failure leaves no partial Trip, used quote or number.
An exact completed retry returns its original receipt, even after offer expiry.
A new intent attempting to consume that quote again receives 409. Another owner
receives 404; an unused expired quote receives `quote_expired`/409.

The snapshot in `metadata.pricing_quote` records offer ID, acceptance time/actor,
public pricing and commercial-only internal decisions. It retains no enriched
Google route metrics/ZIPs/coordinates. Existing `manual_reservation` metadata still
drives pending/confirmed customer status. `quoted_at` records customer acceptance,
not a fabricated administrator action; no `quoted_by` administrator is invented.

The admin can confirm availability using the existing confirmation action. Tariff
changes after an offer or acceptance do not recalculate it. Recotizing an accepted
request is rejected: changing its commercial agreement requires a fresh customer
acceptance rather than silently modifying an accepted price. No new automatic
reservation or payment API is enabled by this flow.

Round-trip acceptance keeps two independently priced immutable legs, including a
return pickup schedule, inside one customer reservation. Existing Dispatch
`trip_type` strings are preserved; `round_trip` is expressed in customer metadata.
This delivers one pending reservation, not two independently assignable driver
jobs. Admin review must account for the visible return details before confirmation.

## Shared price protection

`EscobareLux\Core\Pricing\AcceptedQuotePrice` consults the authoritative accepted
quote linked by Trip ID and preserves base fare, total and zero tip. It also
forbids removing/changing the original quote marker, preventing a two-step
strip-marker/reprice bypass. Unmarked legacy Trips perform no quote-table query.
Nonprice metadata (including calendar state) and notes remain editable.

The shared manual-domain service prevents recotization and checks the accepted
price before confirmation. Dispatch's normal Eloquent saving hook invokes the
same guard using original metadata and raw monetary attributes, including after
confirmation. Running before dirty/decimal-cast comparisons also rejects fractional
cents that Eloquent might otherwise consider unchanged. Finite legacy numeric
amounts are converted to strings for strict decimal validation without float fare
arithmetic or rounding. Missing guard
installation/evidence fails closed for marked Trips while leaving legacy behavior
intact. Both hosts must refresh the same installed Core package before enabling
pricing acceptance. Raw SQL, query-builder updates and explicitly suppressed
model events bypass Eloquent hooks; this is an application/domain guard, not a
database trigger or a grant to alter accepted records through those bypasses.

The published Trip DTO exposes `quote_id`, accepted public `pricing` and optional
`return_leg`; it never serializes internal pricing snapshots. Legacy Trip shapes
remain unchanged. See the [mobile contract](mobile-api.md), [quotes API](pricing-quotes-api.md)
and [deployment guide](PRICING_ENGINE.md) for rollout/configuration and integration.

Observed verification uses only guarded SQLite-memory fixtures and fake HTTP.
Acceptance tests cover ownership, expiry, idempotent retry, booking/money tampering,
fixed prices after tariff updates, legacy requests, admin confirmation, round trip,
marker protection and atomic rollback after Trip creation. Dispatch's focused
tests cover direct Eloquent money edits, strip-marker attempts, missing evidence,
nonprice changes and unchanged legacy updates. No live schema/provider/MySQL-load
verification is implied. Rollback source guards together with acceptance routes;
never remove persisted accepted quotes or their canonical Trips.
