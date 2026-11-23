# ESCOBARE LUX customer platform

The customer backend and administration dashboard are a separate Laravel 12 application sharing a Core domain package and the existing Dispatch database. The Inertia/React/TypeScript/Tailwind dashboard authenticates existing Core administrators and reads real Customers and canonical Trips. A separate, explicitly synthetic local preview remains available for design work. The mobile contract now publishes 51 operations; shared customer authentication, owned data and own pricing/administrator-review requests are implemented, with deployment/provider-dependent readiness gated. See the [runtime readiness matrix](docs/mobile-api-runtime.md) and [pricing guide](docs/PRICING_ENGINE.md) for exact behavior and setup.

## Customer dashboard

Start with [the dashboard guide](docs/admin-dashboard.md) for local startup and [the authentication guide](docs/dashboard-authentication.md) for access and isolation. Open `http://127.0.0.1:8912/admin/login` and use an existing Core account with the exact `admin` role. The live workspace reads overview, Customers, Trips, three report types, integration readiness and allowlisted support settings. Loyalty, referrals, promotions, coupons, products, campaigns and audit sections show honest unavailable states until their domains are implemented. Dispatch retains operational and driver management.

```sh
npm run dashboard:typecheck
npm run build
```

Live `/admin` routes require the dashboard session and exact-admin authorization. Sessions, rate limiting, encryption key and both session/CSRF cookie names are isolated from Dispatch; account hashes, remember tokens and timestamps are never updated. Pricing configuration writes use separate authorized and audited routes; operational driver management remains in Dispatch. The optional `/preview/admin` requires `DASHBOARD_PREVIEW_ENABLED=true`, a `local` or `testing` environment and a raw loopback peer. That preview is disabled by default, unavailable in production and performs no Core or provider requests.

## Mobile handoff

Own server pricing is documented in [PRICING_ENGINE.md](docs/PRICING_ENGINE.md), with
[the mobile implementation prompt](docs/mobile-pricing-handoff.md). It preserves
Core/Dispatch and fixes an accepted quote's price in one Trip pending administrator
confirmation. Real tariffs and Google APIs must be configured; no charge or Moovs
reservation is performed. Apply only the reviewed additive Core definition through
the Dispatch-owned procedure before enabling pricing.

Start with [the mobile API guide](docs/mobile-api.md), [the OpenAPI contract](openapi.yaml) and [the handoff instructions](docs/mobile-api-handoff.md). Generated types are in [contracts/mobile-api.d.ts](contracts/mobile-api.d.ts), and mock payloads are in [docs/fixtures/mobile-api.json](docs/fixtures/mobile-api.json). Contract changes are recorded in [the changelog](docs/mobile-api-changelog.md).

## Validate the contract

Use Node.js 22 and npm 10. Install the locked development tools once:

```sh
npm ci --ignore-scripts --no-audit --no-fund
```

The complete local check is one command:

```sh
npm run contract:check
```

It lints OpenAPI, resolves local references, validates every published schema/example and fixture, checks transport context and operation coverage, checks pricing and reservation safety, proves negative cases are rejected in memory, verifies generated type reproducibility, and runs a strict TypeScript declaration/consumer check. It makes no database or provider calls and does not execute a Laravel test suite.

After an intentional reviewed contract edit, regenerate the declarations with `npm run contract:types`, then run the complete check. Never hand-edit generated declarations. Dependency versions are exact in `package.json` and transitive dependencies are locked in `package-lock.json`.

## Architecture boundary

The existing `trips` table remains the canonical reservation entity; `customers` represents business identity and `users` authentication. Dispatch `trips.user_id` continues to mean assigned driver. Core Customer persistence/matching and the Dispatch retention bridge are implemented. The three reviewed additive Core definitions were applied to the existing local Dispatch MariaDB database on 2026-10-05; other environments and MySQL 8 verification remain pending. See [the architecture](docs/architecture.md) and [the Core database report](docs/core-database.md).

The local live-read audit on 2026-10-20 observed 15 canonical Trips and 0 persistent Customers in the existing Core; historical contact snapshots were not converted into identities. This connection unit creates no database, tables or records and runs no migrations. Shared Trip creation, authenticated customer APIs, business CRUD and provider integrations remain pending. Moovs has unavailable placeholders until account-specific documentation arrives; no provider operations are invented. The separate WhatsApp booking bot and its database remain untouched.

Current implementation progress and verification evidence are tracked in [odd/tasks/customer-platform.md](odd/tasks/customer-platform.md).

The separate Laravel runtime and Core 0.1.0 package are installed, and Dispatch consumes the same package's retention/percentage primitives. Use [the guarded runtime guide](docs/backend-runtime.md) and [the Core package guide](packages/core/README.md) for local verification. Installation and application boot do not execute migrations or create a database. Live administrative reads and preview verification are documented separately from the planned mobile APIs. Actual owner-password login has not been performed because no password was supplied; production MySQL 8, concurrency/load and deployment verification remain pending.
