# Separate customer application with a shared Core

The customer backend/admin application is a separate Laravel 12 runtime in `E:/programacion/escobarelux-app-dashboard`, sharing the existing Core database and reusable PHP Core package. Laravel/Core and Customer persistence are implemented. The three reviewed Customer/Trip definitions were explicitly applied to the existing local Dispatch MariaDB database on 2026-10-05; other environments and MySQL 8 proof remain pending. Dispatch consumes Core deletion/percentage primitives with compatible earnings and operational guards; shared Trip model/creation extraction remains planned. The stable mobile API contract is published and customer endpoints remain planned. The separate Inertia/React/TypeScript/Tailwind dashboard supplies a synthetic local interface preview; authenticated administration and live CRUD remain pending. See [local schema evidence](core-database.md#authorized-local-core-application-2026-10-05) and [the dashboard guide](admin-dashboard.md).

## Current delivery boundary

| Area | Status |
| --- | --- |
| Mobile DTOs/OpenAPI/fixtures/types | Published contract 1.0.0; all endpoints remain planned. |
| Existing Dispatch schema/consumer audit | Documented in [core-database.md](core-database.md); no production schema access or changes. |
| Separate Laravel runtime and Core package | Bootable customer runtime; Core 0.1.0 installed in both local apps and Customer persistence implemented. Three reviewed definitions applied to the existing local Dispatch MariaDB database only; no production schema attestation. |
| Local Dispatch retention bridge | Both account deletion paths capture current percentage; retained earnings and stale operational notifications use verified current state. MySQL proof/deployment pending. |
| Moovs account API | Unavailable adapter seams implemented; zero confirmed provider operations or HTTP calls. Account capabilities/authentication/endpoints/webhooks/sandbox/rate limits remain pending. |
| Stripe/FCM/mobile auth runtime | Planned; production accounts/configuration not inspected or used. |
| Separate customer administration interface | 17-section Inertia/React/TypeScript/Tailwind local preview, explicitly synthetic and disabled by default. Real administrative authentication/policies and live CRUD remain pending. |
| WhatsApp booking bot | Outside this phase; separate code/database untouched. |

The dashboard preview requires an explicit `DASHBOARD_PREVIEW_ENABLED=true` flag, a `local` or `testing` application environment and raw loopback request address. Forwarded headers do not grant access; production remains unavailable even with the flag enabled. Read-only preview routes expose no Core records, authenticated identity or provider settings and perform no database/provider operations. Its customer-business screens remain distinct from advanced operational/driver management in Dispatch. The gate is temporary local access control, not an administrative authentication implementation; [the dashboard guide](admin-dashboard.md) records startup, interactions, checks and limitations.

## Deployment and ownership

```mermaid
flowchart LR
    Mobile[React Native customer app] --> API[Customer Laravel API /api/v1]
    Admin[Separate Inertia React admin] --> API
    Dispatch[Existing Laravel Dispatch] --> Package[Shared Core package]
    API --> Package
    Package --> DB[(Existing Core MySQL)]
    API --> Workers[Customer Redis queues and Horizon]
    Workers --> Providers[Verified Moovs / Stripe / FCM adapters]
```

The diagram is a target architecture, not deployed infrastructure. WhatsApp may later become another source into the same Customer → Trip domain; no bot adapter, migration, connection or worker is introduced now.

| Responsibility | Owner |
| --- | --- |
| Operational dispatch, drivers, vehicle assignment, existing earnings, Calendar and Dispatch notifications | Existing Dispatch application. |
| `/api/v1`, customer authentication/DTO resources, customer-business dashboard, campaigns and first-party integration orchestration | Separate customer application. |
| Business identity, reusable matching, trip creation/source/numbering invariants, shared model mappings and new shared schema definitions | Future domain implementations in the installed `EscobareLux\Core` package. |
| Execution of shared-database schema migrations | Existing Dispatch deployment, as the sole migration executor. |
| Mobile presentation and payment SDK interactions | React Native application, consuming the published contract. |

Core supplies source-only additive Customer/Trip definitions; other feature definitions remain pending. Dispatch will load them only through a deliberate versioned installation/deployment step. The current provider registers no migration paths, schema commands or publishable migrations and has no migration opt-in switch. Merely booting either application must never mutate the schema. Customer application installation must not create a database, replay Dispatch history or ship default users/cache/jobs/session migrations. Future authorized migration execution will use the existing Laravel migration ledger with stable, globally non-colliding feature migration names.

This arrangement preserves the current database authority and avoids two applications racing to evolve the same tables. Core version pinning and deployment order are required: compatible package/Dispatch changes and reviewed additive schema first, then customer runtime features/capability flags. A customer application startup/readiness check can report missing required schema without attempting to repair it or auto-running migrations.

## Installed package foundation and future extraction

The customer Composer manifest installs `escobarelux/core:0.1.0` from `packages/core`, with explicit local repository versioning and `symlink:false` for a Windows-compatible mirror. Composer discovers `EscobareLux\Core\Providers\CoreServiceProvider` from package metadata; there is no manual application-provider registration. It merges `core.service_timezone` (Los Angeles) and `core.connection` (null, inheriting the host default), preserving overrides, and lazily binds read-only Customer candidate lookup. Boot/resolution queries no database and does not alter application UTC time, MySQL defaults, routes, queues, commands or migration paths. See [the package guide](../packages/core/README.md) for mirror refresh and future two-application consumption.

```text
packages/core/
  composer.json
  config/core.php
  src/Providers/CoreServiceProvider.php
  README.md
```

Dispatch also pins Core 0.1.0 through a mirrored sibling path repository and explicitly registers its provider. Its existing `App\Models` remain authoritative; only shared deletion/percentage primitives are consumed so far. Customer persistence and conservative matching are implemented alongside source-only definitions; shared Trip extraction and the other domains remain pending, with no placeholder account/Trip relationships. See [customer-identity.md](customer-identity.md) for the isolated memory-only SQL harness and deployment limits. A versioned distribution method for independent deployment will be selected later; no remote publication is authorized here.

The first extraction must be bounded and test-backed. Do not copy two divergent Trip models or switch every Dispatch model at once. Existing `App\Models` names may become thin compatibility wrappers only after proving their table mappings, relationships, casts, factory behavior, observer hooks, route binding and serialized job compatibility. Use explicit table/foreign-key/model mappings where namespaced classes would otherwise change Eloquent conventions. Core must not depend on Dispatch controllers, Blade UI or React Native request objects.

Legacy migration definitions remain in Dispatch. A test harness may read those migrations to construct an isolated in-memory baseline; that is distinct from runtime package migration discovery. Never register them in the customer production application.

## Domain and transport boundaries

Core's [driver-retention primitives](driver-retention.md) and third source-only definition implement the accepted all-Trip retention/percentage-capture boundary. Both local Dispatch deletion paths use the installed service, which locks fresh User data and captures the current percentage before model deletion in one transaction, rejecting unsafe schema. Current-driver earnings precedence stays unchanged; absent drivers need valid capture/provenance or explicitly unavailable earnings. Operational User → Trip locks, null-driver financial adapters and stale queued-notification guards are implemented and tested locally. Real MySQL/concurrency checks remain pending; installation does not register or apply the definition. The old Trip backfill percentage is not capture evidence.

| Domain | Core invariant / application responsibility |
| --- | --- |
| Accounts and customers | Existing `users` authenticates; persistent `customers` represents business identity and may have no user. Account linking requires verified identity evidence and cannot take over admin/driver accounts. |
| Customer matching | Reusable normalized contact lookup returns a unique match, no match or ambiguity; conflicts are never silently merged. Optional historical backfill is an explicit bounded command. |
| Trip creation | A `TripCreationData` plus trusted source/context enters a reusable `TripService`; one canonical trip is written with preserved snapshots and valid number/driver semantics. DTOs are transport adapters, not raw models. |
| Trip status | Existing operational enum/storage survives. Public status/source adapters implement contract mappings. Provider/reservation/payment/recovery states cannot be written blindly into `current_status`. |
| Quotes and pricing | Immutable, customer-scoped, expiring server quotes. Money uses integer minor units and explicit mapping to legacy decimals. Moovs pricing is used only if account capabilities establish support. |
| Payments | Structured payments/events, webhook authority, request/provider idempotency and durable reconciliation. Existing Dispatch Checkout links stay functional. No raw card storage. |
| Loyalty/referrals/coupons | Configurable ledger and eligibility, completion-triggered once-only awards, concurrency-safe redemption. No historical auto-awards or authoritative customer points column. |
| Products and entitlements | Dashboard-configurable membership/package products, prices, benefit grants and consumption; Stripe webhooks govern recurring provider state. |
| Customer messaging | `app_inbox_messages`, campaign delivery, popup impressions and multi-device FCM tokens. Deep links follow the contract's allowlist and ownership checks. |

Controllers validate, authorize, construct domain DTOs and serialize API Resources. Provider HTTP belongs to dedicated clients/services, not controllers. Customer roles/policies must not replace the existing strict `admin`/`driver` strings or loosen legacy middleware; expanded permissions require a compatible dedicated change.

### Source, numbering and assignment

Trusted creation sources are `driver`, existing stored `dispatch`, `admin`, `mobile_app`, `moovs`, `api`; `whatsapp` is reserved for future integration. The mobile API maps historical `dispatch` to public `admin`, without updating storage. New source handling needs an explicit shared allocator while retaining global `DSP-` and existing per-driver/week `TRP-` behavior. Display numbers are not globally unique identities.

The audited deployed driver FK is required; the source-only retention definition makes it nullable/set-null after an authorized upgrade. Existing operational creation still requires an assigned driver. An initially unassigned mobile reservation additionally needs verified shared number allocation, creation/authorization and visibility rules before enablement. The domain never uses a customer user ID or dummy driver to bypass that prerequisite. Dispatch's date view currently includes every trip source, so draft/provider-recovery visibility must be resolved and tested before enabling live creation.

### Reservation and payment recovery

The published contract intentionally models asynchronous reservation operations. The intended ordering is server quote → payment preparation/authorization → verified provider reservation → canonical Trip → capture → confirmed response. This remains subject to confirmed Moovs capabilities, Stripe payment-method authorization windows and long-lead reservation policy.

There is no cross-provider database transaction. Persist durable operation IDs, attempt identities, request hashes and recovery state. Same first-party idempotency key replays the original response; polling returns evolving operation state. Unknown provider outcomes enter `recovery_pending`, and must be reconciled before retry/compensation. Never show confirmed based on a client SDK result, provider identifier alone or a successful payment with failed reservation.

The shared trip service guarantees local canonical persistence. Integration orchestration coordinates it with external attempts without holding a database transaction open across network calls. Required states and boundaries must be implemented/tested before any capability is advertised as enabled. Provider-specific capture/cancellation/recovery documentation follows verified capabilities; it cannot be inferred from the mobile mock fixtures.

## Reliability, security and process isolation

- Sanctum token authentication, policies, validation, scoped ownership and rate limits guard mobile endpoints. Google/Apple/phone provider adapters require verified token/challenge validation; unverified contacts do not link customer history.
- New webhook events are signature-verified before persistence/processing, provider-account/event scoped, queued and idempotent. Protect against replay, out-of-order events and duplicate legacy/new payment processing.
- Timeouts and bounded exponential retries apply only where provider idempotency makes them safe. Persist correlation IDs and safe structured logs; redact secrets, personal contact values and payment client secrets from logs/audit payloads.
- The customer application receives its own APP_KEY, session cookie, Redis/cache/Horizon prefixes and scheduler locks. Core data is shared; authenticated sessions and workers are not implicitly shared.
- Customer workers use explicit `moovs`, `payments`, `notifications`, `campaigns`, `sync` queues under a separate Redis namespace. Dispatch keeps its existing database/default workers and jobs; customer workers must not deserialize Dispatch `App\Jobs` payloads.
- Enqueue domain side effects after commit. Worker timeouts must remain below configured retry-after, with lock/idempotency protection against double execution. Avoid broad cache flushes across applications.
- FCM and in-app delivery do not become authority for trip/payment state. Invalid devices are cleaned up safely; inbox ownership and popup-impression limits remain server-enforced.
- Support configuration lives under namespaced existing setting keys, returning support phone and English/Spanish templates. A trip-aware WhatsApp deep link is a support action; it does not connect to the booking bot.

## Delivery and acceptance boundaries

Follow the user's linear stacked dependency chain: schema/compatibility audit → customer/additive trip schema → shared models/services/API adapters → confirmed Moovs layer → payments → loyalty/referrals/promotions/coupons → memberships/packages → FCM/campaigns/inbox/popups → separate admin UI → remaining hardening and operational docs. Each behavior unit carries its own tests/documentation and Conventional Commit; this order does not defer all testing to the last step.

The contract is prioritized ahead of runtime/UI and frozen at 1.0.0. Contract work-unit history may be arranged independently without altering already published DTOs or fixtures. Breaking changes require a documented change, OpenAPI/docs update, affected mobile screens and practical compatibility support; see [mobile-api-changelog.md](mobile-api-changelog.md).

| Delivery gate | Required proof / current limit |
| --- | --- |
| Core migration | Source-impact audit plus isolated compatibility and actual MySQL upgrade checks. Current report has no production schema attestation. |
| Shared package extraction | Existing Dispatch tests and new domain compatibility tests; no namespace/wrapper changes included here. |
| API enablement | Resource conformance to OpenAPI, auth/ownership/idempotency checks and accurate capability flags. All current endpoints are planned. |
| Provider enablement | Account-specific documentation plus isolated sandbox/webhook/recovery verification. Moovs evidence unavailable. |
| UI | Separate Inertia React TypeScript dashboard, built assets and authorized browser/policy checks. Existing Dispatch UI preserved. |
| Deploy | Explicitly authorized target/operation/credential, backups and migration/runbook ownership; no remote execution or database deployment performed. |

TDD is OFF for current implementation under the user's 2026-10-02 ODD continuation; functional verification uses the isolated runner in [backend-runtime.md](backend-runtime.md). RDD is disabled/unmanaged under the existing user-owned switch. Engram recovery mirroring is pending and non-blocking. Local work-unit commits do not authorize push, PR publication, merge or remote sessions.

The final guarded backend suite passed 161 tests / 1,102 assertions. The local Dispatch bridge's final guarded suite passed 147 of 152 tests / 6,308 assertions with five known baseline failure names, zero errors/skips and all new retention tests passing. T13 remains open: the sixth historical randomized settlement failure passed this run without a fix. The prior 113/119 audit remains historical evidence, and neither suite establishes live MySQL/provider safety. See [core-database.md](core-database.md) for exact failures, test-only harness limitations and impact, and [mobile-api-handoff.md](mobile-api-handoff.md) for the React Native team's independent mock workflow.
