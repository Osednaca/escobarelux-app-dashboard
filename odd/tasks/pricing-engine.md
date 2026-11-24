# Pricing engine — 2026-11-23

## Authorized outcome and architecture

Implement the attached pricing analysis in the existing customer Laravel API and
separate admin dashboard, sharing Core. The user selected preservation of an
accepted quote's price with the canonical Trip pending administrator confirmation.
Do not automatically confirm, charge, assign drivers, or add Moovs operations.
Deliver a precise prompt for the mobile agent; do not edit the mobile application.

Exploration: current branch point ad17ac0 (calendar/push/assistant delivered), real
Sanctum/customer identity, existing manual Trip requests and admin confirmation.
POST /quotes is currently unavailable. Existing catalogue groups opaque vehicle
option IDs by category string; no separate category model. Existing Google Places
autocomplete has no road routing/details service. Existing contract uses airport,
integer-cent money and data/meta envelopes. Preserve those public conventions.
Round trips retain two immutable legs and return schedule in one canonical request;
this does not duplicate Dispatch trips or implement two driver assignments.

## Constraints and verification

- No new database, bookings table, historical backfill, production prices, or
  destructive/general migration execution. Inspect schema definitions/usages and
  publish impact before the additive pricing migration. Core schema execution
  follows the existing Dispatch-owned migration policy. No real provider calls,
  secret inspection, remote execution, mobile/WhatsApp changes or unrelated work.
- Preserve pre-existing .env.example (SHA256
  A19498D2A432A6E29CE80A9AE08AA4A81EEE1A0EA21A3220D153EB51435DEEE0).
- TDD OFF, explicit prior session setting; ordinary functional checks required.
  RDD OFF/global, rechecked before implementation; no native review activation.
- Exact backend runner: `C:/xampp/php/php.exe -d allow_url_fopen=0 -d disable_functions=curl_exec,curl_multi_exec,fsockopen,pfsockopen,stream_socket_client vendor/phpunit/phpunit/phpunit --configuration phpunit.xml --do-not-cache-result`.
  Guarded memory-only SQL fixtures and mocked HTTP, never RefreshDatabase.
  Node 22: contract:check, dashboard:typecheck, build. No guessed live credentials.
- Engram tools unavailable: full mirror topic odd/pricing-engine/tasks pending,
  non-blocking; this local document is authoritative until mirroring is available.
- Delivery auto-chain with cached stacked-to-main dependency strategy: local
  Conventional work-unit commits on codex/pricing-engine; no push/PR/merge.
  Forecast 4,500–7,500 authored lines excluding generated contract/build artifacts.
  Around 400 lines per task is advisory, not a hard cap or code-golf requirement.
  Parent owns staging/commits/document updates; delegates own bounded source paths.

## Tasks and review slices

- [x] P01 Publish schema impact, additive Core pricing storage and configuration
  repository/validation. Delegated direct: mapping >4 files, writer >2 non-trivial
  files. Reuse category codes, constraints/serialization for active ZIP uniqueness,
  canonical bidirectional zone pairs, tiers, audit and revision. No live DDL.
- [x] P02 Deterministic integer pricing engine and adversarial tests. Delegated
  direct: engine/value objects/tests. Zone > tier > standard > minimum; hourly
  minimum rejection; independent round-trip legs; precise metre/mile rounding.
- [x] P03 Verified Google Places/Routes adapter. Delegated direct: named external
  uncertainty on real API fields, errors and retention terms, then bounded writer.
  Reuse existing integration/config, no secrets/provider traffic; mocked tests.
- [x] P04 Compatible mobile pricing contract, fixtures and generated declarations.
  Delegated direct: OpenAPI/docs/fixtures/types. Existing /quotes and money retained;
  additive round-trip/return schedule and quote acceptance on manual request.
- [x] P05 Owned persistent quotes and mobile API. Delegated direct: service/DTO/
  requests/controllers/tests. Resolve Google outside SQL locks, revalidate config,
  immutable snapshots, expiry/ownership, caps/rate limit/idempotency, safe failures.
- [x] P05b Bind human-readable booking addresses to verified Places. Delegated
  direct security correction within original trusted-geography scope. Add a
  server-resolve selection step and deterministic address equality before pricing;
  prevent cheap Place IDs paired with distant text. Existing manual flow unchanged.
- [x] P06 Consume quote atomically into the existing canonical Trip. Delegated
  direct: shared domain/HTTP/tests. Pending confirmation, immutable accepted price,
  one-time consumption, retry safety and request consistency. Keep manual flow.
- [x] P07 Administrative pricing CRUD and simulator backend. Delegated direct:
  protected controllers/FormRequests/services/tests, existing exact-admin session,
  audit and transactional validation. No prices hardcoded or provider calls in locks.
- [x] P08 Native admin Pricing screens. Delegated direct: multiple React pages/
  navigation/styles. Service types, category rates, distance tiers, ZIP zones,
  bidirectional rates and same-engine simulator, accessible validation/empty states.
