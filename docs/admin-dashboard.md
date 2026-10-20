# Customer administration dashboard

The customer dashboard lives in the separate Laravel application at `E:/programacion/escobarelux-app-dashboard`. It authenticates existing Core administrators and reads the same canonical database as Dispatch. Dispatch retains advanced operational and driver management. No dashboard UI is merged into Dispatch.

## Live workspace

Open `http://127.0.0.1:8912/admin/login` and use an existing Core account with the exact `admin` role. Drivers and unknown roles cannot sign in. GET `/admin/{section?}` requires the dashboard session and an authorization Gate; `/` enters that same flow. POST `/admin/logout` ends only this application's session. Registration, password reset, account editing and remember-me are not enabled.

| Section | Current data and behavior |
| --- | --- |
| Overview | Recorded Trip totals/counts, raw operational statuses, recent Trips and bounded upcoming feed. Default metrics use the last 30 Los Angeles calendar days. |
| Customers | Persistent `customers` only, bounded server search/page sizes, linked Trip counts/recorded lifetime amounts and read-only details. Historical contact snapshots never create an identity. |
| Trips | The canonical `trips` records with reservation contacts, date/time, raw status/source/payment snapshots and exact monetary amounts. Search, source/status/date filters, server pagination and read-only details. |
| Reports | Trips, Customers and recorded amounts grouped by payment status. Amounts do not imply collected/reconciled revenue. Customer totals are lifetime linked amounts. |
| Integrations | Honest Moovs documentation-pending and Stripe/FCM/social implementation-pending states; no provider calls or secrets. |
| Settings | Read-only namespaced support phone and English/Spanish templates; missing/invalid values remain unconfigured. No bot connection or message sending. |
| Loyalty, referrals, promotions, coupons, products, campaigns and audit | Explicit unavailable states until those Core domains are implemented; no invented balances, plans, activity or successful actions. |

The admin DTOs are explicit internal projections rather than raw Eloquent serialization or mobile contract changes. Historical Trip contacts remain separate from current Customer profiles; `trips.user_id` remains the assigned driver. Nullable Moovs/Customer/scheduled fields stay nullable. Local service dates are not converted into fabricated UTC reservation timestamps.

Invalid GET filters produce controlled 422 field errors without redirect loops. SQL/schema or invalid-money failures produce a constant private/no-store 503, with no original SQL, personal bindings or sample-data fallback. Unknown sections/nested resources return 404. No business write endpoints are added. See [the read-domain guide](admin-core-data.md) and [live interface guide](admin-live-interface.md).

## Authentication and isolation

The read-only provider verifies existing Core password hashes and exact current roles on fresh requests. It never updates hashes, account timestamps, roles or remember tokens. Successful login regenerates this host's session/CSRF; five failed attempts per normalized-email/IP per minute are allowed before throttling. Logout uses local-device semantics without rotating Dispatch's remember token.

Sessions always use this application's own file storage, with independent APP_KEY and host-only HttpOnly/SameSite=Lax `escobarelux_customer_session`. Login limiting also uses host-local files. The separate `escobarelux_dashboard_xsrf` cookie and standard `X-XSRF-TOKEN` header preserve Laravel's encrypted CSRF checks while avoiding the generic cookie used by Dispatch. Cookies are shared across ports, so both cookie names must remain isolated. See [the authentication guide](dashboard-authentication.md).

The authorized local read audit on 2026-10-20 observed the existing `127.0.0.1:3306 / escobarelux-drivers` Core on MariaDB 10.4.32: 15 Trips and 0 Customers. Only necessary private dashboard configuration changed. This connection unit creates no database, schema, migration or business records, does not link historical Trips, and changes no Dispatch/mobile/WhatsApp source. No real account-owner password was supplied, so real password login remains unperformed. Production MySQL 8, other deployments and concurrency/load checks remain pending.

## Optional synthetic preview

`GET /preview/admin/{section?}` renders the separate `Admin/Dashboard` preview with all 17 design sections. All three conditions are required:

