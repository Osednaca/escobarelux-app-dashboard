# ESCOBARE LUX mobile API contract v1.2.0

The separate Laravel customer API and administration dashboard share the existing Core database with Dispatch. OpenAPI publishes the stable wire contract; its historical `planned` annotations and synthetic examples do not establish deployed readiness. See [runtime readiness](mobile-api-runtime.md), real configuration flags and [pricing configuration](PRICING_ENGINE.md) before enabling a feature. Never use fixture fares in production.

## Own pricing and administrator review (1.2)

This is the current pricing flow; the provider/payment saga later in this guide remains a future, disabled workflow. Moovs is not a dependency of the own pricing engine. The mobile implementation prompt is [mobile-pricing-handoff.md](mobile-pricing-handoff.md).

Authenticated catalogs use ordinary `data/meta` envelopes:

- `GET /service-types`, operation `listServiceTypes`, returns active configured `{id, slug, name, description, sort_order}` entries. Public slugs remain `point_to_point`, `airport`, `hourly`, with additive `round_trip`. Do not rename the established `airport` value.
- `GET /vehicle-categories`, operation `listPricingVehicleCategories`, returns `{id, name, available, minimum_hours}`. IDs are existing category codes, not numeric vehicle keys. `available` describes usable pricing configuration, never allocated vehicles/drivers. Internal rates are not public. Empty catalogs mean not configured.

After autocomplete selection call authenticated `GET /places/resolve?place_id=<selected-id>&language=en` (`resolvePlace`; language is optional, en by default). It returns `LocationResponse` `{data: {address, latitude, longitude, place_id}, meta}`. Show the canonical resolved address and keep the returned ID/Location as the quote input. Autocomplete text is a suggestion label and can differ for POIs; it is not the canonical operational address. Backend quoting compares the submitted address with the verified selected ID, allowing only deterministic case/whitespace normalization and returning field-level 422 on mismatch. Never combine a cheap route's IDs with another address or silently replace an already reviewed selection. Editing address text invalidates the ID and quote. Rate limits and safe provider errors apply; do not persist an extra provider-geography cache.

`POST /quotes` still accepts the published `QuoteRequest`, returns HTTP 201 `QuoteResponse`, and requires a linked authenticated customer. `vehicle_option_id` is required and stays opaque. There are no guest quotes and no second quote endpoint. Google verifies road geography server-side; do not submit client-computed distances, ZIPs or prices. Unknown paired coordinates remain null; preserve selected Place IDs. Customer-submitted address/Place ID intent is retained for replay, while provider-derived coordinates, formatted enrichment, ZIPs, route distance and duration are transient rather than permanent Google-content snapshots. The public Quote never promised route metrics.

For round trip, keep all outbound fields and add `return_leg: {pickup, dropoff, scheduled_at}`. Each location retains the existing Location fields and the return pickup must be after outbound pickup, using UTC Z instants and America/Los_Angeles display semantics. Each leg is routed and priced separately. Quote and Trip read DTOs add optional nullable `return_leg`; older records and older fixtures may omit it. Whole-hour `service_hours` remains 1–24, additionally satisfying the configured category minimum. No zone or mileage pricing applies to hourly service.

Prices remain integer USD cents in `quote.pricing.total`; the new mobile review displays the final total only. Public commercial breakdown fields remain for compatibility; no per-mile/hour rates, zone/tier identifiers, ZIP rules, margins or rule snapshots are returned. This phase supports no new discounts, points or entitlement redemption, nonempty stops, taxes or automatic airport fees. Unsupported requests fail validation instead of silently changing their meaning. Catalog/Maps/configuration failure never produces an invented zero fare. `GET /quotes/{quote_id}` is owned; foreign/missing IDs return 404, and expired representations cannot be consumed.

To accept, call existing `POST /trips/requests` with `quote_id` and the unchanged booking fields from the original quote request, plus the existing Idempotency-Key. The server verifies owner, expiry, one-time consumption and exact service/schedules/route/vehicle/passenger/luggage/stops/flight intent. Notes remain non-price instructions. HTTP 201 is one canonical Trip in `pending_confirmation`, with `reservation_method=manual_request`, accepted `quote_id`, fixed `pricing` and matching `quoted_total`; no driver allocation, charge or automatic confirmation occurred. The accepted price remains fixed after tariff changes and quote expiry. An administrator explicitly confirms later and cannot silently reprice an accepted engine quote.

Omitting `quote_id` preserves the original manual path below: `pending_quote`, null pricing/quoted_total until an administrator quotes. Round-trip manual requests require an engine quote. Automatic `POST /trips` retains its 202 operation contract and stays unavailable, as do Stripe preparations/payments. `capabilities.quotes=true` alone must never enable them.

| Result | Mobile action |
| --- | --- |
| 410 `quote_expired` | Request and visibly accept a new quote. |
| 409 `quote_already_used` | Recover the original idempotent intent; do not create a second request. |
| 409/422 `quote_unavailable` | Refresh current configuration/selection; do not reuse the quote. |
| 404 `not_found` | Treat unknown and foreign IDs identically. |
| 422 `validation_failed` | Show field errors, including minimum hours and changed intent. |
| 503 `pricing_unavailable` / `integration_unavailable` | Show unavailable/retry support; no speculative fare or booking. |

