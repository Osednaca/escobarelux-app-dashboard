# Escobare Lux pricing engine

This module prices the customer app and administrator simulator inside the existing
Laravel customer application. It uses the same Core database and the same canonical
`trips` as Dispatch. No separate booking domain, tenant, database or Moovs integration
is introduced. The mobile implementation is a separate task using the copyable
[mobile agent prompt](mobile-pricing-handoff.md).

## Business outcome

A customer requests a backend quote, sees its final USD price and accepts it into
one canonical Trip **pending administrator confirmation**. Acceptance fixes the price.
An administrator explicitly confirms later. Neither step charges a card or asserts
vehicle/driver availability. Existing unpriced manual requests remain available;
their administrator quotation process is preserved.

No production fares are embedded in source or installed by a seeder. A fresh pricing
installation has four editable service definitions and one revision-lock row, with
no category tariffs, zones, quotes or audit entries. Operators enter real tariffs.
Unconfigured or invalid pricing fails safely instead of returning a zero/sample fare.

## Architecture and data ownership

- `App\Pricing\Engine\PricingEngine` is the single deterministic calculation entry
  point. It receives trusted geography and a category configuration and returns
  money, selected calculation methods and an internal result. It makes no HTTP/SQL
  calls. `PricingMath` performs exact integer/rational arithmetic.
- `App\Pricing\Catalog\PricingCatalog` reads and mutates pricing configuration on
  the explicit Core connection. `CatalogValidation` validates complete candidates.
  Administrative mutations serialize on `pricing_revisions` row 1 and commit the
  configuration, before/after audit and revision increment atomically.
- `App\Services\GoogleMaps\GoogleMapsService` reuses the server-only autocomplete
  configuration. Selected Place IDs are resolved through Places API (New); Routes
  API provides independently calculated driving legs. HTTP occurs outside pricing
  SQL locks. Only request-local duplicate suppression is used.
- The owned quote application layer validates account/Customer, published vehicle
  preference, active service/category and capacities, resolves trusted geography,
  rechecks configuration before storage and persists an immutable commercial offer.
  Public resources expose explicit DTOs, never raw models or internal rules.
- Acceptance uses the shared manual Trip domain and existing mobile idempotency
  infrastructure. A consumed quote has a unique accepted Trip link. Existing
  `trips.user_id` continues to mean the assigned driver; it is never the customer.

Category identity is the existing `mobile_vehicle_options.category` string. It is
not the individual `suvs.id`, and this feature creates no duplicate category table.
The request still selects an opaque `vehicle_option_id`; the server resolves its
category. Never silently substitute another category's tariff. Unknown capacities
stay unknown and a catalog preference is not allocation.

See the [schema impact report](pricing-schema-impact.md) for the inspection of all
existing migration/model/usage boundaries before the additive definition.

## Calculation rules

Point-to-point and airport services follow this strict order for each leg:

1. Resolve the two verified US locations and driving route.
2. Match active ZIP zones and an active category-specific bidirectional zone rate.
3. If found, use that fixed rate exclusively, even below a mileage fare or minimum.
4. Otherwise match one active distance tier: `fixed`, or `per_mile` applied to the
   **entire** leg distance. This is not progressive block pricing.
5. If no tier matches, use that category's standard per-mile rate.
6. Apply `max(calculated distance price, minimum trip price)`. Do not add the minimum.

Intervals are `(lower, upper]`, with zero included when the first lower bound is
zero. Therefore 10 miles uses a 0–10 tier, 10.5 uses a 10–13 tier, and 13 still uses
10–13. An upper bound may be null for the final unlimited tier. Active overlaps or
multiple overlapping unlimited tiers are rejected; gaps use the standard rate.

Hourly uses only configured hourly cents multiplied by the requested whole hours.
Hours must be 1–24 and at least the category minimum. Zone, distance and per-trip
minimum rules do not participate. The backend rejects shorter durations.

Round trip receives separate outbound and return locations/schedules. Each direction
is routed and priced independently, then the two leg amounts are summed. Two equal
zone matches therefore apply the zone rate twice; no general doubling assumption
exists. Both legs stay in the one quote/request rather than creating duplicate
Dispatch Trips or implying separate driver assignments.

The public airport code stays `airport`, preserving existing clients. Internal
behaviour slugs cannot be edited from the dashboard. No automatic LAX fee, toll,
night/weekend/holiday surcharge, demand rule, stop surcharge or new discount is
added. Existing Dispatch fee/payment behaviour is unchanged.

