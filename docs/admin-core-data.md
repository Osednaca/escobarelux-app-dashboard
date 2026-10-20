# Administrative Core reads

These internal projections serve the separate authenticated dashboard. They do not change the published mobile API, create a database/schema, link historical customers or write business records. Authentication and policy checks belong to the HTTP boundary before a reader is invoked.

## Customers

`App\Domain\Admin\Read\CustomerReadService::page(ReadFilters::customers($query))` returns `kind: customers`, explicit `items`, `pagination: {page, perPage, total, lastPage}` and `filters: {q, from, to, status, source}`. `find(string $id)` returns one projection or null. Identifiers are strings.

Customer fields are `id`, `name`, nullable `email`/`phone`/`source`/`lastTripAt`/`lastServiceDate`, `preferredLanguage`, `hasAccount`, `tripCount` and `recordedTotalMinor`. Trips contribute only through `trips.customer_id`; an assigned driver's `user_id`, matching contact snapshots and driver-owned `clients` never establish customer identity. No tier, points, membership or city is fabricated.

Search uses bound parameters for name/email/phone, trims up to 100 characters, and keeps SQL LIKE wildcard behavior. Server pages default to 25 rows, allow 25/50/100 and sort by name then ID. Pages are positive integers capped at 100,000. Totals cover linked Trips across service dates, not reconciled payments. All monetary values are integer USD minor units; database decimal aggregates are rounded/cast in SQL and parsed without PHP float arithmetic. Invalid precision or values outside JavaScript's exact integer range fail rather than returning zero.

Only known UTC timestamp columns become UTC ISO strings. Historical service `date` and pickup/dropoff time remain local Los Angeles snapshots; no historical UTC instant is inferred. Reads use the explicitly configured Core connection. DTOs are allowlisted arrays rather than raw Eloquent serialization, excluding provider customer IDs, normalized contacts, notes, tokens and metadata.

## Verification boundary

Tests extend the existing constant-DSN SQLite-memory guard. They construct synthetic fixtures only, prove empty Customers do not trigger automatic identity creation, exact customer-linked totals, duplicate-contact separation, account/driver distinction, bounded search/pagination and unchanged source rows. The test harness installs only the existing reviewed Core definitions into memory; no Dispatch migration history, fresh/drop command, live credentials or provider is used. SQLite checks do not establish real MySQL query plans or concurrency/load performance. Rollback this read unit by removing its host-only reader/helpers/tests/guide; retain Core schemas, existing data and authentication.

Customer unit observed checks (2026-10-20): exact guarded PHPUnit runner from [the runtime guide](backend-runtime.md#functional-runner), filtered to `AdminCustomerReadTest|AdminReadValuesTest`, passed **29 tests / 98 assertions**, 1.966 seconds, 34 MB. Scoped Pint passed. An initial preservation assertion compared object identities; converting the captured rows to value arrays corrected only that test and confirmed unchanged source values. No live connection or browser boundary is introduced by this domain-only unit; authenticated HTTP/UI integration follows separately.
