# Mobile API runtime

All 45 published `/api/v1` method/path pairs now have Laravel handlers. Email/password
registration and login use shared Core users with the exact `customer` role and
canonical Customers. Registration never links an existing identity using unverified
text: collisions return `409 identity_link_required`. Dispatch staff credentials
cannot become mobile customer sessions, and customer credentials cannot access Dispatch.

**A registered route does not mean its provider integration is enabled.** The table
below is the runtime readiness authority. OpenAPI 1.0.0, generated types and synthetic
fixtures retain their original published bytes and historical `planned` annotations.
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
| GET /vehicles | 200, published vehicle options; empty until populated |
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
FCM delivery and webhook processing remain pending; device registration alone does
not establish push delivery. Capabilities remain conservatively disabled for these
unfinished workflows.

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
