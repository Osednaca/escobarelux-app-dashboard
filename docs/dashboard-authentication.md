# Authenticate against existing Core accounts

The dashboard identity adapter reads the existing Core `users` table. It creates no accounts or authentication tables and does not change Dispatch roles, password hashes, remember tokens or timestamps. Only the exact existing `admin` role is eligible; drivers and unknown roles are denied.

## Read-only identity boundary

[ReadOnlyCoreUserProvider](../app/Auth/ReadOnlyCoreUserProvider.php) selects only the account ID, display name, role and password hash on `core.connection` (the existing default Core connection when unset). Selectors are parameterized and whitelisted. The role is checked again in PHP because MySQL collation may match different capitalization. A fresh identifier lookup observes account deletion or role revocation.

[CoreUser](../app/Auth/CoreUser.php) is an immutable `Authenticatable` DTO rather than an Eloquent model, so it has no persistence methods. Explicit JSON serialization exposes only ID, name and role. [DashboardAccessPolicy](../app/Policies/DashboardAccessPolicy.php) also requires the exact `admin` role.

Remember-token retrieval is disabled; token writes are refused. Password rehash callbacks do nothing, including forced callbacks. Existing compatible hashes are verified through Laravel's configured hasher; malformed or unsupported hashes fail authentication. No credentials or hashes are logged.

## Sign-in and authorization

Open `/admin/login` in this separate application and use an existing Core administrator's email/password. GET renders the Inertia/React login page; POST validates credentials, limits failures to five per normalized-email/IP key per minute, and regenerates the session and CSRF token. Failures use one generic credentials message. Passwords are never flashed. Remember-me, registration, reset and account editing are unavailable here.

The `dashboard` session guard uses the read-only provider. `/`, `/admin/{section?}` and POST `/admin/logout` require authentication and the `access-dashboard` Gate. Each new request resolves the identifier against the current Core role; removed accounts and revoked administrators lose access. POST logout uses `logoutCurrentDevice()`, invalidates only this host's session and rotates CSRF; it does not rotate the shared remember token. Automatic hash rehashing is also explicitly disabled.

At this work-unit boundary the protected pages show an honest access-ready screen while the real read projections and live React page are connected in subsequent units. No sample customer or Trip is rendered there. Synthetic preview pages moved to `/preview/admin/{section?}` and retain their explicit opt-in, local/testing environment and raw-loopback requirements, with no session or Core access.

## Isolation from Dispatch

Production and local sessions always use this host's `storage/framework/sessions` files, even if a copied environment says `SESSION_DRIVER=database`. The session cookie is `escobarelux_customer_session`, host-only, HttpOnly and SameSite=Lax. Secure cookies default on; local HTTP requires the already documented local-only configuration. Rate limiting uses this host's file cache; the remaining cache configuration is preserved. Use a distinct application encryption key and storage directory. No Dispatch session, key or remember token is reused.

Cookies ignore TCP ports, so isolating only the session name is insufficient when both apps use localhost. [DashboardCsrfToken](../app/Http/Middleware/DashboardCsrfToken.php) issues `escobarelux_dashboard_xsrf` instead of the generic `XSRF-TOKEN`. The [Inertia client](../resources/js/app.tsx) reads that cookie through the installed Inertia 3 `http.setClient` API and sends Laravel's standard `X-XSRF-TOKEN` header. Encryption, signature verification and CSRF matching remain Laravel's own implementation. The dashboard neither emits nor expires Dispatch's generic cookie. Missing or invalid tokens return 419 for login and logout.

Database authentication errors are replaced with a constant 503 message and are not logged as SQL exceptions, preventing account lookup bindings from leaking. Authenticated props expose only explicit ID/name/role. Responses are private/no-store and marked noindex. Moovs remains unavailable pending account API documentation; mobile DTOs, API routes, Core schema and Dispatch source remain unchanged.

## Verification and rollback

Focused guarded tests use only constant-DSN SQLite memory fixtures and the database-blocked application bootstrap. They cover existing-identity/password checks, case-sensitive role authorization over case-insensitive SQL, role revocation/deletion, rejected token writes, forced rehash preservation, safe serialization, HTTP login/logout, session renewal, rate limiting, generic errors and safe Core failures. Every Core auth query is SELECT and every synthetic account field/hash/token/timestamp is preserved. Tests intentionally override the session/limiter stores to memory after bootstrap; saved production configuration is checked separately.

The CSRF HTTP test switches only its test application environment to local so Laravel executes the real middleware instead of its normal testing bypass. It passes encrypted browser cookies, observes 419 for missing/invalid tokens, then completes login and logout with the isolated cookie/header handshake. Guest boot stays at zero database/provider requests; preview restrictions, disabled mobile endpoints and Core package registration invariants remain tested. Actual login with the owner's real password and production/load behavior are not claimed by these memory checks.

Use the exact guarded runner in [the runtime guide](backend-runtime.md), with filter `CoreAuthentication|DashboardSession|RuntimeFoundation|DashboardPreview|CorePackage|MoovsAvailability`. Full backend/contract checks follow when the remaining live read/UI units are stable. To roll back, revert only the dashboard authentication/routes/configuration/client delta and accompanying tests, restoring the preceding preview route coherently. No database rollback or Dispatch change is needed.
