# Mobile API contract changelog

This log controls the published mobile contract. OpenAPI is the machine-readable source; the mobile guide explains domain behavior. Keep the guide, schema, fixture manifest and generated types synchronized.

### Additive Black Card lookup (2026-11-27)

Authenticated `GET /black-card` returns the customer's latest fixed-trip Black Card assignment or a successful null for nonmembers. It adds no required fields to existing operations or configuration versions. See [allocation and rollout details](black-card-membership.md).

## 1.2.0 — 2026-11-23

Adds own backend pricing without Moovs, preserving `POST /quotes` (201), `GET /quotes/{quote_id}`, `data/meta`, opaque vehicle IDs and integer USD cents. New authenticated `GET /service-types` / `listServiceTypes` and `GET /vehicle-categories` / `listPricingVehicleCategories` return active configuration metadata without internal rates. Hourly duration retains 1–24 whole hours and adds category minimum validation. The established public `airport` spelling is preserved.

Expands closed request service enums with `round_trip`: existing outbound fields plus required `return_leg {pickup, dropoff, scheduled_at}`. Return pickup follows outbound pickup and each leg is independently routed/priced. Optional nullable Quote/Trip `return_leg` preserves older read representations. This is opt-in request expansion, not a rename of previous values; strict clients must regenerate their schemas before sending it.

Adds optional `quote_id` on existing `ManualTripRequest` and optional nullable `Trip.quote_id`. Quote acceptance uses the original booking intent and Idempotency-Key; 201 returns one pending_confirmation canonical Trip with fixed public pricing and matching quoted_total. It remains `manual_request`, awaiting explicit administrator confirmation, without charge or allocation. Round trips require a quote. Unquoted legacy requests still return pending_quote with null pricing. Accepted quotes cannot be reused or silently repriced after configuration changes; expiry is checked on consumption, not used to invalidate an already accepted Trip.

New errors: `quote_already_used` (409), `quote_unavailable` (409), `pricing_unavailable` (503), and existing `quote_expired` (410), validation/ownership/idempotency errors. Quote readiness never enables automatic POST /trips or payments. Historical provider/payment saga examples remain disabled design fixtures; this release does not weaken their safety invariants.

POST /quotes adds an optional Idempotency-Key header: present keys support exact-input retries and conflict on changed intent; absent headers retain fresh-quote behavior. Trip acceptance continues requiring its separate key. Legacy nullable Location schema is retained, while live pricing requires a selected Place ID for authoritative Google verification and rejects insufficient geographic intent with 422.

Security refinement: additive authenticated `GET /places/resolve` (`resolvePlace`) takes required query `place_id` and optional `language=en|es` (default en), returning `LocationResponse` in the existing data/meta envelope. Autocomplete labels can differ from Place Details addresses. AddressField must resolve the selected ID, show its canonical address, and submit that approved Location before quoting. Backend quote validation rejects mismatched address/ID pairs with field-level 422, preventing a cheap priced route from carrying a different operational address. Clear selection after text edits; no fuzzy address match or new receipt/token field is added. Affected Booking/AddressField/bookingModel and administrator simulator must adopt this flow. Provider enrichment remains transient outside the customer-approved booking intent; public Quote still exposes no routing metrics or internal pricing rules.

Affected screens: Booking, VehicleSelection, BookingReview/QuoteReview, BookingConfirmation, TripDetails, UpcomingTrips and Home. AddressField/bookingModel must retain selected Place IDs, invalidate stale quotes and use the final USD total only. VehicleSelection's existing manual-first branch must opt into quotes when ready. Preserve old unpriced manual fallback and idempotent recovery. See [the complete mobile prompt](mobile-pricing-handoff.md).

Compatibility/rollout: old required fields, existing service spellings and response units remain. Configuration schema now accepts 1.2.0; older APKs with strict 1.0.0/1.1.0 allowlists must be updated before returning 1.2.0 to them. Update declarations, metadata, fixtures and SHA provenance together. Existing mobile copies already differ from current backend despite their shared 1.1.0 label; verify actual content hashes. Examples remain synthetic. Google-derived route/ZIP/address enrichment is transient, not a persistent pricing snapshot; only commercial rule/money snapshots and customer intent are retained.

Verification: contract lint/schema/examples/negative mutations, reproducible declarations and strict TypeScript consumer checks accompany this work unit. Actual runtime, MySQL/Maps credentials, configuration and mobile tests are separate rollout evidence, not inferred from OpenAPI annotations. Rollback removes the additive pricing contract and dependent callers together, preserving canonical data and prior manual requests.

## Unreleased 1.1.x additive operations

Adds `POST /assistant/messages` (`sendAssistantMessage`, tag Assistant) with `AssistantMessageRequest` `{message, conversation_id, locale}` and `AssistantMessageResponse` `{data: {reply, conversation_id}}`, plus optional `Configuration.capabilities.ai_assistant`. Errors: 401, 422 `validation_failed`, 429 `rate_limited`, 503 `integration_unavailable`. Affected screens: Assistant and Home. `GET /places/autocomplete` (`autocompletePlaces`) was likewise an additive operation in this line.

