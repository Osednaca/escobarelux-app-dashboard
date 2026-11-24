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
- [x] CPA07 Apply the existing additive push migration to local Core, with a
  fresh private backup and before/after preservation checks. Authorized
  2026-11-23: user requests installing push migrations, then activating App Inbox.
  Exact push migration: `2026_11_18_000006_create_mobile_push_campaigns.php`;
  source and both installed copies match SHA256
  `2DAA5E2315E4E8F1819D856D8E97494D9395CD0C8ED7DE391013104DDF23A059`.
  Only new push table is `mobile_push_campaigns`; no seeds or sends. Target:
  existing local `127.0.0.1:3306 / escobarelux-drivers`, Dispatch executor.
  Route: delegated mapping (4+ files) and bounded private operator; parent owns
  tracker/Git and independently checks backup before exact-file DDL.
  Initial preflight: connection refused (2002), no local MySQL process/listener.
  One normal startup of the existing XAMPP instance bound only to localhost
  reached a socket, then crashed: Windows Application Error 1000 / WER 1001
  prove PID 17968 APPCRASH, exception 80000003 (2026-11-23 21:24:56).
  Log also reports InnoDB LSN mismatch; exclusive root cause not established.
  No baseline/backup or DDL was completed. Recovery authorization requested
  separately; keep the instance stopped, do not force recovery/delete logs.
  After recovery repeat preflight; never reuse Pricing's stale data baseline.
  User subsequently reports "Ya esta encendido mysql". Resume verification of
  that existing instance, then a fresh backup; no recovery/reset authorized or
  attempted. Initial failed preflight checkpoint: `dfd9634` (22 authored lines).
  Resumed read-only preflight observed 46 InnoDB tables, ledger 45/max batch 26,
  target absent and all existing engagement dependencies present. Effective
  cached dashboard configuration points to the same guarded local Core target.
  User-started PID 13244/listener disappeared during the deeper read snapshot;
  connection again fails 2002. No completed baseline, credential file, HMAC or
  dump; no pretend/application/DDL/DML. Failed private operator attempt retained
  under local Temp `escobarelux-push-migration-20261124-3bd4dd820b2d4f15b16a1ee5ef2bc2d0`.
  User then reports "Ya volvio a levantar". Third attempt uses backup-first,
  small reads and per-table SHOW CREATE (full columns/index/FKs) instead of
  repeating global constraint metadata queries. This is not recovery authority.
  Do not retry starts, repair files, skip preservation checks or run a general
  migrate. A further connection loss stops this attempt before any DDL.
  Checks: all prior rows/schema/indexes/FKs/ledger preserved; only expected
  new schema and migration entry; readiness clears; original sources/config
  untouched. No full migrate, rollback, seed, Firebase calls or notification send.
  Existing guarded push/Core tests: PASS 10 tests / 197 assertions (this turn).
  Cached config safe checks: Firebase project configured, credential file
  readable, MOBILE_PUSH_ENABLED=true. No key content read or provider call;
  these checks do not prove FCM permission or device delivery.
  Final outcome: backup-first attempt succeeded. Private consistent backup:
  `C:/Users/Oscar Navas/AppData/Local/Temp/escobarelux-push-migration-20261124-6d9ff969386e4494a09b03de32b8687e/escobarelux-drivers-before-push.sql`.
  114205 bytes; SHA256
  `01E2B58CAEE560CEBF36B0892D57F852AF5F8806144F7DD3BE526BAF70F1A40C`;
  46 CREATEs, complete header/footer, no DROP TABLE or CREATE DATABASE; matching
  MariaDB dump, private ACL user/SYSTEM, temporary credential file removed.
  Parent independently verified backup and exact helper SHA before second GO.
  Pretend passed (1 CREATE + 3 ALTER, no writes), baseline unchanged.
  Exact installed migration applied once 2026-11-23 21:46:25 America/Bogota:
  1 CREATE + 3 ALTER + one ledger INSERT, batch 27. Result 47 tables / 46 ledger
  rows; only new table `mobile_push_campaigns`, empty with 15 expected columns,
  indexes and nullable users FK ON DELETE SET NULL. No old fields changed.
  Before/after HMAC: original 46 table schemas/rows/indexes/FKs, 45 old ledger
  entries and 527 protected source files unchanged. Parent independently ran
  private `operator.php verify`: PASS, no DDL/DML/provider calls. Actual source
  readiness Push=true / Inbox=true; devices 0 / inbox 0 / trips 17. Effective
  cached dashboard points to this same Core DB. No live messages sent.
  Evidence: private before/after JSON, applied.json, postflight.json, readiness.json.
  Runtime boundary: exact-file minimal Dispatch Migrator, no normal provider
  boot/discovery; forward-only schema, never roll back/drop the audit table.
  Native RDD disabled/unmanaged. Engram mirror still unavailable/pending.
  Rollout receipt commit: `b1fc86e` (57 additions / 13 deletions).
