# ESCOBARE LUX customer platform

The customer backend and administration dashboard will be a separate Laravel 12 application sharing a Core domain package and the existing Dispatch MySQL database. This repository currently publishes the mobile API contract so the React Native team can build in parallel. All documented endpoints are **planned**, and all examples are synthetic.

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

The existing `trips` table remains the canonical reservation entity; `customers` represents business identity and `users` authentication. Dispatch `trips.user_id` continues to mean assigned driver. Shared Core extraction, additive migrations, runtime API endpoints, real integrations, and dashboard UI are follow-on implementation. Dispatch, its database, and the WhatsApp bot are unchanged by this contract milestone. Account-specific Moovs capabilities remain unverified.

Current implementation progress and verification evidence are tracked in [odd/tasks/customer-platform.md](odd/tasks/customer-platform.md).

The separate Laravel bootstrap and customer-only Core configuration package are installed. Use [the guarded runtime guide](docs/backend-runtime.md) and [the Core package guide](packages/core/README.md) for local verification. Shared models, schema changes, customer endpoints and dashboard UI remain pending; Dispatch has not installed the package.