Keep the same acceptance key/body through lost-response retries. Changing the quote means a new visibly accepted intent, not a silent retry. Mobile must invalidate stale/out-of-order quotes on input or account changes. Its current VehicleSelection prioritizes the manual capability before quotes; update that branch so pricing can actually be requested while retaining the old unpriced fallback. Configuration readers must support 1.2.0 alongside 1.0.0/1.1.0; strict older clients need an updated APK before a 1.2.0 configuration rollout. Consult the changelog and resynchronize metadata/provenance as well as declarations.

Quote creation also accepts an **optional** Idempotency-Key header for safe retries. When supplied, keep it with the exact quote input; conflicting reuse returns 409. Omitting it preserves earlier clients and creates a fresh quote. This quote-request key is separate from the **required** Trip acceptance key. Live pricing requires a selected nonblank Place ID for each location; nullable Location fields remain in the legacy wire schema, but cannot substitute arbitrary addresses/coordinates for verified pricing geography and produce controlled 422 when insufficient.

## Start here

1. Use [`../openapi.yaml`](../openapi.yaml) as the machine-readable source of truth: OpenAPI 3.1.0, contract version `1.2.0`, relative API base `/api/v1`.
2. Load [`fixtures/mobile-api.json`](fixtures/mobile-api.json) into your mock transport. Select fixtures by `operation_id`, `direction` and `variant`.
3. Build loading, empty, error and pending flows before treating a reservation or purchase as confirmed. `getReservationOperation` has `processing`, `recovery_pending`, `confirmed`, `failed` and future-status fixtures.
4. Use the operation/screen map below to implement screens independently. The `x-delivery-status` and `x-mobile-screens` annotations repeat this map in OpenAPI.
5. Pin the published contract version and consult [`mobile-api-changelog.md`](mobile-api-changelog.md) before updating generated types or mocks.

An origin such as `https://api.example.test` belongs in environment configuration, never in DTOs. HTTPS is required in deployment. Provider credentials are exclusively server-side. `example.test`, example contacts, opaque IDs, Stripe secrets, FCM tokens and prices in the fixtures are mock-only.

Freeze the mock clock at manifest `fixture_clock` (`2026-10-02T03:00:00Z`) when rendering relative time and quote expiry. Advance that clock intentionally for expiration/polling tests. Fixture timestamps are immutable; do not compare synthetic quote expiration against the real wall clock or substitute altered examples in the published manifest. This fixture clock is a UTC test instant, not the client's publication date.

Never send fixture `client_secret` or any synthetic token to the real Stripe, Google, Apple or Firebase SDK. Mock payment SDK authorization and subsequent readiness polling together. `mock_enabled` configuration exists only inside the mock transport; production capability flags come from the real API and verified provider setup.

## Legacy unpriced manual requests (1.1, preserved)

`POST /trips/requests` / `requestManualTrip` accepts `ManualTripRequest` only when `capabilities.manual_reservation_requests` is true. It requires authentication and Idempotency-Key. Body fields reuse the trip-detail subset of QuoteRequest: service_type, scheduled_at (UTC Z), timezone, pickup, dropoff, vehicle_option_id, passenger_count, carry_on_luggage, checked_luggage; optional stops, flight_number, notes (nullable, maximum 2000), and service_hours (required for hourly; forbidden for other services). Coupon, points, package, membership, customer, driver, source and payment identifiers are not accepted.

Without quote_id, HTTP 201 is a persisted canonical Trip request, never a confirmation. Initial reservation_state and status.code are pending_quote, pricing/quoted_total/assigned_driver/assigned_vehicle are null, payment_status is not_required, and reservation_method is manual_request. requested_vehicle is the catalog preference snapshot with existing nullable metadata; its available flag does not become a dispatch guarantee. This Trip is visible through normal owned list/detail operations and to administrators.

An administrator supplies a positive quoted_total {amount_minor,currency}, moving to pending_confirmation, and explicitly confirms afterward. These transitions remain backend-authoritative. The quoted total is a direct operator amount; pricing remains null until a real breakdown exists. Do not invent taxes, fees, discounts or a zero fare. Manual confirmation does not assert Moovs or Stripe success. Automatic POST /trips retains its existing quote/payment/provider saga and capability flags.

Retry the same account-scoped intent using the same key/body; conflicting reuse returns 409. After lost responses, replay rather than issue another request. Pending UI must explain quotation/confirmation by the administrator and show the canonical reference. Book Again starts a new intent. Unknown states on older readers use generic safe labels. Configuration may return 1.0.0 before activation and 1.1.0 after; the new client accepts both and defaults an absent capability to false. A new APK is required for older strict 1.0.0 clients.

All examples remain synthetic; delivery annotations describe the published contract milestone, while docs/mobile-api-runtime.md records deployed readiness.

## Common wire rules

