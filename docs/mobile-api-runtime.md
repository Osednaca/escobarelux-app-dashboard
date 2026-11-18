# Mobile API runtime

All 48 published `/api/v1` method/path pairs now have Laravel handlers. Email/password
registration and login use shared Core users with the exact `customer` role and
canonical Customers. Registration never links an existing identity using unverified
text: collisions return `409 identity_link_required`. Dispatch staff credentials
cannot become mobile customer sessions, and customer credentials cannot access Dispatch.

**A registered route does not mean its provider integration is enabled.** The table
below is the runtime readiness authority. OpenAPI 1.1.0 adds manual requests;
historical examples and `planned` annotations do not establish provider readiness.
This implementation does not create a second database, booking domain, Moovs client,
price list or simulated production reservation.

## Operation readiness

All routes below use `/api/v1`. Protected routes require an opaque Sanctum bearer
token with the mobile ability and a linked customer. Missing/foreign owned resources
return 404. Public operations are configuration and password/phone/social entrypoints.

| Method / route | Current behavior |
| --- | --- |
| POST /auth/register | 201, shared customer account and token; contacts remain unverified |
| POST /auth/login | 200, customer-only password authentication |
| GET /auth/me | 200, authenticated identity; no token reissue |
| POST /auth/logout | 204, current token and its device associations revoked |
| POST /auth/phone/challenges | 503; verified delivery integration pending |
| POST /auth/phone/verify | 503; verified delivery integration pending |
| POST /auth/social/challenges | 503; verified provider configuration pending |
| POST /auth/google | 503; signature/audience/nonce verification pending |
| POST /auth/apple | 503; signature/audience/nonce verification pending |
| GET /profile | 200, current canonical Customer |
| PATCH /profile | 200, name/language/birthday only |
| POST /profile/contact-challenges | 503; verified contact delivery pending |
| POST /profile/contact-verifications | 503; verification and safe linking pending |
| GET /configuration | 200, actual readiness flags; readable before schema rollout |
| GET /vehicles | 200, published vehicle options; local Core now includes SUV 1 and SUV 2 |
| POST /trips/requests | 201, canonical Trip pending administrator quotation and confirmation; no charge |
| POST /quotes | Validated request, then 503; authoritative fares unavailable |
| GET /quotes/{quote_id} | 404; this runtime has issued no quotes |
| POST /coupons/validate | Validated request, then 503; fare eligibility unavailable |
| POST /payments/preparations | Validated request, then 503; Stripe preparation unavailable |
| GET /payments/preparations/{preparation_id} | 404; no preparations issued |
| POST /trips | Validated request, then 503; reservation orchestration unavailable |
| GET /trips | 200, owned canonical Trips across originating channels |
| GET /trips/{trip_id} | 200, owned canonical Trip with conservative nullable fields |
| GET /trips/{trip_id}/status | 200, normalized public status |
| GET /reservation-operations/{operation_id} | 404; no reservation operations issued |
| POST /trips/{trip_id}/cancellation-requests | Ownership/validation, then 503 |
| GET /trips/{trip_id}/cancellation-requests/{request_id} | Ownership check, then 404 |
| GET /loyalty/balance | Persisted policy + ledger balance; 503 without policy |
| GET /loyalty/transactions | 200, customer-scoped ledger entries |
| GET /referrals | Persisted customer referral summary; 503 when unconfigured |
| GET /promotions | 200, active audience-eligible persisted promotions |
| GET /products | 200, active persisted catalog filtered by product type |
| GET /memberships | 200, owned memberships |
| GET /memberships/{membership_id} | 200, owned persisted membership |
| GET /packages | 200, owned packages |
| GET /packages/{package_id} | 200, owned persisted package |
| POST /product-purchases | Validated request, then 503; payment/billing unavailable |
| GET /product-purchases/{purchase_id} | 404; no purchase operations issued |
| GET /messages | 200, dedicated owned mobile inbox, excluding expired messages |
| GET /messages/{message_id} | 200, visible owned inbox message |
| POST /messages/{message_id}/read | 200, first read timestamp preserved |
| POST /devices | 201, encrypted token persistence, installation rotation, idempotency |
| DELETE /devices/{device_id} | 204, owned device removed |
| GET /campaigns/popups | 200, eligible active popups with remaining impression quota |
| POST /campaigns/popups/{popup_id}/impressions | 201, owned quota-controlled idempotent impression |

