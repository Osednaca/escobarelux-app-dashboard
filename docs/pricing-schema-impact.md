# Pricing schema impact — 2026-11-23

This report precedes the pricing migration. The change uses the existing Core
database and canonical Trips; it introduces no independent booking database or
table. It does not execute DDL, backfill historical rows or change Dispatch.

## Inspected boundaries

The review covered all 57 tracked Dispatch migrations and all eight existing Core
definitions, the Dispatch User/Client/Suv/Trip models and monetary consumers,
customer authentication, mobile catalogue and Trip routes, the shared
ManualTripService, Google autocomplete, and the current OpenAPI/mobile booking
adapter. The current database itself was not accessed by this inspection.

- Existing `users` are authentication identities and `customers` are business
  identities. A pricing quote belongs to both the authenticated account and its
  linked Customer. It never interprets `trips.user_id` as the customer.
- `suvs` stores operational vehicles; `mobile_vehicle_options.category` is the
  existing category code. There is no vehicle-category table to recreate.
  Pricing reuses distinct published category codes without inventing capacities,
  availability, vehicle classes or production prices.
- `trips` already has nullable decimal(10,2) fares, a JSON metadata snapshot,
  customer link, requested vehicle preference and reservation state. Acceptance
  must preserve the existing manual confirmation lifecycle and MOB numbering.
  Pricing storage adds no Trip columns and no default constraints to old rows.
- Dispatch's legacy Payment Links and LAX flags retain their current semantics.
  New pricing does not call that payment service or automatically set fee flags.
- Google integration currently supplies autocomplete only; a separately verified
  adapter must resolve trusted Places/road-route data before quoting. Client
  distances, ZIPs and prices are never authoritative inputs.

## Additive structures

| Structure | Purpose and preservation boundary |
| --- | --- |
| `service_types` | Four stable behaviour slugs (`point_to_point`, existing public `airport`, `hourly`, `round_trip`), editable display/activation/order. No prices seeded. |
| `vehicle_category_rates` | One active/inactive tariff configuration per existing string category; integer USD cents. |
| `distance_pricing_tiers` | Decimal mile intervals and fixed/per-mile integer-cent amounts; no progressive blocks. |
| `pricing_zones` | Editable ZIP-zone identity; disable rather than delete historical identity. |
| `pricing_zone_zip_codes` | Zone ZIP membership. String ZIPs preserve leading zeros; nullable unique `active_zip` enforces exclusive active ownership. |
| `zone_pricing_rates` | Ordered zone pair plus category uniquely identifies one bidirectional rate. |
| `pricing_revisions` | Singleton lock/revision serializes every administrative pricing mutation. |
| `pricing_audit_logs` | Actor and before/after configuration snapshots, with no credentials or customer journey PII. |
| `pricing_quotes` | Owned expiring immutable request/public/result snapshots; unique nullable accepted Trip link prevents reuse. Round-trip legs remain in snapshots rather than a second booking table. |

All new foreign keys reference the existing Core identities/Trips or new pricing
tables. Quote ownership/accepted Trip deletion is restricted to preserve evidence;
audit actor deletion sets the actor reference null. No existing foreign key,
column, status, source, amount, account or historical reservation is rewritten.

Administrative writes lock `pricing_revisions` row 1, validate the complete
candidate state, write configuration/audit and increment the revision in one
transaction. This prevents concurrent overlapping tiers/active ZIP claims from
passing independent validations. The unique active ZIP and canonical zone-pair
indexes also enforce structural ownership/duplication in SQL. No provider call
runs within this lock. Explicit engine snapshots are revisioned; expired quotes
cannot silently be repriced or accepted with changed request data.

## Installation and rollback

The definition lives only in `packages/core/database/migrations`. The Core
provider does not auto-register it. Dispatch remains the sole shared-schema
executor: distribute and verify the exact reviewed definition to its installed
Core package, take a private consistent backup, confirm the existing target and
absence of conflicting table names, then use the established exact-file Core
migrator procedure for **only**
`2026_11_23_000007_create_pricing_engine_tables.php`. Do not run the complete
Dispatch/customer migration history, `migrate:fresh`, reset, rollback or seeders.
The final deployment guide supplies the bounded operational procedure; no schema
application is authorized or performed by this source implementation.

Verify original table/schema/row fingerprints after installation, exactly one
new migration ledger entry, and empty quotes/audit/tariff tables. Only the four
service-type rows and revision singleton are initialized. Operators must enter
real category tariffs/zones through the authenticated customer dashboard.

`down()` rejects before SQL. Reverting source removes only new pricing routes,
services/UI and their opt-in integration; it never drops shared data or attempts
to restore an old database. Once accepted quotes exist, retain immutable price
evidence and canonical Trips even when pricing is disabled.

## Verification

Use guarded constant-DSN SQLite-memory fixtures and mocked Google HTTP only.
Schema tests preserve old rows/columns and prove constraints/blocked rollback;
catalogue tests cover exact category identity, admin authorization, atomic audit
and revision, ZIP normalization/activation conflicts, bidirectional uniqueness,
interval boundaries/overlap/unlimited ranges and integer-only money. MySQL 8,
MariaDB deployment, live provider configuration and concurrency/load require
separate authorized environment evidence; memory tests do not certify them.

Observed P01 verification: the guarded selection `PricingCatalogTest|PricingSchemaTest|CorePackageTest`
passed 20 tests / 226 assertions on PHP 8.4.21 / PHPUnit 11.5.56 (2.571 seconds,
44 MB). Scoped PHP lint and Pint passed. Composer's documented targeted offline
Core reinstall used no plugins/scripts and changed only the ignored installed
mirror; the new definition's source/installed hashes match. No live schema/data,
Google request, Dispatch source or user environment file was touched.
