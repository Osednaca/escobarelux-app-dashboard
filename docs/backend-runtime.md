# Boot the separate customer Laravel runtime safely

**Current mobile API:** [runtime readiness and activation](mobile-api-runtime.md)
supersede this guide's historical foundation statements that all 45 routes were
planned/404. The guarded runner and existing Core database boundary below remain
applicable. Mobile authentication now uses Sanctum and additive Core tables;
provider integrations retain their documented availability gates.

This separate Laravel 12 / PHP 8.3+ application serves the real administrative dashboard at `/admin`, login at `/admin/login`, the guarded synthetic preview at `/preview/admin` and process liveness at `/up`. All 45 published mobile operations remain planned/404. Existing Core administrators authenticate through a read-only adapter, and live services read the same canonical Core database. Installation and boot create no database and execute no migrations. See [the dashboard guide](admin-dashboard.md) and [authentication/isolation](dashboard-authentication.md).

## Install dependencies

Use Composer 2 with scripts and plugins disabled:

```powershell
& 'C:/xampp/php/php.exe' 'C:/ProgramData/ComposerSetup/bin/composer.phar' install --no-scripts --no-plugins --no-interaction --prefer-dist
& 'C:/xampp/php/php.exe' 'C:/ProgramData/ComposerSetup/bin/composer.phar' validate --strict --no-plugins
& 'C:/xampp/php/php.exe' 'C:/ProgramData/ComposerSetup/bin/composer.phar' check-platform-reqs --no-plugins
```

`composer.json` requires PHP `^8.3` and Laravel `^12.0`; the lockfile resolves against PHP 8.3.0 to remain deployable below this machine's PHP 8.4 runtime. PHPUnit is `^11.5.50`. There are no setup, post-create, migration or SQLite creation scripts, Composer plugins, starter `User` model, seeders, factories or application migrations. Package discovery can write Laravel's local manifest on boot; it is not database schema discovery or migration execution.

## Functional runner

Run the exact guarded command from this repository:

```powershell
& 'C:/xampp/php/php.exe' -d allow_url_fopen=0 -d disable_functions=curl_exec,curl_multi_exec,fsockopen,pfsockopen,stream_socket_client vendor/phpunit/phpunit/phpunit --configuration phpunit.xml --do-not-cache-result
```

