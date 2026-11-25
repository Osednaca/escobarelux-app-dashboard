# Dashboard HTTPS through a local Cloudflare Tunnel

## Objective and scope

On 2026-11-25 the user asked to fix the blank dashboard login through the
current Cloudflare Quick Tunnel. Public guest GET returned 200 while both Vite
entry asset URLs used HTTP. The local `cloudflared` process forwards to
`http://127.0.0.1:8912`, and Laravel had no trusted proxy configuration.
Assets and dashboard redirects must use the browser's HTTPS scheme through
the tunnel; direct local HTTP should keep working. Use the forwarded protocol
from loopback only, with no reliance on the temporary public hostname. Preserve
the existing environment, authentication, Core, and Dispatch.

## Task

- [x] TUN01 Configure Laravel's loopback proxy trust for `X-Forwarded-Proto`
  only; verify HTTPS assets and dashboard redirects, direct HTTP, and refusal
  to trust forwarding from a non-loopback peer. Check the supplied public guest
  URL and its actual built assets with unauthenticated GETs.
  Route: delegated read-only mapping (bootstrap, Blade, Vite and dashboard auth
  flows), then delegated writer (bootstrap and regression test). Parent owns
  runtime verification, tracking and Git. Existing Cloudflare tunnel and local
  server are already running. No real login, Cloudflare mutation or data writes.

## Workflow and evidence

- TDD off, inherited session ODD settings. Guarded PHP runner from
  `docs/backend-runtime.md`: `C:/xampp/php/php.exe -d allow_url_fopen=0 -d disable_functions=curl_exec,curl_multi_exec,fsockopen,pfsockopen,stream_socket_client vendor/phpunit/phpunit/phpunit --configuration phpunit.xml --do-not-cache-result`.
- RDD disabled/unmanaged (global OFF checked). Engram mirror
  `odd/dashboard-tunnel-https/tasks` pending, tools unavailable.
- Forecast 60–150 authored lines. Existing linear `stacked-to-main` strategy,
  one local work unit on `codex/pricing-engine`; no push, PR or merge. Keep the
  user's `.env.example` edit out of staging. Rollback boundary is the new proxy
  declaration and its test, with no persisted schema changes.
- Baseline public page 200, entry CSS and JS blocked as mixed content. After the
  change, public `/admin/login` returned 200 with the `Admin/Login` Inertia
  component and zero insecure build tags. Its referenced CSS and JS both
  returned 200 over HTTPS with the expected content types and nonempty bodies.
  Public `/admin` returned 302 to HTTPS login. Direct loopback HTTP continued
  to return 200 and HTTP asset URLs. The reported favicon 404 is independent.
- Guarded focused PHPUnit passed 37 tests / 499 assertions. The four new cases
  render actual Blade Vite tags through a synthetic manifest and check IPv4,
  IPv6, direct HTTP and forwarding from a non-loopback peer. They also verify
  that forwarded host/client IP are ignored and that no DB connection occurs.
  Scoped Pint and PHP syntax checks passed. Guarded full suite passed 476 tests
  / 4797 assertions in 44.156 seconds. Git whitespace checks passed and the
  existing `.env.example` content hash remained unchanged.
- An isolated headless Chrome command was rejected by command policy. Public
  HTTP checks verified the failure path and its resolution without credentials.
  Browser rendering and an authenticated session through the tunnel were not
  separately tested. No build was necessary because the fix changes generated
  request URLs, not the compiled assets.
- Work-unit commit `9e76c0550ccb31644bcb209e9c6709aaa42e87e7` (51 additions).
  Ready to reload the dashboard at the supplied HTTPS URL. Engram pending.
