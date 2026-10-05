# ESCOBARE LUX customer platform

The customer backend and administration dashboard are a separate Laravel 12 application sharing a Core domain package and the existing Dispatch database. The Inertia/React/TypeScript/Tailwind dashboard provides a local interface preview; its data is explicitly synthetic. The published mobile API contract lets the React Native team build in parallel. All documented mobile endpoints remain **planned**.

## Customer dashboard

Start with [the dashboard guide](docs/admin-dashboard.md) for local startup, preview access and verification. The interface has 17 sections covering customer and reservation context, loyalty, referrals, promotions, coupons, memberships/packages, campaigns, reports, integrations, settings and audit logs. It remains separate from Dispatch's operational dashboard.

```sh
npm run dashboard:typecheck
npm run build
```

Access at `/admin` requires `DASHBOARD_PREVIEW_ENABLED=true`, a `local` or `testing` application environment, and a raw loopback request address. Preview is disabled by default and unavailable in production. It performs no Core database queries, provider calls or persistent business changes. Administrative authentication, authorization and live feature CRUD remain pending; the preview gate is not a login system.

## Mobile handoff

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

Shared Trip creation, authenticated customer APIs and live dashboard integrations remain pending. Moovs has unavailable placeholders until account-specific documentation arrives; no provider operations are invented. The separate WhatsApp booking bot and its database remain untouched.

Current implementation progress and verification evidence are tracked in [odd/tasks/customer-platform.md](odd/tasks/customer-platform.md).

The separate Laravel runtime and Core 0.1.0 package are installed, and Dispatch consumes the same package's retention/percentage primitives. Use [the guarded runtime guide](docs/backend-runtime.md) and [the Core package guide](packages/core/README.md) for local verification. Installation and application boot do not execute migrations or create a database. Dashboard preview verification is documented separately from the planned mobile APIs.
