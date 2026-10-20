# Authenticate against existing Core accounts

The dashboard identity adapter reads the existing Core `users` table. It creates no accounts or authentication tables and does not change Dispatch roles, password hashes, remember tokens or timestamps. Only the exact existing `admin` role is eligible; drivers and unknown roles are denied.

## Read-only identity boundary

[ReadOnlyCoreUserProvider](../app/Auth/ReadOnlyCoreUserProvider.php) selects only the account ID, display name, role and password hash on `core.connection` (the existing default Core connection when unset). Selectors are parameterized and whitelisted. The role is checked again in PHP because MySQL collation may match different capitalization. A fresh identifier lookup observes account deletion or role revocation.

[CoreUser](../app/Auth/CoreUser.php) is an immutable `Authenticatable` DTO rather than an Eloquent model, so it has no persistence methods. Explicit JSON serialization exposes only ID, name and role. [DashboardAccessPolicy](../app/Policies/DashboardAccessPolicy.php) also requires the exact `admin` role.

Remember-token retrieval is disabled; token writes are refused. Password rehash callbacks do nothing, including forced callbacks. Existing compatible hashes are verified through Laravel's configured hasher; malformed or unsupported hashes fail authentication. No credentials or hashes are logged.

## Session integration follows separately

This first unit does not enable login, register a guard or change routes. The next unit will register the `dashboard` session guard and policy, disable automatic rehash configuration, use login without remember-me and `logoutCurrentDevice()` with independent session invalidation/CSRF rotation. Sessions, cookies, cache and application encryption key stay local to this host; Dispatch sessions and global remember tokens are not reused or rotated.

The synthetic preview remains unchanged at this source boundary. Moovs stays unavailable pending the account API documentation. Mobile DTOs and routes are unaffected.

## Verification and rollback

Focused guarded tests use only constant-DSN SQLite memory fixtures and the database-blocked application bootstrap. They cover existing-identity/password checks, case-sensitive role authorization over case-insensitive SQL, role revocation/deletion, rejected token writes, forced rehash preservation, safe serialization and actual session-guard login/local logout without Core DML. Live Core login and production session handling are not claimed by this unit.

Observed `--filter CoreAuthentication` with the guarded runner in [the runtime guide](backend-runtime.md): 16 tests / 195 assertions passed, PHP 8.4.21 / PHPUnit 11.5.56, 1.743 seconds, 32 MB. Source/test lint and scoped Pint passed. The case-insensitive fixture explicitly confirms that SQL matches `Admin`/`ADMIN` before the provider rejects those roles in PHP.

Revert only the new identity/provider/policy classes, their two focused tests and this guide to remove this boundary. No database rollback or Dispatch change is needed.