Success lists are empty when no authoritative rows have been published. Persisted
engagement payloads are validated against the shipped schema subset; they are not
the synthetic fixture manifest. No admin publishing UI or completion-driven ledger
award job is delivered by these HTTP adapters. Existing legacy totals do not prove
a detailed fare breakdown, and legacy reservation confirmation is not fabricated.
Provider-dependent writes perform no charge, reservation or compensation operation.
Manual requests use the real canonical Trip, with an unknown fare until an
administrator quotes it. See [the administrator workflow](manual-reservation-admin.md).
Configuration advertises `manual_reservation_requests=true` and contract 1.1.0
after the reviewed forward migration; automatic booking and payment flags remain
disabled. Install the updated mobile APK to use this workflow.
FCM delivery and webhook processing remain pending; device registration alone does
not establish push delivery. Capabilities remain conservatively disabled for these
unfinished workflows.

## Real vehicle catalog publication

The approved local Core contains two actual `suvs`: ID 1 named **SUV 1** and ID 2
named **SUV 2**. Both now appear in the authenticated mobile catalog as opaque
`suv_1` / `suv_2` options. These are the exact stored names, not invented models.
The source has no capacities, operational status or availability fields; both
photos are absent. Descriptions, images and all capacities therefore remain null,
and `available` remains false. Plates and private source paths are never copied.

Use the explicit local command to inspect additions before publication:

```powershell
& 'C:/xampp/php/php.exe' artisan mobile:catalog-vehicles
& 'C:/xampp/php/php.exe' artisan mobile:catalog-vehicles --publish
```

The command refuses before connecting unless APP_ENV is local and the effective
Core target is MySQL at `127.0.0.1:3306`, database `escobarelux-drivers`, with no
URL, socket or read/write host overrides. The default is a dry run. Publication
transactionally inserts only missing options. Reruns preserve publication choices,
verified enrichment and timestamps. A conflicting existing ID/name/category stops
the whole import for manual reconciliation. Source rows are never updated and
missing source rows never cause catalog deletion. This command is deliberately
limited to the authorized local target; it is not remote deployment automation.

Observed acceptance on 2026-10-23: two rows inserted; second run created zero rows
and preserved the complete catalog. Fingerprints of all 37 tables showed only the
catalog contents changed, with original schemas preserved. An ephemeral customer
registered with HTTP 201 and fetched both exact VehicleOption DTOs with HTTP 200;
the enclosing SQL transaction rolled back every test account/customer/token.
Auto-increment counters can advance and were excluded from schema fingerprints.
The guarded focused suite passed 12 tests / 162 assertions; scoped Pint passed.

The existing APK can render these cards after sign-in and journey entry. Quotes,
reservations and payments remain unavailable; selection cannot progress to a
price or confirmed reservation. No fare, capacity or provider availability was
fabricated. No APK rebuild, physical Android test or real reservation was run.
Rollback removes this command/service/test behavior; preserve canonical vehicle
and published catalog data for an explicit subsequent editorial decision.

## Setup and activation

Install the locked Composer dependencies with scripts/plugins disabled, using the
commands in [backend-runtime.md](backend-runtime.md). Sanctum uses the custom
`mobile_access_tokens` table and mobile middleware; dashboard cookies and its
read-only staff identity provider remain separate. Keep APP_KEY stable to decrypt
device tokens. Configure the existing Core MySQL connection explicitly and set
`MOBILE_SUPPORT_PHONE` to a trusted E.164 value only when support is available.

