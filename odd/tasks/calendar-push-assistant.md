# Calendar scheduling, push campaigns and AI assistant

Locator: `odd/tasks/calendar-push-assistant.md` (dashboard repo). Engram mirror
`odd/calendar-push-assistant/tasks`: unavailable in this runtime, pending.

## Objective and authorization (2026-11-18)
User explicitly requests implementation of three features:
1. Trip reservations scheduled through the Google Calendar API, backend + frontend,
   with environment variables left in `.env`.
2. Push notifications sent from the admin dashboard with a form to customize the
   notification and choose segmentation.
3. AI assistant chatbot in the mobile app, connected to an n8n workflow, easily
   reachable from Home with the app design system. The user supplies the n8n
   link/credentials later on guidance.

User decisions: Calendar via **service account** (env only, business calendar,
no customer invitations); schedule **only on admin confirmation**; segments
**all customers, language + platform, trip activity (upcoming / inactive N days),
specific customers**; assistant entry is a **Home card** (concierge section).

Not authorized: push/PR, remote deploys, live provider mutations during tests,
committing secrets. Pre-existing user `.env.example` DB hunk stays unstaged.

## Design
- Shared `GoogleServiceAccountTokens`: RS256 JWT with openssl, cached access token,
  credentials file path from env (default under gitignored `storage/app/`).
- Calendar: after `confirm()` commits, upsert event with deterministic id
  `trip<id>` (base32hex-safe) so retries never duplicate; store
  `metadata.calendar` {status, event_id, html_link, synced_at, error_code}.
  Failure never blocks confirmation; admin sees status + retry route.
  Mobile: confirmed trips offer "Add to my calendar" (Google template URL), no
  native dependency and no contract change.
- Push: FCM HTTP v1 via the same token provider; `mobile_push_campaigns` audit
  table; segment resolver over `mobile_devices` with active sessions; prune
  `UNREGISTERED` tokens; `capabilities.push_notifications` driven by config.
- Assistant: additive 1.1.x operation (Places precedent a6a2286; reported
  contract_version unchanged so installed APKs keep working) adds
  `sendAssistantMessage` (`POST /assistant/messages`) and optional
  `capabilities.ai_assistant`; Laravel forwards to the n8n webhook
  with header auth secret, rate limited, safe failures. Mobile chat screen.

## Workflow
- TDD: off, inherited from `odd/tasks/customer-platform.md` (user "hazlo ODD")
  and mobile `odd/tasks/customer-mobile.md`. Ordinary functional checks.
- Runners: backend guarded PHPUnit from `docs/backend-runtime.md`, Pint,
  `npm run contract:check`, `npm run dashboard:typecheck`, `npm run build`;
  mobile `npm run typecheck`, `npm test -- --runInBand`, `npm run lint`.
- RDD: disabled/unmanaged (inherited). No review assessment runs.
- Delivery: forecast ~2000-3000 authored lines; cached stacked-to-main chain
  from `odd/tasks/mobile-api-runtime.md`. Local work-unit commits on
  `feat/calendar-push-assistant` (dashboard). Mobile repo has no baseline commit
  (all files untracked, prior units also pending), so mobile commits stay pending.
- Routes: every task touches 2+ non-trivial files -> delegated writer (writer
  trigger); mapping already delegated (3 explore workers).

## Tasks
- [x] CPA01 Google service-account token provider + Calendar client + confirm
  hook + admin calendar status/retry UI + tests + env/config. Route: delegated writer.
  Evidence: guarded PHPUnit 314 tests/3067 assertions OK (6 new), Pint --test
  pass on 15 files, dashboard typecheck + build pass. Commit bcb3b92 (865+/18-).
  Hook in AdminManualTripController after confirm() commits; metadata.calendar
  {status,event_id,html_link,synced_at,error_code}; retry POST
  /admin/trips/{trip}/calendar-sync. Fixed stale 46->47 route count test.
  Real Google account not exercised (no credentials yet). Known limits: later
  trip edits / cancellation do not update or delete the event automatically.
- [x] CPA02 Push backend: FCM sender, audience resolver, campaign table, admin
  send/preview/customer-search endpoints, capability flag + tests. Route: delegated.
- [x] CPA03 Push dashboard UI: campaigns-push live page with form, segment
  builder, audience preview, history. Route: delegated (with CPA02 writer).
  Evidence: guarded PHPUnit 320 tests/3200 assertions OK (6 new), Pint pass on
  17 files, dashboard typecheck/build pass, contract:check unaffected/pass.
  Commits 49feeda (backend) + 5d973dc (UI). Active session = existing
  mobile_access_tokens row not expired; 5000-device sync cap; prune on
  404/UNREGISTERED; capability needs FCM configured + MOBILE_PUSH_ENABLED=true.
  Pending: apply migration 2026_11_18_000006 to the real Core DB via reviewed
  process; Firebase project/env; mobile firebaseEnabled + native config files.
  UI not browser-tested. No 429/5xx retry, no scheduled sends.
- [x] CPA04 Assistant backend + additive contract (OpenAPI, fixtures, types,
  changelog, docs) + tests. Route: delegated writer. Rationale for no 1.2.0
  bump: runtime contract_version bump would break installed 1.0/1.1 clients.
  Evidence: guarded PHPUnit 326 tests/3353 assertions OK (6 new), Pint pass,
  contract:check 48 ops/91 schemas/164 fixtures pass, dashboard typecheck pass,
  runtime validator 48 ops pass. Commit 5106790 (+604/-4). Header
  X-Escobarelux-Assistant-Key; secret generated in .env, never printed.
  Pending: user n8n workflow + N8N_ASSISTANT_WEBHOOK_URL; no live n8n call.
- [x] CPA05 Mobile: assistant client (Places pattern), chat screen + Home card,
  add-to-calendar action, i18n, tests. Route: delegated writer.
  Evidence (parent re-ran): mobile typecheck pass, Jest 20 suites/337 tests
  pass; writer lint exit 0 no warnings. Per-request client timeout (35 s for
  assistant); in-memory transcript cleared on session change; Home card gated
  on capabilities.ai_assistant === true; add-to-calendar on confirmed trips
  (fixed google calendar host). Recorded as MOB-13 in mobile odd doc. No
  commit: mobile repo has no baseline commit (pending user chain decision).
  APK rebuild and device test pending.
- [x] CPA06 Env + setup guides (Google Calendar, Firebase/FCM, n8n), final checks.
  .env keys present (values empty except defaults + generated n8n secret).
  Guides: docs/google-calendar.md, docs/push-notifications.md, docs/ai-assistant.md.
  Parent final run: guarded PHPUnit 326/3353 OK, contract:check pass, build pass.

## Acceptance criteria
- Confirming a trip creates/updates exactly one calendar event when configured;
  unconfigured or failing Calendar leaves the confirmation intact and visible.
- Admin can compose a push (title, body, destination), choose segments, preview
  audience size and send; results are recorded; no secrets in responses/logs.
- Mobile Home shows an assistant card opening a chat that round-trips through
  Laravel to n8n; unavailable state is honest when n8n is unconfigured.

## Progress
All tasks done. Commits bcb3b92, 49feeda, 5d973dc, 5106790 + docs commit.
Next (user): provide Google service account/calendar ID, Firebase project
files, n8n webhook URL; apply migration 2026_11_18_000006 to the real Core DB;
rebuild APK (npm run android:preview) with firebaseEnabled once Firebase exists.
No push/PR.
