# Mobile engagement runtime

The mobile engagement routes read and write the existing Core connection. Apply
`2026_10_23_000002_create_mobile_engagement_tables.php` through the single reviewed
Core migration executor. This unit adds tables only; it neither creates a database
nor imports synthetic content. Its down migration refuses destructive rollback.

## Publishing configured content

`mobile_products`, `mobile_promotions` and `mobile_popups` hold published contract
DTO JSON in `payload`. Their string IDs are opaque. `active` defaults to false;
publication must be deliberate. `starts_at`/`ends_at` use UTC, with an exclusive
end. Null `customer_ids` targets authenticated customers; a JSON array of string
customer IDs is an explicit allowlist. An empty array targets nobody. Unknown
segment rules must be resolved by the publishing service, not guessed here.
Products use `type=membership|package`. The public catalog does not create prices,
plans, entitlements or purchases. The publishing path/administrative editor remains
a separate integration; never insert the contract examples into the live Core.

`mobile_memberships` and `mobile_packages` store customer-owned, provider-confirmed
holdings as contract DTOs. Reading them cannot activate an entitlement. Billing
events and entitlement updates must be supplied by the authoritative provider
worker. The API does not infer membership state from SDK success or dates.

Before returning stored content the runtime validates it against the exact
OpenAPI schema subset in `app/Mobile/Engagement/Contract/schemas.json`. Invalid
content fails closed with `503 integration_unavailable`, including extra fields,
invalid money, unsafe deep-link descriptors and missing required fields. Regenerate
the subset with `node scripts/generate-engagement-schemas.mjs` after an accepted
contract change. The subset strips examples; tests alone read synthetic fixtures.

## Loyalty and referral boundaries

`mobile_loyalty_accounts.payload` supplies configured `tier`, `tier_name` and
`redemption` policy. No points column or saved balance is authoritative. Each
balance is calculated from that customer's `mobile_loyalty_transactions` ledger:
posted deltas form the balance, pending deltas are pending, held positive points
reserve posted points, reversed entries contribute nothing. Lifetime earned is
the sum of positive posted deltas. Available points subtract held points. Invalid
negative aggregates or unknown unhandled ledger states fail closed. A hold must
be released or finalized in the same authoritative saga transaction as its
redemption; the API adds no historical awards or inferred trip completion events.
Absent policy returns 503, while an empty ledger list remains a truthful empty list.

`mobile_referral_accounts.payload` is the configured referral summary including
the real share URL, code, registration/qualification counts and reward policy.
Only the canonical referral service may maintain this projection. No registration
or first-trip reward is fabricated here. Without a configured summary the endpoint
returns 503. Automated referral qualification and ledger award producers remain
integration dependencies.

## Inbox, devices and popups

Inbox data lives exclusively in `app_inbox_messages`, scoped to the customer and
filtered by expiry. Read assignment is conditional so repeated/concurrent reads
preserve the first timestamp. It never queries WhatsApp messages.

Device registration encrypts FCM tokens using this application's key and binds
each installation to its current customer, user and Sanctum session. Tokens are
write-only. Rotation/account switch replaces ownership and prevents a token from
remaining assigned to two installations. Logout removes the session's devices.
The administrative push sender targets only devices whose session still exists
and has not expired, prunes tokens FCM reports as invalid, and records each send
in `mobile_push_campaigns` (migration `2026_11_18_000006`). Registration does not
prove FCM/APNs delivery is configured: `capabilities.push_notifications` is true
only with FCM configured and `MOBILE_PUSH_ENABLED=true`. See
[push-notifications.md](push-notifications.md).

Popup listing enforces active window, explicit audience and remaining per-customer
quota. Impression writes lock the campaign row before rechecking eligibility;
durable idempotency wraps both the mutation and original response. Same intent
replays without consuming another impression, while changed payload conflicts.
Campaign retries use the same key. Exhausted or ineligible campaigns return 404.

Lists use the shared authenticated, filter-bound encrypted cursor with fixed
snapshot timestamp. Limits are 1–100. Customer-owned detail routes return 404 for
other customers' records. The shared API middleware supplies safe error envelopes.

## Verification

`MobileEngagementTest` runs only under the guarded PHPUnit command documented in
`backend-runtime.md`, using in-memory SQLite and synthetic persisted input. It
covers ownership, expiry, stable read assignment, cursor scope, device rotation,
encryption, idempotent replay/conflict, popup quota, catalog validation and ledger
arithmetic. MySQL concurrency/load and FCM/provider execution are not certified by
these isolated tests. No live schema or data is changed by the test harness.