The runner refuses to start without these network restrictions. Do not replace it with an unguarded `artisan test` or PHPUnit invocation. Tests use an empty temporary environment directory rather than loading a local `.env`, clear database credentials, and put configuration/package/route manifests, sessions, compiled views and caches under a unique `escobarelux-customer-tests-*` temporary directory. Foundation/pure tests create no database. The separate Customer/Trip SQL fixture classes use constant-DSN SQLite memory after guarded boot and restore their state; see [customer-identity.md](customer-identity.md#separate-sql-fixture-verification) and [Trip fixture limits](core-database.md#additive-trip-source-delivered-after-the-audit). Synthetic application keys are test-only and never production credentials.

A `DatabaseManager` guard is installed before kernel bootstrap through a container extender. Default, named MySQL, SQLite and unknown connection requests all throw before a connector is reached. Foundation tests check `/up`, planned API `404`s and console `route:list` while asserting zero connection attempts during boot. Core Customer/Trip definitions are shipped as source but no migration path is registered; the framework's generic migration commands are not executed by installation, boot or tests.

The real application separately registers a MySQL connector that requires a nonempty explicit Core database name and username before reaching PDO. This validation happens when requesting a connection, so `/up` and database-free console commands still boot without database configuration. Pure configuration and connector-spy tests prove missing/blank/nonstring values never reach the PDO boundary; the valid-input test also uses a spy and opens no connection. Successful validation alone does not attest that a configured database is the production Core or authorize access to it.

Laravel HTTP requests are blocked by `preventStrayRequests`. An explicit Guzzle `MockHandler` prevents its normal cURL/socket handler selection from failing before the guard under disabled PHP functions. A test proves unfaked HTTP is rejected, and another proves a deliberately fake response remains usable. Disabled PHP stream/cURL/socket functions prevent transport escape through normal Guzzle drivers. This is isolated bootstrap verification, not live provider or network coverage; new transports must extend the harness before use.

The focused suite exercises real Laravel HTTP and Console kernels in process. It does not start a server, connect to MySQL, access Dispatch credentials, call payment/Moovs/Firebase services, or claim that a customer endpoint is implemented. The 45 published mobile operations retain `planned` status and their DTO bytes remain unchanged. `/up` proves process boot, not database/schema/Redis/provider readiness.

## Configuration and application separation

| Setting | Current behavior |
| --- | --- |
| Database | Only `mysql`; `DB_DATABASE`, username and password have no invented fallback. Supply the existing Core name explicitly when authorized. No database URL override or SQLite fallback. |
| Authentication | `dashboard` session guard, read-only Core provider, exact existing `admin` authorization. No account creation, password rehash, remember-me or shared token writes. Customer/mobile authentication remains pending. |
| Time | Application timestamps use UTC. Installed Core configuration supplies the separate Los Angeles service timezone. |
| Cache | Customer-local file cache by default, prefix `escobarelux_customer_cache_`; login limiter explicitly uses host-local files. Test overrides use memory stores. |
| Session | Host-local file sessions are forced, independent of copied `SESSION_DRIVER`; test-only array override. Dedicated host-only `escobarelux_customer_session`, HttpOnly/SameSite=Lax, secure by default. CSRF uses `escobarelux_dashboard_xsrf` plus standard `X-XSRF-TOKEN`, preserving Dispatch cookies. |
| Queue | `sync` only, failed-job driver `null`; no Dispatch database queue, jobs table or worker is reused. |
| Logging | Customer-local warning log; null logger in tests. No provider credentials or PII are recorded by this foundation. |
| App key | Independent `APP_KEY` privately configured for this host; never copy Dispatch's key/session configuration. No secrets are committed or documented. |
| Routes | Administrative login/logout and protected read pages, isolated local preview, `/up`; no business-write or mobile API handlers. Core package registers no routes. |

The user-owned `.env.example` lines remain preserved; only the commented Google Calendar, Firebase/FCM and n8n assistant blocks were appended (2026-11-18). Private runtime configuration must explicitly identify the existing Core and use authorized local credentials; do not copy Dispatch's environment or application key, and do not create a starter database. Production/debug/config/cache/session settings are supplied for this application independently. Keep secrets out of Git. Use `public/index.php` as the server front controller; server deployment and rewrite configuration remain later deployment work.

Redis/Horizon are deliberately deferred. This Windows PHP installation lacks `pcntl`, `posix` and `phpredis`; no platform requirement was ignored and Horizon is not installed. The later Linux queue unit will introduce isolated Redis connection/prefixes, customer queues (`moovs`, `payments`, `notifications`, `campaigns`, `sync`), worker/Scheduler locks and Horizon configuration without changing Dispatch's workers or namespaces. Sync is bootstrap scaffolding, not production integration reliability.

## Authorized local Core connection (2026-10-20)

The existing local target is `127.0.0.1:3306 / escobarelux-drivers`, MariaDB 10.4.32. Necessary host-only private configuration now points to that same Core and uses an independent application key. A read-only audit observed 15 canonical Trips and 0 Customers; historical snapshots were not backfilled or linked. This connection unit does not apply migrations, create a database/table, change accounts or business records, alter Dispatch configuration or contact Moovs/Stripe/FCM/WhatsApp.

Use an existing exact-admin account at `http://127.0.0.1:8912/admin/login`. No real password was supplied, so owner-password login has not been executed; isolated synthetic HTTP tests are separate evidence. Real query projection/count verification is not a password-login, MySQL 8, production deployment or concurrency/load certification. Final actual read verification used a read-only transaction with 25 SELECTs and zero HTTP requests, matching exact aggregate/status/list results and proving audited Core rows/schema/table set plus protected Dispatch/contract/environment fingerprints unchanged. Support keys stayed null/unconfigured. A separate synthetic browser server passed sign-in/out, post-logout route protection, all 17 sections, filters/reports/dialogs and 390-pixel mobile layout; its SELECT-only journal and zero external requests are tracked in [the recovery file](../odd/tasks/customer-platform.md). That temporary server was cleaned up; the existing local dashboard server was left intact.

## Verification and rollback boundary

Current assembled guarded suite (2026-11-18): 326 tests / 3,353 assertions, zero failures, 23 seconds / 64 MB; contract check 48 operations / 91 schemas / 164 fixtures / 32 negative cases. Earlier baseline: 265 tests / 2,148 assertions. Focused protected live-HTTP/auth/preview/runtime/package/Moovs selection: 73 tests / 815 assertions. Contract validation passed 45 operations, 86 schemas, 155 fixtures, 27 rejected negative cases and reproducible declarations; strict dashboard TypeScript and Vite production build passed (2,470 modules / 11.78 seconds, Node 22). These functional/build checks are separate from the real read-only audit and completed synthetic browser checks; exact receipts remain in `odd/tasks/customer-platform.md`. Formatting uses Laravel Pint on the new PHP files; PHP lint and Composer validation/platform checks accompany the isolated functional suite. Published contract hashes are compared with the preceding commit; contract checks are rerun only if their artifacts/tooling change.

Rollback the runtime foundation's entrypoints, bootstrap/config/routes, PHP tests, Composer manifest/lock, runtime template/storage placeholders and this guide, plus its additions to `.gitignore`, only when reverting that foundation. Retain the published OpenAPI, types, fixtures, validation tooling and Core audit documents. There is no database rollback. Do not delete or alter Dispatch, mobile or WhatsApp files. The subsequent package-registration unit has its own rollback boundary in [the package guide](../packages/core/README.md), retaining the runtime foundation.

## Installed Core package

The customer application now installs `escobarelux/core:0.1.0` through the local `packages/core` Composer path repository. `symlink:false` creates a Windows-compatible vendor mirror. Laravel discovers `CoreServiceProvider` using Composer metadata without lifecycle scripts or manual provider registration. It merges shared configuration and lazily binds read-only Customer lookup; boot/resolution opens no database/HTTP connections and registers no routes, commands, migration paths or publishable assets.

`core.service_timezone` defaults to Los Angeles; `core.connection=null` preserves the host's configured default for Customer persistence. The host may override package configuration through `config/core.php`. App UTC time, explicit MySQL configuration and customer process isolation remain unchanged. Core supplies Customer persistence/matching and source-only additive Customer/Trip/retention definitions. Dispatch now installs the same local version and consumes deletion/percentage primitives; account relationships/linking, mobile auth, shared Trip creation and customer APIs remain pending. Administrative identity and read projections are host adapters; they add no package routes or account-write paths.

See [packages/core/README.md](../packages/core/README.md) for targeted mirror refresh, configuration precedence, future versioned consumption by both apps and the planned sole Dispatch migration executor. No migration provider or opt-in executor is implemented in this phase. The guarded functional suite also verifies package autoload/discovery, installed-source equality and unchanged host/migrator surfaces with zero DB/provider requests.

Existing Dispatch compatibility is a separate gate. Its historical isolated baseline was 113/119 with six documented failures; the completed local retention bridge's final guarded suite observed 147/152 passing, 6,308 assertions and five of those failure names, zero errors/skips. All new retention tests passed. The historical settlement failure's randomized pass is not a fix; T13 remains open. These checks do not establish live MySQL/provider compatibility.

Core driver-retention/percentage primitives are available lazily, with a third source-only schema definition. Separate retention fixtures extend the same guarded memory-only harness; the original foundation guard remains unchanged. At the historical retention boundary, the guarded backend suite passed 161 tests / 1,102 assertions, zero failures/errors/skips; this is not the current assembled-dashboard total. No User/Trip account model, host deletion route or driver earnings adapter is implemented in this customer runtime; those host consumers live in Dispatch. See [driver-retention.md](driver-retention.md) for capture/unknown semantics, source rollback and pending MySQL/deployment proof.

The customer runtime also binds an unavailable Moovs client and four service seams. They perform no HTTP/DB operations and refuse even when an enable flag is true; a typed exception supplies the existing `503 integration_unavailable` semantics for future API mapping. No Moovs route or mobile error renderer was added, so all 45 published mobile operations remain planned/404. See [moovs-integration.md](moovs-integration.md); real operations await account documentation.

Reference: [Laravel 12 installation](https://laravel.com/docs/12.x/installation) and [official Laravel 12 application skeleton](https://github.com/laravel/laravel/tree/12.x). The skeleton's automatic database/setup scripts and starter schema were deliberately excluded.
