# Boot the separate customer Laravel runtime safely

This foundation boots Laravel 12 with PHP 8.3+, serves the framework liveness route `/up`, and exposes no customer API or administration UI yet. It uses the existing Core database only when its real name and authorized credentials are explicitly configured in a later unit. Installation and boot create no database and execute no migrations.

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

| Setting | Foundation behavior |
| --- | --- |
| Database | Only `mysql`; `DB_DATABASE`, username and password have no invented fallback. Supply the existing Core name explicitly when authorized. No database URL override or SQLite fallback. |
| Authentication | Empty guards/providers; no account model or fake login. Core identity integration follows in a separate unit. |
| Time | Application timestamps use UTC. Installed Core configuration supplies the separate Los Angeles service timezone. |
| Cache | Customer-local file cache by default, array in tests, prefix `escobarelux_customer_cache_`. |
| Session | Customer-local file sessions by default, array in tests, dedicated `escobarelux_customer_session` secure/HTTP-only cookie. |
| Queue | `sync` only, failed-job driver `null`; no Dispatch database queue, jobs table or worker is reused. |
| Logging | Customer-local warning log; null logger in tests. No provider credentials or PII are recorded by this foundation. |
| App key | Independent `APP_KEY`; never copy Dispatch's key/session configuration. No real key is generated here. |
| Routes | Empty web, versioned API and console route files; framework `/up` is the sole route. |

`.env.example` contains blank database credentials and name. It is a template, not a development database or an instruction to reuse Dispatch's environment. Production/debug/config/cache/session settings must be supplied for this application independently. Keep secrets out of Git. Use `public/index.php` as the server front controller; server deployment and rewrite configuration remain later deployment work.

Redis/Horizon are deliberately deferred. This Windows PHP installation lacks `pcntl`, `posix` and `phpredis`; no platform requirement was ignored and Horizon is not installed. The later Linux queue unit will introduce isolated Redis connection/prefixes, customer queues (`moovs`, `payments`, `notifications`, `campaigns`, `sync`), worker/Scheduler locks and Horizon configuration without changing Dispatch's workers or namespaces. Sync is bootstrap scaffolding, not production integration reliability.

## Verification and rollback boundary

Observed checks and exact versions/results are recorded in `odd/tasks/customer-platform.md` when this unit closes. Formatting uses Laravel Pint on the new PHP files; PHP lint and Composer validation/platform checks accompany the isolated functional suite. Published contract hashes are compared with the preceding commit; contract checks are rerun only if their artifacts/tooling change.

Rollback the runtime foundation's entrypoints, bootstrap/config/routes, PHP tests, Composer manifest/lock, runtime template/storage placeholders and this guide, plus its additions to `.gitignore`, only when reverting that foundation. Retain the published OpenAPI, types, fixtures, validation tooling and Core audit documents. There is no database rollback. Do not delete or alter Dispatch, mobile or WhatsApp files. The subsequent package-registration unit has its own rollback boundary in [the package guide](../packages/core/README.md), retaining the runtime foundation.

## Installed Core package

The customer application now installs `escobarelux/core:0.1.0` through the local `packages/core` Composer path repository. `symlink:false` creates a Windows-compatible vendor mirror. Laravel discovers `CoreServiceProvider` using Composer metadata without lifecycle scripts or manual provider registration. It merges shared configuration and lazily binds read-only Customer lookup; boot/resolution opens no database/HTTP connections and registers no routes, commands, migration paths or publishable assets.

`core.service_timezone` defaults to Los Angeles; `core.connection=null` preserves the host's configured default for Customer persistence. The host may override package configuration through `config/core.php`. App UTC time, explicit MySQL configuration and customer process isolation remain unchanged. Core supplies Customer persistence/matching and source-only additive Customer/Trip/retention definitions. Dispatch now installs the same local version and consumes deletion/percentage primitives; account relationships/linking, auth, shared Trip creation and customer APIs remain pending.

See [packages/core/README.md](../packages/core/README.md) for targeted mirror refresh, configuration precedence, future versioned consumption by both apps and the planned sole Dispatch migration executor. No migration provider or opt-in executor is implemented in this phase. The guarded functional suite also verifies package autoload/discovery, installed-source equality and unchanged host/migrator surfaces with zero DB/provider requests.

Existing Dispatch compatibility is a separate gate. Its historical isolated baseline was 113/119 with six documented failures; the completed local retention bridge's final guarded suite observed 147/152 passing, 6,308 assertions and five of those failure names, zero errors/skips. All new retention tests passed. The historical settlement failure's randomized pass is not a fix; T13 remains open. These checks do not establish live MySQL/provider compatibility.

Core driver-retention/percentage primitives are available lazily, with a third source-only schema definition. Separate retention fixtures extend the same guarded memory-only harness; the original foundation guard remains unchanged. The final guarded backend suite passed 161 tests / 1,102 assertions, zero failures/errors/skips. No User/Trip account model, host deletion route or driver earnings adapter is implemented in this customer runtime; those host consumers live in Dispatch. See [driver-retention.md](driver-retention.md) for capture/unknown semantics, source rollback and pending MySQL/deployment proof.

The customer runtime also binds an unavailable Moovs client and four service seams. They perform no HTTP/DB operations and refuse even when an enable flag is true; a typed exception supplies the existing `503 integration_unavailable` semantics for future API mapping. No route/error renderer was added, so all 45 published mobile operations remain planned/404. See [moovs-integration.md](moovs-integration.md); real operations await account documentation.

Reference: [Laravel 12 installation](https://laravel.com/docs/12.x/installation) and [official Laravel 12 application skeleton](https://github.com/laravel/laravel/tree/12.x). The skeleton's automatic database/setup scripts and starter schema were deliberately excluded.