### Precision and validation

USD values are integer cents, bounded to the existing Trip money range. Never use
binary floating point to calculate fares. One mile is exactly 1,609,344 millimetres;
the engine compares decimal-mile interval bounds using exact rational integers.
Google supplies integer metres. Mileage charges round half-up to cents per leg;
round-trip total sums those rounded leg amounts. No early rounding of miles occurs.
Zero/negative fares, invalid precision, overflow and missing required rates fail.

ZIPs are five-character strings, including leading zeroes. ZIP+4 normalizes to its
first five digits. A ZIP can belong to only one active zone; inactive memberships
do not claim its unique active slot. Zone-rate pairs are normalized to one ordered
pair, so A↔B and B↔A cannot duplicate a category rate. Disabling a zone disables its
effect without deleting quote history.

## Immutable quotes and recovery

Quotes belong to the authenticated Core User **and** its linked Customer. No guest
quote or unverified contact linking is added. Missing and foreign IDs are treated
as not found. Expiry is enforced when accepting, with future outbound and return
times and matching original request intent. Tariff edits do not reprice valid
quotes, accepted Trips or confirmed Trips.

Offer lifetime is `pricing.quote_ttl_seconds`, optionally set using
`PRICING_QUOTE_TTL_SECONDS` (default 900 seconds). Runtime bounds it to 60–3600
seconds and caps expiry at the future pickup instant. This setting changes offer
lifetime only, never a fare. `.env.example` is deliberately preserved; operators
may supply the optional value through their existing private configuration.

Quote creation supports an optional Idempotency-Key. Supplied keys replay the same
account/input result; conflicting input is rejected. No header preserves the prior
fresh-quote behaviour. Trip acceptance always requires its own stable intent key.
Quote consumption and canonical Trip creation/linking are atomic; retrying the same
acceptance key/body returns the original result. Another key cannot consume the
same quote again. Unknown network outcomes require replay/recovery, not a new key.

The accepted Trip stores backend-authoritative pricing and remains
`reservation_method=manual_request`, `pending_confirmation`. An administrator cannot
silently replace an accepted engine price through the old manual quotation action.
Administrator confirmation remains separate; no Stripe PaymentIntent or payment
success is fabricated. Automatic `POST /trips` retains its 202 operation contract
and remains unavailable, as do payment preparations.

## Google configuration, content lifetime and latency

Use the existing server `GOOGLE_API_KEY` (`mobile.google_places_key`), with Places
API (New) and Routes API enabled and suitable API/backend restrictions. Never copy
the key to React Native. The feature adds no SDK dependency. Configure trusted
server secrets through the existing deployment process, outside Git.

The mobile field must retain a selected Place ID. Legacy Location DTO fields remain
nullable for compatibility, but free text/client coordinates alone cannot establish
verified pricing geography: live quoting rejects insufficient intent with 422.
After autocomplete, the customer app calls authenticated `GET /places/resolve`,
shows the canonical resolved Location, and submits that approved address/ID pair.
The backend compares the submitted label to verified Place Details using only
case/whitespace normalization, rejecting mismatches instead of pricing one place
and writing a different operational address. This supports POI suggestion aliases
without fuzzy matching or permanent enrichment caching. The administrator simulator
uses its own protected resolver for the same selection process.
Missing verified ZIP still permits distance pricing. Google failure without valid
geography returns a safe error; no straight-line or guessed-distance fallback exists.

Provider enrichment is **transient**: formatted Google addresses, coordinates, ZIPs,
distance, duration and raw responses are not permanent quote/Trip audit snapshots.
Keep commercial money, rule decisions/revision and customer-submitted booking intent
and allowed Place IDs. The original requested historical road-metric snapshot is
deliberately limited by the provider's retention rules. The authenticated simulator
may display fresh transient geography with required attribution. See the verified
[Google adapter guide](google-pricing-geography.md), including its official Places,
Routes, retention and attribution references.

The adapter uses bounded timeouts and no automatic billed retries. Four distinct
Place Details requests plus two directed Routes requests can take about 36 seconds
at their configured limits. The mobile agent should inspect its existing transport
and configure a bounded quote timeout around 45–60 seconds, ignoring cancelled or
out-of-order results. Configure PHP/web-server/proxy request limits consistently
before rollout; this implementation does not silently alter running server limits.