- [x] CPA08 Connect App Inbox backend to canonical Core and the stable mobile
  message contract: authenticated admin composition, server-side audience,
  persisted per-customer delivery and authorized mobile reading/read status.
  Route: delegated exploration (4+ files), then bounded writer (2+ non-trivial
  files). Reuse existing models/schema/DTOs; no generic messages table, WhatsApp,
  Dispatch changes, push delivery or provider calls. Exact scope/checks refined
  from repository mapping before source edits.
  Mapping confirms existing `app_inbox_messages` and owned mobile list/detail/
  read endpoints; no Inbox migration or DTO changes needed. Publish atomically
  per Customer (including offline/accountless identities), with durable
  dashboard form-body idempotency, real audience counts and delivery history.
  Outcome: 5000-recipient atomic cap, 500 selected-customer cap, all/specific/
  upcoming/inactive + language; preview/search are read-only. Stored payload is
  exactly the existing nine-field DTO. Form intent uses a separate operation
  namespace in existing `mobile_idempotency`, hashes normalized validated form
  values and locks the receipt; same content replays, changes conflict.
  Evidence: guarded focused 31 tests / 517 assertions PASS; scoped Pint and
  php-l PASS (9 PHP files). Full suite first found three stale exact host-route
  lists (472 tests / 4742 assertions, 3 failures); updated the three expected
  Inbox routes without weakening assertions. Corrected focus 33/352 PASS,
  Pint/php-l another 3 files PASS. Final full suite 472/4765 PASS, 33.495 s.
  Contract check PASS: 51 operations, 97 schemas, 181 fixtures, 39 negative
  mutations; generated types reproducible (3827 lines), strict TS PASS.
  Runtime proof: isolated real admin publication through existing owned mobile
  list/detail/read endpoints, first-read stability, expiry, replay/conflict,
  multi-chunk failure rollback and original-row preservation; no HTTP calls.
  Rollback boundary: remove only new Inbox endpoints/services/read mapping/tests,
  keep existing schema and every stored message. No live publication attempted.
  MariaDB concurrency race testing not run; replay/rollback tested in SQLite,
  lock and unique-receipt structure retained. RDD disabled/unmanaged.
  Commit `07b615ffca275579547a998efffbb2f273daed67`: 593 additions / 10 deletions,
  cohesive backend plus behavior tests and recovery evidence; exceeds the
  planning heuristic to keep transaction/ownership checks with their behavior.
- [x] CPA09 Replace the App Inbox admin placeholder with the real composer and
  delivery history; document and verify the integrated flow. Route: delegated
  writer (2+ non-trivial files), reusing existing luxury dashboard components.
  Checks: authorization, ownership, segmentation, replay safety, mobile DTO
  compatibility, guarded PHPUnit, contract checks, dashboard types/build.
  No real customer messages will be sent as part of verification.
  Outcome: real composer, customer picker, four segments + language, manual
  audience calculation, optional HTTPS image/CTA/expiry, confirmation and
  paginated delivery/read/expired history. No preview image is fetched. Uses
  existing Los Angeles datetime conversion; ambiguous DST times rejected.
  Intent UUID survives failed validation/network retries; rotates after success.
  Node v22.22.3: final dashboard:typecheck PASS; Vite build PASS (2479 modules,
  5.11 s). Existing components/styles reused, no dependencies added. Full
  backend/contract results recorded under CPA08 also cover this integration.
  Runtime visual/browser and device smoke checks pending; no real publication
  or FCM call. Rollback UI boundary: new InboxMessages component, types and
  LiveDashboard branch plus docs/app-inbox.md; keep backend and persisted data.
  UI commit `ccd9cb5cd8e64b106370971c7556c3600b5ad269`: 783 additions / 5 deletions;
  composer, picker and history remain a coherent UI unit (681 readable JSX lines).
  Running local authored count: 1532 through the rollout receipt, before this
  final reference update; all commits remain local on the same linear branch.
  Runtime follow-up observed stale customer `bootstrap/cache/routes-v7.php`
  missing Inbox routes; invalidated only that generated file and verified absent.
  Current frontend manifest exists; no shared Redis/config/Dispatch cache flush.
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
  Local migration rollout completed under CPA07. Server Firebase configuration
  is present/enabled; native Firebase build/device registration and real FCM
  delivery remain unverified (0 registered devices at CPA07 postflight).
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
CPA01-CPA06 implementation completed historically; current user confirms Calendar
works. CPA07-CPA09 authorized 2026-11-23 and now completed. Push migration applied
and independently verified; Inbox backend and UI passed all applicable checks.
No recovery was attempted. Current state: 47 tables, 46 migration entries / batch
27; both module schema-readiness checks true. No business rows changed or sent.
Next: reload the dashboard, register a Firebase-enabled mobile device and conduct
an explicitly authorized end-device smoke test. Browser/device smoke and live
FCM permission/delivery remain pending; 0 device tokens are registered. Full
Dispatch suite not run (no safe isolated full runner); compatibility evidence
is preserved original Core rows/schema and 527 untouched Dispatch/Core sources.
Planning commit `dc4ab0021e37f782b31fb183ba3c9a15e2092312` (49 authored lines).
Current branch `codex/pricing-engine`, start `26d30318053535530a2ff8ee5300d9137a540a4b`;
Dispatch `codex/pricing-accepted-price-guard` at `7a8c05a`, keep sources unchanged.
TDD remains OFF (session inheritance above), guarded PHPUnit via
`C:/xampp/php/php.exe -d allow_url_fopen=0 -d disable_functions=curl_exec,curl_multi_exec,fsockopen,pfsockopen,stream_socket_client vendor/phpunit/phpunit/phpunit --configuration phpunit.xml --do-not-cache-result`.
RDD rechecked OFF/global, disabled/unmanaged. Engram tools unavailable; mirror
pending and non-blocking. Protect the user's unstaged `.env.example` edit
(SHA256 `A19498D2A432A6E29CE80A9AE08AA4A81EEE1A0EA21A3220D153EB51435DEEE0`).
Incremental forecast revised to ~1400-1600 authored lines, excluding private operator and
generated files. Delivery `auto-chain`, cached linear `stacked-to-main`;
local commits only, no remote push/PR/merge. Slice CPA07 (rollout), CPA08
(backend), CPA09 (UI + integration evidence). CPA08 reuses the already-installed
engagement schema and does not depend on the blocked push-table installation;
its code commit can precede the CPA07 rollout receipt while remaining linear.
Record actual commit boundaries and checks as each outcome is observed.