- [x] P09 Full integration checks, deployment/config documentation and mobile
  implementation prompt. Delegated direct verification/docs, parent readback.
  Full guarded backend/contract/TS/build; focused browser if available; no live
  schema/provider test claims. Document real tariffs/Google enablement and pending
  deployment, exact API examples, affected screens and contract provenance.
- [x] P10 Apply only the reviewed pricing migration to the existing local Core.
  Route: delegated direct; migration/ledger/schema/configuration/backup inspection
  spans more than four files, and live operator work needs recoverable evidence.
  User explicitly authorized application on 2026-11-23 after source delivery.
  Checks: exact loopback target, installed/source hash, private consistent backup,
  all original row/schema fingerprints, exactly nine new tables/one ledger entry,
  only four services plus revision seeded, application readiness without providers.
  Tariff writes follow only after P10 preservation succeeds and P11's explicit
  general-range/zone-price authorization is recorded.
- [x] P11 Configure the explicitly accepted general SUV tier and ZIP-zone fare.
  Route: delegated direct operator using the existing catalogue/domain service.
  User steering accepts adding the rule despite the explained LAX-only limitation
  and requests LAX–Disneyland $190. Set general 0–10 miles fixed 7,900 cents and
  bidirectional 90045↔92802 fixed 19,000 cents for the sole published suv category.
  No invented fallback/hourly price; minimum zero preserves exact fixed fares.
  Checks: atomic audited writes, unchanged old data, live catalogue readback and
  pure-engine boundary/priority/reverse/unsupported cases, no real Maps booking.
- [x] P12 Diagnose the real Google failure with the existing server key.
  Route: delegated direct; mapping already inspected API/client/provider/logging
  across more than four files. User explicitly authorizes Places/Routes diagnostic
  requests with the configured Google key. Fixed Google origins only, public
  locations, bounded calls/timeouts, no customer bearer or Core writes/reservations.
  Capture safe stage/status/allowlisted reason only; never URLs, secrets, bodies,
  Place IDs, coordinates or addresses in diagnostics.
- [x] P13 Add safe correlated provider failure logging and verify it.
  Route: delegated direct writer; service/exception/diagnostic tests/docs span
  multiple non-trivial files. Keep public DTO/error behavior and prices unchanged.
  Tests prove warning context, correlation and secret/PII exclusion for provider,
  transport and malformed response failures. Mocked guarded PHPUnit, lint/Pint;
  full backend once stable if shared HTTP behavior warrants it. No mobile changes.

## Progress

All P01–P11 and the scoped P05b security correction are implemented and verified.
The existing local Core now has the additive pricing schema and the user-authorized
SUV fares. Other deployments, real Google routing/API readiness and compatible
physical mobile integration are separate from the observed local database rollout.
Rollback new host pricing features by work-unit commit; never drop shared data or
undo existing Dispatch/mobile identity/manual booking behavior.

### P03 observed boundary

Tracking commit: 07f1ad055004b2a3eb4eb210de8e7b02dd9452f9. Delegated writer verified
official Places New/Routes fields and content-retention restrictions before the
adapter. Reuses existing key/config and autocomplete response, fixed HTTPS origins,
timeouts, safe failures and request-only duplicate suppression. No real provider,
credentials or database access. Google-enriched content is ephemeral; persisted
quotes must retain commercial decisions/customer-submitted intent, not raw routes.
Guarded PricingGoogleMapsTest|PlacesAutocompleteTest PASS 28 tests/111 assertions,
4.667s/44MB; scoped Pint and PHP lint PASS four PHP files. One initial numeric
fixture type mismatch was corrected in the test. Rollback only these adapter,
autocomplete extraction, test and guide paths; existing autocomplete stays working.
No native RDD; TDD OFF; Engram mirror pending. Next P05 integrates owned quotes.

### P02 observed boundary

P03 commit 945f17d1c51d647c1426074fddd07a150b82e4ca (471 authored lines including
its evidence). Pure engine delegated writer: exact integer millimetre/mile ratio,
half-up cents per leg, zone/tier/standard/minimum precedence, minimum-hour rejection
and independent return legs. Internal decimal metre strings permit exact boundary
tests; Google input remains integer metres. No DB/HTTP boundary exists (N/A).
Guarded PricingEngineTest PASS 37 tests/159 assertions, 3.690s/34MB; PHP lint/Pint
PASS four paths. Full matrix includes airport without automatic surcharge,
ambiguous configuration, inactive/wrong-category rules, missing ZIP and overflow.
Source 576 additions; cohesive algorithm and adversarial tests kept together above
the advisory estimate, without minification. Rollback only engine/value/error/test
paths. Service/category activation is the caller's responsibility. P05 follows.

### P04 observed boundary

