# Owned pricing quotes

The authenticated mobile API now uses the shared configured pricing engine at
`POST /api/v1/quotes` (201) and `GET /api/v1/quotes/{quote_id}` (200). Responses
retain the published `data/meta`, `Quote` and integer-cent `PricingBreakdown`
shapes. A quote is not a confirmed reservation, payment or allocation.

Use the existing `QuoteRequest`: service `point_to_point`, `airport`, `hourly` or
`round_trip`, UTC `scheduled_at`, Los Angeles timezone, one opaque
`vehicle_option_id`, passenger/luggage counts, and pickup/dropoff Location objects.
For pricing each relevant location must carry a selected nonblank Google Place ID.
The backend verifies it; client addresses, coordinates, ZIPs, distances and prices
are never pricing authorities. Location coordinates may remain null. Round trips
also require `return_leg` with pickup, dropoff and a UTC schedule after outbound.
Hourly requires whole `service_hours` meeting the category minimum, within 1–24.

`GET /api/v1/service-types` lists active service identifiers, names, descriptions
and order. `GET /api/v1/vehicle-categories` lists existing category codes, pricing
availability and minimum hours, without internal rates. A published vehicle
preference does not promise an operational assignment or require `available=true`.

No coupon, membership, package, points redemption or additional-stop pricing is
implemented here. Empty stops and zero points are accepted; unsupported requests
and unknown price/distance/ZIP fields fail 422 rather than being silently ignored.
Only published categories with active configurations can quote; another category's
tariff is never a fallback. Provider/configuration failures remain controlled.

Quotes are owned by both the current authenticated User and linked Customer.
Unowned/missing IDs return 404. Reading an expired quote returns its original
price with `status=expired`, never a recalculated amount. A consumed quote becomes
unavailable for a new acceptance. The owner must obtain a fresh offer before
accepting after expiry. Tariff changes leave existing valid quote prices intact.

`PRICING_QUOTE_TTL_SECONDS` controls `pricing.quote_ttl_seconds`, default 900.
The effective lifetime is bounded to 60–3600 seconds and cannot exceed pickup time.
No rate or fare amount is configured in source or the environment.

`Idempotency-Key` is optional for quotes to preserve existing callers. A supplied
16–128-character key replays the same completed owner/operation/request response
before Google calls; a different body with that key returns 409. Without a key,
each successful request creates a fresh quote. Rate limiting permits 20 fresh
attempts per Customer per minute, with 429 and Retry-After. Provider work happens
outside SQL transactions; a short transaction then checks the pricing revision
and vehicle eligibility before persisting. Concurrent initially unseen keys may
both perform provider work, but only one quote commits for one intent. Changed
configuration during resolution produces 409 and no partial quote or intent.

Pricing snapshots retain commercial decisions, rule identifiers and amounts, not
Google-enriched addresses/ZIPs/coordinates/route metrics. The stored/public booking
intent remains the customer-submitted Location plus Place IDs. See
[Google geography and retention](google-pricing-geography.md). The administrative
simulator calls the same `QuoteService::preview` and may show transient geography;
there is no separate JavaScript fare authority.

Capabilities enable quotes only after schema, key and active category pricing are
available. Payments and automatic reservations remain disabled. An accepted offer
uses the existing manual request and administrator-confirmation flow, described
in the [mobile contract](mobile-api.md); it must preserve this stored amount.

Guarded memory-only/mock-HTTP coverage includes ownership, expiry, idempotent
replay/conflict, tariff immutability, configuration races, request tampering,
hourly/round-trip, capacity, public-field limits, provider failures and rate limits.
No real provider, production Core migration, billing or concurrent MySQL load
verification is claimed. Exact results are recorded in `odd/tasks/pricing-engine.md`.
