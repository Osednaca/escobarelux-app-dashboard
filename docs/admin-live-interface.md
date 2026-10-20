# Authenticated customer dashboard interface

The customer dashboard is a separate application. Its authenticated interface uses `/admin`; the existing design preview is isolated under `/preview/admin` and retains its opt-in, local-environment and raw-loopback requirements.

## Shared shell and preview separation

The shared shell receives an explicit `live` or `preview` mode and a route base. Preview navigation and overview links remain inside `/preview/admin`. Only preview pages display the sample-data badge. The live shell displays the authenticated administrator's name, identifies real data and closes the dashboard session through a CSRF-protected POST to `/admin/logout`.

The server remains responsible for authentication and authorization. Displaying an administrator in the shell never grants access. The shell preserves mobile hidden/inert navigation, focus containment, Escape dismissal and focus restoration. Shared dialogs and metric strips accept explicit live labels while retaining their original preview defaults.

Styles retain the existing charcoal, ivory and muted-gold visual system. They add readable real-record tables, bounded filter layouts and responsive detail panels without changing the preview's sample records or mobile API DTOs.

## Verification boundary

Each interface work unit is checked against a snapshot of the exact Git index, using the installed Node 22 dependencies. The snapshot contains tracked frontend source and configuration only, with no application `.env` or credentials. TypeScript and Vite build results are recorded when observed; a working-tree build alone does not attest the content of an earlier commit.

Server-side session/role/CSRF and projection tests are separate from these frontend checks. The final parent verification exercises the assembled interface against authenticated synthetic fixtures and authorized real Core reads. No UI test invents a real administrator session or changes a Core account.

The live-record screens and controller wiring are delivered in subsequent dependent work units. This initial shell boundary does not claim live business queries are already exposed.

Observed shell snapshot: strict TypeScript and production build passed with Node 22.22.3, 2,461 modules in 2.06 seconds. The checked indexed source tree was `feba4e3e74c8af4b1914a09fbf78e075312543f4`; adding these receipts changes documentation only. Controller exposure and assembled browser verification remain pending.

## Customer and trip records

Live tables consume explicit administrator projections, never sample-data imports or raw Eloquent serialization. Search, trip source/status/service dates, page size and pagination issue GET requests to the server. Reports can reuse these tables while preserving their `report` query selector. Invalid filters display server validation errors; lookup limits and authorization remain server responsibilities.

Customer profiles may have no authenticated account or linked trip. Empty Customers never reconstruct identities from old reservation contacts. Trip detail shows that reservation's contact snapshot, raw operational/payment state, recorded fare/tip/total and nullable Moovs reference. Date-only service days retain their Los Angeles calendar day. These read-only views offer no customer merges, operational edits or payment confirmation.

At this dependent boundary, the live dispatcher includes Customer and Trip screens only. Summary/reports/configuration screens and protected controller wiring are subsequent units; no browser result is inferred from static compilation.

Observed Customer/Trip snapshot: strict TypeScript and Vite passed, 2,466 modules in 4.02 seconds. Indexed source tree `d007022d89df79346258060e4bcda3523bb2bea9` contains only this unit and its committed prerequisites; later summary/configuration files are absent. Receipt changes are documentation only.

## Activity, reports and availability

Overview uses server-projected metrics/status counts and bounded recent/upcoming lists. Its service-date range applies to trip activity and recorded amounts; Clientes persistentes is a global profile count. Próximos viajes begins today independently of that retrospective range. No trip list implies Moovs confirmation. The amount report groups saved payment states and includes pending/unpaid records; it is explicitly not collected revenue or bank reconciliation.

Reports offer trips, persistent customers and recorded amounts. Each selector submits to the server; embedded list filtering and pagination retain the selector. Integrations display disabled states and actual prerequisites, with Moovs awaiting API documentation. Support settings are read-only nullable Core configuration. Other modules show their server-provided unavailability reason, with no preview fallback, sample forms or invented totals.

All live React screens are present at this boundary. Their protected server wiring and final browser checks are subsequent integration work; the preview remains a separate local-only design surface.

Observed complete live-screen snapshot: strict TypeScript and Vite passed, 2,470 modules in 4.20 seconds, with source tree `98a9f74643616014bc8fb3527429e76f2a96820a`. All three UI work-unit snapshots use Node 22.22.3 and preserve the running application's build. Protected HTTP wiring, browser behavior and production concurrency are separate checks and remain unclaimed here.
