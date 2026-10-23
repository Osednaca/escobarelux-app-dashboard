# Manual Trip requests

The customer-selected first release sends requests for administrator quotation
and confirmation. `POST /api/v1/trips/requests` creates the existing canonical
Trip with `created_via=mobile_app`, linked customer identity and an independent
`MOB-` reference sequence in the existing `trip_number_sequences` table.

The `manual_reservation_requests` capability becomes true only after the forward
Core definition `2026_10_23_000005_enable_manual_trip_requests.php` is installed.
Configuration then advertises contract version 1.1.0. Apply this definition only
through the reviewed Dispatch migration executor; never replay legacy migration
history or run destructive schema commands against shared data.

The public contract remains authoritative in `openapi.yaml` and
`docs/mobile-api.md`. A published vehicle is a requested preference, including
when its real-time availability is unknown. Known capacity limits are enforced;
unknown capacities are preserved. Requests do not allocate a vehicle or driver.

Unquoted Trips use NULL base fare and total. They carry no quote, payment intent,
Moovs reservation or payment receipt. Idempotency is scoped to the authenticated
user and operation, with transactional request hashing and immutable 201 replay.
The first execution requires a future UTC pickup. Recovery of the same request
continues to return its original receipt after the pickup time has passed.

`EscobareLux\Core\Trips\ManualTripService` is the shared transition authority:

- `request(Connection, customerId, actorId, payload)` creates `pending_quote`.
- `quote(Connection, tripId, adminId, amountMinor, currency='USD')` records an
  exact positive inclusive amount and enters `pending_confirmation`.
- `confirm(Connection, tripId, adminId)` enters `confirmed`, retaining unpaid
  status and unassigned driver/vehicle. Repeating confirmation is harmless.

Quote and confirmation lock the Trip and verify the administrator role using
the same connection. Expired pending requests cannot be quoted or confirmed.
The service records explicit manual provenance and operator/timestamp metadata.
Mobile returns the operator-entered `quoted_total`; `pricing` remains NULL
because this workflow does not establish a tax/discount/fee breakdown.

Historical NULL reservation states are preserved as unknown. The existing
driver progress enum remains unchanged. Pending requests must be excluded from
Dispatch operation/financial aggregates and protected from legacy send/payment
actions until confirmation; administrator lists still expose them for review.

Verification uses the repository's network-blocked, in-memory PHPUnit bootstrap.
The focused request tests cover ownership, honest unknown prices/capacities,
timezone conversion, rejection before side effects, immutable replay, separate
numbering, known capacity limits and operator quotation/confirmation. They do
not establish MySQL concurrent request behavior or real provider integration.

Rollback means reverting the scoped service/API behavior while preserving all
canonical Trip rows and monetary history. The migration's destructive `down`
is deliberately disabled; schema rollback requires a reviewed forward change.

## Observed integration evidence (2026-10-23)

The complete guarded backend suite passed 304 tests and 2877 assertions in
19.520 seconds. Actual HTTP/OpenAPI AJV conformance passed all 46 documented
operations and 86 captured responses, including a manual request 201 followed
by administrator quotation, customer GET of the quoted total, administrator
confirmation and customer GET of the confirmed manual Trip. The latter responses
exposed a timestamp formatting defect during development; explicit manual
transition timestamps now normalize to contract-required UTC Z instants.
Historical route inventory assertions were updated to the exact 46 API routes
and two authorized administrator actions. These remain in-memory, network-blocked
checks; local MySQL rollout/acceptance and Android device interaction are separate.
