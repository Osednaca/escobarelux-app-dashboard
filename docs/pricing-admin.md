# Administrative pricing

Pricing belongs to the customer dashboard, not Dispatch. Its existing exact-admin
session, role policy and isolated CSRF protection guard every pricing route.
No new administrator accounts or permissions are assigned.

Open `/admin/pricing` after signing in. Its sections are:

- `service-types`: display names/descriptions, order and activation; stable
  behaviour identifiers cannot be renamed.
- `vehicle-rates`: existing published category codes, USD-cent rates and minimums.
- `distance-pricing`: `(lower, upper]` ranges, with zero included by the first;
  fixed or whole-distance per-mile calculation and optional unlimited upper bound.
- `zones`: names, activation and pasted comma/newline ZIP lists; ZIP+4 normalizes
  to five digits and active ownership is exclusive.
- `zone-pricing`: one bidirectional zone pair/category rule; reversed duplicates
  are rejected. Disabling preserves the configuration/audit history.
- `simulator`: the same server QuoteService/engine used by mobile quotes, without
  persisting a quote, Trip, payment or provider reservation.

`GET /admin/pricing/{section?}` renders `Admin/Pricing` with explicit `catalog`,
`vehicles`, `section`, `available` and the shared administrator identity. A missing
pricing schema renders unavailable/empty values rather than fabricated tariffs.
Install only the reviewed additive definition through the Dispatch-owned process
in [the schema impact report](pricing-schema-impact.md); this feature executes no
live migration and seeds no production rates.

The five configurable resources support POST create, PUT `/{id}` edit and DELETE
`/{id}` disable under `/admin/pricing/{resource}`. JSON callers receive `{data: row}`;
invalid input receives HTTP 422 `{message, errors: {field: [message]}}`. Ordinary
form callers redirect to the same section after success. The configuration
repository rechecks the current exact-admin role, serializes writes through the
revision row, validates the candidate state and records an audit snapshot in the
same transaction. Callers cannot set actor IDs or internal revision fields.

The simulator uses `POST /admin/pricing/simulator` with the published mobile
QuoteRequest shape: `airport` remains the compatible airport slug, money is never
accepted from the caller, locations retain their selected Place IDs, and Round
Trip includes its return schedule/locations. It returns `{data: {total_minor,
currency, revision, calculation, geography, vehicle}}`. The internal calculation
and verified Google geography are visible only to administrators and are not
persisted by simulation. Never copy these provider responses into durable logs or
configuration. The final Pricing Engine guide documents Google attribution and
commercial snapshot limits.

`GET /admin/pricing/places?input=...&language=en|es` reuses the existing Google
adapter for address suggestions, returning `{data: [{place_id, address}]}`. The
selected suggestion is resolved through `/admin/pricing/places/resolve?place_id=...`
before simulation; its canonical address/Place ID are validated together. See
[location binding](pricing-address-binding.md). The
private backend key is never returned. Autocomplete permits 30 requests per
administrator/minute and the simulator 20; exceeding either returns 429 and
Retry-After. Missing/failed Google or SQL returns a controlled 503 with no SQL,
search bindings, keys or provider payload. No provider calls occur under pricing
configuration locks. These routes create no payment or confirmed reservation.

## Verification and rollback

Guarded memory-only HTTP tests cover guest/driver rejection before pricing reads,
all six sections, unavailable-schema rendering, CRUD/audit/validation, current
role revocation, actual CSRF checks, the shared engine with mocked Google,
autocomplete/rate limits and safe failures. Browser interaction and deployment
evidence are recorded separately at final integration; these HTTP tests do not
claim live Google credentials or deployed database changes.

Observed focused verification: guarded
`PricingAdminTest|CorePackageTest|DashboardSessionTest|AdminManualTripTest` passed
24 tests / 462 assertions (PHP 8.4.21, PHPUnit 11.5.56, 10.033 seconds, 52 MB).
Scoped Pint and PHP syntax checks passed. Initial test-only failures came from a
concurrent helper filename collision (both fixtures were preserved under distinct
names), a missing Inertia asset-version header, and an expected unsupported-method
405 mistakenly asserted as 404; the final passing run includes those corrections.

Rollback removes only the administrative controller/request/routes/page and its
tests/documentation. Retain shared schema, configuration/audit, immutable quotes,
accepted Trip prices and preceding authentication/manual reservation behaviour.
