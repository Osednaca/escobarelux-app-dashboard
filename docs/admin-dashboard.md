# Customer administration dashboard

The customer dashboard lives in this separate Laravel application. Dispatch remains the operational dashboard. Both applications are designed to share Core; this interface milestone does not query Core or call integrations.

## Preview boundary

`GET /admin` and `GET /admin/{section}` render the Inertia page `Admin/Dashboard`. The interface supplies a separate luxury customer workspace with all 17 specialized screens. The root redirects to `/admin` only when the preview gate passes.

All three conditions are required:

- `DASHBOARD_PREVIEW_ENABLED=true`, explicitly enabled in the server process or local environment.
- Application environment `local` or `testing`.
- The request's raw `REMOTE_ADDR` is exactly `127.0.0.1` or `::1`. Forwarded headers never authorize access.

The flag defaults to false. Production, staging and other peer addresses receive 404 even if enabled. Routes only accept GET/HEAD; write methods are not registered. Unknown sections and nested resource paths return 404. Responses carry `no-store, private` and `noindex, nofollow`.

The preview is not administrative authentication. It has no account model, login, impersonation, business API, persistence or provider operations. Production administration still requires the future real user/role/policy domain before opening access. Do not replace the gate with a mock login.

Persistent web session/cookie/CSRF middleware is excluded from these read-only routes. Laravel/Inertia's internal session dependency uses a request-only array store; the configured session driver is restored after rendering. Even a database-backed session setting causes zero database attempts in the guarded test. SSR and Inertia DevTools are disabled, preventing their external service calls and additional developer routes.

The only application props are `section` and `preview: { enabled: true, synthetic: true }`. No credentials, identity, Core records, integration settings or raw Eloquent models are exposed. The existing 45 planned mobile operations still return 404; `/up` remains the only liveness endpoint.

## Build and local startup

Use PHP 8.3+ and Node 22.12+ within the pinned project's Node 22 range. On this workstation the verified runtimes are `C:/xampp/php/php.exe` 8.4.21 and `C:/Program Files/nodejs/node.exe` 22.22.3. The bundled Node 24 does not meet the existing contract tooling engine range.

From the application root:

```powershell
composer install --no-scripts --no-plugins
npm ci --ignore-scripts
npm run dashboard:typecheck
npm run build
```

Enable preview in a dedicated local server process, retaining a valid application key and isolated storage/cache paths as described in [the backend runtime guide](backend-runtime.md). Bind that process to `127.0.0.1`; never expose this preview as a production admin panel. The current implementation changes no `.env` or `.env.example`, database configuration, migration ownership or installed Core schemas. Built assets are generated in ignored `public/build`; `public/hot` is also ignored.

For ordinary local startup, use a dedicated terminal with the application's valid local key already configured:

```powershell
$env:APP_ENV = 'local'
$env:DASHBOARD_PREVIEW_ENABLED = 'true'
& 'C:/xampp/php/php.exe' artisan serve --host=127.0.0.1 --port=8912
```

Open `http://127.0.0.1:8912/admin`. Stop the server with Ctrl+C and close that dedicated terminal to remove the process-scoped flags. Before restarting without preview, set `$env:DASHBOARD_PREVIEW_ENABLED = 'false'`. This changes no environment file. The verification session instead uses a private temporary guarded helper with an isolated test environment/key and blocked database/HTTP services; its URL is the same, and it does not rely on a modified `.env`.

The scripts `dev`, `build` and `dashboard:typecheck` are additive. Existing `contract:check` / `contract:types` commands and their exact dependency versions remain intact. Vite development also binds to `127.0.0.1`. Fonts load from local Fontsource packages without runtime Google Fonts requests.

## Runtime evidence (2026-10-05)

