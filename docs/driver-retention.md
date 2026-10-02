# Preserve Trips and earnings evidence when a driver account is deleted

The user selected retention of every Trip and capture of the driver's current percentage before deleting its account. Core supplies the schema definition and deletion/percentage primitives; the local Dispatch application now consumes them in admin deletion and profile self-deletion. No live schema was changed. Until the reviewed retention definition is deployed, the service refuses account deletion on an unsafe schema. These primitives do not create Trips, accounts or reservations.

## Schema and deployment boundary

[The retention definition](../packages/core/database/migrations/2026_10_02_000003_retain_core_trips_on_driver_deletion.php) follows the Customer and additive Trip definitions. It changes only assigned-driver `trips.user_id` to nullable unsigned BIGINT with FK `users.id`/null-on-delete, preserving its existing update action and indexes. It adds nullable `driver_profit_percentage_at_deletion` decimal(5,2) and UTC datetime `driver_deleted_at`. Old `trips.profit_percentage` is untouched: its historical backfill is not deletion evidence.

[DriverRetentionSchema](../packages/core/src/Trips/DriverRetentionSchema.php) checks the audited key type/nullability and single driver FK before altering it. MySQL requires unsigned BIGINT for driver/users keys and the existing cascading action. Unrecognized type/FK/nullability or preexisting capture fields reject before alteration. SQLite's integer/numeric metadata is accepted for synthetic memory fixtures; it does not establish MySQL compatibility. Readiness for deletion additionally requires nullable driver/set-null FK, nullable capture fields with the expected types, and no User cascade in known Trip/history tables.

There is no automatic path, publishing, setup command or executor. Only a future explicitly authorized Dispatch deployment may opt into this definition after MySQL upgrade proof; the local host bridge is implemented and tested separately. Merely installing Core cannot change schema. `down()` rejects before SQL; reverting source must not erase Trips/captures or restore cascading deletion. MySQL DDL is not transactional: backups, drift checks, FK names, table size/locking, partial-failure recovery and deployment order remain unverified deployment work.

## Percentage resolution

Use [DriverPercentageResolver](../packages/core/src/Trips/DriverPercentageResolver.php) with the actual current-driver existence/value and the two dedicated Trip capture fields. Its immutable [DriverPercentage](../packages/core/src/Trips/DriverPercentage.php) result has `percentage`, `source` and `isKnown()`.

| Driver state | Result |
| --- | --- |
| Present | Current User percentage always wins; current null/zero resolves to zero as in existing Dispatch. |
| Absent, valid percentage plus deletion time | Captured percentage, including zero; source `deletion_capture`. |
| Absent, missing/malformed/out-of-range capture or missing/invalid time | Explicit unknown: percentage/source null. |

Valid captures accept decimal numeric values from 0 through 255 with at most two fractional digits, matching the persisted User range without changing form validation. A stored current value above 100 remains the same after capture. Missing evidence never falls back to a guessed zero, stale User input or old Trip backfill. The resolver deliberately computes no money. Dispatch retains its existing tip, LAX fees and fare formulas and displays unknown earnings as `Unavailable` in affected totals, exports and PDF summaries.

SQL provenance strings must be valid UTC `Y-m-d H:i:s`; host DateTime casts are also accepted. These fields identify a service capture, not a new authentication proof. Authorized writers must protect them from request/mass assignment; no API or Core Trip model exposes them here.

## Host account deletion service

Inject or resolve [DeleteAccountRetainingTrips](../packages/core/src/Trips/DeleteAccountRetainingTrips.php) lazily from the host container. Its constructor touches no SQL. Pass the host's persisted Eloquent User implementing `Authenticatable`; the host must independently authenticate/authorize the actor and deletion action. This service has no routes, permissions or fake account model. Unsaved/other-table accounts and soft-delete models reject.

