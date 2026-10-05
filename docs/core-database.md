# Core database audit and Dispatch compatibility

The existing Dispatch database is the canonical ESCOBARE LUX Core database. The customer application shares its existing `users` and `trips`. The original source audit is preserved below; the separately authorized local Core migration application on 2026-10-05 is recorded here. No remote or other environment was migrated.

## Authorized local Core application (2026-10-05)

The user requested applying the migration. The inspected and authorized local target was Dispatch's existing `mysql` connection at `127.0.0.1:3306`, database `escobarelux-drivers`, using local environment credentials without printing them. The server is **MariaDB 10.4.32**. All 19 existing tables use InnoDB, and the 33-entry migration ledger already existed. This verifies the local MariaDB application, not MySQL 8 deployment compatibility.

Actual installed Laravel/Core metadata accepted the audited unsigned BIGINT keys, required assigned-driver FK with CASCADE/RESTRICT, and safe creator/event FKs. Customers, eleven proposed Trip columns and their six new index names were absent. Installed/source SHA256 agreed for all three definitions. No driver orphans were present.

Before DDL, `mysqldump` completed a consistent backup with `--single-transaction --quick --skip-add-drop-table --skip-add-locks --no-tablespaces --hex-blob --routines --events`. A private defaults file kept credentials out of command arguments and was removed afterwards. The backup directory has inheritance disabled and grants only the current Windows user, SYSTEM and Administrators. Header/footer, existing schema/data and unchanged before/after-backup snapshots were verified; dump contents were never printed or committed.

- Backup: `C:/Users/Oscar Navas/AppData/Local/Temp/escobarelux-core-migration-20261005-91c8f5106ca74a0f887d65c5a47a9b94/escobarelux-drivers-before-core.sql`.
- Size: **56,040 bytes**; SHA256: `1e96522e16ec0236c66c60880807b950805256b3e452e19a616fa5b0e01bc826`.
- Private evidence in that directory: `before.json`, `after.json`, `backup-proof.json` and `application-proof.json`. They contain schema/count/hash evidence; the SQL backup contains private business data and must remain outside Git. Local temporary storage needs an appropriate retention location before operating-system cleanup.

Only these installed Core files ran, through `Migrator::usingConnection('mysql')->run($exactThreeFiles)`, with explicit Core connection and the existing repository:

1. `2026_10_02_000001_create_core_customers_table`.
2. `2026_10_02_000002_extend_core_trips_for_customers`.
3. `2026_10_02_000003_retain_core_trips_on_driver_deletion`.

The minimal Illuminate bootstrap did not boot Dispatch providers or call Artisan's migration preparation, which can create a missing database/ledger or load a schema dump. PHP HTTP transports were disabled. No default-history migration, seeder, database creation, fresh/drop/down, provider call or bot operation ran. The unrelated `2026_10_05_000001_add_operational_accounting_to_expenses` remains unapplied by this operation.

Postflight passed: exactly three ledger additions in batch **19**, all 33 original ledger rows retained, and every original table's old-column row digest/count verified. Original columns, indexes and FKs were preserved except the intended nullable driver/default and SET NULL deletion action. Users **2**, Trips **14**, status events **12**, attachments **0** and sequences **4** remain. The only new table is empty `customers`; all eleven new historical Trip fields are null. The installed retention readiness check passed on the actual database. No real account deletion, automatic Customer linking or percentage inference was used for verification.

The initial postflight comparator rejected the table-name order because INFORMATION_SCHEMA collation and PHP binary sorting differ. Sorting both name sets corrected that private read-only check; DDL was not repeated. MySQL 8, concurrent assignment/deletion, load/lock and another environment's partial-failure recovery remain pending. The earlier five legacy test failures were not fixed; source PHP was unchanged and broad suites were not repeated for this schema/documentation task.

## Review path and evidence

1. Read the current ownership and compatibility findings below before implementing schema changes.
2. Compare each proposed change with its existing Dispatch consumers and tests.
3. Execute isolated compatibility tests before installing a new Core version or running an additive migration.

Audit date: 2026-10-01, America/Bogota. Scope: all 33 files under the sibling Dispatch `database/migrations`, all ten Eloquent models, their relationships, trip/admin/driver controllers, requests, exports, jobs, services, queue/cache/session configuration and existing test configuration. No persistent/production database connections, provider calls, historical backfill or WhatsApp booking-bot inspection occurred. The later isolated baseline used SQLite in memory only; production service/database credentials were not inspected or used for access. Actual deployed schema drift, migration history, row counts, contact quality, MySQL version and production indexes remain unverified; live schema verification requires separately authorized database access.

Source links below target the existing sibling checkout `../../escobarelux-drivers/`; audit line numbers describe the original snapshot. That checkout had no Git metadata during the audit. A later metadata-only public-source baseline pins that unchanged source to `9c7bfa80ac05888fec767fe4bc42b8ad597a5a09`; the local retention bridge commits follow it without altering original migration history.

## Current tables and relationships