P02 commit e7a0304a0d8ab40043adcfa4130fc3169831ca76 (592 authored lines including
evidence). Delegated contract writer retains /quotes, data/meta envelopes, USD
integer cents, airport and opaque vehicle IDs. Version 1.2 adds return_leg,
round_trip, owned quote acceptance in manual requests and two authenticated
catalogues. Existing manual requests remain valid. Explicit change log names
affected screens and the full mobile-agent prompt, including the existing mobile
contract drift and manual-flow priority trap. HTTP/DB N/A for contract-only slice.
Node 22 contract checks PASS: 50 operations/96 schemas/177 fixtures, 37 negative
cases, reproducible 3,760-line declarations and strict TypeScript consumer checks.
YAML sequence indentation cleanup preserved parsed semantic identity and reduced
diff noise. Cohesive contract/fixtures/validators/types/docs exceed the advisory
estimate; no broken schema-only intermediate commit or code compression. Actual
endpoint conformance follows P05/P06. Rollback this 1.2 extension only, retaining
1.1 runtime behavior; no mobile application edits or remote publication.

### P01 additive schema boundary

P04 commit 07f4735fedce52467d98ca552cf2de2d84f709a7 (1,781 changed lines including
generated declarations/evidence). The delegated mapper inspected 57 Dispatch and
eight existing Core migration definitions/usages. Impact report was written and
read back before the new ninth definition. Nine additive pricing tables preserve
all existing Trip/user/customer structures. Only four service slugs and the revision
singleton initialize; no fares. Unique active ZIP and accepted Trip links enforce
exclusivity/consumption. Destructive down rejects before SQL. Exact source migration
remains unregistered and unexecuted on live Core; Dispatch owns reviewed rollout.
Offline targeted Core reinstall mirrored the new definition with scripts/plugins/
network disabled and no dependency/lock changes. Source-installed hash equality,
guarded PricingSchemaTest|PricingCatalogTest|CorePackageTest PASS 20/226,
2.571s/44MB, scoped six-file lint/Pint and whitespace PASS. This first slice is the
definition/impact/memory fixture/schema tests; configuration follows separately.
Rollback source only, never drop shared data. All DDL tests use constant memory.

### P01 configuration boundary

Schema slice d541f947ab4356a9ef098e7e0075d970615a54a1: 338 additions. Parent also
observed standalone guarded PricingSchemaTest PASS 5/41, 25.017s/34MB; runtime
startup was slow but no failure occurred. Delegated catalogue now serializes all
configuration writes through one revision lock and checks exact current admin,
existing category identity, decimal tier bounds, positive integer cents, active ZIP
ownership/activation and canonical bidirectional pairs. Atomic before/after audit
and revision accompany each accepted mutation. Read DTOs whitelist published
vehicle fields; unknown physical availability never promises automatic booking.
Combined focused 20/226 and lint/Pint evidence above covers this second unit.
Rollback catalogue/test only; preserve storage and prior manual domain. Next P07
exposes authenticated forms; P05 uses frozen revision/configuration snapshots.

### P04 retry-header refinement

P01 catalogue commit b4a2289ece529114af9efc4b81d8ea052a2444e5 (542 authored lines).
P05 identified that optional Idempotency-Key preserves old quote clients while
allowing completed retries before billable Google calls. Contract-only follow-up
documents this header and 409 response, adds retry/invalid-header examples and
regenerates declarations. Node 22 checks PASS 50 operations/96 schemas/178
fixtures, 38 negative cases, reproducible 3,764-line declarations and strict TS.
No runtime/source changes in this refinement. Rollback optional-header examples/
metadata only; requests without a key still create fresh owned quotes.

### P05 persistent-quote foundation

Retry contract commit b67e5a652fc772ce665c04288b639793264dd0a0 (91 authored lines).
Delegated quote writer implements owned immutable quotes, safe optional-key replay
before providers, per-customer limits, service/category validation, exact public
DTOs, revision and capacity revalidation under short SQL locks, and explicit
commercial snapshot allowlists. All provider mocks observe transaction depth zero.
Guarded PricingQuoteApiTest|PricingCatalogTest|PricingSchemaTest|MobileTripsTest|
ManualTripRequestTest PASS 42/547, 7.385s/50MB; lint ten PHP/Pint/whitespace PASS.
The original schema fixture was briefly overwritten by the quote fixture; restored
byte-for-byte and the new fixture renamed PricingQuoteSqlTestCase, then regression
checks passed. A mock override failure was corrected in test setup, not application.
No live schema/provider calls; new quote capability remains unavailable until rollout.
Rollback this host quote/route/helper/config/test delta, preserving manual behavior.

One scoped independent read-only assumption challenge found that verified Place IDs
alone do not bind the customer-provided text Dispatch uses operationally. P05 stays
open for P05b: resolve the selected place to canonical text, require matching text
when quoting, and adapt the simulator/mobile handoff. This is original validation
scope, not a new business rule. No native RDD or debate loop was started.

### P08a catalogue interface

P05 foundation commit 626545530d3980fffa420484d2f542f24ba09fbe (879 authored lines).
Delegated frontend writer provides five native administrative tariff forms, USD
string-to-cent serialization, ZIP paste/filtering, deactivation, errors, disabled
uninstalled state and live-only Pricing navigation in the existing design. This
slice deliberately excludes the simulator import; its route shows honest pending
copy until P08b. PHP routes connect in P07. No preview/sample data enters this UI.
Exact indexed frontend tree 73582c8b99fe1aee84368112727d8ba866acbe0f PASS strict
TypeScript/Vite, 2,476 modules/2.50s; snapshot excludes .env and untracked simulator
files and does not replace running assets. Seven source paths: 1,357 authored lines.
One honest catalogue/simulator slicing pass keeps readable forms/accessibility;
both slices exceed the advisory estimate without minification. Future PRs require
review-slice/exception decisions under the retained chain policy; none created here.
Rollback only new catalogue page/components/shared nav/style delta. Browser and
simulator checks remain pending; no live configuration writes by this unit.

