# Mobile API runtime

## Objective and authorization
User explicitly requests implementation of all45 routes in the existing mobile
v1 contract after live configuration/catalog404 prevented login/registration.
Use the existing Core MySQL, canonical customers and trips; never another booking
domain or production fixtures. Local backend implementation and the necessary
bounded Dispatch customer-role exclusion are in scope. Remote execution/provider
credentials and live provider mutations are not authorized.

## Evidence and decisions
All45 operations exist only in openapi.yaml/docs/mobile-api.md. Current tunnel
reaches dashboard port8912. Core customers.user_id references shared users;
users.role is a string. Explicit customer role preserves this existing identity
relationship; Dispatch login must restrict staff roles. Never link unverified
contacts or convert staff accounts. Moovs has no verified operations; provider
dependent routes must return documented integration_unavailable until configured.
Existing .env.example modification belongs to the user; preserve it.

## Workflow and verification
Delegated direct: mapping needs4+files; each writer owns multiple related files.
TDDoff and RDDdisabled/unmanaged inherited from odd/tasks/customer-platform.md.
Ordinary tests use the existing guarded PHPUnit command from docs/backend-runtime.md,
in-memory SQLite only; no RefreshDatabase or live DB tests. Contract checks and
Pint plus full guarded suite at integration. Engram tools unavailable; full mirror
odd/mobile-api-runtime/tasks pending. Local tracking is authoritative for recovery.
Strategy ask-on-risk with already accepted stacked-to-main chain; local work-unit
commits after checks, no push/PR. Forecast3000-6000 authored lines excluding generated
files, advisory only. Preserve coherent units; final PR slicing is pendingpublication.

## Tasks
- [x] API01 Auth/common: documented envelopes, errors, config, validation, bearer
  authentication, registration/login/me/logout/profile; safe shared customer
  identity, additive schema and isolated featuretests. Route delegated writer.
- [x] API02 Engagement: persisted catalog/products/holdings/loyalty/referrals,
  inbox/devices/popups with ownership, pagination and idempotency; documented
  responses, no invented products/rewards. Route delegated writer.
- [x] API03 Trips/integrations: customer-scoped canonical trip list/detail/status,
  all quote/payment/reservation/cancellation/purchase routes with real local
  persistence where supported and truthful provider capability gates. Route
  delegated writer. No invented provider API/prices or successful fake bookings.
- [x] API04 Dispatch compatibility: exact admin/driver login and protected staff
  surfaces reject customer role. Minimal focused isolated tests. Route delegated.
- [x] API05 Integration/delivery: all45routes registered, contract-shaped HTTP
  tests including auth/ownership, full relevantchecks, operational guide and
  pendingprovider/schema rollout dependencies. Verify currenttunnel publicGETs.
  Local schema application only after inspected additive definitions and target
  is confirmed local existingCore; never create/reset/drop a database.