- `DASHBOARD_PREVIEW_ENABLED=true`, explicitly enabled for the local process.
- Application environment `local` or `testing`.
- Raw `REMOTE_ADDR` exactly `127.0.0.1` or `::1`; forwarded headers never authorize access.

The flag defaults to false. Production/staging and other peers receive 404 even when enabled. Preview accepts only GET/HEAD, excludes persistent session/cookie/CSRF middleware and never resolves Core identity or business data. Its Inertia dependency uses a request-only array store, even if a database-backed session driver is configured elsewhere. Props remain `section` plus explicit synthetic preview context. The preview gate never authorizes live `/admin` routes. SSR and Inertia DevTools remain disabled.

## Build and local startup

Use PHP 8.3+ and Node 22 within the pinned engine range. Verified workstation runtimes are `C:/xampp/php/php.exe` 8.4.21 and `C:/Program Files/nodejs/node.exe` 22.22.3. From this application root:

```powershell
composer install --no-scripts --no-plugins
npm ci --ignore-scripts
npm run dashboard:typecheck
npm run build
```

Configure only this host's private environment for the existing Core and an independent application key, as described in [the runtime guide](backend-runtime.md). The user-owned `.env.example` remains preserved. For this workstation's local HTTP server, use a dedicated terminal:

```powershell
$env:APP_ENV = 'local'
$env:SESSION_SECURE_COOKIE = 'false'
$env:DASHBOARD_PREVIEW_ENABLED = 'false'
& 'C:/xampp/php/php.exe' artisan serve --host=127.0.0.1 --port=8912
```

Open `http://127.0.0.1:8912/admin/login`. Secure cookies default on and stay on for HTTPS deployments; the process override above is for local HTTP only. Stop with Ctrl+C and close the dedicated terminal to discard process overrides. To inspect the optional preview, explicitly enable its flag in that same dedicated local process and open `/preview/admin`; it still exposes only samples. No environment file needs to change for preview.

Built assets go to ignored `public/build`; `public/hot` is ignored. Vite binds to loopback, fonts are self-hosted, and existing `contract:check` / `contract:types` scripts and locked dependencies are preserved. Avoid browser checks while a build is replacing its output directory.

## Current verification boundary

The assembled guarded backend suite passed 265 tests / 2,148 assertions in 20.657 seconds / 54 MB, with zero failures/errors/skips. Focused live HTTP/auth/preview/runtime checks passed 73 tests / 815 assertions. These use synthetic SQLite-memory fixtures and real in-process Laravel kernels, including the encrypted CSRF handshake; they do not log into a real account or write to Core.

Separately, the 2026-10-20 actual Core read verification completed in a read-only transaction with 25 SELECTs and zero provider requests. It matched exact SQL counts/sums/statuses and bounded lists: 15 Trips overall, 0 Customers, last-30-day overview 6 Trips / 1 operationally completed, and recorded payment groups Pending 8 / Unpaid 7. Support keys were all null/unconfigured. Audited Core rows/schema/table set and protected Dispatch/contract/environment fingerprints were unchanged. Account-owner password login remains unperformed.

The mobile contract check passed 45 operations, 86 schemas, 155 fixtures, 27 rejected negative cases and reproducible 3,380-line declarations. Strict dashboard TypeScript and production Vite build passed, 2,470 modules / 11.78 seconds on Node 22. The assembled browser check passed all 17 sections, three report selectors, search/filters/page 2, read-only dialogs with Escape restoration, sign-in/out and protected-route redirect after logout. At 390×844 the document width stayed 390 pixels; settled navigation and details passed mobile checks. The browser used a separate isolated synthetic server, never a real Core password. Its journal recorded 49 requests / 89 SELECTs and zero other SQL, provider/PHP HTTP or external browser requests. One missing-CSRF 419 was expected. A first settings 503 came from the private helper omitting its memory-only settings table; adding that fixture produced 200/unconfigured without application changes. Console had no unexpected errors. Final receipts belong in [the recovery file](../odd/tasks/customer-platform.md). Moovs remains disabled pending real account documentation and all published mobile endpoints remain planned with stable DTOs.

