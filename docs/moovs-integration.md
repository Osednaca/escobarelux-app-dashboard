# Moovs integration: unavailable until account documentation is verified

ESCOBARE LUX is waiting for the real Moovs API documentation available to its account. **Zero Moovs provider operations are implemented or confirmed.** This unit supplies internal availability guards and replaceable service seams; it makes no HTTP call, reads no provider credential and returns no quote, customer, reservation, driver or vehicle data.

The customer application must use the verified API when it becomes available. A booking widget, WebView or iframe is not an integration fallback. Synthetic mobile fixtures remain UI mocks; they are not Moovs responses or evidence of an enabled account capability.

## Evidence and pending capabilities

| Topic | Confirmed local decision / account evidence |
| --- | --- |
| Canonical storage | Existing Core MySQL and `trips`; no independent booking table. No live Core migration is performed by this placeholder. |
| Identity and linkage | Customer business identity differs from authenticated User. Trip Moovs linkage is nullable; manual trips need no provider reservation. |
| Mobile contract | Published v1 DTOs/examples/types remain unchanged. All 45 first-party operations are still planned; runtime currently exposes only `/up`. |
| API base URL/version, authentication and credentials | Pending real account documentation. No guessed URL, token shape or authentication implementation. |
| Sandbox / test account | Pending account evidence; no environment was contacted. |
| Quotes, pricing, service and vehicle options | Pending capability/eligibility/currency evidence; no hardcoded provider fare or inferred fleet capacity. |
| Customer lookup/create/update | Pending confirmed operations, matching semantics and identifiers. |
| Reservation create/read/modify/cancel | Pending endpoints, payloads, required states and recovery capabilities. |
| Driver/vehicle assignment and trip status | Pending accessible fields, permissions, enums and update behavior. |
| Upcoming/completed lists, filtering and pagination | Pending supported query and paging contract. |
| Webhooks, signatures, event identities and replay | Pending availability and real verification contract; no webhook endpoint exists. |
| Rate limits, timeout/retry guidance and provider idempotency | Pending account-specific evidence. No automatic provider retry is implemented. |

“Pending” means unverified, not unsupported. Marketing/product documentation cannot establish the account's API contract. Do not confuse Moovs with the similarly named Moov financial platform, and do not infer endpoints from another provider's documentation.

## Implemented internal seams

[`MoovsClient`](../app/Services/Moovs/MoovsClient.php) currently declares only `isAvailable()` and `assertReady()`. The dedicated [`MoovsServiceProvider`](../app/Providers/MoovsServiceProvider.php) binds it to [`UnavailableMoovsClient`](../app/Services/Moovs/UnavailableMoovsClient.php). Container resolution is side-effect-free; availability always returns false. `assertReady()` always throws the typed [`MoovsUnavailableException`](../app/Services/Moovs/MoovsUnavailableException.php).

The named [`MoovsCustomerService`](../app/Services/Moovs/MoovsCustomerService.php), [`MoovsTripService`](../app/Services/Moovs/MoovsTripService.php), [`MoovsVehicleService`](../app/Services/Moovs/MoovsVehicleService.php) and [`MoovsSyncService`](../app/Services/Moovs/MoovsSyncService.php) expose the same availability guards and depend on the client interface. They intentionally declare no speculative provider operations, raw HTTP requests, request/response payloads or background sync behavior. These are app-side seams, outside the reusable Core package.

There is no supported enable switch in this unit. An accidentally injected `moovs.enabled=true` or `services.moovs.enabled=true` cannot enable the unavailable implementation. Future per-operation capabilities require verified implementations; a provider-wide boolean is not proof of quote, cancellation or webhook support.

The typed refusal carries the existing mobile contract's safe semantics: machine code `integration_unavailable`, HTTP status `503`, retryable true and retry hint 30 seconds. A future first-party API adapter must render `ApiError`, empty `details`, correlation ID, `X-Correlation-ID` and `Retry-After` consistently with the published contract. **No route or exception renderer is added here**, so planned mobile routes still return `404`; this is not a live `503` endpoint. The exception contains no provider payload, secret or customer PII. Do not substitute `feature_disabled` or invent a new public error DTO.

## Replacement checklist when documentation arrives

1. Record the account-provided documentation/version/date and confirm permitted environment, authentication, sandbox and limits. Keep secrets outside code/docs. Do not contact an authenticated environment without its authorized destination, operation and session.
2. Fill the pending capability matrix with verified evidence. Distinguish documented support, explicitly unsupported behavior and remaining gaps. Record exact provider operations only after this step.
3. Implement a documented client behind the existing `MoovsClient` binding and extend the named services with confirmed operations and internal domain DTOs. Keep raw HTTP out of controllers and shared Core domain rules.
4. Add bounded timeout, safe idempotent retries, correlation/PII-safe logging, durable attempt/event identities and queued synchronization according to the real contract. Use signature-verified async webhooks only if their actual account support and verification scheme are established.
5. Verify quotes/options, customer matching, reservation/status/assignment, pagination, cancellation and unknown-outcome recovery in an explicitly authorized sandbox. No generic fake adapter may report live success.
6. Verify first-party ownership, API Resources, required payment/entitlement outcomes and the existing v1 error/DTO contract before enabling each applicable mobile capability. Introduce a versioned change only when a documented provider constraint requires it; identify affected screens and preserve v1 compatibility when practical.

The intended authorization → reservation → canonical Trip → capture flow remains a design target, conditional on real Stripe/Moovs capabilities and payment windows. There is no cross-provider transaction. Unknown provider outcomes require durable reconciliation; payment authorization or a provider ID alone cannot confirm a reservation. No booking/payment state transition, compensation, queue worker or webhook processing is implemented by these placeholders.

## Local verification and rollback

[`MoovsAvailabilityTest`](../tests/Feature/MoovsAvailabilityTest.php) uses the [guarded runtime runner](backend-runtime.md#functional-runner). It verifies actual container binding, all four services, deterministic typed refusal despite true flags, zero DB/HTTP activity and unchanged liveness/planned-route/migration surfaces. No provider request or sandbox claim is involved. Run it with the exact guarded command plus `--filter MoovsAvailabilityTest`; full-suite evidence is recorded separately in the feature task at closure.

Rollback only these Moovs service/exception/provider files, their app-provider-list registration, the focused test and this guide. Retain Core, runtime, published mobile contract, fixtures and unrelated business work. No database/provider rollback exists because no external operation or schema write occurs.