Installed Inertia Laravel 3.5.1, React adapter 3.8.0, React/React DOM 19.3.0, Vite 8.3.2 and Tailwind 4.3.3. Composer uses PHP 8.3 platform resolution, one additive adapter dependency and no upgrades/removals of existing PHP packages. Composer scripts/plugins and npm lifecycle scripts were disabled. Manual v3 client initialization is supported by [Inertia's official setup](https://github.com/inertiajs/docs/blob/main/v3/installation/client-side-setup.mdx); the server setup follows [the official adapter guide](https://github.com/inertiajs/docs/blob/main/v3/installation/server-side-setup.mdx). Tailwind uses its [official Vite integration](https://tailwindcss.com/docs/installation/using-vite).

Focused guarded preview/foundation suite: 24 tests, 161 assertions, all pass. It covers flag defaults, environment/raw-peer restrictions and spoofed forwarded headers, HTML/Inertia boot, all 17 sections, unknown pages, denied mutations, database-backed session isolation, no cookies, no DB/HTTP or migration registration, disabled SSR/DevTools and unchanged mobile/liveness behavior. Strict dashboard TypeScript and production asset build pass. Full backend and contract checks passed at the final interface boundary, with their exact results recorded below; they were not repeated after each unchanged-source UI slice.

Public npm audit compared the original committed package lock in a separate temporary directory with the UI lock. Both report the same 20 vulnerable package names and severity totals: 11 moderate, 7 high and 2 critical. These belong to the preexisting contract development toolchain (`@redocly/cli` and its telemetry/respect/form-data/js-yaml/chokidar dependencies, plus ajv/yaml). No newly introduced UI/runtime package appears in that report. This records existing findings rather than claiming a clean dependency audit or applying unrelated `audit fix` upgrades. Follow-up remediation remains pending and must preserve the published contract/tooling validation.

TDD is off for this session; ordinary functional verification remains required. RDD is disabled/unmanaged. Engram mirroring is pending and non-blocking. No deployment, database/provider execution, Dispatch/mobile/WhatsApp changes or remote publication is part of this runtime unit.

## Customer interface foundation

The shell uses self-hosted Cormorant Garamond and DM Sans, charcoal navigation, warm ivory content and muted gold details. All 17 section links are available in the responsive navigation. A persistent preview badge identifies synthetic data without implying a signed-in administrator.

Overview has a period-controlled illustrative revenue graphic and reservation/customer context. Customers supports name/email/city search, tier and membership filters, pagination, profile dialogs and filtered sample CSV export. Trips supports reference/customer/route search, status filtering, customer/payment/loyalty detail and sample CSV export; operational driver management remains in Dispatch. Native modal dialogs provide keyboard focus containment, Escape dismissal and focus restoration. Layouts include mobile navigation, horizontally scrollable semantic tables and reduced-motion support.

Strict TypeScript, the production Vite build, browser interactions and responsive checks passed for this foundation. No live metrics or customer records are claimed. CSV files are explicitly named as examples, use integer minor-unit amounts and neutralize spreadsheet formula prefixes.

## Loyalty and growth interface

Rules and tier screens include editable local examples. Ledger and referrals include search and synthetic CSV export. Promotions and coupons include draft creation with required fields, numeric bounds, code syntax and date-range checks; coupon fields expose service/segment, spend and usage restrictions. Eligibility, redemption and point awards remain backend work. Every draft is memory-only and discarded on reload.

Parent browser checks passed customer pagination, no-results state, Black filtering, customer details and Escape/focus restoration, plus completed-Trip filtering and reservation details. A browser download event did not expose the CSV file; the helper's content is verified separately, and an actual downloaded file remains unobserved. Feedback corrected charcoal tones, sidebar text legibility, mobile hidden-navigation accessibility and table screen-reader-label positioning. Readable source formatting uses temporary pinned Prettier without manifest/lock changes.

## Products and campaigns

Products has catalog, memberships and utilization views, a membership/package filter, local product editor, entitlement units and sample utilization export. Editable prices are integer USD minor units internally. Product names, rates and included units are configurable examples, not hardcoded production plans or offers for sale.

Each campaign channel has a purpose-specific live phone preview: push notification, popup and app inbox. The compositor includes segment, inactivity/birthday criteria, title/body/CTA, allowlisted in-app destination, optional local image, timing, popup validity and maximum impressions. Push/popup can also include an inbox example. Uploaded PNG/JPG/WebP images stay local, have an 8 MB cap and use revocable object URLs; no external image is fetched. Creating a draft adds an explicitly local history row without sending, publishing or scheduling. Loading a history example updates the compositor.

## Reports, integrations, settings and audit

Reports supplies ten selectable synthetic data sets: Trips, revenue, customer activity, memberships, package utilization, loyalty, coupons, referrals, campaigns and inactive customers. Search/CSV uses the selected set. The period control changes an illustrative chart; the UI explicitly states that table rows remain a fixed example set.

Integrations presents actual implementation status and requirements dialogs: Moovs remains disabled pending account documentation, and Stripe/Firebase/social access remain unconnected. No credentials are entered or secrets exposed. Settings has English/Spanish WhatsApp support templates, international-number validation and a local reference/link preview; it never opens WhatsApp or transmits a message. Audit has synthetic actor/action/reference search, category filter and event details. These are complete interface examples, not authenticated production CRUD or real reports/logs.

Parent browser checks passed product drafting/membership/entitlement views and push/popup/inbox composition, segment controls, local image preview/removal, scheduling fields and popup impression validation. At 320/375px the table/composer pages have no document overflow and the closed mobile navigation is hidden/inert, with opening focus and Escape restoration. Browser console is clean after the private cold-start helper was restarted with CLI OPcache in memory; no application source, PHP configuration file or production performance claim followed from that temporary verification fix. Avoid navigating while production assets are being rebuilt, because Vite temporarily replaces the manifest/output directory.

## Final interface verification (2026-10-05)

All 17 routes were inspected in the real browser. The final checks passed all ten report types and their tables, search/no-results and chart periods; four honest integration states and Moovs requirements; English/Spanish support preview with the DEMO-1500 reference in a read-only WhatsApp link; audit category filtering and event details; and combined Push + inbox local drafting. Post-recovery browser console errors/warnings: zero.

Final strict TypeScript and Vite production build passed: 2,460 modules, 35.98 seconds. The full guarded backend suite passed 172 tests / 1,217 assertions. Contract checks passed 45 operations, 86 schemas, 155 fixtures, 27 rejected negative scenarios, reproducible generated declarations and strict consumer compilation. Unchanged PHP/contracts did not warrant repeating these suites after React/CSS-only edits. All twelve protected physical contract hashes and the user's unchanged `.env.example` fingerprint were independently confirmed.

CSV content passed 34 isolated cases covering BOM/CRLF, escaping, Unicode, numbers, header-only output and formula-prefix hardening. Browser download-event waits expired without an observed file, including a final 5-second wait; the actual downloaded-file check remains pending and no cause is established. The interface milestone is delivered with this explicit verification limit. Authentication/permissions, live Core queries/CRUD, billing and real integrations remain future backend work. The existing twenty npm development-toolchain findings and unavailable Engram mirror remain pending; no clean security audit or memory-sync claim is made.

Local visual artifacts were saved outside Git in `C:/Users/Oscar Navas/.codex/visualizations/2026/10/05/escobarelux-dashboard/`: `overview-desktop.jpg`, `overview-mobile.jpg` and `campaigns-desktop.jpg`. This interface was delivered through dependency-ordered local Conventional commits; no push, PR, merge, database mutation or Dispatch/mobile/WhatsApp change occurred.