| Topic | Contract |
| --- | --- |
| Authentication | `Authorization: Bearer <opaque Sanctum token>`; the token is not necessarily a JWT. Public operations explicitly have an empty security requirement. |
| Identity | `Account.id` authenticates; `CustomerProfile.id` identifies the business customer. They are different IDs. A Core customer may exist without an account. |
| IDs | Opaque strings, including numeric-looking values. Preserve them as strings and do not interpret their structure. |
| Success | `{ "data": <DTO>, "meta": { "correlation_id": "..." } }`. Lists use the cursor metadata below. |
| No content | HTTP `204` has an empty body. Fixture `value: null` is the mock sentinel; do not send the JSON literal `null`. |
| Null | Read DTOs explicitly include nullable fields as `null`, not an invented empty string or zero. Request omission means no update; explicit `null` clears only documented nullable fields. |
| Dates | RFC3339 UTC timestamps with `Z`; service timezone is `America/Los_Angeles`. Birthdays are `YYYY-MM-DD` without timezone conversion. |
| Money | Integer minor units, e.g. USD cents, with ISO currency. Safe integers only. Format for display with a currency-aware formatter. |
| States | Response state fields are strings with `x-known-values`. Preserve unknown values and render a safe generic label. Request enums and deep-link routes are closed allowlists. |
| Errors | Stable machine-readable `error.code`, safe message, validation details, correlation ID and retry hint. Do not branch on message text. |
| Ownership | Resolve customer from the authenticated account on the server. Non-owned resources normally return `404`. Mobile requests never submit an ownership/customer ID. |
| No local authority | Mobile never submits driver ID, source, provider reservation ID, authoritative amount, payment state, points award or trip state. |

Wire consumers must tolerate additional optional response properties introduced in a compatible minor release. The current schemas reject undeclared properties to catch drift in backend outputs and test fixtures; a generated TypeScript type is not a runtime instruction to reject future optional data.

### Pagination

List endpoints return `data: []` plus `{ next_cursor, has_more, limit, snapshot_at }`. Request `limit` is 1–100, default 20. Pass `next_cursor` verbatim as the next `cursor`; never decode it or combine it with a different filter set. Stable ordering is descending creation time then opaque ID as a server-defined tie breaker, within the cursor's snapshot. New items after `snapshot_at` appear on refresh rather than shifting a loaded page. Expired or filter-mismatched cursors return `422`, `invalid_cursor`; restart the list. `has_more=false` requires `next_cursor=null`.

Trip lists accept `scope=upcoming|history|all` and an optional public status. Upcoming means nonterminal reservations with a future scheduled time, plus active trips. History includes completed/cancelled trips and past reservations. Ambiguous legacy schedules appear in `all` or history according to server rules, never as a fabricated future time. Each list remains scoped to the signed-in customer, including manual trips explicitly linked to that customer.

### Pricing

The exact equation is:

```text
total = subtotal - discounts - points_discount - membership_discount + fees + taxes + tip
```

All terms are nonnegative integer minor units; total cannot be negative. `discounts` excludes the separately reported points and membership discounts. Taxes, fees, coupon eligibility, points holds and entitlement usage are computed by the server. A client-selected points amount is a request to redeem, never proof of eligibility. No endpoint accepts a client-computed discount or payment amount.

`Quote` is immutable and account-scoped. Changing inputs or validating an eligible coupon creates a **new quote ID** and expiration; replace the old selection and payment preparation. Denied coupon validation returns HTTP `200` with `eligible=false`, `denial_code`, and `quote=null`. A quote read may expose an expired representation; consuming an expired quote returns `410`, `quote_expired`. Quotes require future service times, paired coordinates or both coordinates null, validated vehicle capacity when known, and a destination for point-to-point/airport service. Hourly service additionally requires `service_hours`. Null catalog capacity means unknown, not unlimited.

Hourly Quote and Trip read DTOs carry server-confirmed `service_hours`; display that value in quote review, trip detail and history instead of relying on the original form cache. Non-hourly duration is null. A historical Trip with unknown duration may also have null; never infer duration from legacy pickup/dropoff times. The `hourly` request/response fixtures demonstrate a three-hour synthetic service.

## Authentication and customer linking

Store the access token in iOS Keychain or Android Keystore-backed secure storage. Do not store it in logs, analytics, URLs or ordinary async storage. There is no refresh-token endpoint or refresh-token DTO in v1. `expires_at=null` means no fixed expiry is advertised; `401` still requires reauthentication. `/auth/me` returns identity only and never reissues or echoes a token. Logout revokes the current token, and the app clears its local token even when offline; server retries must not restore a locally logged-out session.

Registration creates an authenticated account and a linked customer business identity. Existing Dispatch drivers/admins are not automatically converted into mobile customers, and customer credentials cannot grant staff privileges. Unverified contact text must never link a historical customer. Use verification before attaching a pre-existing identity. A collision, protected staff identity or multiple plausible matches returns `409`, `identity_link_required`; show support instead of silently merging. Customers with no account remain valid for manual and future channel intake.

Email/password registration returns `email_verified=false` and `phone_verified=false`. To verify the registered email, use the authenticated contact challenge/verification flow with its existing email value; the same flow handles a change of contact. Until required identity proof succeeds, actions that require verified contact remain server-gated and return `403`, `contact_verification_required`. The mobile account never marks a contact verified from form submission alone.

