# Mobile pricing implementation prompt

Use the prompt below in the existing React Native repository. The backend and its
published contract are the authority; the mobile app must never calculate fares.
This handoff changes the mobile flow only after the backend feature is deployed
and its real readiness flags are enabled. Fixtures are synthetic tests, not offers.

## Copyable prompt for the mobile agent

Implement server-side pricing in the existing Escobare Lux React Native app at
`E:/programacion/escoabarelux-app`. Use ODD, preserve existing design/navigation,
authentication, manual request recovery and unrelated work. Do not modify Dispatch,
WhatsApp, Core schema, backend tariffs or integrations. Make small dependency-ordered
work-unit commits, keeping behavioral tests with each change. Inspect repository
instructions and the current branch/status before writing; many mobile files may
already be untracked user work, so do not stage the entire repository.

Read these authoritative sibling files first:

- `E:/programacion/escobarelux-app-dashboard/docs/PRICING_ENGINE.md`
- `E:/programacion/escobarelux-app-dashboard/docs/mobile-api.md`
- `E:/programacion/escobarelux-app-dashboard/docs/mobile-api-changelog.md`
- `E:/programacion/escobarelux-app-dashboard/openapi.yaml`
- `E:/programacion/escobarelux-app-dashboard/contracts/mobile-api.d.ts`
- `E:/programacion/escobarelux-app-dashboard/docs/fixtures/mobile-api.json`

Do not infer readiness from the existence of a schema or route. Google and real
tariffs must be configured server-side. Keep Moovs and Stripe unavailable. Do not
introduce a widget/WebView, fake confirmation, sample fare, or a new pricing formula.

1. Refresh the pinned `src/api/contract/` artifacts from the authoritative backend
   1.2.0 contract: declarations, fixture manifest, derived operation/schema metadata
   and SHA-256 provenance. Inspect the existing metadata shape and validator before
   regenerating. Existing 1.1.0 copies have already drifted despite matching version
   labels; use current file hashes, never assume copies match. Preserve the shared
   `mobileApi` transport, HTTPS-only configured origin, bearer tokens, safe failures,
   correlation metadata and explicit mock-only fixtures. Accept configuration
   versions 1.0.0, 1.1.0 and 1.2.0; absent capabilities remain false. Update all strict
   version checks and operation metadata together. Unknown future values fail safely.
2. Use authenticated `GET /api/v1/service-types` (`listServiceTypes`) and
   `GET /api/v1/vehicle-categories` (`listPricingVehicleCategories`). Responses use
   `{data, meta}`. Services are active configured entries with `id`, `slug`, `name`,
   `description`, `sort_order`; public slugs are `point_to_point`, `airport`, `hourly`,
   `round_trip`. Keep `airport`; do not rename it to `airport_transfer` on the wire.
   Category entries contain `id`, `name`, `available`, `minimum_hours`. Category IDs
   are existing category codes, distinct from opaque `/vehicles` option IDs. Quote
   requests continue sending `vehicle_option_id`. Catalog availability concerns
   pricing configuration, never guaranteed vehicle/driver allocation. Empty catalog
   or unavailable rates produce a useful unavailable state, never hardcoded prices.
3. Adapt `BookingScreens.tsx`, `bookingModel.ts`, `BookingSelectors.tsx` and
   `AddressField.tsx`. Preserve selected Google Place IDs from
   `services/places.ts`; currently AddressField discards them and the booking model
   always sends null. After selecting an autocomplete suggestion, call authenticated
   `GET /api/v1/places/resolve` (`resolvePlace`) with query `place_id` and optional
   `language=en|es` (default en). Show its canonical resolved address to the customer
   and retain the returned `{address, latitude, longitude, place_id}` as the draft
   Location. POI suggestion labels can differ from canonical addresses; the backend
   rejects address/ID mismatches with 422, so never reuse only the suggestion text.
   Clear the selected ID, resolved Location and quote when text changes. Guard
   resolution against out-of-order/account-change results. Do not send ZIP codes,
   distances, rules or amounts as authority, or add a permanent provider-content
   cache. Google keys stay exclusively backend.
4. Render service-specific fields without rebuilding the app. Hourly requires whole
   `service_hours` within the existing 1–24 range and the category's configured
   minimum; show that minimum and disable shorter choices. Backend validation remains
   authoritative. Round trip uses the existing outbound fields plus
   `return_leg: {pickup, dropoff, scheduled_at}`. Prefill return locations by reversing
   the outbound pair, allow edits, and require a later return pickup. Send both
   instants as UTC Z strings and retain America/Los_Angeles display semantics,
   including existing DST gap/overlap validation. Do not double outbound distance or
   price. Point-to-point/airport need a destination; hourly may have null dropoff.