The following sections preserve the dated 2026-10-05 design-preview evidence. Sample editors, CSVs, reports and drafts described there belong only to `/preview/admin`; they are not live business functionality. Their old totals are historical proof, not current assembled-runtime test counts.

## Runtime evidence (2026-10-05)

Installed Inertia Laravel 3.5.1, React adapter 3.8.0, React/React DOM 19.3.0, Vite 8.3.2 and Tailwind 4.3.3. Composer uses PHP 8.3 platform resolution, one additive adapter dependency and no upgrades/removals of existing PHP packages. Composer scripts/plugins and npm lifecycle scripts were disabled. Manual v3 client initialization is supported by [Inertia's official setup](https://github.com/inertiajs/docs/blob/main/v3/installation/client-side-setup.mdx); the server setup follows [the official adapter guide](https://github.com/inertiajs/docs/blob/main/v3/installation/server-side-setup.mdx). Tailwind uses its [official Vite integration](https://tailwindcss.com/docs/installation/using-vite).

Focused guarded preview/foundation suite: 24 tests, 161 assertions, all pass. It covers flag defaults, environment/raw-peer restrictions and spoofed forwarded headers, HTML/Inertia boot, all 17 sections, unknown pages, denied mutations, database-backed session isolation, no cookies, no DB/HTTP or migration registration, disabled SSR/DevTools and unchanged mobile/liveness behavior. Strict dashboard TypeScript and production asset build pass. Full backend and contract checks passed at the final interface boundary, with their exact results recorded below; they were not repeated after each unchanged-source UI slice.

Public npm audit compared the original committed package lock in a separate temporary directory with the UI lock. Both report the same 20 vulnerable package names and severity totals: 11 moderate, 7 high and 2 critical. These belong to the preexisting contract development toolchain (`@redocly/cli` and its telemetry/respect/form-data/js-yaml/chokidar dependencies, plus ajv/yaml). No newly introduced UI/runtime package appears in that report. This records existing findings rather than claiming a clean dependency audit or applying unrelated `audit fix` upgrades. Follow-up remediation remains pending and must preserve the published contract/tooling validation.

TDD is off for this session; ordinary functional verification remains required. RDD is disabled/unmanaged. Engram mirroring is pending and non-blocking. No deployment, database/provider execution, Dispatch/mobile/WhatsApp changes or remote publication is part of this runtime unit.

## Historical preview: customer interface (2026-10-05)

The shell uses self-hosted Cormorant Garamond and DM Sans, charcoal navigation, warm ivory content and muted gold details. All 17 section links are available in the responsive navigation. A persistent preview badge identifies synthetic data without implying a signed-in administrator.

Overview has a period-controlled illustrative revenue graphic and reservation/customer context. Customers supports name/email/city search, tier and membership filters, pagination, profile dialogs and filtered sample CSV export. Trips supports reference/customer/route search, status filtering, customer/payment/loyalty detail and sample CSV export; operational driver management remains in Dispatch. Native modal dialogs provide keyboard focus containment, Escape dismissal and focus restoration. Layouts include mobile navigation, horizontally scrollable semantic tables and reduced-motion support.

Strict TypeScript, the production Vite build, browser interactions and responsive checks passed for this foundation. No live metrics or customer records are claimed. CSV files are explicitly named as examples, use integer minor-unit amounts and neutralize spreadsheet formula prefixes.

## Historical preview: loyalty and growth (2026-10-05)

Rules and tier screens include editable local examples. Ledger and referrals include search and synthetic CSV export. Promotions and coupons include draft creation with required fields, numeric bounds, code syntax and date-range checks; coupon fields expose service/segment, spend and usage restrictions. Eligibility, redemption and point awards remain backend work. Every draft is memory-only and discarded on reload.

Parent browser checks passed customer pagination, no-results state, Black filtering, customer details and Escape/focus restoration, plus completed-Trip filtering and reservation details. A browser download event did not expose the CSV file; the helper's content is verified separately, and an actual downloaded file remains unobserved. Feedback corrected charcoal tones, sidebar text legibility, mobile hidden-navigation accessibility and table screen-reader-label positioning. Readable source formatting uses temporary pinned Prettier without manifest/lock changes.

## Historical preview: products and campaigns (2026-10-05)

Products has catalog, memberships and utilization views, a membership/package filter, local product editor, entitlement units and sample utilization export. Editable prices are integer USD minor units internally. Product names, rates and included units are configurable examples, not hardcoded production plans or offers for sale.

Each campaign channel has a purpose-specific live phone preview: push notification, popup and app inbox. The compositor includes segment, inactivity/birthday criteria, title/body/CTA, allowlisted in-app destination, optional local image, timing, popup validity and maximum impressions. Push/popup can also include an inbox example. Uploaded PNG/JPG/WebP images stay local, have an 8 MB cap and use revocable object URLs; no external image is fetched. Creating a draft adds an explicitly local history row without sending, publishing or scheduling. Loading a history example updates the compositor.

## Historical preview: reports and configuration (2026-10-05)

Reports supplies ten selectable synthetic data sets: Trips, revenue, customer activity, memberships, package utilization, loyalty, coupons, referrals, campaigns and inactive customers. Search/CSV uses the selected set. The period control changes an illustrative chart; the UI explicitly states that table rows remain a fixed example set.

Integrations presents actual implementation status and requirements dialogs: Moovs remains disabled pending account documentation, and Stripe/Firebase/social access remain unconnected. No credentials are entered or secrets exposed. Settings has English/Spanish WhatsApp support templates, international-number validation and a local reference/link preview; it never opens WhatsApp or transmits a message. Audit has synthetic actor/action/reference search, category filter and event details. These are complete interface examples, not authenticated production CRUD or real reports/logs.

Parent browser checks passed product drafting/membership/entitlement views and push/popup/inbox composition, segment controls, local image preview/removal, scheduling fields and popup impression validation. At 320/375px the table/composer pages have no document overflow and the closed mobile navigation is hidden/inert, with opening focus and Escape restoration. Browser console is clean after the private cold-start helper was restarted with CLI OPcache in memory; no application source, PHP configuration file or production performance claim followed from that temporary verification fix. Avoid navigating while production assets are being rebuilt, because Vite temporarily replaces the manifest/output directory.

## Final interface verification (2026-10-05)

All 17 routes were inspected in the real browser. The final checks passed all ten report types and their tables, search/no-results and chart periods; four honest integration states and Moovs requirements; English/Spanish support preview with the DEMO-1500 reference in a read-only WhatsApp link; audit category filtering and event details; and combined Push + inbox local drafting. Post-recovery browser console errors/warnings: zero.

Final strict TypeScript and Vite production build passed: 2,460 modules, 35.98 seconds. The full guarded backend suite passed 172 tests / 1,217 assertions. Contract checks passed 45 operations, 86 schemas, 155 fixtures, 27 rejected negative scenarios, reproducible generated declarations and strict consumer compilation. Unchanged PHP/contracts did not warrant repeating these suites after React/CSS-only edits. All twelve protected physical contract hashes and the user's unchanged `.env.example` fingerprint were independently confirmed.

CSV content passed 34 isolated cases covering BOM/CRLF, escaping, Unicode, numbers, header-only output and formula-prefix hardening. Browser download-event waits expired without an observed file, including a final 5-second wait; the actual downloaded-file check remains pending and no cause is established. The interface milestone is delivered with this explicit verification limit. At that historical boundary, authentication/permissions and live Core reads were still future work. They are now implemented as described above; business CRUD, billing and provider integrations remain pending. The existing twenty npm development-toolchain findings and unavailable Engram mirror remain pending; no clean security audit or memory-sync claim is made.

Local visual artifacts were saved outside Git in `C:/Users/Oscar Navas/.codex/visualizations/2026/10/05/escobarelux-dashboard/`: `overview-desktop.jpg`, `overview-mobile.jpg` and `campaigns-desktop.jpg`. This interface was delivered through dependency-ordered local Conventional commits; no push, PR, merge, database mutation or Dispatch/mobile/WhatsApp change occurred.
