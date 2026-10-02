# Mobile API contract changelog

This log controls the published mobile contract. OpenAPI is the machine-readable source; the mobile guide explains domain behavior. Keep the guide, schema, fixture manifest and generated types synchronized.

## 1.0.0 — 2026-10-01

Initial contract-first release prepared for the parallel React Native agent. Publication follows successful contract validation and final handoff. All first-party operations are planned; fixtures are synthetic. No endpoint, Core migration, provider integration or administration UI is implemented by this release.

Scope: authentication/customer linking; profile/configuration; vehicle catalog, quotes, coupons and canonical trips; asynchronous reservation/cancellation/payment preparation; configurable loyalty/referrals/promotions; product catalog and customer memberships/packages; purchases; app inbox, FCM device registration, popups and allowlisted deep links. Existing Dispatch/Core source and status compatibility are documented.

Affected screens: SignIn, Registration, PhoneSignIn, GoogleSignIn, AppleSignIn, AppBootstrap, Profile, Settings, Booking, VehicleSelection, QuoteReview, PaymentSheet, BookingConfirmation, UpcomingTrips, TripHistory, TripDetails, TripTracking, Loyalty, LoyaltyLedger, Referrals, Home, Promotions, MembershipCatalog, PackageCatalog, Memberships, MembershipDetails, Packages, PackageDetails, MembershipCheckout, PackageCheckout, Inbox, InboxMessage, NotificationSettings and Support.

Compatibility: no prior customer-mobile contract exists to migrate. The existing Dispatch database and application are unchanged. This release publishes v1 resource semantics for future backend implementation; capability flags stay disabled until verified implementation.

## Required entry for a future breaking change

Record this entry **before** changing a handed-off DTO:

| Item | Required evidence |
| --- | --- |
| Version and date | Major version, release date, v1 deprecation/support interval. |
| Problem and rationale | Why a compatible field/adapter cannot solve the issue. |
| Before / after | Exact schema/payload/state/units differences, including null handling. |
| Operations and DTOs | Stable IDs and component names affected. |
| Mobile screens | Specific screens and loading/error/deep-link paths that need changes. |
| Compatibility | v1 adapter or separate `/api/v2` rollout; how existing clients continue working. |
| Artifacts | OpenAPI, guide, fixtures, generated types and checks updated together. |
| Verification | Contract conformance and mobile fallback/rollout evidence; accountable owner. |

Optional response additions need a minor-version entry identifying consumers and fallback behavior. Corrections that do not change wire behavior use a patch version. New response states require an explicit fallback assessment, even though response state schemas accept future strings. Closed request enums and deep-link route allowlists require coordinated versioning before expansion.
