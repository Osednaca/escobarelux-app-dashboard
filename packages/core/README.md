# Escobare Lux Core package

Version 0.1.0 supplies shared Laravel 12 configuration and pure customer candidate matching under `EscobareLux\Core`. It is installed only in the customer application. Dispatch has not installed it; no model, API, integration or database schema has been extracted yet.

## Customer domain consumption

`Customers\ContactNormalizer` preserves original email/phone while deriving conservative lookup keys. Inject a read-only `Customers\CustomerCandidateLookup` into `Customers\CustomerMatcher`; its immutable result distinguishes matched, not found, ambiguous and insufficient identity. Multiple customers, conflicting contacts and mixed valid/invalid input never become silent matches. The interface has no create/update/merge methods and is not bound to persistence by the provider.

See [customer-identity.md](../../docs/customer-identity.md) for precise normalization, duplicate/conflict handling and usage. These are internal Core DTOs, not mobile payloads. Matching does not establish account ownership or authorize linking. Persistence, Customer schema, verified account linking and backfill follow in separate units.

## Configuration and discovery

Composer maps `EscobareLux\Core\` to `src/` and advertises `CoreServiceProvider` through Laravel package metadata. The provider only merges `config/core.php`. The customer application discovers it on boot without adding it to `bootstrap/providers.php` or running Composer lifecycle scripts.

| Key | Default and meaning |
| --- | --- |
| `core.service_timezone` | `America/Los_Angeles`, for business service dates. It does not change the host application's timestamp timezone. |
| `core.connection` | `null`, meaning the host's default connection when future domain consumers are implemented. The package does not open connections or change `database.default`. |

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

This package has no database directory, migrations, migration provider, opt-in migration switch, schema commands or publishable migrations. Boot cannot register package migration paths. The framework still owns its generic migration commands; do not invoke them as package setup.

Dispatch is the planned sole executor of future shared additive migrations. The explicit versioned installation and opt-in executor wiring are separate future work, not a permission or capability supplied by this package. Customer installation must never evolve the shared schema. See [architecture](../../docs/architecture.md) and [the Core audit](../../docs/core-database.md).

## Rollback

Revert the customer package-registration work unit, including root Composer manifest/lock changes, package files, Core tests and documentation additions. Reinstall the preceding root lockfile with scripts/plugins disabled. Retain the Laravel runtime and mobile contract. There is no database rollback and no Dispatch, mobile or WhatsApp change.