Compatibility: both operations are opt-in and additive; existing operations and DTOs are unchanged. The runtime configuration still reports `contract_version` 1.0.0/1.1.0, so installed APKs keep working; older clients ignore the extra capability and new clients treat its absence as false. `info.version` stays 1.1.0. Verification: contract check validates 48 operations; declarations regenerated.

## 1.1.0 — 2026-10-23

Adds opt-in manual reservation requests: authenticated `POST /trips/requests` (`requestManualTrip`) returns an owned canonical `TripResponse` with HTTP 201 and `pending_quote`. Account-scoped idempotency replays the original status/body and rejects changed payloads. No payment, quote or customer identifier is accepted.

Optional response additions: `Configuration.capabilities.manual_reservation_requests`; `Trip.requested_vehicle` (full VehicleOption preference snapshot), `Trip.quoted_total` (explicit administrator total in minor units), and nullable `Trip.reservation_method` (`automatic`/`manual_request`). Unknown historic metadata stays null or absent. `pending_quote` and `pending_confirmation` are normalized public status/reservation states. Only an audited administrator transition may confirm a manual request. Manual confirmation requires explicit method, positive administrator quotation and requested vehicle; automatic mobile confirmation retains provider/payment requirements.

Affected screens: Booking, VehicleSelection, BookingReview, BookingConfirmation, TripDetails, UpcomingTrips and Home. Request selection is a preference even when catalog `available=false`; it never allocates a vehicle. No authoritative pricing breakdown or availability is fabricated. Hourly duration uses the existing 1–24 whole-hour rule; service dates remain UTC with America/Los_Angeles display semantics.

Compatibility: existing endpoints, required request fields and historic examples are preserved. Old clients must show unknown states safely. New clients accept configuration contract_version 1.0.0 or 1.1.0 and treat an absent manual capability as false. Runtime activation reports 1.1.0; existing 1.0.0-only clients require an updated APK. A minor version does not imply existing strict-version clients can read the new configuration version. Generated declarations, metadata, synthetic fixtures and provenance are synchronized; no provider integration is enabled by these artifacts.

Verification: local contract check validates 46 operations, all fixtures and manual pending/confirmation invariants, rejects forged prices/missing idempotency/provenance/quotation, regenerates declarations reproducibly and runs strict TypeScript. Runtime HTTP checks belong to API07e. Rollback removes this additive contract unit and dependent clients together; never drop shared Trip data.

## 1.0.0 — 2026-10-01

Initial contract-first release prepared for the parallel React Native agent. Publication follows successful contract validation and final handoff. All first-party operations are planned; fixtures are synthetic. No endpoint, Core migration, provider integration or administration UI is implemented by this release.

Scope: authentication/customer linking; profile/configuration; vehicle catalog, quotes, coupons and canonical trips; asynchronous reservation/cancellation/payment preparation; configurable loyalty/referrals/promotions; product catalog and customer memberships/packages; purchases; app inbox, FCM device registration, popups and allowlisted deep links. Existing Dispatch/Core source and status compatibility are documented.

Affected screens: SignIn, Registration, PhoneSignIn, GoogleSignIn, AppleSignIn, AppBootstrap, Profile, Settings, Booking, VehicleSelection, QuoteReview, PaymentSheet, BookingConfirmation, UpcomingTrips, TripHistory, TripDetails, TripTracking, Loyalty, LoyaltyLedger, Referrals, Home, Promotions, MembershipCatalog, PackageCatalog, Memberships, MembershipDetails, Packages, PackageDetails, MembershipCheckout, PackageCheckout, Inbox, InboxMessage, NotificationSettings and Support.

Compatibility: no prior customer-mobile contract exists to migrate. The existing Dispatch database and application are unchanged. This release publishes v1 resource semantics for future backend implementation; capability flags stay disabled until verified implementation.

## Required entry for a future breaking change

Record this entry **before** changing a handed-off DTO:

| Item | Required evidence |
| --- | --- |
| Version and date | Major version, release date, v1 deprecation/support interval. |
| Problem and rationale | Why a compatible field/adapter cannot solve the issue. |
| Before / after | Exact schema/payload/state/units differences, including null handling. |
| Operations and DTOs | Stable IDs and component names affected. |
| Mobile screens | Specific screens and loading/error/deep-link paths that need changes. |
| Compatibility | v1 adapter or separate `/api/v2` rollout; how existing clients continue working. |
| Artifacts | OpenAPI, guide, fixtures, generated types and checks updated together. |
| Verification | Contract conformance and mobile fallback/rollout evidence; accountable owner. |

Optional response additions need a minor-version entry identifying consumers and fallback behavior. Corrections that do not change wire behavior use a patch version. New response states require an explicit fallback assessment, even though response state schemas accept future strings. Closed request enums and deep-link route allowlists require coordinated versioning before expansion.
