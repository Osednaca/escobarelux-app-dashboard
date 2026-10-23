# Mobile trips and provider capability boundary

The mobile Trip endpoints read the existing Core `trips` table, scoped strictly
by authenticated `customers.id`. A matching driver `user_id`, contact text or
trip reference never grants customer access. Trips from WhatsApp, Dispatch and
other sources remain visible when explicitly linked to this customer.

Legacy status values map to public mobile statuses. Unknown values become
`unknown`; provider states and driver notes are not exposed. Nullable UTC fields
remain null when legacy local dates are ambiguous. A generic row update is not
a status-transition timestamp. Legacy amounts cannot establish a complete quote
breakdown, so pricing remains null. Legacy rows have no durable reservation
receipt, so reservation state is `unknown` even when the dispatch status is
scheduled or completed. Only an accepted assignment to an existing driver exposes
that driver's name and phone; other assignments remain null. Duration and vehicle
capacity are not inferred. Cancellation capability is false.

The additive Core definition
`packages/core/database/migrations/2026_10_23_000003_create_mobile_vehicle_options.php`
creates an initially empty, unpublished catalog. It creates no database and
copies no driver SUV records or synthetic products. Catalog publication requires
verified names, capacities and availability from the operator/provider.

All documented quote, payment preparation, reservation, cancellation and purchase
paths are registered and authenticated. POST bodies are validated, including
idempotency headers where required, then return `503 integration_unavailable`
while provider/pricing capabilities are missing. No payment, Trip or speculative
operation is created. These routes perform no provider calls. GETs for operation
resources return `404` because this runtime has not issued any such resource;
cancellation requests also enforce ownership of the parent Trip. Implementing a
verified provider workflow must add durable owned operations and read/recovery
semantics before enabling the corresponding configuration capability.

Focused verification uses the guarded runner from `backend-runtime.md` with
`--filter MobileTripsTest`, exercising actual Laravel HTTP handling and synthetic
SQLite memory only. It checks cross-channel ownership, raw-state isolation,
date/status handling, cursor behavior, published catalog filtering and truthful
provider failures. It does not certify live MySQL, real provider workflows or
end-to-end reservations. Rollback is the dedicated Trip API unit and its routes;
preserve any deployed catalog rows and use forward migrations for schema changes.
