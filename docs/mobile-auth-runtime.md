# Mobile identity runtime

Email/password registration and login now issue revocable Sanctum bearer tokens.
They use the existing Core `users` and `customers` records. New accounts explicitly
have role `customer`; the Dispatch guard must continue rejecting this role.
No database, starter account table, fixture identity or provider account is created
by application boot or dependency installation.

The additive Core migration `2026_10_23_000004_create_mobile_auth_tables.php`
creates only `mobile_access_tokens` and `mobile_idempotency`. Apply it through the
single authorized Core migration executor before enabling mobile authentication.
Configuration checks schema readiness and returns `email_password_auth=false`
until it is available. A previously cached route/config manifest must be refreshed
for the runtime to serve the new routes.

Registration normalizes email and refuses collisions with any staff account,
mobile account or historical customer using `409 identity_link_required`.
Unverified form text never links historical identities. Passwords are hashed;
tokens are stored only as hashes and are returned only on registration/login.
Profiles are resolved from the token's account, never a caller-supplied customer
ID. Profile updates accept only name, language and birthday. Logout revokes only
the current session and removes devices bound to that session.

Phone, Google, Apple and contact verification routes validate their documented
inputs but return `503 integration_unavailable` through
`MobileVerificationGateway`. Their capability flags remain false. A future
adapter must implement single-use challenges, verified provider claims, nonce,
issuer/audience/expiry checks and atomic collision-safe linking before enabling
those flows. Supplying provider credentials alone does not enable this adapter.
Referral registration remains gated until a qualifying attribution policy exists.

Public mobile API errors contain safe contract fields and correlation IDs; raw
exceptions, provider tokens, database query bindings and passwords are excluded
from error responses and exception reporting. Authentication attempts are limited
by IP and IP/contact. Mobile bearer authentication does not enable Sanctum's web
cookie route or replace the dashboard session guard.

Cursor pagination uses encrypted, authenticated cursors bound to account, route,
filters, limit, snapshot and expiry. Idempotency stores account/operation/key
scope and canonical request hash; a key replay returns the original status/body,
and changed input conflicts. Domain writes and idempotency persistence share a
transaction. Callbacks must not perform external provider operations while holding
that lock. Records are retained rather than automatically expired after 24 hours.

Verification uses the guarded command in `backend-runtime.md`, with
`--filter 'MobileAuthTest|MobileInfrastructureTest'`. Seven isolated SQLite-memory
tests cover actual registration/login/profile/logout, staff and historical
collisions, expiry, authorization, validation, throttling, cursor binding and
idempotency replay. Provider verification and live MySQL concurrency are not
certified by those tests. No production migration is automatically run.