The service uses that model's own connection and transaction. It re-queries and locks the latest User, checks retention readiness before any capture/delete, validates the current persisted percentage (null captures zero), locks assigned Trips, and writes only the two dedicated capture fields for every assigned Trip. Source and Customer presence do not restrict retention. It then calls the fresh host model's `delete()`, preserving Eloquent deleting/deleted hooks. A cancelled delete, exception or surviving account throws and rolls back capture, deletion and FK side effects.

Original amounts, snapshots, old percentage, timestamps, number counters, attachments and status records are retained. FK actions clear assigned-driver/creator/actor links as applicable; they do not assign a customer account as driver. The caller's stale model instance is not the deleted instance, so callers must refresh/discard it. Raw SQL User deletion under the new FK retains Trips but bypasses capture and model events; its missing-capture earnings remain unknown.

Database rollback cannot undo external work an observer performs. Host deletion hooks must avoid irreversible side effects before commit. No retries or remote events are introduced here. The local host bridge orders operational locks User → Trip, revalidates current role/ownership/state, keeps assignment-required creation and progressed-Trip reassignment restrictions, and clears an old deletion capture when a retained Trip is reassigned. Real MySQL concurrency remains unverified.

## Local Dispatch consumption

Dispatch pins and mirrors Core 0.1.0 from the sibling backend package, with an explicit provider registration and no automatic migration paths. Admin deletion and profile self-deletion call the installed service; profile session logout/invalidation occurs only after a successful deletion transaction. Capture fields are protected from request mass assignment, and a null driver never makes a retained Trip driver-created through null-ID equality.

Acceptance/status notifications recheck current assignment and persisted event/actor/timestamp evidence before sending, suppressing obsolete queued work while preserving existing constructor payloads and source/audience gates. These are existing Dispatch operational WhatsApp notifications; the separate WhatsApp booking bot and its database remain untouched. See [the Dispatch bridge guide](../../escobarelux-drivers/docs/core-driver-retention.md).

## Isolated proof and limits

[Retention fixtures](../tests/Support/RetentionSqlTestCase.php) extend the established constant-DSN memory-only harness. They add synthetic percentages/children/counters and explicitly call only the new definition; no Dispatch migration history or schema command runs. [SQL tests](../tests/Feature/DriverRetentionTest.php) verify schema/data preservation, fresh 200% capture across all sources, unrelated driver isolation, zero capture, raw-SQL unknown, unsafe schema rejection, event cancellation and rollback before/after actual deletion, and rejected down. Reserved `whatsapp` appears only as a synthetic stored-source retention case; no bot integration exists.

[Pure resolver tests](../tests/Feature/DriverPercentageResolverTest.php) exercise precedence, zero, malformed/nonfinite/range values and provenance. [Schema metadata tests](../tests/Feature/DriverRetentionSchemaTest.php) check accepted/rejected MySQL type metadata through mocks without PDO. Installed-source equality and zero-DB resolution/migration-path invariants remain in Core package tests. Run the exact guarded command in [backend-runtime.md](backend-runtime.md#functional-runner).

The final guarded backend suite passed **161 tests / 1,102 assertions** with zero failures/errors/skips. Dispatch's guarded full suite observed **152 tests / 6,308 assertions: 147 passed, five failures, zero errors/skips**. All new retention tests passed; the five failing names are a subset of six known baseline failures. The randomized settlement test passed in this run but was not fixed. See [the impact report](core-database.md#local-dispatch-retention-bridge-and-final-regression-boundary) for the exact boundary.

MySQL upgrade, unsigned ranges, DDL locking/partial-failure recovery, concurrent assignment/creation and live schema remain pending. SQLite verifies only bounded fixture behavior. These local results do not claim deployment safety or a fully green legacy suite.

## Rollback and next step

Revert the two host bridge work units before removing their Core dependency; the host guide records those boundaries. When reverting the Core primitive/definition unit, refresh the preceding local Composer mirror with scripts/plugins disabled and retain Customer/additive Trip/foundation and the frozen mobile contract. Do not run `down()` or delete history. Before deployment, validate the actual MySQL upgrade and coordinated host/schema release under explicit authorization. Shared Trip creation/number allocation and customer APIs remain later work.