Phone challenges are single-use, expire, and are rate limited by device/IP/contact without disclosing account existence. Social sign-in begins with `createSocialChallenge`. Send the server nonce through the provider SDK and submit the provider identity token plus challenge ID. Google verification checks signature, issuer, intended audience, expiry and nonce. Apple also binds its nonce using the SDK's required hash representation; the server retains the original challenge binding. A provider subject and verified provider claims matter; app-supplied email or name cannot prove identity. Provider setup remains gated off until verified account configuration exists.

Profile `PATCH` updates name, preferred language and nullable birthday. Contact changes use a new contact challenge and one-time verification, then apply atomically only when collision-free. A challenge ID must be scoped to its account and intended action; authentication and contact-change challenges are not interchangeable.

## Booking and payment lifecycle

```text
customer session
  -> quote (server amount + expiry)
  -> payment preparation (when quote requires payment)
  -> native Stripe authorization / server readiness check
  -> POST /trips (202 ReservationOperation)
  -> poll /reservation-operations/{id}
  -> confirmed + canonical Trip, or failed / recovery_pending
```

1. Fetch configuration and vehicle catalog. Disabled quote/reservation/payment capability shows unavailable UI; do not call a widget or invent a price.
2. Create a quote using trip details and optional coupon/points/owned entitlement selections. Server checks capacity, segment eligibility and availability.
3. Create payment preparation with `purpose=trip` and `quote_id` when payment is required. Use its `client_secret` only in the native Stripe SDK. A PaymentIntent ID or a successful SDK screen is never a reservation confirmation.
4. Check `getPaymentPreparation` after SDK interaction. Submit only an owned preparation that the server has authorized or can complete through a supported reservation strategy. `ready_for_authorization` still requires authorization; `processing` requires waiting; invalid readiness returns `409`, `payment_not_ready`.
5. Submit `createTrip` once per user intent with a persisted idempotency key. The result is always HTTP `202` and a `ReservationOperation`.
6. Poll the operation, respecting `retry_after_seconds` and HTTP `Retry-After`. Only `status=confirmed`, with a non-null trip and required completed backend/provider/payment outcomes, enables the confirmed screen.

### Recovery is part of the public contract

| Operation status | Mobile behavior | Server obligation |
| --- | --- | --- |
| `processing` | Show progress; preserve operation ID and original idempotency key. | Continue queued orchestration. |
| `recovery_pending` | Show “We are checking your reservation”; continue bounded polling and offer support. | Reconcile provider/payment unknown outcomes using durable attempts and correlation IDs. |
| `confirmed` | Show confirmed trip; navigate using `trip.id`, not a provider ID. | Required reservation/payment outcomes succeeded and exactly one canonical Trip is durable. |
| `failed` | Show safe failure and support/retry action based on `failure.retryable`. | Release applicable authorization and benefit holds, or track unfinished compensation durably. |
| Unknown | Show generic processing/update state; do not infer success or resubmit. | Preserve compatible interpretation or version the change. |

A provider timeout is not proof of failure. It becomes `recovery_pending`; issuing a fresh key could duplicate a reservation or charge. App restarts resume the saved operation ID after authentication. An expired poll/session token does not cancel the operation. Backend reconciliation continues without the app. `ReservationOperation.failure=null` while processing; confirmed has `trip!=null`, `failure=null`, and no polling hint. Terminal failed has a failure and no confirmation.

The intended server strategy is authorize payment, reserve through Moovs, persist/update the canonical Trip, then capture. This is a design requirement, subject to confirmed Moovs operations and the payment method's supported authorization window. If reservation definitively fails, cancel/release the authorization. If capture fails after reservation creation, recover or cancel according to verified provider capabilities and keep the operation unconfirmed. A timed-out external operation must be reconciled before compensation or retry. There is no cross-provider ACID transaction.