### P08b same-engine simulator

Catalogue UI commit a2c77814af952590dad160af6be06ef9f791ad6c (1,374 authored lines
including receipts). The delegated simulator uses verified address resolution,
hourly minimums, independent return inputs and structured ephemeral calculation
details from the same server engine. Edits/cancellation/programmatic changes guard
against stale address and simulation responses. Final source PASS strict TS/Vite,
2,478 modules/7.45s; 19 focused serialization/DST/error checks also passed before
the verified-selection refinement. No production prices or sample domain data.
The final page was restored byte-identical after the catalogue slice (SHA256
EBF0346B2457A36E1FBD45DB881073E7C0CCB9C3FA86812AC781C5F2967736E3).
Rollback only simulator/selector and its dispatcher delta. P08 remains open for
assembled browser evidence; no redundant build of this unchanged source snapshot.

### P05b verified-selection contract

Simulator UI commit 345c3718f79d72b6f122e00887f6d3f4f612d682 (802 authored lines
including evidence). The 1.2 contract now adds authenticated GET /places/resolve,
using the existing Location response shape. Selection resolves canonical text,
then quoting binds text/Place ID before routing; manual free-text requests remain
unchanged. Change log and mobile prompt explicitly name the extra selection step.
Node 22 contract checks PASS: 51 operations/97 schemas/181 fixtures, 39 negative
cases, reproducible 3,827-line declarations and strict TS. No extra API provider,
token field or new credential. HTTP implementation verification follows below.

### P05b observed trusted-address implementation

Contract refinement 666891dd60af45961039ab96538379bf32101a13 (267 changed lines,
including generated declarations/evidence). Server-resolved selections bind every
pickup/dropoff/return address before any Routes call, including optional hourly
dropoff. Deterministic case/whitespace normalization accepts no fuzzy aliases.
The explicit resolve selection step handles legitimate POI-label differences.
Untrusted echoed coordinates normalize to null in stored request/public quote and
acceptance fingerprint, preventing durable provider-coordinate storage. No raw
Google geography enters commercial snapshots. Existing unpriced requests retain
their previous validation and operation.
Guarded P05b/P07/Core focused checks PASS 31 tests/573 assertions, 5.979s/54MB;
all eight affected PHP lint/Pint and whitespace PASS. Six address-mismatch cases,
auth/resolve/rate/provider failures and coordinate-erasure proofs passed. A broader
old test still treats quote_id as unknown; its intentional P06 update remains with
that unit, not a hidden application regression. Rollback resolver/binding delta
only, disabling new quote rollout rather than reopening an unverified address path.

### P07 observed administration HTTP boundary

Trusted-address implementation e428794e961c1992a931b0e2e12ad03063dd0686 (269 authored
lines). Existing exact-admin session/CSRF gates protect all six Pricing sections,
JSON create/update/deactivate, autocomplete, canonical resolve and same-engine
simulator. Missing schema renders unavailable and disables forms. No simulator
quote/Trip/payment is persisted; transient calculation detail stays administrator-only.
Current role is rechecked and every mutation goes through revision/audit validation.
Initial focused admin/Core/session/manual tests PASS 24/462, 10.033s/52MB; final
resolver/binding/admin/Core selection PASS 31/573 above. Scoped PHP lint/Pint,
whitespace and guide readback passed. Fixture-ID/version-header/method-expectation
diagnostics were corrected in tests, preserving security assertions. CorePackage
route inventory explicitly adds the new routes, without weakening lazy boot checks.
Rollback new pricing routes/controller/request/tests/guide and related route-list
delta; existing admin/manual/Dispatch functionality stays separate. P09 browser
and final assembled checks remain pending; no live provider or schema execution.

### P06 administrative review context

Administration HTTP commit bf13dd5cbfd07f00b6bd9579a3d7086bbedffbb9 (509 authored
lines). Later focused address/admin/Core/manual regression PASS 37/667,
10.875s/54MB after the quote_id test intentionally ceased treating that new field
as unknown. Delegated return-context writer exposes only accepted quote ID/amount/
currency and return itinerary in the internal admin projection. Legacy/malformed
metadata remains null; rule, actor and private provider details are excluded.
The detail view labels held price, removes manual repricing for accepted offers,
and shows return route/Los Angeles schedule before the existing confirm action.
One canonical reservation still carries two requested legs, not two driver jobs.
Focused admin/manual/read/HTTP tests PASS 30/423, 5.561s/50MB; lint/Pint PASS two
PHP; strict TS/Vite PASS 2,478 modules/7.28s; whitespace PASS. Four-path source
unit is 242 authored lines. Rollback admin projection/view/test delta only; the
server-side immutable-price guard remains the authority. P06 domain closure next.

