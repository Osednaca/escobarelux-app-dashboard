# Conservative customer candidate matching

Core now supplies pure contact normalization and candidate matching under `EscobareLux\Core\Customers`. It can identify a candidate for later review; it cannot authenticate a person, claim an account or merge customer records. This is an internal domain API, separate from the frozen mobile DTO contract.

## Consumption

1. Normalize raw contacts with `ContactNormalizer::normalize($email, $phone)`. The immutable `ContactIdentity` retains both original values and nullable normalized lookup keys.
2. Supply a read-only `CustomerCandidateLookup` implementation to `CustomerMatcher`. Its `findByContacts` must return every candidate matching either supplied key, with exact persisted normalized values and opaque string IDs. It must not truncate results to the first match or perform writes.
3. Inspect `CustomerMatchResult::status`. Only `matched` contains `customerId`; even that result is not proof of ownership or permission to link accounts.

| Input / candidates | Result |
| --- | --- |
| No usable contacts, or any supplied nonblank contact is invalid | `insufficient_identity`; lookup is never called. |
| Valid contacts with no candidate | `not_found`; no customer is created. |
| One candidate agrees with every supplied normalized contact | `matched`. Identical duplicate rows for that same ID are deduplicated. |
| Multiple distinct IDs, inconsistent snapshots for one ID, crossed contacts, or a unique candidate missing/differing on a supplied contact | `ambiguous`; no candidate ID is returned. |

A valid email plus an invalid/local phone is insufficient, not an email-only match. The reverse is also insufficient. Callers must not treat these outcomes as permission to create a customer during a backfill. Candidate IDs remain exact strings: `01` and `1` are different identities. Matching has no User/staff lookup, account linking, logging, persistence, notifications or provider calls.

## Normalization boundary

Email removes surrounding spaces/tabs/newlines and lowercases an accepted ASCII email address, preserving dots and `+` aliases. Invalid, over-255-byte or unsupported internationalized addresses have no normalized key. The raw input is retained exactly; lowercase normalization is the chosen lookup convention, not a claim that different mailboxes belong to the same person.

Phone removes surrounding spaces/tabs/newlines and accepts only an explicit `+`, a nonzero first digit and 2–15 ASCII digits. Formatting punctuation, extensions, local numbers and implicit country prefixes are rejected. This checks E.164 syntax only, not allocation, reachability, verification or ownership. Empty/whitespace contacts count as missing. An invalid supplied contact makes the entire identity unusable even if its other contact is valid.

DTOs are immutable internal values. Construct lookup identities through the normalizer; repository candidates must contain their actual normalized contacts. A persistence adapter must preserve ambiguity instead of enforcing unique email/phone assumptions. No contact matching should attach a preexisting customer using unverified form text, change staff roles, or infer a verified phone from a User's email verification timestamp.

## Implemented and pending

Implemented: normalizer, read-only lookup interface, typed candidate/result/status DTOs, conservative matcher, Customer persistence model, SQL candidate adapter and installed Composer mirror checks. The provider lazily binds the lookup interface to the SQL adapter; resolving it does not query or connect to a database.

Pending: authorized production creation of the Customer table, account/Trip relationship adapters, verified account linking, bounded historical backfill and Trip customer schema changes. Production migration execution remains solely Dispatch-owned and explicitly authorized. The customer application does not auto-register or execute package migrations. No WhatsApp booking-bot integration is implemented.

## Customer persistence and source-only schema definition

`EscobareLux\Core\Models\Customer` explicitly maps to `customers`. It stores name, original email/phone, normalized lookup contacts, preferred language, birthday, source, last-trip time and nullable Moovs/Stripe identifiers. It inherits the host's default connection when `core.connection` is null; a configured named connection must identify that same Core database. No new connection is configured by the package.

Each model `save`, including `saveQuietly`, derives normalized contacts again from the raw values using `ContactNormalizer`. Changing, clearing or making contacts unusable removes their old keys. This does not rely on globally registered saving listeners, so a new application boot cannot lose normalization behavior. Account IDs and normalized keys are excluded from mass assignment; even manually supplied normalized keys are replaced when saving. Query-builder bulk writes bypass model `save` and must not be used to change contacts without a reviewed derivation path.

The additive [Customer definition](../packages/core/database/migrations/2026_10_02_000001_create_core_customers_table.php) creates only `customers`; it never alters `users`, `clients` or `trips`. `user_id` is nullable, unique and references the existing unsigned BIGINT `users.id` with null-on-delete. Several customers may have no account. Removing an account retains its Customer identity. This constraint is not an account-linking service: no relationship to a guessed host User/Trip class, account creation or proof-of-ownership flow is supplied.

Original contacts remain nullable. Normalized contacts and provider IDs have nonunique lookup indexes, allowing shared contacts and unconfirmed provider-account uniqueness. The SQL adapter groups email/phone matches with OR, returns every candidate and converts persisted IDs to strings. No supplied keys returns an empty iterable without querying the table. The matcher still treats shared/crossed contacts as ambiguous and cannot merge or link accounts.

The definition is installed package source, not a deployed schema. No migration path, publishing entry, executor command or opt-in migration provider is registered. Its `up()` explicitly uses `Schema::connection(config('core.connection'))`; execution remains a future authorized Dispatch operation after real MySQL checks. Its `down()` rejects before SQL to preserve customer identities. Rollback after a deployment requires a reviewed forward change; never drop the Customer table to revert application code.

## Separate SQL fixture verification

The existing foundation/pure suites retain their zero-DB policy. Only `CustomerSqlTestCase` boots under that guard, observes zero attempts, then temporarily installs a memory-only manager and Eloquent resolver. PDO is constructed from the constant `sqlite::memory:` DSN. Its driver, anonymous `main` database and enforced foreign keys are checked before fixtures. Only explicit `customer_test_memory` is accepted; default/MySQL/unknown names, on-demand configuration and reconnection are rejected before a connector.

Tests create a minimal synthetic users PK fixture and explicitly call only the new installed Customer definition's `up()`. They use no migration command, RefreshDatabase, historical Dispatch definitions or destructive cleanup. Teardown restores the original manager, Eloquent resolver/dispatcher, configuration and cached facade roots, and discards the memory connection. A test boots another guarded application before installing a new independent fixture to prove isolation and continuing contact derivation.

The suite verifies missing account/contact support, account FK/uniqueness/retention, derived key replacement, shared/crossed SQL matches, no-key no-query behavior, indexes, blocked `down`, connection rejection and installed source equality. SQLite cannot attest unsigned BIGINT behavior, MySQL collation/index semantics, deployed schema drift or upgrade safety. No deployed Core, Redis or provider connection is used.

Run the guarded command in [backend-runtime.md](backend-runtime.md#functional-runner). Pure matcher tests run inside the same suite, with an in-memory fake lookup and no database application boot; existing Laravel foundation tests separately prove zero DB/HTTP calls and unchanged migration paths. Refresh the installed package mirror as described in [the package guide](../packages/core/README.md#local-customer-consumption-on-windows) after changing package source.

Rollback persistence independently by reverting its Customer model, SQL adapter/binding, source definition, SQL harness/tests and accompanying documentation/Core-package test additions, then refreshing the preceding mirror. Retain pure matching, runtime/package registration and frozen mobile artifacts. No production table drop is an application rollback. Reverting the earlier pure matching unit first requires reverting its dependent persistence work as well.
