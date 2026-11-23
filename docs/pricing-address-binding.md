# Verified pricing locations

Pricing must bind the address used operationally to the Place ID used for routing.
Verifying a cheap Place ID while accepting arbitrary destination text would let a
customer obtain a price for a different journey.

After autocomplete selection, authenticated mobile clients call
`GET /api/v1/places/resolve?place_id=...&language=en|es`. `place_id` is required;
`language` is optional and defaults to the existing canonical provider locale.
The response is the existing `data`/`meta` envelope with exactly a Location:
`address`, `place_id`, `latitude`, `longitude`. No ZIP, country, raw provider fields,
pricing rules or private key are exposed. The same Google adapter performs the
resolution; there is no second mapping provider or persistent geography cache.

Use the returned canonical address and Place ID in the quote request. Autocomplete
text may be a POI alias rather than a formatted street address, so it must not be
submitted unchanged without this selection step. Editing the address must clear
its selected Place ID and require selection again. UI language does not change
the canonical resolution locale: quote verification must resolve the same text.

QuoteService resolves and verifies all supplied addresses before requesting any
road routes, including both Round Trip legs and hourly pickup/optional dropoff.
Only case, surrounding whitespace and runs of whitespace are normalized. There
is no fuzzy matching, street abbreviation substitution, POI alias guessing or
trust in supplied ZIP/distance/coordinates. Mismatch returns validation_failed
HTTP 422 with a field error such as `return_leg.dropoff.address`; no quote or Trip
is created. The existing unpriced manual-request workflow is unchanged.

Place resolution permits 30 calls per Customer per minute and returns 429 with
Retry-After when exhausted. Provider failure is a safe pricing_unavailable 503;
provider payloads/keys are not logged or included in errors. Normal mobile
authentication and no-store headers apply. The administrator selection path is
`GET /admin/pricing/places/resolve?place_id=...`, guarded by the existing exact-admin
session and shared autocomplete/resolution rate budget.

Resolved coordinates/geography are transient even when echoed back by a client.
`QuoteService::intent` sets coordinates to null in pickup, dropoff and return
locations, and public/stored quotes use that normalized commercial intent. Its
fingerprint uses the same normalized shape, so later acceptance cannot introduce
provider coordinates into the canonical Trip. Commercial booking stores the
customer-selected bound address and Place ID; provider ZIPs, route distances,
durations, raw responses and coordinates stay out of durable snapshots/logs.
See [Google adapter constraints](google-pricing-geography.md) and the final
[Pricing Engine guide](PRICING_ENGINE.md) for deployment and attribution limits.

Verification uses mocked Google requests and the guarded memory-only runner.
Tests cover resolver authentication/schema/whitelist/rate failures, every
outbound/return/hourly address mismatch before Routes, deterministic normalization,
and coordinate erasure in durable request/public quote/acceptance intent.
This is source and fixture evidence, not live Google or database deployment proof.

Observed guarded `PricingQuoteApiTest|PricingAdminTest|CorePackageTest` passed
31 tests / 573 assertions (PHP 8.4.21, PHPUnit 11.5.56, 5.979 seconds, 54 MB).
The only initial resolver assertion failure was JSON object key order in a test;
correcting its expected ordering left the public fields unchanged. Final combined
selection additionally including `ManualTripRequestTest` passed 37 tests / 667
assertions (10.875 seconds, 54 MB). Its old forbidden-field case was updated from
the now-supported quote_id to the still-forbidden amount_minor; all no-side-effect
assertions remain. Broader acceptance/deployment evidence is recorded separately.
