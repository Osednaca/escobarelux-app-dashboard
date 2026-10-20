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