## Progress
API01/02/03 implementation and isolated checks running. API05 conformance/docs
delegated to the completed mapping/Dispatch worker. API04 passed14HTTPtests/
73assertions plus scoped Pint/whitespace; commit
f6572c72e5a4f6d3392f29e4021c69aeb1265224 in Dispatch branch
codex/mobile-customer-isolation (196additions/2deletions across5files).
Full legacy Dispatch suite not run: historical temporary safetybootstrap absent;
new tests use emptyenv/constant memorydatabase with transportsdisabled.
No liveDB/provider calls or schema deployment. Parent owns this task document.
API03 committed e1306435567be2175fd7558499895f87a5ee1b3e (7files554additions).
15routes registered; guarded8tests125assertions/Pint passed. Legacy reservation
confirmation stays unknown absent durable proof; accepted driver assignments
serialized from canonical records. Provider writes validated then503; operation
reads404 while no corresponding resources can be issued. This is route coverage,
not operational Moovs/Stripe/booking capability. Catalog starts empty.
API02 committed944d762 (10files1433additions,669generated/764authored).
Guarded8tests107assertions and scoped Pintpassed. Loyaltybalance derives from
ledger; unconfiguredpolicy/referrals remain503. DTOpublication validated; no
synthetic products/content seeded. Root activated only dashboard route/config
caches with artisan route:clear and config:clear; actual route:list now45.
Public tunnel GETconfiguration now200 and contract-shaped, authflagfalse until
additive schema applied. Previous404cause resolved at routinglayer.
API01 committedc67552e (27files889additions3deletions;65generatedlocklines).
Guarded7tests89assertions/Pint24PHPfiles/Composer validationpassed. Tokens hashed,
collision-safe sharedcustomer registration, auth/profile/logout implemented.
API02 followupc1cec94 (3files24additions1deletion) preserves opaque device tokens
and empty contract-valid app_version; final9tests115assertions/Pintpassed.
API05 actualHTTP82responseAJV conformance and45routeinventory/37protected401 pass;
npmcontractcheck passes45ops86schemas155fixtures27negativecases andtypegeneration.
Fullguarded backend regression nowrunning. Final schema000002commentonlyupdate
requires freshCoremirrorhash beforechecks/deployment.
Localrollout explicitlyauthorized afterparent inspected3newdefinitions (14new
tablesonly). Read-onlypreflight observedlocal127.0.0.1:3306 existingCore database,
23InnoDBtables/users2/Trips15/customers0, ledger40 batch23; newtablesallabsent.
Delegate will freshprivatebackup then exactDispatchinstalled3filemigrator with
ledgerpreserved; verifyoldschema/rowdigests and14emptynewtables. No default
historyreplay/createDatabase/fresh/drop/down, stoponDDLfailure. Followupauth
acceptance planned viaactualHTTPkernel andrealCoreSQL insideouterrollbacktransaction,
unique syntheticaccount with no persistedtestdata or credentialoutput.
## Final observed acceptance (2026-10-23)
- API05 commit9ee93df85cf9f1929ea384599d1b4544f84b8312:10files337additions18deletions.
  Finalguardedfullbackend suite290tests2631assertionsPASS, zeroerrors/failures/skips,
  19.215s. Runtimeconformance45operations82actualHTTPresponsesPASS, including37
  protectedunauthenticated401checks. npmcontractcheck/Pint/whitespacePASS.
  Historical no-route expectations and temporary concurrent authoring failures
  were corrected before this final run; published DTOs remain unchanged.
- Dispatch rollout commit24f29ed1221caa6408c5dc1bc227b7b895d862ed:5files392additions.
  Source/installedmigrationhashes match. PHPsyntax/Pint/whitespace/transportguard
  refusal checks pass. Exactly3newmigrations batch24, tables23to37, ledger40to43.
  Alloriginalschemas/rowcounts/digests unchanged;14newtables initiallyempty.
  Fresh private backup69615bytes SHA256
  eef7d4c8dce6f1f94c2738c3af41d65621300071915f6e6688f6598ad02ac5ce.
  Temporarycredentialfile removed. Privateevidence directory:
  C:/Users/Oscar Navas/AppData/Local/EscobareLux/migration-evidence/
  mobile-api-20261023-5c8d3f4c31774afd87a9b139c6b1f71f.
  Parent read before/after summary and backup proof independently.
- Actual localCoreMySQL acceptance through LaravelHTTPkernel passed register201,
  login/me/profile200, logout204, revokedtoken401 and othersession200. Sameaccount/
  customer, explicitcustomerrole and unverifiedcontact flags verified. OuterSQL
  transaction rolledback; users/customers/mobile_access_tokens/mobile_devices
  counts unchanged, syntheticidentity absent. Auto-increment gaps may remain;
  identifiers were not reset. Sanitized evidence read byparent:
  C:/Users/Oscar Navas/AppData/Local/Temp/escobarelux-mobile-auth-acceptance/evidence.json.
- Public currenttunnel GETconfiguration200 with email_password_auth=true,
  GETauth/me withouttoken401, POSTlogin with generated nonexistentidentity401
  invalid_credentials, POSTregister emptybody422 validation_failed. No public
  syntheticaccount persisted. Correlationheader andJSON envelopes present.