Three additive Core definitions add auth/idempotency, engagement and vehicle-option
tables; they do not alter users, Customers or Trips. Definitions live in
`packages/core/database/migrations/2026_10_23_*`. Dispatch remains the sole migration
executor. Never run customer-app default migrations, `migrate:fresh`, a reset or
rollback that drops shared data. Inspect the exact existing local target, migration
ledger, original row counts and schema fingerprints before an approved application;
afterward verify the originals unchanged and only the expected new tables added.
Schema application and actual local smoke-test evidence are recorded separately in
[the recovery document](../odd/tasks/mobile-api-runtime.md), not inferred from tests.

After deployment, rebuild or explicitly clear only stale customer-app route/config
caches when they still describe the old route-free application. Verify public
`GET /api/v1/configuration` through the current tunnel. A login failure must be JSON
401, not an HTML redirect or 404. An isolated HTTP registration/login/me/logout test
proves behavior separately from the physical Android app's network transport.

## Verification

```powershell
& 'C:/xampp/php/php.exe' -d allow_url_fopen=0 -d disable_functions=curl_exec,curl_multi_exec,fsockopen,pfsockopen,stream_socket_client vendor/phpunit/phpunit/phpunit --configuration phpunit.xml --do-not-cache-result
node scripts/validate-mobile-runtime.mjs
npm run contract:check
```

The runtime validator boots actual Laravel HTTP routes in the existing guarded
memory-only fixture. It checks all 45 method/path pairs, protected-route JSON 401s,
actual registration/login/profile/Trip/inbox/catalog responses, logout revocation
and every captured response against its published OpenAPI schema using AJV.
Its private temporary JSON contains only synthetic test identities/tokens and is
deleted after validation. No provider calls, live Core database or production
fixture responses are used. The complete guarded suite also covers ownership,
idempotency, cursor isolation and preserved dashboard behavior. SQLite checks do
not claim MySQL concurrency, production provider setup or physical phone testing.

Observed final checks on 2026-10-23: guarded backend suite **290 tests / 2,631
assertions**, zero failures/errors/skips, 19.215 seconds. Runtime conformance passed
**45 operations / 82 actual HTTP responses** (including 37 unauthenticated checks).
Published contract verification passed 45 operations, 86 schemas, 155 fixtures,
27 rejected negative mutations, reproducible generated types and strict TypeScript
checking. Targeted Pint and whitespace checks passed. Core package mirrors include
the three additive definitions; installation and tests did not apply them to MySQL.

`GET /api/v1/places/autocomplete` accepts authenticated customer queries (`input`,
2–200 characters; `language`, `en` or `es`). It returns up to five Google Places
predictions and uses `GOOGLE_API_KEY` only on the server. The endpoint is limited
to 30 requests per customer per minute. Clients must display Google attribution
when showing predictions. Missing configuration or provider failure returns a safe
503; users may enter an address manually. Billing, Places API enablement and key
restrictions remain Google Cloud configuration responsibilities.

`POST /api/v1/assistant/messages` forwards authenticated customer messages to the
n8n workflow configured by `N8N_ASSISTANT_WEBHOOK_URL` (HTTPS outside local/testing),
sending the optional `N8N_ASSISTANT_SECRET` in the `N8N_ASSISTANT_AUTH_HEADER`
header (default `X-Escobarelux-Assistant-Key`) with an `N8N_ASSISTANT_TIMEOUT` second
timeout (default 25). `capabilities.ai_assistant` is true only when the URL is valid.
It is limited to 20 requests per customer per minute. Missing configuration, non-2xx,
timeouts and empty or unrecognized replies return a safe 503; the URL, secret and
provider body are never returned or logged. The runtime `contract_version` is
unchanged. Setup: [ai-assistant.md](ai-assistant.md).
