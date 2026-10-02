# Escobare Lux Core package

Version 0.1.0 supplies shared Laravel 12 configuration, customer matching, a Customer persistence model/read-only SQL adapter and source-only additive Customer/Trip definitions under `EscobareLux\Core`. It is installed only in the customer application. Dispatch has not installed it; no API, integration, existing Dispatch model extraction or deployed schema change is included.

## Customer domain consumption

`Customers\ContactNormalizer` preserves original email/phone while deriving conservative lookup keys. Inject a read-only `Customers\CustomerCandidateLookup` into `Customers\CustomerMatcher`; its immutable result distinguishes matched, not found, ambiguous and insufficient identity. Multiple customers, conflicting contacts and mixed valid/invalid input never become silent matches. The interface has no create/update/merge methods; the provider lazily binds it to `Customers\Persistence\EloquentCustomerCandidateLookup`, without opening a connection on binding/resolution.

`Models\Customer` derives contact keys on every model save, including quiet saves, and excludes account/derived fields from mass assignment. Nullable accounts, nonunique contact/provider indexes and account null-on-delete preserve business identity. No host User/Trip relationship is guessed. See [customer-identity.md](../../docs/customer-identity.md) for persistence limits and isolated SQL checks. These are internal Core DTOs, not mobile payloads. Matching does not establish account ownership or authorize linking. Deployment, verified account linking and backfill remain pending.

## Configuration and discovery

Composer maps `EscobareLux\Core\` to `src/` and advertises `CoreServiceProvider` through Laravel package metadata. The provider merges `config/core.php` and registers a lazy lookup binding. The customer application discovers it on boot without adding it to `bootstrap/providers.php` or running Composer lifecycle scripts. Neither operation connects to SQL or registers migrations.

| Key | Default and meaning |
| --- | --- |
| `core.service_timezone` | `America/Los_Angeles`, for business service dates. It does not change the host application's timestamp timezone. |
| `core.connection` | `null`, meaning the host's default connection for Customer persistence. Boot and lookup resolution do not open connections or change `database.default`; an explicit persistence operation will request the configured connection. |

The host can define `config/core.php` to override these defaults. Host values win, including an explicit nullable connection; omitted keys receive package defaults. An explicit connection name must already be configured by the consuming application and identify the same existing Core database. Configuration is neither permission to connect nor proof of database identity. Do not put credentials in package configuration.

## Local customer consumption on Windows

The customer root manifest requires `escobarelux/core:0.1.0` and declares a Composer path repository at `packages/core`. Its repository options supply that local version and disable symlinks. Composer mirrors the source into `vendor/escobarelux/core`; Windows symlink permissions are not required. The root lockfile pins this installation.

Install the root lockfile as documented in [the runtime guide](../../docs/backend-runtime.md). When package PHP/configuration changes without dependency metadata changes, refresh only its installed mirror from the customer root:

```powershell
& 'C:/xampp/php/php.exe' 'C:/ProgramData/ComposerSetup/bin/composer.phar' reinstall escobarelux/core --no-scripts --no-plugins --no-interaction --prefer-dist
```

When dependency/provider metadata changes, perform a targeted `update escobarelux/core` with the same safety options, review the lockfile, then refresh the mirror if needed. Do not edit `vendor` directly or update every dependency to refresh this package. Offline checks can set Composer's `COMPOSER_DISABLE_NETWORK=1` for that process; advisory retrieval then remains unavailable.

Run the exact guarded PHPUnit command in the runtime guide after refreshing. Its Core tests verify the installed provider/config/manifest bytes against package source, actual discovery and configuration precedence, unchanged host surfaces and zero DB/provider requests. Tests use fresh temporary package/service manifests. When deploying metadata changes later, rebuild only the customer application's configured package/service manifests through its deployment procedure; do not clear shared caches or Dispatch manifests. No such deployment is performed here.

## Future Dispatch consumption and migration ownership

The target is for both Laravel applications to consume one compatible, versioned Core implementation. Future Dispatch installation must first verify its wrappers, models, factories, casts, numbering/status behavior, relationships and serialized jobs. Its current `App\Models` remain authoritative until that extraction is implemented and tested. Never copy divergent models or register legacy Dispatch migrations in the customer app.

The package contains [the Customer definition](database/migrations/2026_10_02_000001_create_core_customers_table.php) followed by [the additive Trip extension](database/migrations/2026_10_02_000002_extend_core_trips_for_customers.php). Both remain source-only, with no migration provider, opt-in switch, schema command or publishing entry. Boot registers no migration paths even when the files are installed. Both `down()` methods reject before SQL; reverting source must preserve identities and Trip history. The framework still owns generic migration commands; do not invoke them as package setup. Tests apply definitions explicitly only to constant-DSN SQLite memory fixtures with synthetic users/legacy Trips, never by running a migration command.

The Trip extension supplies nullable customer/email snapshots, UTC datetime instants, provider linkage and JSON metadata, plus nonunique lookup indexes. It preserves existing Trip columns/defaults/sources/statuses/driver constraints and the driver/source index. No Core Trip model, creation service, host hooks, backfill, driver-retention transition or account relationship is included. Customer deletion clears only the new link, retaining Trip snapshots. MySQL upgrade and authorized executor wiring remain pending; fixture tests do not establish live compatibility. See [the Core impact report](../../docs/core-database.md#additive-trip-source-delivered-after-the-audit).

Dispatch is the planned sole executor of future shared additive migrations. The explicit versioned installation and opt-in executor wiring are separate future work, not a permission or capability supplied by this package. Customer installation must never evolve the shared schema. See [architecture](../../docs/architecture.md) and [the Core audit](../../docs/core-database.md).

## Driver-retention source primitives

Core now also provides `Trips\DriverPercentageResolver`, its immutable known/unknown result, `Trips\DriverRetentionSchema` and lazily resolved `Trips\DeleteAccountRetainingTrips`. The [retention definition](database/migrations/2026_10_02_000003_retain_core_trips_on_driver_deletion.php) remains unregistered, follows the first two definitions, and rejects destructive down. No host User/Trip model extraction or Dispatch installation is implied. The deletion service accepts the authorized host Eloquent User on its own connection, verifies retention readiness, locks fresh data and captures all assigned Trips before model deletion. See [driver-retention.md](../../docs/driver-retention.md) for range/unknown semantics, host authorization/events, rollback and pending MySQL/concurrency proof.

## Rollback

Revert the customer package-registration work unit, including root Composer manifest/lock changes, package files, Core tests and documentation additions. Reinstall the preceding root lockfile with scripts/plugins disabled. Retain the Laravel runtime and mobile contract. There is no database rollback and no Dispatch, mobile or WhatsApp change.