### P06 observed canonical acceptance and shared price guard

Admin review context commit d25a3d80e88cd15f331e19a6788ae9bdfe9282e1 (258 authored
lines). Delegated domain writer consumes an owned, unexpired, unused stored quote
under the existing idempotent transaction. Exact normalized intent, stored amount
and snapshots create one canonical pending_confirmation Trip; rollback includes
Trip, sequence and quote consumption. No Google, charge, assignment or Calendar
call occurs during acceptance. Rate updates never change the accepted offer.
Existing manual requests remain pending_quote; unknown-field tests now recognize
quote_id intentionally while retaining price/side-effect tampering assertions.
Shared Core guard prevents repricing, marker stripping and confirmation after
tampering. Its legacy path performs no quote SQL. Dispatch integration validates
raw proposed values before Eloquent decimal casts/dirty comparison via saving;
finite legacy float values are string-validated then converted to integer cents,
never rounded in float. Fractional cents/nonfinite/scientific values fail closed.
Backend final focused acceptance/manual/admin/Calendar/Core checks PASS 31/547,
7.727s/54MB; Dispatch focused accepted-price/manual guards PASS 17/127,
4.850s/62MB. PHP lint/Pint/whitespace PASS. Both hosts' offline Core mirrors match
source guard/manual files; no locks/dependencies changed. Preexisting Dispatch
autoload/duplicate-class Composer warnings remain, not silently fixed. No live DDL,
provider or credentials. Rollback new acceptance paths/model hook, preserving stored
quote/Trip evidence and never reopening prices on already accepted reservations.

P09 first full runtime check exposed a stale test assertion of 48 instead of 51
operations; coverage update must include all new routes. Browser found a real
round-trip mobile overflow (514 vs 390), assigned a bounded responsive fix. These
remain open in P09/P08, without claiming final assembled verification yet.

### P09 runtime coverage correction

Acceptance/Core commit f7a683d82965302b1afcf54d0c4d3c202c438aa3 (524 authored lines).
Dispatch guard commit 7a8c05ab75192c7f6bcd192cbd2669f1f2c76792, two exact paths/
188 additions on codex/pricing-accepted-price-guard from c328f3c. The new focused
test required exact-path forced staging because Dispatch ignores new app/test
paths globally; no exclusion setting or unrelated file was changed.
First full backend: 441 tests/4,251 assertions, 45.711s/70MB, four failing test
expectations. Two old web/CLI inventories and the API operation count were stale;
the fourth searched the entire response for '700' and matched a random correlation
UUID. Replace it with structural absence checks for internal pricing fields,
retaining exact public DTO checks. Focused guards/quote/foundation PASS 49/441,
7.408s/54MB; lint/Pint three files PASS. Coverage now installs pricing only in
memory and covers all 51 operations/96 real HTTP responses; focused PASS 1/176.
New catalogues return 200 in that fixture; resolver unavailable-without-key and
positive mocked resolver behavior are separately proven. Final full rerun pending.

Full Dispatch suite explicitly SKIPPED: its available full runner loads ambient
environment and lacks pre-boot connector/HTTP isolation; the historical safe
bootstrap is missing. Do not attribute old five failures to this current branch.
The guarded focused 17/127 above passed with empty environment, verified memory
SQLite and blocked transports. No broader suite was allowed to reach Core.
The initial mobile geometry sample (514/390) has not reproduced without any source
change; a settled rerun measured 390/390 with no overflow elements. Verify fonts
ready/two frames at 390 and 360 before closure; do not invent a CSS fix or hide
content. Source remains unchanged while the verifier finishes those measurements.

### P09 final delivery — 2026-11-23

Verification correction commit 34588cbfd4cb97890b630e1d83e61f5b8f42865b (50 authored
lines). Final full guarded backend suite PASS 441 tests/4,441 assertions,
43.588s/70MB, zero failures/errors/skips. Actual HTTP contract conformance PASS
51 operations/96 captured responses. Final contract PASS 51 operations/97 schemas/
181 fixtures, 39 rejected negative cases, reproducible 3,827-line declarations and
strict consumers. Final dashboard TS/Vite PASS 2,478 modules/7.28s. No redundant
broad rerun after documentation-only receipts.

Isolated normal-admin browser passed all six Pricing sections, create/update/
deactivate flows, overlap errors, ZIP normalization/exclusivity, bidirectional zone
pricing, hourly and independent round-trip simulation, canonical selection, stale
result reset, held-price/return review and logout/access revocation. Synthetic
amounts are tests only. The initial immediate-resize 514-wide sample did not recur:
fonts-ready/two-frame computed round-trip layouts passed 390/390 and 360/360 with
no overflowing elements and no CSS/source change. Parent inspected desktop,
360-wide simulator and held-price/return dialog screenshots; visual checks PASS.
Browser journal: 106 requests (94x200, 11 redirects, one intentional overlap422),
46 explicitly mocked Google calls, zero other DB connections/external browser
requests. All SQL used anonymous SQLite memory/private synthetic state. QA server
23852/PID4732 stopped and contexts closed; user server 8912 untouched.