| Existing table | Meaning and relationships | Explicit constraints/indexes in migrations |
| --- | --- | --- |
| `users` | Authentication identity; drivers/admins. `User::trips()` means driver assignments, not customer bookings. | Unique email; required name/email/password; `role` string defaults to `driver`; phone nullable. |
| `trips` | Canonical trip and financial/customer snapshots. `user()` and `driver()` both use `user_id`; `creator()` uses `created_by_user_id`; `vehicle()` uses `suv_id`. | Required driver FK to users with cascade delete; nullable creator FK with null-on-delete; nullable vehicle FK with null-on-delete; explicit `(user_id, created_via)` index. |
| `clients` | Driver-owned saved contacts/autocomplete, not global customer identity. | Required user FK with cascade delete; required name/phone; no contact uniqueness constraint. |
| `trip_status_events` | Trip's ordered operational status history; nullable user actor. | Trip FK cascade delete, actor FK null-on-delete; unique `(trip_id, status)`; index `(trip_id, occurred_at)`. |
| `trip_attachments` | Private dispatch reference images; distinct from completion documents. | Required trip FK cascade delete. |
| `trip_number_sequences` | Global Dispatch and per-driver/week counters. | Unique `sequence_key`; unsigned counter. |
| `suvs` | Existing vehicle records. | Name required; plate/photo nullable. No confirmed service catalog, seat or luggage capacity fields. |
| `driver_locations` | Driver consent and most recent location. | Unique required user FK cascade delete; `received_at` index; nullable consent/stream/position values. |
| `expenses` | Driver expenses and percentage allocation. | Required user FK cascade delete; nullable description after later migration. |
| `uber_incomes` | Driver external earnings snapshots. | Required user FK cascade delete. |
| `settings` | Existing key/value configuration shared with Dispatch. | Unique `key`; nullable text `value`; string `group`. |
| Infrastructure | `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`; Laravel migration ledger. | Existing infrastructure must not be recreated by a new application skeleton. |

FK support indexes on MySQL are engine-dependent; the table above distinguishes indexes explicitly declared in source. The migrations do not declare standalone trip indexes on `created_via`, `current_status`, `date`, `trip_number` or any Moovs/customer/schedule field. The existing `(user_id, created_via)` index cannot serve every source-only query.

