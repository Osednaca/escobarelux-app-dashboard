# Build the mobile UI against contract v1

Use `openapi.yaml` as the transport and DTO authority. Every operation is currently marked `x-delivery-status: planned`; synthetic fixtures permit UI work without a live backend. Read [mobile-api.md](mobile-api.md) for identity, booking recovery, security, and compatibility semantics.

## Manual-request update (1.1.0)

Use requestManualTrip for the administrator quotation workflow, gated by manual_reservation_requests. POST /trips/requests returns TripResponse 201 pending_quote; it never charges or confirms. The new Trip preference/quotation/provenance fields are optional for compatibility. Runtime 1.1.0 needs the updated APK; the pinned new bootstrap accepts 1.0.0 and 1.1.0. See the guide and changelog for exact request fields and pending/confirmation rules. Preserve account-scoped intent keys across transport retries.

## Quick path

1. Import `components` and `operations` from a copy of `contracts/mobile-api.d.ts`; preserve this generated file and the contract version together.
2. Inject a mock API adapter into the app. Select a fixture by `operation_id`, `direction`, `status_code`, and `variant`. Use `schema_name` to distinguish standalone DTO fixtures. `value` is the complete request or response body; `context` supplies headers/path/query for body requests.
3. Freeze mock time at manifest `fixture_clock`; quote expiry scenarios are relative to that clock. A response with status 204 and `value: null` means no HTTP response body, rather than JSON `null`.
4. Validate the source repository with `npm run contract:check`. Keep mocks behind explicit development configuration; planned capabilities must not appear as operational booking/payment features.

Never pass synthetic Stripe client secrets, social credentials, Sanctum tokens, or device tokens to a production SDK or live transport. The fixtures are presentation data, not usable provider credentials or executable integration instructions.

## Type examples

```ts
import type { components, operations } from './mobile-api';

type Trip = components['schemas']['Trip'];
type CreateTrip = operations['createTrip']['requestBody']['content']['application/json'];
type DeepLink = components['schemas']['PushDeepLink'];

const tripLink: DeepLink = {
  version: 1,
  screen: 'trip_details',
  resource_id: 'trip_demo_1500',
};
```

IDs are opaque strings, money is integer currency minor units, and timestamps are UTC RFC3339 values. Show unknown future response status codes safely. Deep links are an allowlisted discriminated route: detail screens require a resource ID; top-level screens require `null`. Receiving a resource ID does not grant access; authenticated ownership still applies when loading its resource. FCM `data.deep_link` is serialized JSON and all FCM data values are strings.

## Change coordination

Before a breaking change, record its reason, migration path and affected mobile screens in [mobile-api-changelog.md](mobile-api-changelog.md), update the OpenAPI and guide together, regenerate types and fixtures, then run the complete check. Each operation records affected screens in `x-mobile-screens`. Preserve compatible responses or use an explicit versioning decision when practical. Do not silently change units, required inputs, DTO meanings, or reservation confirmation semantics.

The verification command uses local pinned tools. Installing dependencies requires the public npm registry; routine checks and type generation use installed tools and local artifacts, without accessing a database or provider account. Validator annotations such as `x-known-values` are allowed, while JSON Schema 2020-12 keywords, formats, references, and all fixture values remain enforced.