Dispatch remains 17/127 focused PASS; its broad suite was not executed for the
isolation reasons above. No actual Core schema/DML, real Google credentials/API
operation, production concurrency/load/MySQL, physical mobile build or remote
deployment is claimed. Moovs and Stripe operations remain absent. Existing user
.env.example hash remains A19498D2A432A6E29CE80A9AE08AA4A81EEE1A0EA21A3220D153EB51435DEEE0;
Dispatch workspace is clean after its exact two-path commit. No dependency/lock
changes, mobile/WhatsApp edits, push, PR or merge. Engram tools still unavailable;
full mirror odd/pricing-engine/tasks remains pending/non-blocking. TDD OFF/session
and RDD OFF/global unchanged.

README/module guide/address-binding receipts complete the source delivery. Guide
includes architecture, configuration, exact operator-only migration preconditions/
commands, real-fare setup, API examples, environment keys, rollout limits and a
complete file inventory (71 authored customer paths, generated declarations aside,
two Dispatch paths). All 26 relative links, physical inventory, text readback,
control-character and whitespace checks PASS. Full mobile implementation prompt
is docs/mobile-pricing-handoff.md; app integration is intentionally left to its agent.
Before this documentation unit, 16 customer work units total 8,598 authored lines
plus 229 generated type changes; Dispatch adds 188. Cached stacked-to-main local
delivery remains active beyond forecast, with readable cohesive slices and future
PR-size policy retained. Documentation closure identity is reported on completion.
Next: apply the reviewed exact Core migration through Dispatch, configure real
tariffs/Google APIs, then implement the mobile prompt and verify in its build.

### P10 authorized local schema application — 2026-11-23

Source closure ff4e2be72da7f73a0bfcd7208df9b8f1115d804a. User now explicitly requests
the additive migration and a $79 offer within 10 miles of LAX. This authorizes
the existing local Core connection at 127.0.0.1:3306 / escobarelux-drivers using
selected existing Dispatch database configuration in memory. No remote destination,
ambient session, new database, history-wide migration, unrelated DML, application
provider boot, API-key inspection or external provider calls are authorized.

Delegated read-only preflight PASS: MariaDB 10.4.32, all 37 existing tables InnoDB;
existing ledger 44 rows / maximum batch 25. All nine new table names absent and
pricing migration unlogged. Required users/customers/trips keys match. Counts
users 3 / customers 1 / Trips 16 / settings 0 / published options 2, with one admin
and one published category suv. Source and both installed migration definitions
share SHA256 45B89966ACF41D75CA633F2070125299D9DE315FEE66B04A36349272E5974D09.
Version-matching local MySQL client/dump tools are available. No live writes yet.

Before DDL, preserve a consistent private backup and HMAC fingerprints outside
Git. Apply only the exact installed file via minimal Dispatch-side Migrator,
avoiding provider boot/default commands. MySQL DDL is nontransactional: on partial
failure stop and preserve evidence; never drop/replay/rollback blindly. Expected
postflight: original 37 tables/rows/old ledger unchanged, exactly nine additions,
one new pricing ledger row in batch 26, four service rows and revision singleton.

Read-only tariff mapping found an important limitation: current distance tiers
apply globally per category; ZIP-pair zone prices have no distance cap. A general
0–10/$79 tier would affect non-LAX routes, and nearby ZIPs cannot guarantee ten
road miles. Do not create that misleading configuration. After completing the
independent migration, resolve whether LAX pricing covers departures only or both
directions and seek authorization for the scoped-tier extension if required.
ZIP zones represent postal areas, not individual airport terminals.

TDD OFF/session and RDD OFF/global rechecked. Engram discovery still unavailable;
full mirror odd/pricing-engine/tasks pending/non-blocking. Existing feature branch,
stacked local work-unit delivery and pre-existing .env.example hash remain intact.
Forecast 80–180 documentation lines plus private non-Git operator evidence; no new
source migration or production fare is written in this task's current scope.

### P11 accepted tariff steering — 2026-11-23

User says to add the rule despite the explained general-range limitation and also
add LAX–Disneyland $190. Proceed with the existing engine, not an unrequested
scoped-tier extension: one general SUV interval including 0–10 road miles at $79,
and one bidirectional ZIP-zone fare at $190 per leg. The agent explicitly restated
this scope to the user. Outside these rules, per-mile/hourly pricing remains
unconfigured; do not invent values or raise the fixed amount with a minimum.

Use the existing catalogue service under one outer transaction, with its existing
admin authorization/revision/audit and constraints. The sole existing admin is the
authorized operator actor; no login, password or remember token is used/changed.
Expected new configuration: one category rate, one tier, two zones/two memberships,
one zone rate, five audit entries/revision 5. No service/status/customer/Trip change.

Official venue sources verify the ZIP choices, rather than an invented road-radius
approximation: https://www.flylax.com/lax-frequently-asked-questions-faq (90045) and
https://plandisney.disney.go.com/question/address-disney-land-please-618972/ (92802).
These are postal-area rules, not exact terminal/park geofences. Verify 0/5/10 miles
at $79, just above 10 unavailable absent a zone match, LAX↔Disneyland at $190 in
both directions, and round trip at $380 when both legs match. No live Google call,
test reservation, charge, new source migration or unrelated configuration change.

