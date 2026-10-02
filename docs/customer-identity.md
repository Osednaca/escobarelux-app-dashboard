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

Implemented: normalizer, read-only lookup interface, typed candidate/result/status DTOs, conservative matcher, in-memory tests and installed Composer mirror checks. No repository adapter is bound in the Laravel provider.

Pending: Customer model/table, account relation, persistence adapter, verified account linking, bounded historical backfill, Trip customer links and schema changes. The next persistence unit will supply isolated SQL fixtures; production migration execution remains solely Dispatch-owned and explicitly authorized. The customer application must not auto-register or execute package migrations. No WhatsApp booking-bot integration is implemented.

Run the guarded command in [backend-runtime.md](backend-runtime.md#functional-runner). Pure matcher tests run inside the same suite, with an in-memory fake lookup and no database application boot; existing Laravel foundation tests separately prove zero DB/HTTP calls and unchanged migration paths. Refresh the installed package mirror as described in [the package guide](../packages/core/README.md#local-customer-consumption-on-windows) after changing package source.

Rollback this unit's `src/Customers` directory, matching tests, identity guide and its package-guide additions, then refresh the preceding installed mirror. Retain the runtime/package registration and all published mobile contract artifacts. No database rollback applies.