## Administrator configuration

Use the separate customer dashboard's **Pricing** section with an existing exact
`admin` account. Dashboard CSRF/session isolation stays unchanged. Configuration
mutations are audited; never enter production fares by editing source or examples.

1. Review **Service Types**: edit labels/descriptions/order and enable only offered
   services. Public behaviour codes remain immutable.
2. Select a published category in **Vehicle Rates**. Enter actual USD per-mile,
   minimum-trip, hourly and minimum-hour values and activate the configuration.
   Individual published vehicle preferences share their category tariff. Missing
   category configuration must be corrected rather than borrowing another fare.
3. Add **Distance Pricing** tiers with decimal-mile bounds, fixed/per-mile type and
   real monetary amount. Null upper bound means unlimited. Resolve overlap errors
   before activation; per-mile tiers price the full distance.
4. Create **Pricing Zones**, pasting comma/newline-separated ZIPs. Check leading
   zeroes, normalized duplicates and active-zone conflicts; disable rather than
   delete a zone whose configuration has history.
5. Add a **Zone Pricing** rate for a zone pair/category. It is bidirectional and
   replaces all distance/minimum rules. Do not enter a reverse duplicate.
6. Use **Pricing Simulator** for the actual service/category/selected Place IDs,
   hours or return leg. Its result comes from the same engine as mobile quotes.
   Internal methods/rules and transient geography are administrator-only; no real
   reservation or payment is created. Confirm the Google attribution is visible.

The UI's USD amount inputs and displayed examples are not a production rate list.
An operator must supply real fares, validate representative routes in both
directions, hourly minima and tier boundaries, then coordinate mobile rollout.

## Additive migration and deployment

The only new Core schema definition is
`packages/core/database/migrations/2026_11_23_000007_create_pricing_engine_tables.php`.
It creates service types, category rates, distance tiers, zones/ZIP memberships,
zone rates, pricing revision/audit and owned quotes. It adds no existing Trip column
and rewrites no users, Trips, snapshots, fees, statuses or sources. Quote legs are
retained within quote snapshots; no separate bookings/quote-leg table is needed.

The source feature originally shipped without applying live schema. The separately
authorized local rollout below is now complete. Dispatch remains the sole Core
migration executor; other environments still require the following preflight:

1. Verify the explicit existing Core target and an existing migrations ledger.
   Abort if either is absent, any new table name collides, or an installed package
   differs from the reviewed source. Never create another database or replay history.
2. Take a private consistent backup, verify it, and capture original schema/row
   fingerprints. Include current users, Trips, Customers, settings and ledger.
3. Distribute the reviewed Core definition using the existing
   [Core package procedure](../packages/core/README.md). Verify the installed source
   hash against the reviewed definition in both hosts; do not run a broad Composer
   update or unrelated migrations.
4. From the **Dispatch release directory only**, an operator may use the exact-file
   commands below after confirming its normal provider boot performs no unreviewed
   writes. Stricter deployments must use the established minimal exact-file Core
   Migrator procedure instead, avoiding normal application provider boot.

```sh
php artisan migrate:status --database=mysql --path=vendor/escobarelux/core/database/migrations/2026_11_23_000007_create_pricing_engine_tables.php
php artisan migrate --database=mysql --path=vendor/escobarelux/core/database/migrations/2026_11_23_000007_create_pricing_engine_tables.php --force
```

5. Verify all original fingerprints are unchanged, exactly the one pricing ledger
   entry was added, and only the nine intended tables appear. Expect four service
   rows and one revision singleton; tariff/zone/quote/audit tables stay empty.
6. Deploy/rebuild the customer application using its existing locked dependencies,
   independent app key and Core settings. Configure the server Google key/APIs,
   real fares and request limits. Update mobile contract artifacts and install the
   compatible mobile build before advertising 1.2.0 readiness to strict old clients.

Run frontend checks/build from the customer application, not Dispatch:

```sh
npm run dashboard:typecheck
npm run build
npm run contract:check
```

Do not run customer-app default migrations, `migrate:fresh`, reset, destructive
rollback, production seeders or a history-wide migration command. `down()` rejects
before SQL; rollback source/routes/readiness while preserving shared pricing/Trip
evidence. Disabling new quoting does not invalidate an accepted fixed-price Trip.