### P10 verified backup boundary

Private consistent backup completed with matching MariaDB 10.4.32 client, exit 0:
C:/Users/Oscar Navas/AppData/Local/Temp/escobarelux-pricing-migration-20261123-e4838707dc344946be615d2dc529513e/escobarelux-drivers-before-pricing.sql
88,405 bytes; SHA256 9383de843108a2a66a488ba0f4f5d489da95cd86e96a63e6931bfb13d68a265a.
Header/footer, 37 table definitions and all nonempty table inserts verified; no
CREATE DATABASE or DROP TABLE. Temporary credential defaults removed. Directory
ACL is exactly current user/SYSTEM. Private before.json and 32-byte HMAC key cover
all original rows/schema/indexes/FKs/ledger and 87 protected source files.
Read-only comparison before/after backup PASS; no DB drift or source changes.
Parent independently verified physical size/hash/completion/no destructive SQL and
source/Dispatch-installed definition hashes. No DDL or tariff write at this boundary.

### P10 observed application and independent postflight

Applied exactly once through the Dispatch-installed definition using a minimal
Container/ConnectionResolver/Migrator and a SQL allowlist. No Dispatch providers,
default migration history, drop/down or external HTTP ran. Postflight PASS: all
37 original table rows/schema/indexes/FKs, 44 old ledger rows and 87 protected source
files unchanged. Exactly nine tables added (46 total), one new pricing ledger row
in batch 26 (45 total), seven new FKs, four services and revision singleton 0.
All configuration/quote/audit tables remain empty. Users 3 / customers 1 / Trips 16 /
settings 0 unchanged. Actual PricingReadiness installed=true; read-only catalogue
returns four services/two published options, 17 SELECTs/zero provider calls.
Parent independently reran private operator.php verify and observed all of these
results at 2026-11-24T01:30:11Z (2026-11-23 in Bogota). Backup remains intact;
applied.json/postflight.json/after.json/readiness.json are private operator evidence.
Private helper syntax/name diagnostics were corrected before any DDL; there was
no partial database application, retry, rollback or restore. Source PHP is unchanged,
so no redundant full test suite. P11 configuration starts only after this boundary.

### P11 observed tariff activation and independent verification

P10 closure commit 80bd782248194f839dde4143371b7aee0a69d12f; authorization/backup
receipt a3ca63e84ed1915546be0d9daff49751effa0d34, initial P10 tracking
717fdd640625d029f418e467d4dcda462cbce405. Applied the five catalogue saves in one
outer transaction using the sole existing admin as the requested operator actor.
No login/password/token, account or unrelated settings changed.

Actual configuration: active suv/USD rate, minimum trip 0, no standard-mile/hourly
rate; fixed general interval 0–10 miles at 7,900 cents; active LAX ZIP 90045 and
Disneyland ZIP 92802; canonical bidirectional zone fare 19,000 cents. Exactly one
rate/one tier/two zones/two ZIP memberships/one zone rate, audit count 5/revision 5.
All four service definitions unchanged; quotes remain 0 and ledger stays 45/batch26.

Private verification PASS: all 37 original table rows/schema and old ledger rows,
all 46 table structures and 87 protected sources unchanged. Parent independently
executed read-only operator.php verify-config at 2026-11-24T01:34:22Z. Actual
catalogue through the pure engine yields $79 at 0/5/10 miles (including non-LAX),
$190 for LAX–Disneyland at short/long distances and reverse, and $380 when both
round-trip legs match. Just above ten miles without a zone match and Hourly return
controlled unavailability rather than fabricated fares. Zone pricing takes priority.
Ten catalogue SELECTs, zero provider calls or test Trips/quotes created. No source
PHP/DTO/build/dependency change, so prior 441-test/type/build evidence is retained
without unnecessary repetition. Private before-config.json/after-config.json and
configuration-verification.json were read back; backup remains intact. Temporary
backup/evidence should be retained in the operator's durable backup storage.

P10/P11 are complete. Update the module guide's local-rollout facts and commit this
documentation-only work unit. Existing .env.example remains unchanged; Engram full
mirror pending/non-blocking, RDD OFF/global, no push/PR/merge. Next operator use is
refreshing Pricing to see the real saved rules; live provider/mobile integration is
not claimed by the data-only checks.

### P12/P13 authorized Google diagnosis and logging — 2026-11-23

User reports LAX/Disneyland review unavailable and an empty Laravel log. Read-only
mapping found the actual file is storage/logs/customer-platform.log; API reporting
is suppressed and GoogleMapsService collapses HTTP/transport/shape failures without
diagnostics. Current mobile maps pricing_unavailable and integration_unavailable
to the exact screenshot wording; a missing-price 422 has different wording.
Parent local public configuration GET returned 200, contract 1.2.0, quotes/manual
requests enabled and payments disabled. This proves local readiness, not Google
API enablement or that the installed APK reaches this exact origin.

