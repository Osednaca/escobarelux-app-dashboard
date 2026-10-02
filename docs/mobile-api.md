# ESCOBARE LUX mobile API contract: C12

This local dependency snapshot adds inbox/devices/FCM/popups. It is an intermediate review boundary of the complete, already-published v1.0.0 contract. All endpoints remain planned and fixtures are synthetic. The working mobile contract is frozen while local history is organized.

## Compatibility guarantees

Use the existing Core MySQL database through the shared Core package. Dispatch remains the operational dashboard. Account and Customer are distinct. trips.user_id is the assigned driver, never the customer. Preserve legacy dispatch sources, numbering, trip_complete and document_uploaded; do not rewrite stored values. No migrations, providers, runtime endpoints or WhatsApp changes are included.

Wire rules: /api/v1; opaque string IDs; integer currency minor units; RFC3339 UTC Z instants; America/Los_Angeles service timezone; account-scoped ownership; Sanctum bearer credentials; data/meta envelopes; nullable read properties; cursor pagination; unknown response states render safely. Mobile amounts, provider IDs, trip states and ownership IDs are never authoritative.

Reservations confirm only after required backend/Moovs/payment success. Preserve an idempotency key and poll pending operations after an unknown outcome. Payment SDK success alone cannot confirm a reservation. Provider capabilities remain unverified and gated off. Deep links use only server-documented allowlisted routes.

## Included operations

| Operation | Method and path | Mobile screens |
| --- | --- | --- |
| registerAccount | POST /auth/register | Registration |
| loginWithPassword | POST /auth/login | SignIn |
| getAuthIdentity | GET /auth/me | AppBootstrap |
| logoutCurrentSession | POST /auth/logout | Settings |
| createPhoneChallenge | POST /auth/phone/challenges | PhoneSignIn |
| verifyPhone | POST /auth/phone/verify | PhoneSignIn |
| createSocialChallenge | POST /auth/social/challenges | GoogleSignIn, AppleSignIn |
| loginWithGoogle | POST /auth/google | GoogleSignIn |
| loginWithApple | POST /auth/apple | AppleSignIn |
| getCustomerProfile | GET /profile | Profile |
| updateCustomerProfile | PATCH /profile | Profile |
| createContactChallenge | POST /profile/contact-challenges | Profile |
| verifyContact | POST /profile/contact-verifications | Profile |
| getConfiguration | GET /configuration | AppBootstrap, Support |
| listVehicleOptions | GET /vehicles | VehicleSelection |
| createQuote | POST /quotes | Booking, QuoteReview |
| getQuote | GET /quotes/{quote_id} | QuoteReview |
| validateCoupon | POST /coupons/validate | QuoteReview |
| createPaymentPreparation | POST /payments/preparations | PaymentSheet |
| getPaymentPreparation | GET /payments/preparations/{preparation_id} | PaymentSheet |
| createTrip | POST /trips | BookingConfirmation |
| listTrips | GET /trips | UpcomingTrips, TripHistory |
| getTrip | GET /trips/{trip_id} | TripDetails, Support |
| getTripStatus | GET /trips/{trip_id}/status | TripTracking |
| getReservationOperation | GET /reservation-operations/{operation_id} | BookingConfirmation |
| requestTripCancellation | POST /trips/{trip_id}/cancellation-requests | TripDetails |
| getCancellationRequest | GET /trips/{trip_id}/cancellation-requests/{request_id} | TripDetails |
| getLoyaltyBalance | GET /loyalty/balance | Loyalty, QuoteReview |
| listLoyaltyTransactions | GET /loyalty/transactions | LoyaltyLedger |
| getReferralSummary | GET /referrals | Referrals |
| listPromotions | GET /promotions | Home, Promotions |
| listProducts | GET /products | MembershipCatalog, PackageCatalog |
| listMemberships | GET /memberships | Memberships |
| getMembership | GET /memberships/{membership_id} | MembershipDetails |
| listPackages | GET /packages | Packages |
| getPackage | GET /packages/{package_id} | PackageDetails |
| purchaseProduct | POST /product-purchases | MembershipCheckout, PackageCheckout |
| getPurchaseOperation | GET /product-purchases/{purchase_id} | MembershipCheckout, PackageCheckout |
| listInboxMessages | GET /messages | Inbox |
| getInboxMessage | GET /messages/{message_id} | InboxMessage |
| markInboxMessageRead | POST /messages/{message_id}/read | InboxMessage |
| registerDevice | POST /devices | AppBootstrap, NotificationSettings |
| deleteDevice | DELETE /devices/{device_id} | NotificationSettings |
| listEligiblePopups | GET /campaigns/popups | Home |
| recordPopupImpression | POST /campaigns/popups/{popup_id}/impressions | Home |

## Verification and temporary snapshot fixtures

This boundary passed pinned Redocly structural lint, full local-reference resolution, Ajv2020 schema/example/fixture and applicable lifecycle conformance, four deliberately invalid in-memory mutations, generated declaration compilation and whitespace checks. Observed coverage: 45 operations, 86 schemas and 155 fixtures.

The manifest includes exact published request/response bodies. Before reservation operations are included, shared error payloads have temporary standalone ApiError DTO wrappers scoped to getConfiguration. These snapshot-only metadata wrappers disappear when the original reservation response fixtures arrive. They do not change wire DTOs. Freeze the mock clock at fixture_clock. Never send synthetic credentials to a real SDK.

The final contract boundary includes the complete mobile guide, screen map, changelog, generated consumer types and npm conformance command. Breaking DTO changes require documented migration, affected screens and practical backward compatibility. Runtime/Dispatch/database/provider checks are not applicable to this documentation-only snapshot. RDD is disabled/unmanaged; Engram mirroring remains pending and non-blocking.