References: [initial users migration](../../escobarelux-drivers/database/migrations/0001_01_01_000000_create_users_table.php#L14), [initial trips migration](../../escobarelux-drivers/database/migrations/2024_01_01_000001_create_trips_table.php#L11), [workflow migration](../../escobarelux-drivers/database/migrations/2026_08_27_000001_add_dispatch_workflow_to_trips.php#L12), [creation-source migration](../../escobarelux-drivers/database/migrations/2026_09_02_000001_add_trip_creation_source_to_trips_table.php#L13), [User.php:76](../../escobarelux-drivers/app/Models/User.php#L76), [Trip.php:139](../../escobarelux-drivers/app/Models/Trip.php#L139).

## Trip invariants and impact

| Current behavior | Evidence | Required customer-platform treatment |
| --- | --- | --- |
| `trips.user_id` is the assigned driver and cannot currently be null. | Initial trip migration; driver ownership and admin driver validation. | Never write a customer account ID here. An unassigned mobile trip needs a separately tested nullability transition; do not fabricate a placeholder driver. |
| A blank source becomes `driver`; driver creator defaults to the assigned driver. | [Trip.php:70](../../escobarelux-drivers/app/Models/Trip.php#L70). | Supply trusted source/creator context explicitly in the reusable Trip service. Requests cannot select their own source. |
| Stored source `dispatch` selects global `DSP-` numbering; everything else currently uses `TRP-` per driver/week. | [Trip.php:254](../../escobarelux-drivers/app/Models/Trip.php#L254). | Preserve `dispatch`, DSP counter and driver weekly sequences. Publish `dispatch` as `admin` through an API adapter only. New sources need an explicit allocator that does not call `driverSequenceKey(int)` with null. |
| Temporary number is inserted, then a locked counter is claimed in the created hook. | [Trip.php:84](../../escobarelux-drivers/app/Models/Trip.php#L84). | Keep numbering and trip creation within one transaction and retain concurrency checks. Direct `DB::table()->insert()` bypasses these hooks. Never renumber existing records. |
| Trip numbers are not globally unique; driver/week buckets can produce repeated `TRP-0001`. | Sequence migration and Trip allocator. | Use the canonical primary key/opaque API ID for identity. Do not add a global unique trip-number constraint or use display number alone for recovery. |
| Operational enum is `scheduled`, `on_my_way`, `on_location`, `passenger_on_board`, `trip_complete`, `document_uploaded`. | [TripStatus.php](../../escobarelux-drivers/app/Enums/TripStatus.php). | Public status translation must preserve stored values. Writing `completed`, `cancelled` or provider status strings into `current_status` breaks enum hydration in Dispatch. |
| Driver steps run sequentially after accepted assignment; events are unique per trip/status. | [Trip.php:178](../../escobarelux-drivers/app/Models/Trip.php#L178); [driver controller](../../escobarelux-drivers/app/Http/Controllers/Driver/TripController.php#L204). | Keep operational progression separate from reservation/payment recovery. Cancellation needs an additive representation and a tested visibility adapter before enabling it. |
| Dispatch date view reads all canonical trips, without a source filter. | [DispatchController.php:23](../../escobarelux-drivers/app/Http/Controllers/Admin/DispatchController.php#L23). | A mobile trip becomes the same visible record when committed. Confirmation must be decided before exposing an actionable operational trip, or through a tested explicit visibility state. Do not create a duplicate dispatch record. |
| Driver assignment/edit remains an operational Dispatch action. | [TripController.php:141](../../escobarelux-drivers/app/Http/Controllers/Admin/TripController.php#L141). | Preserve its validation, reassignment guard and status reset. Test unassigned rows in list, detail, summaries and exports before widening schema nullability. |
| `client_name` and `client_phone` are historical snapshots; clients are saved per driver. | [DispatchController.php:88](../../escobarelux-drivers/app/Http/Controllers/Admin/DispatchController.php#L88), [Client.php](../../escobarelux-drivers/app/Models/Client.php). | Add a nullable customer link and email snapshot; never replace snapshots with mutable profile values. Leave existing saved-contact flows working. |
| `date` plus `pickup_time` is local service time; pickup/dropoff accessors retain minutes. | [Trip.php:120](../../escobarelux-drivers/app/Models/Trip.php#L120); `config/app.php` defaults to America/Los_Angeles. | New UTC `scheduled_at` accompanies the existing local fields. Account for daylight-saving ambiguity. Leave uncertain historical UTC values null rather than guessing. |
| Completion is represented by operational status/event, followed by optional document upload. | Existing workflow enum/events and historical status migration. | New `ended_at` can record a verified completion instant. Do not infer every historical `document_uploaded` row is eligible for new loyalty awards. |
| Dispatch financial fields and driver earnings use existing decimal/split/LAX semantics. | [Trip.php:205](../../escobarelux-drivers/app/Models/Trip.php#L205), [Trip.php:227](../../escobarelux-drivers/app/Models/Trip.php#L227). | Preserve these meanings. API minor-unit pricing and the new payments domain require explicit mapping, not float arithmetic or counting flagged LAX fees twice. |

Other required non-null legacy insertion fields include `date`, `trip_number`, `suv_number`, `client_name`, `pickup_time`, `client_phone`, `payment_type`, `payment_method`, `base_fare` and `total_amount`. `dropoff_time` is already nullable. Mobile creation must satisfy legacy insertion requirements deliberately; nullable API driver/vehicle DTOs do not establish database readiness.

The published API can represent a nullable phone/contact, while legacy `trips.client_phone` is required. T04/T05 must deliver a tested nullable-snapshot transition or a conservative explicit adapter before accepting that mobile state. Do not invent a phone, silently replace null with an invalid contact, change the published DTO casually or bypass the legacy required vehicle/payment/fare fields.

Retention risk: the existing driver deletion action deletes the User, and the current driver FK cascades to trips. A nullable driver transition initially preserves this FK action; that alone does not guarantee retention of customer reservations, payment links or loyalty evidence when a driver is deleted. Before enabling customer reservations, address retention through a deliberate compatible deletion/authorization policy and tests, rather than silently changing a historical FK in this audit. See [DriverController.php:160](../../escobarelux-drivers/app/Http/Controllers/Admin/DriverController.php#L160).

## Proposed additive schema work

These are recommendations for later implementation, not migrations included in this audit. Inspect the actual target schema before applying them through the single migration executor.

| Proposed structure | Existing equivalent check | Proposed constraints/checks |
| --- | --- | --- |
| `customers` | No persistent business-customer model exists; `clients` is driver-owned. | Nullable account FK, nullable provider customer IDs, name, nullable email/phone/birthday, preferred language, source, last-trip timestamp and timestamps. Account linking must be distinct from driver ownership. |
| Normalized customer contact lookup | No normalized global phone/email field exists. | Indexed normalized email and E.164 phone. Do not add contact uniqueness that silently rejects legitimate shared contacts or merges existing identities; matching must return ambiguity. One-account association constraints can be evaluated separately. |
| `trips.customer_id` | Absent in all migrations and model fillables. | Nullable indexed FK; preserve trip history when a customer is deleted. Add the relationship without changing `user()`/`driver()`. |
| `trips.client_email` | Absent; users.email is account identity, not a reservation snapshot. | Nullable string snapshot. |
| `trips.scheduled_at` | `date` + pickup time lacks an explicit UTC instant. | Nullable indexed UTC instant; dual-write existing local date/time for new trips; no automatic historical conversion. |
| `trips.ended_at` | Dropoff time is time-of-day; events provide verified completion where available. | Nullable UTC instant, populated on observed completion, not inferred by migration. |
| `moovs_reservation_id`, `moovs_status`, `moovs_synced_at` | No Moovs columns exist; Stripe/calendar identifiers are unrelated. | All nullable. Index reservation lookup; evaluate account-scoped provider uniqueness only after API/account identity is confirmed. Provider status remains separate from the operational enum. |
| `external_reference`, `metadata` | No equivalent generic external reference/metadata exists; existing stops/alerts have dedicated meanings. | Nullable external reference and JSON metadata; never put secrets, raw cards or uncontrolled provider PII in metadata. |
| Lookup indexes | Existing trip driver/source composite only. | Evaluate standalone source/status and scheduled/customer lookup indexes against actual queries and MySQL plans; retain the existing composite. |
| Unassigned driver support | `suv_id` is nullable; `user_id` is not. | Separate compatibility transition for driver FK nullability plus numbering/visibility/authorization tests. Preserve the existing driver FK deletion semantics unless a dedicated change is approved and tested. |

New payment/loyalty/product/marketing tables remain separate feature work units. No independent `bookings` table is permitted. New `app_inbox_messages` must not become a generic chat `messages` table.

### Customer persistence source delivered after the audit

T04b adds the [Core Customer model](../packages/core/src/Models/Customer.php), [read-only candidate adapter](../packages/core/src/Customers/Persistence/EloquentCustomerCandidateLookup.php) and [new Customer definition](../packages/core/database/migrations/2026_10_02_000001_create_core_customers_table.php). This is additional source following the 33-file Dispatch audit, not a production schema inspection or executed upgrade. Existing Dispatch tables, snapshots, roles and code remain unchanged.

The definition creates only `customers`, with nullable unique `user_id` referencing the existing unsigned BIGINT users PK and null-on-delete. Contacts are original nullable snapshots with separately derived nonunique normalized lookup indexes; Moovs/Stripe IDs remain nullable and nonunique until provider-account uniqueness is confirmed. Name, language, nullable birthday/source/last-trip and timestamps complete the requested business identity. No User/Trip model relation, account linking, historic backfill or Trip column is implemented by this source unit.

Only explicit synthetic SQLite memory fixtures execute its `up()` in the separate SQL test class; the application provider never registers or publishes its migration path. `down()` refuses before SQL and cannot drop Customer data. MySQL unsigned types, collation/index semantics, actual schema drift and authorized single-executor deployment remain unverified. The original zero-DB foundation harness remains unchanged; SQL tests temporarily replace and then restore their own manager/resolver state. See [customer-identity.md](customer-identity.md#customer-persistence-and-source-only-schema-definition) for constraints, normalization and rollback boundaries.

### Additive Trip source delivered after the audit

T04c adds [the Trip extension definition](../packages/core/database/migrations/2026_10_02_000002_extend_core_trips_for_customers.php), following the Customer definition. It alters only existing `trips`: nullable unsigned BIGINT `customer_id` references `customers.id` with null-on-delete; `client_email` remains a reservation snapshot. Nullable `scheduled_at`, `ended_at` and `moovs_synced_at` use datetime storage for UTC instants supplied by future verified writers. No historical local schedule or completion instant is inferred, including daylight-saving overlaps. Existing local fields remain unchanged.

Nullable `moovs_reservation_id`, `moovs_status`, `external_reference` and JSON `metadata` add provider/recovery context without changing the operational enum or requiring a Moovs reservation. Customer, reservation ID, schedule, external reference, source and status indexes are nonunique; `trips_driver_source_index` is retained. Provider uniqueness and actual query plans remain unconfirmed. Future metadata writers must exclude secrets, raw cards and uncontrolled PII.

No existing column/default/FK/source/status is modified. Driver `user_id` remains required and cascading in this unit. The user selected retention of all Trips on driver deletion; T04d must implement the compatible transition after resolving deleted-driver earnings policy and preserving the existing progressed-Trip reassignment guard. This definition enables neither mobile Trip creation nor that retention policy.

[Trip schema tests](../tests/Feature/TripSchemaTest.php) apply only the new `up()` to a minimal [synthetic legacy fixture](../tests/Support/TripSqlTestCase.php) after guarded Customer fixture setup. They compare every old fixture column/value, defaults, driver/creator FKs, payment/contact/local schedule snapshots and the compound index; verify nullable provider fields, Customer deletion retaining Trip snapshots, JSON round-trip and UTC storage; and reject `down()` before SQL. No Dispatch history, hooks or production database is executed. SQLite preservation is not MySQL upgrade, unsigned range, JSON enforcement, DDL locking, concurrency or actual-schema drift proof. Registration/deployment, MySQL validation and host compatibility remain pending under the sole Dispatch executor.

### Driver retention and earnings source delivered after the audit

T04d1 adds [the guarded retention definition](../packages/core/database/migrations/2026_10_02_000003_retain_core_trips_on_driver_deletion.php), [transactional host-User deletion service](../packages/core/src/Trips/DeleteAccountRetainingTrips.php) and [percentage resolver](../packages/core/src/Trips/DriverPercentageResolver.php). The accepted policy preserves all Trips and captures the current percentage before account deletion; living-driver calculation precedence remains unchanged, including null-as-zero and the stored 0–255 range. Old `trips.profit_percentage` is never treated as deletion evidence or overwritten. Absent-driver earnings need valid dedicated percentage/time fields or remain explicitly unknown.

The source-only definition validates audited driver/User key types and existing FK before changing assigned driver to nullable/set-null and adding nullable decimal `driver_profit_percentage_at_deletion` plus UTC datetime `driver_deleted_at`. No migration path is registered. The service uses a fresh locked host User on its own connection, fails closed if capture/FK schema is missing/unsafe, captures every assigned Trip without source/customer filters, and invokes host model deletion/events inside the same transaction. Failure/cancellation rolls back capture/deletion; raw SQL bypasses capture and remains unknown. Known Trip/history User cascades are rejected before service deletion. Read [driver-retention.md](driver-retention.md) for fixture proof, rollback and concurrency/deployment limitations.

T04d1 changed no host file or live schema. Subsequent T04d2 work consumes the primitives in the local Dispatch application, as recorded below; its existing progressed-Trip reassignment guard and financial formulas remain. MySQL upgrade/DDL locking, concurrent creation/reassignment and actual drift remain unverified. Local source delivery does not claim retained null-driver operational compatibility is deployed.

## Local Dispatch retention bridge and final regression boundary

The local Dispatch bridge pins mirrored Core 0.1.0, explicitly registers its provider, and wires admin account deletion and profile self-deletion to the installed transactional service. Profile logout/invalidation follows successful deletion; an unsafe or missing retention schema refuses deletion. There are no automatic Core migration paths or live schema changes. Existing living-driver earnings retain their fare/tip/LAX semantics; dedicated valid captures resolve deleted-driver earnings, while absent evidence displays `Unavailable` in affected dashboard, export and PDF totals.

Operational creation/reassignment/acceptance/status/manual-edit paths lock and revalidate User → Trip before decisions, preserve required assignments and progressed-Trip restrictions, and clear obsolete capture evidence on reassignment. Acceptance/status jobs preserve serialized constructor payloads and source/audience gates while checking current assignment and persisted event/actor/timestamp evidence. These are existing Dispatch notifications, with no separate WhatsApp bot change. [The host guide](../../escobarelux-drivers/docs/core-driver-retention.md) records its two reviewable work units and checks.

Focused deletion/profile checks passed 17 tests / 184 assertions; final workflow checks passed 21 tests / 71 assertions. After stabilized source, one full guarded Dispatch run observed **152 tests / 6,308 assertions, 147 passed, five failures, zero errors/skips**, 72.222 seconds and 78 MB. All new retention tests passed. The existing five failing names are:

- `Admin/DashboardFilterTest::test_dashboard_date_range_filtering_property` — week/default-filter and gross-versus-driver-earnings expectations.
- `Admin/DriverRegistrationTest::test_driver_registration_creates_correct_user_property` — generated unsupported percentages/retired driver type expectations.
- `Admin/TripDetailTest::test_trip_detail_displays_all_fields_property` — obsolete date-format expectation.
- `Driver/ExpenseControllerTest::test_expense_creation_round_trip_property` — generated request missing required percentage.
- `ExampleTest::test_the_application_returns_a_successful_response` — guest root expects 200 instead of login redirect 302.

These names are a subset of the six unchanged-source failures recorded later in this audit. The randomized settlement property passed this run without a fix, so T13 remains open for all six follow-ups; no assertion was loosened or financial/UI behavior changed to conceal a failure. The final backend suite passed 161 tests / 1,102 assertions, zero failures/errors/skips. Both suites use guarded SQLite memory fixtures and fake transports; neither proves MySQL DDL, locking/concurrency, deployed drift, Redis/Horizon or live provider behavior.

## Customer linking and optional historical backfill

Use one reusable customer identity service across manual/admin/mobile/API/import channels. Normalize email consistently and validate phone with a declared region policy; do not invent country prefixes for ambiguous historical numbers. Name-only/fuzzy matching is insufficient.

- One exact, eligible normalized match may be linked; conflicting phone and email matches or several candidates are ambiguous and require review.
- An authenticated account can claim a pre-existing customer only through verified identity evidence; matching an unverified supplied phone/email is not authorization.
- Account role, ownership and customer associations are server decisions. Do not replace existing admin/driver role strings or broaden their access accidentally.
- Keep the original trip snapshot when linking. Do not rewrite a customer's profile from every historical spelling or phone format.
- The optional `escobarelux:link-trip-customers --dry-run --limit=N` command must report `matched`, `created`, `ambiguous`, `skipped`; its default policy must be explicit, bounded and resumable. Dry-run performs no identity/trip writes or side effects.
- Do not run backfill during schema migration, merge ambiguous contacts, issue tokens, send notifications or retroactively award points.

## Integration and infrastructure compatibility

Dispatch currently has Stripe Checkout/payment links, Google Calendar and Twilio notifications. Its existing Twilio features are operational Dispatch behavior; they are distinct from the separate WhatsApp booking bot that remains outside this phase. No bot code/database is inspected, edited or migrated.

| Existing integration | Audited behavior | Compatibility boundary |
| --- | --- | --- |
| Stripe | [StripeService.php](../../escobarelux-drivers/app/Services/StripeService.php) creates/reconciles payment links; [StripeWebhookController.php](../../escobarelux-drivers/app/Http/Controllers/StripeWebhookController.php) verifies signatures and handles paid Checkout completion. | Keep existing URL, reference format, `Paid`/`Unpaid`/`Pending` strings, checkout fields and paid timestamp. New PaymentIntent/Billing event handling must not replace the Dispatch handler or process a legacy charge twice. |
| Calendar | [GoogleCalendarService.php:20](../../escobarelux-drivers/app/Services/GoogleCalendarService.php#L20) and its job accept stored source `dispatch`; existing event ID/status/error/time fields are already present. | Preserve existing fields and dispatch-only gates. Do not add parallel calendar fields or automatically fan out mobile trip side effects. |
| Dispatch notifications | Initial confirmation is explicitly requested; acceptance/status jobs are source-gated; driver-entered records skip them. | Preserve current consent/manual-send and source behavior. FCM and support deep links are separate channels, not a migration of this code or of the bot. |
| Queue | `config/queue.php`: database default; database/Redis queue default `default`, retry-after 90 seconds, after-commit false. Calendar/initial confirmation choose separate configured connections. | Keep Dispatch connection/worker defaults. Customer Redis queues `moovs`, `payments`, `notifications`, `campaigns`, `sync` need their own prefix and supervision, and explicitly dispatch after commit. |
| Cache/session | Database defaults; cache and Redis prefixes derive from APP_NAME unless explicitly set; session cookie also derives from APP_NAME. | Give the customer app explicit distinct cache/Redis/Horizon/session names and an independent APP_KEY. Avoid cross-app cache flushes, session collisions and consumption of `App\Jobs` payloads by the wrong application. |
| Scheduler | `drivers:prune-locations` runs every minute with overlap protection. | Leave Dispatch scheduling intact; customer schedules need separate locks/prefixes and a designated scheduler owner. |

## Full migration inventory

Every file below was read. They describe source history, not pending production migrations. Existing migration names and history must remain intact; the customer app must not replay this list.

| Migration | Effect / compatibility concern |
| --- | --- |
| `0001_01_01_000000_create_users_table.php` | Users, password resets, sessions; admin/driver authentication identity. |
| `0001_01_01_000001_create_cache_table.php` | Existing cache and lock infrastructure. |
| `0001_01_01_000002_create_jobs_table.php` | Existing jobs/batches/failed-jobs infrastructure. |
| `2024_01_01_000001_create_trips_table.php` | Required assigned driver, snapshots, local schedule and payment amounts. |
| `2024_01_02_000001_add_payment_recipient_to_trips_table.php` | Existing recipient defaults. |
| `2024_01_02_000002_add_phone_and_profile_picture_to_users_table.php` | Nullable account/driver contact and photo. |
| `2024_01_02_000003_create_expenses_table.php` | Driver expense domain. |
| `2026_05_01_210407_add_driver_type_to_users_table.php` | Driver category. |
| `2026_05_01_210407_add_payment_status_and_addresses_to_trips_table.php` | Payment state, addresses, nullable decimal profit percentage. |
| `2026_05_01_210407_create_settings_table.php` | Shared key/value configuration. |
| `2026_05_03_210413_add_profit_percentage_to_users_table.php` | Driver earnings percentage. |
| `2026_05_04_194748_create_uber_incomes_table.php` | External driver earnings. |
| `2026_05_04_194749_create_suvs_table.php` | Vehicles. |
| `2026_05_04_205838_add_profit_percentage_to_trips_table.php` | Conditional column plus historical percentage backfill; existing earlier decimal column remains the usual source result. |
| `2026_05_07_210000_add_trip_type_and_notes_to_trips_table.php` | Existing service strings and notes. |
| `2026_05_07_220000_create_clients_table.php` | Driver-owned saved contacts. |
| `2026_05_07_230000_make_expenses_description_nullable.php` | Expense description nullability. |
| `2026_05_08_000000_add_lax_pickup_fee_to_trips.php` | Pickup-fee flag. |
| `2026_05_08_000001_add_percentage_to_expenses.php` | Expense allocation percentage. |
| `2026_05_08_000002_add_lax_dropoff_fee_to_trips.php` | Dropoff-fee flag. |
| `2026_05_12_154300_fix_trips_total_amount.php` | Rewrites every historical total as base fare + tip; not safe to replay as setup. |
| `2026_08_27_000001_add_dispatch_workflow_to_trips.php` | Assignment/status/vehicle/payment-link fields, nullable dropoff and status-event ledger. |
| `2026_08_27_000002_mark_legacy_trips_complete.php` | Marks unassigned historical workflow rows accepted/document_uploaded; cannot prove new loyalty eligibility. |
| `2026_08_30_120000_add_luggage_and_dispatch_alerts_to_trips_table.php` | Luggage counts and alerts JSON. |
| `2026_09_02_000001_add_trip_creation_source_to_trips_table.php` | Creator/source/index plus historical classification. |
| `2026_09_02_000002_classify_legacy_dispatch_trips.php` | Further source/creator classification. |
| `2026_09_02_000003_normalize_global_trip_numbers.php` | Rewrites all existing trip display numbers. |
| `2026_09_02_000004_split_dispatch_and_driver_trip_sequences.php` | Creates counters and renumbers all existing trips into source/driver-week buckets. |
| `2026_09_10_000001_add_dispatch_stops_and_attachments.php` | Stops JSON and private attachment records. |
| `2026_09_17_121945_add_whatsapp_card_path_to_users_table.php` | Existing Dispatch driver confirmation card; unrelated to bot migration. |
| `2026_09_18_144346_add_google_calendar_fields_to_trips_table.php` | Existing Calendar identifiers/status/error/sync time. |
| `2026_09_20_000001_create_driver_locations_table.php` | Consent-aware driver location records. |
| `2026_09_22_080528_add_initial_whatsapp_confirmation_to_trips_table.php` | Existing Dispatch initial-confirmation status/provider acceptance metadata. |

## Compatibility verification and remaining evidence

Existing [phpunit.xml](../../escobarelux-drivers/phpunit.xml) selects SQLite `:memory:`, array cache/session/mail, synchronous queues and an empty DB_URL. Its environment entries are not forced, so an inherited process environment or cached configuration must not be allowed to override isolation. No cached `config.php` was present during this audit. `tests/TestCase.php` currently adds no global outbound-HTTP guard.

Baseline harness: direct PHPUnit in Dispatch with an OS-temp bootstrap that forces testing/database/cache/session/mail/queue overrides and blanks known provider credentials through `putenv`, `$_ENV` and `$_SERVER` before application boot. An explicitly non-existent task-specific APP_CONFIG_CACHE path prevents production configuration loading. PHP process flags disable URL streams and network execution functions; existing test HTTP fakes remain available. Verified local runtime is PHP 8.4.21 with PDO SQLite.

Installed Laravel's `RefreshDatabase` normally initializes tests through a fresh/drop migration command, which is prohibited here. The temporary harness reads that trusted local trait and verifies exactly one replacement: its initialization calls non-destructive `migrate` instead. It preloads the adjusted trait in memory, leaving Dispatch/vendor files unchanged. Before that call, guards require a SQLite `:memory:` connection, native SQLite PDO and an empty `main` database filename from PRAGMA. No fresh/drop command is invoked. This harness adaptation must be disclosed with test results; it does not establish unmodified test-initialization or production upgrade safety. Do not use `composer setup` or default scaffolder install scripts.

Relevant checks are existing `Admin/DispatchTest`, `Admin/TripDetailTest`, `Admin/DispatchAttachmentsAndStopsTest`, `Admin/TripPaymentLinkTest`, `Driver/DispatchWorkflowTest`, `Driver/TripCreationTest`, `Driver/TripOwnershipAndTipsTest`, `Driver/UpcomingTripsDashboardTest`, `GoogleCalendarTest`, `InitialDispatchConfirmationTest`, `TripAutocompleteTest`, authentication and reports/exports. Integration tests already use fake HTTP/queues in several cases; that does not replace a suite-wide no-network guard.

Initial isolated baseline: PHPUnit 11.5.55, PHP 8.4.21, 119 tests and 5,803 assertions; exit 1, five errors and sixteen failures in 3m52s. This first full compatibility assessment is invalid because the process network guard prevented Guzzle's default handler selection before Laravel HTTP fakes intercepted requests. Fake Calendar/Twilio/Stripe and confirmation failures from that run cannot be classified as Dispatch regressions. It is retained as evidence of the harness limitation, not a passing baseline.

Corrected harness: preloaded the trusted local Guzzle HandlerStack in memory with exactly one default-handler replacement to an empty MockHandler. Laravel's test fakes intercepted requests normally; an explicit unfaked-request rejection check passed before the suite started. PHP network functions remained disabled. This is a test-only transport adaptation, not a vendor/source modification or a provider integration test.

Corrected full-suite result: **119 tests, 5,469 assertions, 113 passing tests, six failures, zero errors and zero skipped tests**; exit 1, 6m14s, 74 MB. Dispatch (nine tests), driver workflow (five), payment links (five), Calendar (nine), initial confirmation (seventeen) and Twilio service (three) all passed under the guarded harness. They test existing behavior with synthetic HTTP fakes, not live integrations.

| Failed existing test | Observed assertion / follow-up |
| --- | --- |
| `Admin/DashboardFilterTest::test_dashboard_date_range_filtering_property` | Unfiltered dashboard expected seven trips, received zero. Same category failed in the initial run with a different randomized count. |
| `Admin/DriverRegistrationTest::test_driver_registration_creates_correct_user_property` | Request rejected an invalid profit percentage and redirected back. Initial run instead reached a driver-type mismatch; randomized fixtures need controlled reproduction. |
| `Admin/ExpenseReportTest::test_settlement_calculation_correctness_property` | Half-cent settlement expected 125.02, received 125.03. Initial run also observed a rounding difference with different generated amounts. |
| `Admin/TripDetailTest::test_trip_detail_displays_all_fields_property` | Expected legacy formatted date was absent from the current detail HTML. |
| `Driver/ExpenseControllerTest::test_expense_creation_round_trip_property` | Generated request omitted the required percentage field, so expected creation redirect failed. |
| `ExampleTest::test_the_application_returns_a_successful_response` | Root route redirected (302) while the example expected 200. |

These failures were observed against unchanged Dispatch business/test code. This audit does not fix them or loosen assertions, and a green compatibility baseline is still outstanding. No production or external-provider calls occurred; no fresh/drop initialization ran. The corrected suite was run once after the concrete transport-guard fix; there was no repeated randomized test loop.

Executed from Dispatch with the guarded OS-temp bootstrap and an OS-temp JUnit result:

```powershell
& 'C:/xampp/php/php.exe' -d allow_url_fopen=0 -d 'disable_functions=curl_exec,curl_multi_exec,fsockopen,pfsockopen,stream_socket_client' vendor/phpunit/phpunit/phpunit --configuration phpunit.xml --bootstrap 'C:/Users/OSCARN~1/AppData/Local/Temp/escobarelux-core-baseline-126498c7-45aa-4f54-8364-51144f699124.php' --do-not-cache-result --log-junit 'C:/Users/OSCARN~1/AppData/Local/Temp/escobarelux-core-baseline-corrected-126498c7.xml'
```

The temporary bootstrap is local evidence, not an installed repository runner. Reproduction must recreate its documented guards and both exact, in-memory vendor adaptations; do not run the unguarded default suite against ambient database configuration.

Actual MySQL upgrade/index/locking tests, Redis/Horizon operation and provider sandbox checks remain pending an isolated authorized environment. SQLite tests alone cannot establish MySQL migration safety or concurrent counter correctness. TDD was unresolved during this initial audit; the later 2026-10-02 continuation resolves it OFF from the user session, with ordinary guarded functional checks.

Before schema delivery, require observed proof for nullable driver insertion and assignment, unchanged DSP/TRP numbering, driver edit restrictions, legacy enum hydration, mobile visibility, historical snapshots, payment links, Calendar/confirmation gates, identity ambiguity and migration ownership. See [architecture.md](architecture.md) for the proposed package/executor boundary and [mobile-api.md](mobile-api.md) for the already published v1 serialization contract.

## Six-failure investigation: current behavior and minimal recommendations

This delegated read-only investigation examined the six failed tests and their controllers, validation, views and calculations. No business/test code changed and no suite was rerun. The findings explain current interface mismatches; they do not make T13 complete or establish a green baseline.

### Dashboard filters and earnings

[The test](../../escobarelux-drivers/tests/Feature/Admin/DashboardFilterTest.php#L99) treats missing date bounds as unlimited and [expects gross trip totals as totalEarnings](../../escobarelux-drivers/tests/Feature/Admin/DashboardFilterTest.php#L112). [The controller](../../escobarelux-drivers/app/Http/Controllers/Admin/DashboardController.php#L27) instead defaults each missing bound to week start/today, exposes gross revenue as `totalGenerated`, and [calculates totalEarnings from driverEarnings](../../escobarelux-drivers/app/Http/Controllers/Admin/DashboardController.php#L46). The form displays the effective bounds and separately labels generated revenue.

Recommendation: preserve the current dashboard. Use a frozen clock and explicit cases for no/from/to/both bounds, compute effective bounds independently, and distinguish gross `totalGenerated` from driver-share `totalEarnings`. Keep boundary inclusion/exclusion and earnings assertions; do not change the controller to all-time/gross earnings simply to satisfy obsolete assumptions. The current first count failure masks the second earnings mismatch.

### Driver registration

[Random fixtures](../../escobarelux-drivers/tests/Feature/Admin/DriverRegistrationTest.php#L42) generate percentages 50/40/20 and expect Affiliate/Refered persistence. [Validation](../../escobarelux-drivers/app/Http/Controllers/Admin/DriverController.php#L94) and the current form accept 50/60/80. Driver type is [commented out of the create form](../../escobarelux-drivers/resources/views/admin/drivers/create.blade.php#L54) and omitted from the create payload, while its historical database field/filter remains.

Recommendation: test the actual supported create inputs and assert role, submitted name/email/phone, supported percentage and password hashing. Add explicit rejection cases for unsupported percentages; verify the current nullable/ignored create-type behavior separately. Do not restore a retired field or widen earnings percentages without a product requirement. Randomness explains why one baseline run failed validation and another reached the type expectation.

### Driver expense creation

[The test payload](../../escobarelux-drivers/tests/Feature/Driver/ExpenseControllerTest.php#L36) omits percentage. [Validation requires it](../../escobarelux-drivers/app/Http/Controllers/Driver/ExpenseController.php#L35), and [the actual form defaults it to 100](../../escobarelux-drivers/resources/views/driver/expenses/create.blade.php#L54).

Recommendation: include valid percentage in the creation fixture and assert that it persists along with ownership, category, date, description and amount. Keep a separate missing-percentage rejection case. Do not weaken validation or assume the database default bypasses request validation.

### Guest root route

[The example test](../../escobarelux-drivers/tests/Feature/ExampleTest.php#L17) expects 200 at `/`. [The route](../../escobarelux-drivers/routes/web.php#L24) deliberately redirects guests to login and authenticated users to their role dashboard.

Recommendation: assert the guest login redirect and use explicit authenticated admin/driver redirect cases. Retain the route behavior; turning root into a public 200 page is unrelated product work.

### Trip detail formatting and legacy payment type

[The date assertion](../../escobarelux-drivers/tests/Feature/Admin/TripDetailTest.php#L88) expects `M d, Y`; [the current view](../../escobarelux-drivers/resources/views/admin/trips/show.blade.php#L17) renders `l, F j, Y`. This is a presentation expectation mismatch, not missing trip data.

The same test independently generates `payment_type` and `payment_method`, then [requires payment_type text somewhere in the HTML](../../escobarelux-drivers/tests/Feature/Admin/TripDetailTest.php#L125). [The view shows method and recipient](../../escobarelux-drivers/resources/views/admin/trips/show.blade.php#L82), not a separate legacy type row. This is a latent second mismatch masked by the date failure; matching arbitrary text elsewhere in the page is also a weak field-presence oracle.

Recommendation: assert the current readable date and field-specific visible values. Preserve legacy payment-type storage with explicit model/database compatibility assertions. Whether the operational detail must show a separate historical payment-type row is a real UI requirement decision; do not add a row, remove the field or silently align independent legacy values to make a test pass. Method, recipient, snapshots, fares and driver/vehicle context must retain meaningful coverage.

### Settlement arithmetic and the rounding boundary

[The controller](../../escobarelux-drivers/app/Http/Controllers/Admin/ExpenseController.php#L54) sums expenses, applies 50% to that aggregate, subtracts summed trips paid to the driver, and formats the result for the label. [The test](../../escobarelux-drivers/tests/Feature/Admin/ExpenseReportTest.php#L197) accumulates its random values as PHP floats and [uses the same aggregate formula](../../escobarelux-drivers/tests/Feature/Admin/ExpenseReportTest.php#L233), then [rounds both operands before a 0.01 delta comparison](../../escobarelux-drivers/tests/Feature/Admin/ExpenseReportTest.php#L254).

Observed baseline rounding differs by one cent at half-cent boundaries. Float accumulation/serialization and the rounded comparison are a plausible mechanism, not a verified reproduction of the original random fixtures. One pure-PHP check with a selected partition summing to 1020.61 produced matching 125.03 results; it did not reproduce the historical fixture failure. No further tests were launched.

Recommendation: add controlled odd-cent, zero, positive/negative and multi-expense cases; use an independent integer-cent/half-cent oracle for the unrounded aggregate rule and a substantially tighter arithmetic tolerance. Capture the failing generated inputs and seed explicitly before claiming a deterministic defect. PHPUnit test-order seeding alone is not proof that the locally created Faker generator and native random selection are seeded.

Keep the existing aggregate 50% settlement semantics while correcting the test oracle. A change to per-expense rounding, a different split, or payable-cent rounding changes financial results and requires an explicit policy decision. This investigation does not authorize such a change or establish production MySQL/settlement-payment correctness.