5. Request one owned quote using `POST /api/v1/quotes` (`createQuote`) and load it
   with `GET /api/v1/quotes/{quote_id}` (`getQuote`). Keep current QuoteRequest fields
   for service, schedule, timezone, pickup/dropoff, selected vehicle option, passenger
   count, carry-on/checked luggage and supported flight data. Preserve the exact
   request intent for acceptance. Only empty stops and no discounts/entitlements are
   supported by this pricing phase; do not silently drop nonempty unsupported inputs
   or apply coupons/points/memberships locally. Follow actual backend validation.
   Quote creation supports an optional Idempotency-Key for exact-input retries;
   retain it when retrying that selection. A changed input needs a new quote intent.
   This key is separate from the required acceptance key. Inspect the transport's
   quote timeout: four distinct Place Details calls plus two Routes calls can take
   about 36 seconds. Use a bounded quote timeout around 45–60 seconds, with proper
   cancellation/out-of-order handling; do not add unbounded automatic POST retries.
6. Fix `VehicleSelectionScreen.choose()`: it currently routes directly to manual
   review whenever `manual_reservation_requests=true`, even if `quotes=true`. Prefer
   the new quote path when quotes are ready, then use its quote-aware administrator
   review flow. Preserve old unpriced manual requests when pricing is unavailable
   and manual requests remain enabled; explain that fallback instead of showing an
   invented fare. Do not confuse `VehicleOption.available` with a confirmed assignment.
7. Requote after service, route, schedule, category/vehicle, hours, passengers,
   luggage or return-leg changes. Immediately invalidate the previous selected quote
   and acceptance action. Ignore out-of-order responses using request identity and
   session/account revision; cancel where supported. Preserve loading/offline/error
   behavior and never display another selection's stale total. A price update must
   be shown to and accepted by the customer, never silently confirmed.
8. In quote review show only the final USD commercial price from
   `quote.pricing.total` (integer cents), its expiry and relevant journey details.
   Replace the breakdown display on this flow; do not show internal per-mile/hour
   rates, tier/zone rules, ZIPs or snapshots. Format cents for display without making
   arithmetic authoritative. Load the server-confirmed hourly duration/return leg;
   do not rely only on a navigation cache. Quotes retain price until expiry.
9. The customer accepts through EXISTING `POST /api/v1/trips/requests`
   (`requestManualTrip`), with optional `quote_id` and the matching original booking
   fields. Generate one Idempotency-Key per acceptance intent and retain the same
   key/body through retries and unknown network outcomes, using existing recovery
   storage. Do not generate a new key merely because the first response was lost.
   HTTP 201 means one canonical Trip in `pending_confirmation`,
   `reservation_method=manual_request`, with fixed accepted pricing and `quote_id`.
   Show request received / awaiting administrator confirmation, never paid or
   confirmed. Administrator confirmation remains authoritative and does not charge.
   Never use automatic `POST /trips` (202 operation) or a Stripe screen for this flow.
10. Handle expiry (`410 quote_expired`) by requiring a fresh visible quote; already
    consumed quotes (`409 quote_already_used`) by recovering the existing intent,
    not blindly booking again; missing/foreign quotes by safe not-found handling;
    invalid/category/inconsistent fields by controlled validation messages; missing
    configuration (`pricing_unavailable`) and Google failures by retry/support states.
    Preserve machine error codes and correlation IDs. Do not log addresses, tokens
    or raw provider payloads. Follow actual ApiError schemas rather than guessing.
11. Update `BookingReview`, `BookingConfirmation`, TripDetails, UpcomingTrips, Home,
    `navigation/types.ts`, `services/manualRequest.ts`, `mobileQueries.tsx`, transport
    error mappings and their tests as needed. Existing quote_id/return_leg additions
    on Trip are optional/null for legacy records; tolerate their absence. Keep old
    manual quote/status displays working. The original unpriced request still has
    pending_quote, null pricing and no accepted quote ID. Hide unsupported benefit
    inputs and payment actions based on real capabilities. Pricing readiness never
    implies `payments=true` or automatic `reservations=true`.
12. Run the repository's discovered TypeScript/lint/Jest checks and meaningful tests:
    Place ID preservation/reset, four services, category hourly minimum, asymmetric
    round-trip fixtures, cents display, quote expiry, stale response/account change,
    disabled pricing, manual fallback, fixed-price review, one acceptance/retry key,
    foreign/already-used quote, restored intent and pending confirmation. Mock HTTP,
    Maps and payment SDKs; fixtures must never reach real provider SDKs. Exercise
    Android/iOS layouts or document unavailable checks. Deliver changed paths,
    commands/results, limitations and small commits without claiming a real paid
    booking or deployment.

## Backend boundary

The backend publishes commercial prices and retains immutable accepted money and
rule references. Google-derived routing/ZIP/address enrichment is transient and is
not a permanent historical snapshot. Customer-submitted intent and allowed Place
IDs support quote display/replay; mobile must not expect route metrics in Quote.
The administrator simulator can show transient routing diagnostics privately.
