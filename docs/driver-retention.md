# Preserve Trips and earnings evidence when a driver account is deleted

The user selected retention of every Trip and capture of the driver's current percentage before deleting its account. Core now supplies source-only schema and deletion/percentage primitives. Dispatch has not consumed them yet, no live schema was changed, and existing account deletion routes remain a later host bridge. These primitives do not create Trips, accounts or reservations.

## Schema and deployment boundary

[The retention definition](../packages/core/database/migrations/2026_10_02_000003_retain_core_trips_on_driver_deletion.php) follows the Customer and additive Trip definitions. It changes only assigned-driver `trips.user_id` to nullable unsigned BIGINT with FK `users.id`/null-on-delete, preserving its existing update action and indexes. It adds nullable `driver_profit_percentage_at_deletion` decimal(5,2) and UTC datetime `driver_deleted_at`. Old `trips.profit_percentage` is untouched: its historical backfill is not deletion evidence.

[DriverRetentionSchema](../packages/core/src/Trips/DriverRetentionSchema.php) checks the audited key type/nullability and single driver FK before altering it. MySQL requires unsigned BIGINT for driver/users keys and the existing cascading action. Unrecognized type/FK/nullability or preexisting capture fields reject before alteration. SQLite's integer/numeric metadata is accepted for synthetic memory fixtures; it does not establish MySQL compatibility. Readiness for deletion additionally requires nullable driver/set-null FK, nullable capture fields with the expected types, and no User cascade in known Trip/history tables.

There is no automatic path, publishing, setup command or executor. Only a future explicitly authorized Dispatch deployment may opt into this definition after its host bridge and MySQL upgrade proof. Merely installing Core cannot change schema. `down()` rejects before SQL; reverting source must not erase Trips/captures or restore cascading deletion. MySQL DDL is not transactional: backups, drift checks, FK names, table size/locking, partial-failure recovery and deployment order remain unverified deployment work.

## Percentage resolution

Use [DriverPercentageResolver](../packages/core/src/Trips/DriverPercentageResolver.php) with the actual current-driver existence/value and the two dedicated Trip capture fields. Its immutable [DriverPercentage](../packages/core/src/Trips/DriverPercentage.php) result has `percentage`, `source` and `isKnown()`.

| Driver state | Result |
| --- | --- |
| Present | Current User percentage always wins; current null/zero resolves to zero as in existing Dispatch. |
| Absent, valid percentage plus deletion time | Captured percentage, including zero; source `deletion_capture`. |
| Absent, missing/malformed/out-of-range capture or missing/invalid time | Explicit unknown: percentage/source null. |

Valid captures accept decimal numeric values from 0 through 255 with at most two fractional digits, matching the persisted User range without changing form validation. A stored current value above 100 remains the same after capture. Missing evidence never falls back to a guessed zero, stale User input or old Trip backfill. The resolver deliberately computes no money: existing tip, LAX fees and fare formulas must remain unchanged in the future host bridge, with unknown earnings represented explicitly.

SQL provenance strings must be valid UTC `Y-m-d H:i:s`; host DateTime casts are also accepted. These fields identify a service capture, not a new authentication proof. Authorized writers must protect them from request/mass assignment; no API or Core Trip model exposes them here.

## Host account deletion service

Inject or resolve [DeleteAccountRetainingTrips](../packages/core/src/Trips/DeleteAccountRetainingTrips.php) lazily from the host container. Its constructor touches no SQL. Pass the host's persisted Eloquent User implementing `Authenticatable`; the host must independently authenticate/authorize the actor and deletion action. This service has no routes, permissions or fake account model. Unsaved/other-table accounts and soft-delete models reject.

The service uses that model's own connection and transaction. It re-queries and locks the latest User, checks retention readiness before any capture/delete, validates the current persisted percentage (null captures zero), locks assigned Trips, and writes only the two dedicated capture fields for every assigned Trip. Source and Customer presence do not restrict retention. It then calls the fresh host model's `delete()`, preserving Eloquent deleting/deleted hooks. A cancelled delete, exception or surviving account throws and rolls back capture, deletion and FK side effects.

Original amounts, snapshots, old percentage, timestamps, number counters, attachments and status records are retained. FK actions clear assigned-driver/creator/actor links as applicable; they do not assign a customer account as driver. The caller's stale model instance is not the deleted instance, so callers must refresh/discard it. Raw SQL User deletion under the new FK retains Trips but bypasses capture and model events; its missing-capture earnings remain unknown.

Database rollback cannot undo external work an observer performs. Host deletion hooks must avoid irreversible side effects before commit. No retries or remote events are introduced here. New Trip creation/reassignment concurrency, real MySQL locks and all host deletion paths need the T04d2 bridge and isolated compatibility checks. Keep assignment-required creation, existing progressed-Trip reassignment restrictions and living-driver financial formulas.

## Isolated proof and limits

[Retention fixtures](../tests/Support/RetentionSqlTestCase.php) extend the established constant-DSN memory-only harness. They add synthetic percentages/children/counters and explicitly call only the new definition; no Dispatch migration history or schema command runs. [SQL tests](../tests/Feature/DriverRetentionTest.php) verify schema/data preservation, fresh 200% capture across all sources, unrelated driver isolation, zero capture, raw-SQL unknown, unsafe schema rejection, event cancellation and rollback before/after actual deletion, and rejected down. Reserved `whatsapp` appears only as a synthetic stored-source retention case; no bot integration exists.

[Pure resolver tests](../tests/Feature/DriverPercentageResolverTest.php) exercise precedence, zero, malformed/nonfinite/range values and provenance. [Schema metadata tests](../tests/Feature/DriverRetentionSchemaTest.php) check accepted/rejected MySQL type metadata through mocks without PDO. Installed-source equality and zero-DB resolution/migration-path invariants remain in Core package tests. Run the exact guarded command in [backend-runtime.md](backend-runtime.md#functional-runner).

MySQL upgrade, unsigned ranges, DDL locking/rollback, concurrent assignment/creation and live schema remain pending. SQLite verifies only bounded fixture behavior. Dispatch's six prior baseline failures are separate from these Core checks; host bridge compatibility must compare that baseline honestly.

## Rollback and next step

Revert only this Core primitive/definition/test/documentation unit and refresh the preceding local Composer mirror with scripts/plugins disabled. Retain Customer/additive Trip/foundation and frozen mobile contract. Do not run `down()` or delete history. Before deployment, consume these primitives in admin deletion and profile self-deletion, handle null-driver earnings/reads/jobs safely, test the host, and validate the actual MySQL upgrade under explicit authorization.