Advance scheduled rides may fall outside authorization windows; membership methods and recurring payments also differ. The backend must confirm supported strategy, lead-time limits, capture policy, cancellation/refund rules and long-lead payment recovery before enabling live bookings. Mobile uses these DTOs regardless of the final supported strategy. The [Stripe manual-capture documentation](https://docs.stripe.com/payments/place-a-hold-on-a-payment-method) describes authorization holds and varying expiry; it does not establish Moovs support.

### Idempotency

`Idempotency-Key` is required for payment preparations, trip creation, cancellation requests, product purchases, device upserts and popup impressions. Generate a UUID once for an intent and retain it through network retries. Scope on the server is authenticated account + operation + key. Store a canonical request hash, operation pointer and original response status/body for at least 24 hours; retain longer reservation/payment attempt uniqueness in the domain so expiry cannot duplicate an existing business operation. The app never retries an unknown old intent with a new key merely because 24 hours elapsed.

Same key and same payload replays the original HTTP status and JSON body, including `202`; use the operation GET for evolving state. Different payload returns `409`, `idempotency_conflict`. A concurrently processing request returns the same operation if established, otherwise `409`, `idempotency_in_progress`, with retry hint. New quote or genuine new purchase intent requires a new key. Secrets must not enter request-hash logs. [Stripe idempotency](https://docs.stripe.com/api/idempotent_requests) is a downstream facility; the first-party API retains its own scoped contract and durable recovery.

Cancellation is asynchronous: request creation does not itself cancel a trip. Poll `getCancellationRequest`; only `accepted` updates the canonical trip. Refund amount and eligibility are server decisions. A provider/refund timeout returns `recovery_pending`. Purchases similarly return `PurchaseOperation`; only a completed operation with an active entitlement enables benefits. Recurring membership state comes from verified Stripe Billing webhooks, not local SDK success.

## Core compatibility and domain ownership

Dispatch remains the operational application. The new admin UI is separate and focuses on customers, mobile reservations, payments, loyalty, products, campaigns and support. Both applications read the same canonical `trips` records. No independent `bookings` table or duplicate dispatch trip is introduced.

The planned shared Core package owns customer matching, Trip creation, source normalization, trip-number rules, authorization boundaries and integration orchestration interfaces. Transport controllers use DTOs/resources and never make raw provider calls. One migration owner must be established before schema implementation; independently deploying two applications must not independently mutate shared tables. The existing schema/migration and usage impact report remains a prerequisite to additive migrations.

`trips.user_id` is currently the driver, not the authenticated customer, and is non-null in Dispatch. Do not write customer account IDs into it. Supporting an initially unassigned mobile trip requires an explicitly tested additive/backward-compatible driver-assignment transition before runtime trip creation. The public DTO allows `assigned_driver=null`; that does not claim the current database already permits this state. Trip snapshots retain `client_name`, `client_phone`, `client_email`; `customer_id` is the current identity link. Manual trips can have `moovs_reservation_id=null`; a provider ID alone never proves confirmation.

### Public serialization of existing values

| Stored Dispatch value | Public v1 representation | Constraint |
| --- | --- | --- |
| `created_via=dispatch` | `source=admin` | Serialization only; preserve stored `dispatch` and its DSP trip-number behavior. |
| `driver`, `admin`, `mobile_app`, `moovs`, `api` | Same public source | Preserve existing fields and source rules. |
| Future `whatsapp` | Reserved public source | No bot/database/code migration in this phase. |
| `scheduled` | `scheduled` | Status adapter only. |
| `on_my_way` | `driver_en_route` | Status adapter only. |
| `on_location` | `driver_arrived` | Status adapter only. |
| `passenger_on_board` | `in_progress` | Status adapter only. |
| `trip_complete` | `completed` | No retroactive loyalty award from serialization. |
| `document_uploaded` | `completed` | Legacy document status does not synthesize a completion event or points. |
| Unrecognized status | `unknown` or a future safe response string | Preserve raw storage internally and never expose operational internals. |

Legacy `date` plus `pickup_time` is interpreted with Los Angeles rules only when conversion is unambiguous. Unknown timezone provenance and DST overlap/gap cases remain `scheduled_at=null` until reconciled. Never fabricate UTC from historical text. Existing SUVs do not establish customer catalog capacities; the synthetic catalog is separate from inferred driver vehicle data.

Loyalty is a ledger, never an authoritative customer points column. Only verified canonical completion transitions qualify for trip awards, once per trip/rule. Initial values such as registration 100, referral 250, review validation 50, $1 per point and 1000 points per $25 are configurable policy inputs, not a mobile calculation. The balance response carries currently configured redemption terms and tier. Review rewards require manual validation. Referral rewards require the first qualifying completed trip and an idempotent ledger entry. Held redemption points/entitlements are released or finalized through the booking saga.

Products are configurable dashboard catalog entries. `Product` exposes current prices and entitlement descriptions; `Membership` and `Package` expose the customer's current holdings. Mock Silver, package and monthly product labels are fixtures, not hardcoded live offerings. `past_due`, depleted, expired and cancelled holdings cannot be assumed usable; the quote service checks authoritative entitlement eligibility. UI renders returned product names, benefits and period data.

## DTO and screen map

| DTO | Primary use | Important null/state handling |
| --- | --- | --- |
| `AuthSession`, `AuthIdentity`, `AuthChallenge` | Sign-in, registration, bootstrap, verification | Token issued only by sign-in/registration; challenge contact masked; nonce only for social challenge. |
| `CustomerProfile` | Profile, booking passenger snapshot | Business ID differs from account ID; birthday and contact may be null. |
| `Trip` | Trip list/detail, support | Driver, vehicle, Moovs ID, historical dates and pricing may be null. |
| `TripStatus` | Tracking/status pill | Map documented public codes; unknown state uses generic status. |
| `Quote` | Fare review | Immutable amount/expiry; unknown or expired state cannot be booked. |
| `VehicleOption` | Selection | Capacity and image may be unknown. |
| `PricingBreakdown` | Quote/payment/receipt | Render server amounts; never recompute authoritative total. |
| `LoyaltyBalance`, `LoyaltyTransaction` | Balance/ledger | Pending/held balances differ from spendable points; ledger points may be negative. |
| `Promotion`, `Coupon`, `CouponValidation` | Home/offers/fare review | Offer display is not checkout eligibility; denial returns no replacement quote. |
| `Product`, `Membership`, `Package`, `Entitlement` | Catalog/current benefits | State and server quote eligibility control usability. |
| `AppInboxMessage` | Inbox/message detail | `read_at=null` means unread; expiry may be null. |
| `PushDeepLink`, `PushNotification` | Notification navigation | Allowlisted screen + nullable or required resource ID; FCM data is strings. |
| `PaymentPreparation` | Native payment sheet/readiness | Client secret is ephemeral; not a reservation confirmation. |
| `ReservationOperation`, `CancellationRequest`, `PurchaseOperation` | Asynchronous progress | Recovery pending is neither success nor permission to duplicate. |
| `Configuration`, `DeviceToken`, `Popup`, `ReferralSummary` | Bootstrap, marketing, referral | Feature flags gate actual integrations; rewards and limits are server data. |
| `AssistantMessageRequest`, `AssistantMessageResponse` | Assistant chat | Plain-text reply; conversation memory is server-side; gate on `ai_assistant`. |
| `ApiError`, `CursorMeta` | All screens/lists | Error code and retry hint, opaque cursor and immutable snapshot. |

### Operation, screen and fixture lookup

Every operation below is **planned**. Each has a `default` request and success fixture. Select `(operation_id, direction="response", variant="default")` to mock success; map to HTTP `status_code`. Select request fixtures to build exact body and path/query/header transport. `direction="dto"` entries are standalone objects, not endpoint envelopes. DTO-only entries use a contextual operation ID; do not count them as operation request/response coverage.

| Method / route | Operation ID | Mobile screens | Success fixture |
| --- | --- | --- | --- |
| `POST /auth/register` | `registerAccount` | Registration | `default` / 201 |
| `POST /auth/login` | `loginWithPassword` | SignIn | `default` / 200 |
| `GET /auth/me` | `getAuthIdentity` | AppBootstrap | `default` / 200 |
| `POST /auth/logout` | `logoutCurrentSession` | Settings | `default` / 204 |
| `POST /auth/phone/challenges` | `createPhoneChallenge` | PhoneSignIn | `default` / 202 |
| `POST /auth/phone/verify` | `verifyPhone` | PhoneSignIn | `default` / 200 |
| `POST /auth/social/challenges` | `createSocialChallenge` | GoogleSignIn, AppleSignIn | `default` / 200 |
| `POST /auth/google` | `loginWithGoogle` | GoogleSignIn | `default` / 200 |
| `POST /auth/apple` | `loginWithApple` | AppleSignIn | `default` / 200 |
| `GET /profile` | `getCustomerProfile` | Profile | `default` / 200 |
| `PATCH /profile` | `updateCustomerProfile` | Profile | `default` / 200 |
| `POST /profile/contact-challenges` | `createContactChallenge` | Profile | `default` / 202 |
| `POST /profile/contact-verifications` | `verifyContact` | Profile | `default` / 200 |
| `GET /configuration` | `getConfiguration` | AppBootstrap, Support | `default` / 200 |
| `GET /places/autocomplete` | `autocompletePlaces` | Booking | `default` / 200 |
| `GET /places/resolve` | `resolvePlace` | Booking, QuoteReview | `default` / 200, `missing_place` / 422 |
| `GET /vehicles` | `listVehicleOptions` | VehicleSelection | `default` / 200 |
| `GET /service-types` | `listServiceTypes` | Booking | `default`, `empty` / 200 |
| `GET /vehicle-categories` | `listPricingVehicleCategories` | VehicleSelection | `default`, `empty` / 200 |
| `POST /quotes` | `createQuote` | Booking, QuoteReview | `default` / 201 |
| `GET /quotes/{quote_id}` | `getQuote` | QuoteReview | `default` / 200 |
| `POST /coupons/validate` | `validateCoupon` | QuoteReview | `default` / 200 |
| `POST /payments/preparations` | `createPaymentPreparation` | PaymentSheet | `default` / 201 |
| `GET /payments/preparations/{preparation_id}` | `getPaymentPreparation` | PaymentSheet | `default` / 200 |
| `POST /trips/requests` | `requestManualTrip` | Booking, VehicleSelection, BookingReview, BookingConfirmation, TripDetails | `default` / 201 |
| `POST /trips` | `createTrip` | BookingConfirmation | `default` / 202 |
| `GET /trips` | `listTrips` | UpcomingTrips, TripHistory | `default` / 200 |
| `GET /trips/{trip_id}` | `getTrip` | TripDetails, Support | `default` / 200 |
| `GET /trips/{trip_id}/status` | `getTripStatus` | TripTracking | `default` / 200 |
| `GET /reservation-operations/{operation_id}` | `getReservationOperation` | BookingConfirmation | `default` / 200 |
| `POST /trips/{trip_id}/cancellation-requests` | `requestTripCancellation` | TripDetails | `default` / 202 |
| `GET /trips/{trip_id}/cancellation-requests/{request_id}` | `getCancellationRequest` | TripDetails | `default` / 200 |
| `GET /loyalty/balance` | `getLoyaltyBalance` | Loyalty, QuoteReview | `default` / 200 |
| `GET /loyalty/transactions` | `listLoyaltyTransactions` | LoyaltyLedger | `default` / 200 |
| `GET /referrals` | `getReferralSummary` | Referrals | `default` / 200 |
| `GET /promotions` | `listPromotions` | Home, Promotions | `default` / 200 |
| `GET /products` | `listProducts` | MembershipCatalog, PackageCatalog | `default` / 200 |
| `GET /black-card` | `getBlackCard` | Home, Membership | `default`, `nonmember` / 200 |
| `GET /memberships` | `listMemberships` | Memberships | `default` / 200 |
| `GET /memberships/{membership_id}` | `getMembership` | MembershipDetails | `default` / 200 |
| `GET /packages` | `listPackages` | Packages | `default` / 200 |
| `GET /packages/{package_id}` | `getPackage` | PackageDetails | `default` / 200 |
| `POST /product-purchases` | `purchaseProduct` | MembershipCheckout, PackageCheckout | `default` / 202 |
| `GET /product-purchases/{purchase_id}` | `getPurchaseOperation` | MembershipCheckout, PackageCheckout | `default` / 200 |
| `GET /messages` | `listInboxMessages` | Inbox | `default` / 200 |
| `GET /messages/{message_id}` | `getInboxMessage` | InboxMessage | `default` / 200 |
| `POST /messages/{message_id}/read` | `markInboxMessageRead` | InboxMessage | `default` / 200 |
| `POST /devices` | `registerDevice` | AppBootstrap, NotificationSettings | `default` / 201 |
| `DELETE /devices/{device_id}` | `deleteDevice` | NotificationSettings | `default` / 204 |
| `GET /campaigns/popups` | `listEligiblePopups` | Home | `default` / 200 |
| `POST /campaigns/popups/{popup_id}/impressions` | `recordPopupImpression` | Home | `default` / 201 |
| `POST /assistant/messages` | `sendAssistantMessage` | Assistant, Home | `default` / 200 |

## Errors and retry behavior

| HTTP | Machine codes / meaning | Mobile response |
| --- | --- | --- |
| `400` | `malformed_request` | Correct transport; do not loop. |
| `401` | `unauthenticated` | Clear invalid session, sign in, resume safe intended route. |
| `403` | `forbidden` | Show denied action; do not escalate account role locally. |
| `404` | `not_found` | Resource unavailable or non-owned; no existence disclosure. |
| `409` | `identity_link_required` | Direct to support; never merge automatically. |
| `409` | `idempotency_conflict` | Stop automatic retry; same key used for different input. |
| `409` | `idempotency_in_progress`, `payment_not_ready`, `reservation_recovery_pending` | Keep same intent; poll/retry according to code and hint. |
| `410` | `quote_expired` | Create new quote; abandon old preparation/selection. |
| `422` | `validation_failed`, `invalid_cursor` | Render field errors, or restart list for invalid cursor. |
| `429` | `rate_limited` | Respect `Retry-After`; no immediate retry loop. |
| `503` | `integration_unavailable` | Capability temporarily unavailable; show safe fallback and retry hint. |

Operation failures use `failure.code`, e.g. `reservation_provider_rejected`, `payment_capture_failed`, `reservation_compensation_pending`. A definitive provider rejection differs from an unknown provider outcome; unknown outcomes remain `recovery_pending` rather than falsely terminal. Messages must not include tokens, card details, full provider bodies or other customers' PII. Attach correlation ID to support diagnostics. The server returns `X-Correlation-ID` and mirrors it in body metadata. Retry hints are seconds, never timestamps.

Fixtures include common error bodies and critical lifecycle variations. `empty` covers lists; `manual_unassigned`, `historical_completed`, `cancelled`, `future_status`, `expired`, `denied`, `authorized`, `processing`, `depleted`, `past_due`, `read`, `mock_enabled`, `apple`, `google`, `email`, `accepted`, `membership_completed` and `package_completed` exercise boundary screens. `mock_enabled` is an isolated UI demo configuration, not a promise that any provider is enabled. The default configuration has every capability disabled until implementation and account configuration are verified.

## Push, inbox, popups and support

`PushDeepLink` is a versioned route descriptor, not an arbitrary URL:

```json
{"version":1,"screen":"trip_details","resource_id":"trip_demo_1500"}
```

Detail screens `trip_details`, `membership_details`, `package_details`, `inbox_message` require a nonempty resource ID. `home`, `booking`, `loyalty`, `referrals`, `promotions`, `inbox`, `support` require `resource_id=null`. Validate route version and allowlist before navigation; unsupported/malformed routes open Home or Inbox with a safe notice. Fetch each resource through an ownership-authorized endpoint. Deep links never grant access. If signed out, save the safe descriptor, authenticate, then fetch and resume; missing/unauthorized resource shows unavailable.

FCM transport example:

```json
{
  "notification": {"title":"Your ride is scheduled","body":"Open your trip for details."},
  "data": {
    "contract_version":"1",
    "deep_link":"{\"version\":1,\"screen\":\"trip_details\",\"resource_id\":\"trip_demo_1500\"}",
    "message_id":"inbox_demo_01"
  }
}
```

Treat the notification preview as potentially visible on a locked device: no full addresses, sensitive notes or payment data. Android and iOS/APNs tokens may rotate; register token refresh against the same installation ID. Remove invalid tokens server-side and unregister on sign-out/account switch. Delivery and inbox eligibility are resolved per current authenticated customer, never from a stale token association. All token/account transitions are authorized on the server.

Campaign popups come only from eligible active campaigns; local display intent generates one idempotency key, and a recorded impression is not a payment or booking. Respect maximum impressions and campaign dates; do not decrement authoritative counters locally. Inbox storage is `app_inbox_messages`; `/messages` is the public mobile inbox namespace, unrelated to future WhatsApp chat storage.

Support configuration exposes nullable phone plus English/Spanish templates. Phone is E.164 when configured. The app forms `https://wa.me/<digits>?text=<URL-encoded-template>` from a trusted configured phone, uses the current language and replaces `{trip_reference}` with the displayed canonical reference when opening from a trip, or removes the reference clause otherwise. Encode message text once. If phone is null or `support_whatsapp=false`, show unavailable. This opens customer support only; there is no WhatsApp bot, bot API call, database change or message synchronization in this phase.

## AI concierge assistant (additive 1.1.x)

`POST /assistant/messages` / `sendAssistantMessage` is usable only when `capabilities.ai_assistant` is true; an absent flag means unavailable. The authenticated customer sends `AssistantMessageRequest` `{message, conversation_id, locale}`: `message` is 1–1000 characters after trimming, `conversation_id` is a client-generated UUID reused for follow-ups in the same conversation, and `locale` is `en` or `es`. Unknown fields return `422 validation_failed`. Success returns `{data: {reply, conversation_id}}` with a plain-text reply of at most 4000 characters; render it as text, never HTML or executable links.

The server forwards the message to a private workflow; its URL and credentials never reach the app. Conversation memory is isolated per customer and conversation on the server and is not readable through this API, so the app keeps the visible transcript locally. Limits: 20 messages per customer per minute (`429 rate_limited` with `Retry-After`). `503 integration_unavailable` is returned when the assistant is not configured (`retryable=false`) or when the workflow fails, times out or returns no usable reply (`retryable=true`, retry hint 30 seconds); show a calm unavailable message and keep the typed text. See [ai-assistant.md](ai-assistant.md) for the server-side setup.

## Integration readiness and remaining backend decisions

`configuration.capabilities` is authoritative at runtime. Unsupported integrations return `503`, `integration_unavailable`; disabled catalog/offer modules may return an empty list where the operation description permits it, but must not fabricate operational results. Moovs endpoint names, authentication, sandbox, rate limits, webhook signatures, quotes, reservation modification/cancellation, customer and driver/vehicle access all require the actual account API documentation. No Moovs URL is invented in this contract. Confirm them in the later `docs/moovs-integration.md` before implementing provider adapters.

Backend work still requires additive database impact analysis, driver-assignment compatibility, migration ownership, exact service catalog, pricing fallback configuration, contact verification delivery, OAuth audiences/nonces, Stripe merchant methods/payment windows, refund policy, FCM/APNs setup, queue namespacing and backend functional/Dispatch compatibility tests. The current schemas intentionally decouple mobile screens from provider payloads so these implementations can proceed without casually changing DTOs. Backend Core jobs will own idempotent webhook events, ledger awards, customer matching and queued recovery; their storage and services are planned, not implemented here.

## Contract change policy

Initial publication is `1.0.0`; implementation readiness changes do not change payload meaning. Once handed to the mobile agent, DTOs and operation IDs are stable. Optional response properties and new opt-in operations may be compatible minor additions. Do not silently change units, timezone interpretation, nullability, required request fields, identifier format, state semantics or deep-link allowlists. Even an apparently additive state needs an explicit mobile fallback assessment.

A breaking change must first record rationale, before/after payload, affected operation IDs and mobile screens, migration/adapter plan and rollout dates in the changelog; update OpenAPI, guide, fixtures and generated types together. Preserve `/api/v1` behavior with an adapter when practical; otherwise publish `/api/v2` and a major contract version while v1 consumers migrate. Removing a field, making an optional field required, changing cents to dollars, treating pending as confirmed or replacing customer ID with account ID requires a major version. No undocumented “fix” of a published DTO.

## Primary references

- [OpenAPI 3.1.0 specification](https://spec.openapis.org/oas/v3.1.0.html): contract and JSON Schema format.
- [Laravel 12 Sanctum](https://laravel.com/framework/docs/12.x/sanctum): token-based mobile authentication; this contract does not assume JWT or introduce a refresh protocol.
- [Stripe authorization holds](https://docs.stripe.com/payments/place-a-hold-on-a-payment-method): manual capture and authorization-window constraints.
- [Stripe idempotent requests](https://docs.stripe.com/api/idempotent_requests): downstream idempotency behavior; first-party reservation recovery is separately specified above.

References verified on the client's publication date, 2026-10-01 (America/Bogota). They verify their own platform behavior, not the ESCOBARE LUX account's enabled integrations.