User explicitly answered yes to testing Places/Routes with the existing configured
GOOGLE_API_KEY and adding safe failure logging. Authorization is limited to
https://places.googleapis.com/v1/places:autocomplete, Places Details at the same
origin, and https://routes.googleapis.com/directions/v2:computeRoutes. Credentials
stay in memory/headers, never command arguments or output. Do not inspect/reuse
customer tokens, browser sessions, remote shells, Google Cloud console sessions,
other services, billing/key restrictions or settings. Changing Cloud settings is
outside this authorization; report an actionable verified prerequisite if needed.

Only public route selections reproduce the supplied ZIP-area scenario. No quote,
Trip, payment, customer or tariff is created/changed. Named external uncertainty is
the actual Google HTTP/status/reason; do not guess SERVICE_DISABLED before a probe.
Safe diagnostic context: correlation_id, known operation/stage, error category,
HTTP status and explicit allowlisted Google status/reason. Never provider messages,
request/response bodies/headers/URLs, addresses/coordinates/ZIP/Place IDs or SQL.

Continue codex/pricing-engine with cached linear work units, no push/PR/merge.
TDD OFF/session, RDD OFF/global rechecked; Engram unavailable/pending/non-blocking.
Preexisting .env.example remains protected at A19498D2A432A6E29CE80A9AE08AA4A81EEE1A0EA21A3220D153EB51435DEEE0.
Forecast 300–600 authored lines in two logical boundaries (safe logging with tests,
then verified live diagnosis/operator documentation), no speculative API redesign.

### P12 observed live provider diagnosis

Tracking authorization fdc89c3102fff983139b4abbf69e952916abe08c. Delegated operator
made exactly five fixed-origin Google requests using the effective cached key in
headers/memory: both public postal selections passed autocomplete and Details
(HTTP 200), US validation and ZIP presence. The same source DRIVE Compute Routes
request/field mask failed with HTTP 403, Google status PERMISSION_DENIED and actual
ErrorInfo reason ACCESS_DENIED. Stopped at the first failure. No customer tokens,
Core connection, quote, Trip, payment, helper/evidence file or persisted geography.
Raw response/locations/key remained transient and were not printed or logged.

The confirmed blocker is Routes authorization. Generic ACCESS_DENIED does not prove
SERVICE_DISABLED, API-key restriction or billing specifically. Official operator
prerequisites: https://developers.google.com/maps/documentation/routes/get-api-key
and https://developers.google.com/maps/documentation/routes/handle-errors . Verify
Routes enabled on the key's project, allowed in that key's API restrictions and
project billing as applicable; preserve existing Places permissions. No console,
key, billing or remote project setting was inspected/changed by this task.

Additional local metadata checks PASS: actual cached logger single/warning uses
storage/logs/customer-platform.log; cached route actions point to current quote/
resolve controllers. Parent compared only boolean equality of cached/environment
Google key sources: both present and matching, without exposing either. No stale
key/route-cache fix was needed. P13 will add safe exact-once correlated warnings
for this confirmed provider failure while preserving the public API contract.

### P13 observed safe logging and verification

Live-diagnosis receipt ee2c880215be3714a18dd91e5355a3955e3809bf. Delegated writer
adds google_maps.failure warning with exactly six bounded fields: correlation_id,
operation, category, http_status, provider_status and provider_reason. The actual
ACCESS_DENIED reason is allowlisted; unknown values become UNKNOWN. Only typed
google.rpc.ErrorInfo and literal safe codes are accepted; arbitrary domains,
messages, headers, bodies, IDs, addresses, keys and exception objects are excluded.
Sensitive parameters and safe exception serialization remove raw arguments/previous
HTTP causes. Each failure logs once, successes do not log, and a failed log sink
cannot mask the safe public exception. Public DTO/status/retry/timeout and pricing
behavior are unchanged; no Core/mobile/Dispatch/config/cache/dependency changes.

Guarded focused GoogleMapsDiagnosticsTest|PricingGoogleMapsTest|PlacesAutocompleteTest
PASS 50 tests/249 assertions, 3.899s/48MB; lint/Pint four PHP and whitespace PASS.
Initial test-helper call() name conflicted with the Laravel TestCase method; renamed
before executing tests. No product failure. Final full guarded backend PASS 463
tests/4,579 assertions, 61.030s/72MB, zero failures/errors/skips. Contract/frontend
artifacts did not change; no redundant Node/build/contract rerun. No further real
Google calls beyond the five authorized P12 requests and no database operations.

P12/P13 implementation is complete. Runtime failure remains externally blocked by
Google's 403 until the project's Routes access is authorized; enabling APIs,
changing key restrictions/billing or using a Cloud Console session was not part
of the granted scope and was not performed. The operator guide names the exact
log file and official enablement/key-restriction prerequisites, without asserting
which setting caused generic ACCESS_DENIED. User may retry after correcting access.
Engram mirror remains pending/non-blocking; TDD OFF/session, RDD OFF/global and
cached linear local commits retained. Protect preexisting .env.example. No push,
PR, merge, reservation, payment or Google Cloud settings change.