### Observed local activation — November 23, 2026

The existing local Core was backed up and only the exact pricing definition was
applied through the minimal Dispatch-side Migrator. Nine tables were added; the
pricing migration is the sole new ledger entry, batch 26 (45 ledger rows total).
All 37 original table rows/schema/indexes/FKs and prior ledger entries remained
unchanged. The customer application's catalogue now recognizes the installed module.
See [the ODD evidence](../odd/tasks/pricing-engine.md) for the private backup's
location/hash, exact checks and commit boundaries. No general migration history ran.

The user subsequently authorized these real **SUV** settings, saved atomically
through the catalogue with five audit entries and revision 5:

| Configuration | Amount and scope |
| --- | --- |
| General distance tier | 0–10 road miles inclusive, fixed $79; applies beyond LAX too. |
| LAX ↔ Disneyland | $190 per leg, bidirectional ZIP-zone rate; takes priority over the distance tier. |

The zones use ZIP [90045 for LAX](https://www.flylax.com/lax-frequently-asked-questions-faq)
and [92802 for Disneyland](https://plandisney.disney.go.com/question/address-disney-land-please-618972/),
representing postal areas rather than terminal/park geofences. Both matching
round-trip legs total $380. No standard per-mile or hourly fare was invented;
unsupported journeys return controlled unavailability. Minimum trip is zero so
the configured fixed tier remains exactly $79.

Independent read-only verification of the actual saved catalogue passed the pure
engine at 0/5/10 miles, non-LAX five miles, both zone directions and both-leg return,
plus unsupported distance/Hourly cases. Original business data, table structures,
protected sources and migration ledger remained intact. No real Google route,
reservation or payment was created by these activation checks. A compatible mobile
build and enabled Google APIs still require their own integration verification.

## API and operational verification

The authoritative examples/schemas are [OpenAPI](../openapi.yaml) and the
[mobile API guide](mobile-api.md). Authentication uses the existing Sanctum bearer
token; catalogs and quotes are owned/authenticated and never public secrets.
Public success envelopes remain `data/meta`; all amounts remain cents, not a new
decimal `total_price` string. The fixture manifest is synthetic and mock-only.

### Request example

Use the configured API origin, an actual signed-in customer token, a published
vehicle option and Google-selected Place IDs. The following IDs/amounts are
illustrative, not a fare list or valid Google fixtures. Headers:

```http
POST /api/v1/quotes
Authorization: Bearer <customer-token>
Content-Type: application/json
Idempotency-Key: <optional-quote-intent-uuid>
```

```json
{
  "service_type": "point_to_point",
  "scheduled_at": "2026-12-01T23:00:00Z",
  "timezone": "America/Los_Angeles",
  "pickup": {
    "address": "Resolved canonical pickup address approved by customer",
    "latitude": null,
    "longitude": null,
    "place_id": "selected-google-origin-place-id"
  },
  "dropoff": {
    "address": "Resolved canonical destination address approved by customer",
    "latitude": null,
    "longitude": null,
    "place_id": "selected-google-destination-place-id"
  },
  "vehicle_option_id": "suv_1",
  "passenger_count": 3,
  "carry_on_luggage": 1,
  "checked_luggage": 2,
  "stops": [],
  "flight_number": null
}
```

HTTP 201 returns a complete `QuoteResponse`; read the quote ID from `data.id`, its
fixed display total from `data.pricing.total` and expiry from `data.expires_at`.
For example, `total=25000` with `currency=USD` displays **$250.00 USD**, without
revealing internal mileage or zone rules. The complete response and asymmetric
round-trip examples are the schema-validated fixtures
`createQuote/default`, `createQuote/round_trip` and
`requestManualTrip/accepted_pricing_quote`, not abbreviated substitute DTOs.

Accept by sending the **same booking fields** above plus
`"quote_id": "<data.id from the quote>"` to `POST /api/v1/trips/requests`, with a
separate **required** acceptance Idempotency-Key. Do not send any amount, payment,
source, driver or Customer identifier. HTTP 201 returns `TripResponse` with
`data.reservation_state=pending_confirmation`, the accepted `quote_id` and a matching
public `pricing` / `quoted_total`. Display the server's canonical reference.

Round trip changes `service_type` to `round_trip` and includes
`return_leg: {pickup: <Location>, dropoff: <Location>, scheduled_at: <later UTC Z>}`
in quote creation and acceptance. Hourly includes configured-valid `service_hours`
and may use null dropoff. `GET /quotes/{quote_id}` uses the same bearer account;
it never accepts an owner ID from the client.

Verification uses the repository's guarded PHPUnit command, constant-DSN SQLite
memory, mocked Google HTTP and strict contract/type/build checks. The migration
definition is applied only to memory fixtures in automated tests. MySQL/MariaDB
deployment, real Maps configuration/billing, physical mobile flows and load remain
separate acceptance evidence. Exact observed final results and the changed-file
inventory are recorded at the verified feature boundary in
[odd/tasks/pricing-engine.md](../odd/tasks/pricing-engine.md).

### Observed verification — 2026-11-23

- Final guarded backend suite: **441 tests / 4,441 assertions**, zero failures,
  errors or skips, 43.588 seconds / 70 MB, PHP 8.4.21 and PHPUnit 11.5.56.
- Runtime conformance: **51 operations / 96 actual HTTP responses**, validating
  captured isolated Laravel responses against OpenAPI. Both pricing catalogs return
  actual configured rows; missing Google credentials use the controlled resolver
  error. Positive selected-place verification is covered by mocked unit/browser tests.
- Contract: **51 operations / 97 schemas / 181 fixtures**, 39 negative cases,
  reproducible 3,827-line declarations and strict consumer TypeScript, all passing.
- Final UI TypeScript/build: passed, 2,478 modules / 7.28 seconds. UI source did not
  change after this check, so no extra production build was required for screenshots.
- Isolated browser: all six pricing sections; native category-rate/tier/ZIP-zone/
  bidirectional-rate edits; visible overlap rejection; leading-zero ZIP normalization;
  canonical selected-place resolution; zone $250, hourly 3-hour $270 and independently
  calculated round-trip $500 **synthetic** scenarios; stale result invalidation;
  authenticated logout and denial after logout. An accepted-quote Trip dialog showed
  its held price, no fare-edit input, return context and explicit confirmation action;
  no real administrator confirmation or charge was executed.
- Settled 390×844 and 360×844 browser layouts fit their viewports with a computed
  round-trip result after fonts and responsive rendering settled. Native menu/Escape
  passed. The first immediate resize measurement observed transient width 514;
  repeated settled samples passed without a product CSS change. Earlier browser
  automation waits were corrected to await resolved locations and use the actual
  accessible button labels; these were test timing/selector corrections.

The first full suite exposed three stale route/count inventories and a fragile
rate-privacy assertion matching digits inside a random correlation UUID. Updating
the exact inventories and checking structural response fields preserved the safety
checks; the justified full rerun above passed. The separate conformance fixture
installs pricing only in memory and covers all 51 protected/public method/path pairs.

Browser fixtures used anonymous SQLite memory, private synthetic configuration
state/session files, a fresh headless profile and explicitly mocked Google responses.
Across 106 requests: 94 HTTP 200, 11 redirects and one intentional overlap-validation
422; 46 mocked provider requests, zero other database connections and zero external
browser requests. Final browser runs had zero unexpected console errors. The private
QA server was stopped; the user's existing server/credentials/Core were not touched.

Dispatch's focused accepted-price guard passed **17 tests / 127 assertions** with
its guarded memory fixture. Its broad suite was **skipped**: the available default
bootstrap does not prove database/network isolation, and the historical safe helper
is unavailable. No new full Dispatch baseline or clean historical-failure claim is
made. No live DDL, production/MySQL concurrency/load, real Google credentials/quota,
physical mobile integration, Stripe or Moovs test is claimed. Engram mirroring remains
pending/non-blocking; the local ODD document retains progress and commit evidence.

Exact backend runner from this customer repository:

```powershell
& 'C:/xampp/php/php.exe' -d allow_url_fopen=0 -d disable_functions=curl_exec,curl_multi_exec,fsockopen,pfsockopen,stream_socket_client vendor/phpunit/phpunit/phpunit --configuration phpunit.xml --do-not-cache-result
& 'C:/Program Files/nodejs/node.exe' scripts/validate-mobile-runtime.mjs
```

## Changed-file inventory

Customer repository paths, derived from the feature delta against `ad17ac0`;
pre-existing `.env.example` edits and ignored vendor/build artifacts are excluded.

- `README.md`
- `app/Domain/Admin/Read/TripProjection.php`
- `app/Http/Controllers/AdminPricingController.php`
- `app/Http/Requests/AdminPricingRequest.php`
- `app/Mobile/MobileConfigurationController.php`
- `app/Mobile/MobileIdempotency.php`
- `app/Mobile/PlacesAutocompleteController.php`
- `app/Mobile/Pricing/PlaceResolveController.php`
- `app/Mobile/Pricing/QuoteController.php`
- `app/Mobile/Pricing/QuoteRequest.php`
- `app/Mobile/Trips/ManualTripController.php`
- `app/Mobile/Trips/ManualTripRequest.php`
- `app/Mobile/Trips/TripDto.php`
- `app/Pricing/Catalog/CatalogValidation.php`
- `app/Pricing/Catalog/PricingCatalog.php`
- `app/Pricing/Engine/PricingEngine.php`
- `app/Pricing/Engine/PricingException.php`
- `app/Pricing/Engine/PricingMath.php`
- `app/Pricing/Quotes/AcceptedQuoteService.php`
- `app/Pricing/Quotes/PricingReadiness.php`
- `app/Pricing/Quotes/QuoteService.php`
- `app/Services/GoogleMaps/GoogleMapsService.php`
- `app/Services/GoogleMaps/GoogleMapsUnavailable.php`
- `config/pricing.php`
- `docs/PRICING_ENGINE.md`
- `docs/fixtures/mobile-api.json`
- `docs/google-pricing-geography.md`
- `docs/mobile-api-changelog.md`
- `docs/mobile-api.md`
- `docs/mobile-pricing-handoff.md`
- `docs/pricing-acceptance.md`
- `docs/pricing-address-binding.md`
- `docs/pricing-admin.md`
- `docs/pricing-quotes-api.md`
- `docs/pricing-schema-impact.md`
- `odd/tasks/pricing-engine.md`
- `openapi.yaml`
- `packages/core/database/migrations/2026_11_23_000007_create_pricing_engine_tables.php`
- `packages/core/src/Pricing/AcceptedQuotePrice.php`
- `packages/core/src/Trips/ManualTripService.php`
- `resources/css/app.css`
- `resources/js/Pages/Admin/Pricing.tsx`
- `resources/js/dashboard/Shell.tsx`
- `resources/js/dashboard/live/Trips.tsx`
- `resources/js/dashboard/live/types.ts`
- `resources/js/dashboard/navigation.ts`
- `resources/js/dashboard/pricing/CatalogScreen.tsx`
- `resources/js/dashboard/pricing/PlaceField.tsx`
- `resources/js/dashboard/pricing/Simulator.tsx`
- `resources/js/dashboard/pricing/requests.ts`
- `resources/js/dashboard/pricing/types.ts`
- `routes/mobile-trips.php`
- `routes/web.php`
- `scripts/check-contract.mjs`
- `scripts/mobile-contract.typecheck.ts`
- `scripts/validate-contract.mjs`
- `tests/Feature/AdminManualTripTest.php`
- `tests/Feature/CorePackageTest.php`
- `tests/Feature/ManualTripRequestTest.php`
- `tests/Feature/MobileContractCoverageTest.php`
- `tests/Feature/MoovsAvailabilityTest.php`
- `tests/Feature/PricingAdminTest.php`
- `tests/Feature/PricingCatalogTest.php`
- `tests/Feature/PricingEngineTest.php`
- `tests/Feature/PricingGoogleMapsTest.php`
- `tests/Feature/PricingQuoteAcceptanceTest.php`
- `tests/Feature/PricingQuoteApiTest.php`
- `tests/Feature/PricingSchemaTest.php`
- `tests/Feature/RuntimeFoundationTest.php`
- `tests/Support/PricingQuoteSqlTestCase.php`
- `tests/Support/PricingSqlTestCase.php`

Generated contract artifact: `contracts/mobile-api.d.ts` (regenerate from OpenAPI;
never hand-edit). Installed Core mirrors reflect reviewed package source but are
ignored vendor artifacts, not separately authored domain implementations.

Dispatch changes are the bounded accepted-price guard commit
`7a8c05ab75192c7f6bcd192cbd2669f1f2c76792`:

- `app/Models/Trip.php`
- `tests/Feature/AcceptedQuotePriceGuardTest.php`

No mobile-app or WhatsApp source/database changes are part of this feature.