- Functional source/route deployment complete within documented capabilities.
  Providerpricing/Stripe/Moovs/social/contactdelivery/FCMsend remain unavailable;
  no realcharges/reservations/providerverification claimed. Catalogs empty until
  real publication; ledger/referralpolicy andcompletionproducers remain pending.
  PhysicalAndroid interaction andMySQLconcurrency/load untested; fulllegacyDispatch
  suite skipped for absenthistorical safetybootstrap, focused14/73 passed.
- Sourcecommits form local dependent units only, no PR/push/remote deployment.
  Existing user .env.example change preserved. Engram unavailable/fullmirror
  pending; RDDdisabled/unmanaged unchanged. Next: user tests existingAPK login;
  supply verifiedproviderconfiguration/realcatalog for remaining workflows.

## API06 Real vehicle catalog (2026-10-23)
- User authorizes loading actual system vehicles into the mobile catalog to test
  booking. Delegated mapping/preparation examined4+files plus guardedlocalCore.
- Existing suvs has exactly2rows: ids1/2 named SUV1/SUV2, photosnull. Onlyname,
  plate and photo_path metadata exist; no capacities/category/status/availability.
  Mobilecatalog currentlyempty. Never publish plates or infer capacity/pricing.
- [x] API06 Delegatedwriter: idempotent transactional import from canonical suvs
  with deterministic opaqueIDs, exactnames, SUVcategory, nullableunknownfields,
  publishedtrue and availablefalse absent authoritativeavailability. Preserve
  operator-enriched existingrows; no destructive source/catalog synchronization.
  Add explicitlocalguardedcommand with dryrun/publication modes, focused memory
  tests and docs; run authorizedpublication on existinglocalCore thenverify
  authenticated API responses without persistenttestaccounts.
- This is catalogpublication only. Existing quotes/reservations capabilities stay
  disabled; no pricing/providerclaims, newdatabase/schema or APKrebuild. App can
  render catalogcards but full booking remains provider-dependent. No unresolved
  productdecision blocks publishing knownmetadata honestly.
- TDDoff/RDDoff. Existing guardedPHPUnit runner; Pint and scopedconformance.
  Forecast150-350authoredlines advisory; cached stacked-to-main localcommitpolicy.
  Engramtools absent/fullmirror pending. Parentowns tracking, writerowns source.
- Observed outcome: commit6e1b836005e4a0991ac0de4ae8c84b5735a39e70,4files
  225additions1deletion. Guarded12tests162assertions/Pint/whitespacepassed.
  One initial test expected the wrong ordering; corrected assertion, finalpass.
  Actual localdryrun found2pending; publication created2; repeat created0 and
  preserved catalogexactly. AuthenticatedLaravelHTTP GETvehicles200 returns
  suv_1/SUV1 andsuv_2/SUV2 with realnames, SUVcategory, nullunknowns, availablefalse.
  Ephemeralregister201 then outerrollback left no authrows. All37tabledata/schema
  fingerprints unchanged except intended catalog rows and normalauto_increment
  counteradvancement; no newtables/DB/provider/APIconfiguration/APKchanges.
  quotes/reservations stillfalse. Parentreadsanitizedproof independently:
  C:/Users/Oscar Navas/AppData/Local/Temp/escobarelux-vehicle-catalog-acceptance/evidence.json.
  SourceSHA256 be5fcbdf249e3228f4b8cd9867edee9daca8c462c13b63b9508e22ae90c6532c;
  catalogSHA256 944d6b01f9413b06277bca69f780b6740aab99fa1423604eda1d4a6d19a264ed.
  Full290suite not repeated for boundedimport; focused12tests cover import and
  TripAPI. Physicalphone not tested. No formalreview/push/PR; Engrammirrorpending.
  Next user refreshescatalog inexistingAPK; fullbooking stillprovider-dependent.
  Rollback only this importer,
  command/tests/docs; preserve actualsourcevehicles and catalogrows/data.

Rollback each unit via its work-unit commit; additive data migrations cannot be
rolled back by dropping shared production data. RDDdisabled; Engrammirrorpending.
