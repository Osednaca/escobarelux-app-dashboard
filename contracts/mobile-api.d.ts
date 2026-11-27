// Generated from openapi.yaml using pinned openapi-typescript. Do not edit.
export interface paths {
    "/auth/register": {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        get?: never;
        put?: never;
        /**
         * registerAccount
         * @description Creates an account and a customer identity. No unverified email/phone may attach an existing customer. Existing verified-identity conflicts return identity_link_required (409). Referral eligibility and registration points are server-controlled.
         */
        post: operations["registerAccount"];
        delete?: never;
        options?: never;
        head?: never;
        patch?: never;
        trace?: never;
    };
    "/auth/login": {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        get?: never;
        put?: never;
        /**
         * loginWithPassword
         * @description Planned first-party endpoint. Examples are synthetic and do not indicate live implementation.
         */
        post: operations["loginWithPassword"];
        delete?: never;
        options?: never;
        head?: never;
        patch?: never;
        trace?: never;
    };
    "/auth/me": {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        /**
         * getAuthIdentity
         * @description Returns current authenticated account and linked customer identity. Does not expose an access token or another device session.
         */
        get: operations["getAuthIdentity"];
        put?: never;
        post?: never;
        delete?: never;
        options?: never;
        head?: never;
        patch?: never;
        trace?: never;
    };
    "/auth/logout": {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        get?: never;
        put?: never;
        /**
         * logoutCurrentSession
         * @description Revokes the current Sanctum token. Delete it from secure device storage even if an offline logout must be retried.
         */
        post: operations["logoutCurrentSession"];
        delete?: never;
        options?: never;
        head?: never;
        patch?: never;
        trace?: never;
    };
    "/auth/phone/challenges": {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        get?: never;
        put?: never;
        /**
         * createPhoneChallenge
         * @description Sends a rate-limited one-time challenge only when enabled. Response masks contact and never discloses account existence.
         */
        post: operations["createPhoneChallenge"];
        delete?: never;
        options?: never;
        head?: never;
        patch?: never;
        trace?: never;
    };
    "/auth/phone/verify": {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        get?: never;
        put?: never;
        /**
         * verifyPhone
         * @description Consumes a one-time challenge. Verified contact identity is linked by the shared Core matching service. Ambiguous or protected staff identities require support; no silent merge.
         */
        post: operations["verifyPhone"];
        delete?: never;
        options?: never;
        head?: never;
        patch?: never;
        trace?: never;
    };
    "/auth/social/challenges": {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        get?: never;
        put?: never;
        /**
         * createSocialChallenge
         * @description Issues a single-use nonce bound to provider and expected app audience. Client passes nonce through provider SDK; raw nonce for Google, SDK-compatible hashed nonce for Apple. Backend verifies its binding.
         */
        post: operations["createSocialChallenge"];
        delete?: never;
        options?: never;
        head?: never;
        patch?: never;
        trace?: never;
    };
    "/auth/google": {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        get?: never;
        put?: never;
        /**
         * loginWithGoogle
         * @description Backend verifies Google signature, issuer, audience, expiry and server-issued nonce. Client-supplied email is never trusted; verified identity linking is collision-safe.
         */
        post: operations["loginWithGoogle"];
        delete?: never;
        options?: never;
        head?: never;
        patch?: never;
        trace?: never;
    };
    "/auth/apple": {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        get?: never;
        put?: never;
        /**
         * loginWithApple
         * @description Backend verifies Apple signature, issuer, audience, expiry and server-issued nonce. Apple relay email is valid identity evidence only when provider verified; provider subject binding is authoritative.
         */
        post: operations["loginWithApple"];
        delete?: never;
        options?: never;
        head?: never;
        patch?: never;
        trace?: never;
    };
    "/profile": {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        /**
         * getCustomerProfile
         * @description Planned first-party endpoint. Examples are synthetic and do not indicate live implementation.
         */
        get: operations["getCustomerProfile"];
        put?: never;
        post?: never;
        delete?: never;
        options?: never;
        head?: never;
        /**
         * updateCustomerProfile
         * @description Planned first-party endpoint. Examples are synthetic and do not indicate live implementation.
         */
        patch: operations["updateCustomerProfile"];
        trace?: never;
    };
    "/profile/contact-challenges": {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        get?: never;
        put?: never;
        /**
         * createContactChallenge
         * @description Planned first-party endpoint. Examples are synthetic and do not indicate live implementation.
         */
        post: operations["createContactChallenge"];
        delete?: never;
        options?: never;
        head?: never;
        patch?: never;
        trace?: never;
    };
    "/profile/contact-verifications": {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        get?: never;
        put?: never;
        /**
         * verifyContact
         * @description Atomically verifies and changes contact only when collision-free. Returns identity_link_required (409) on ambiguous existing identity; never merges accounts automatically.
         */
        post: operations["verifyContact"];
        delete?: never;
        options?: never;
        head?: never;
        patch?: never;
        trace?: never;
    };
    "/configuration": {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        /**
         * getConfiguration
         * @description Planned first-party endpoint. Examples are synthetic and do not indicate live implementation.
         */
        get: operations["getConfiguration"];
        put?: never;
        post?: never;
        delete?: never;
        options?: never;
        head?: never;
        patch?: never;
        trace?: never;
    };
    "/places/autocomplete": {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        /**
         * Autocomplete customer addresses
         * @description Returns Google Places predictions. Display Google attribution whenever suggestions are shown.
         */
        get: operations["autocompletePlaces"];
        put?: never;
        post?: never;
        delete?: never;
        options?: never;
        head?: never;
        patch?: never;
        trace?: never;
    };
    "/places/resolve": {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        /**
         * Resolve a selected place before requesting a quote
         * @description Authenticated transient Google Place Details resolution. Show this canonical address to the customer before quoting. Live pricing verifies that the submitted address matches the resolved selected Place ID. No server-side provider-content cache is created.
         */
        get: operations["resolvePlace"];
        put?: never;
        post?: never;
        delete?: never;
        options?: never;
        head?: never;
        patch?: never;
        trace?: never;
    };
    "/vehicles": {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        /**
         * listVehicleOptions
         * @description Planned first-party endpoint. Examples are synthetic and do not indicate live implementation.
         */
        get: operations["listVehicleOptions"];
        put?: never;
        post?: never;
        delete?: never;
        options?: never;
        head?: never;
        patch?: never;
        trace?: never;
    };
    "/service-types": {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        /**
         * listServiceTypes
         * @description Active configured pricing catalog. Empty means no published configuration; never use invented production values. Requires customer authentication.
         */
        get: operations["listServiceTypes"];
        put?: never;
        post?: never;
        delete?: never;
        options?: never;
        head?: never;
        patch?: never;
        trace?: never;
    };
    "/vehicle-categories": {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        /**
         * listPricingVehicleCategories
         * @description Active configured pricing catalog. Empty means no published configuration; never use invented production values. Requires customer authentication.
         */
        get: operations["listPricingVehicleCategories"];
        put?: never;
        post?: never;
        delete?: never;
        options?: never;
        head?: never;
        patch?: never;
        trace?: never;
    };
    "/quotes": {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        get?: never;
        put?: never;
        /**
         * createQuote
         * @description Returns an owned immutable quote from configured server pricing and Google-verified road geography. A quote is not a reservation; consume it through POST /trips/requests for administrator confirmation. No Moovs or payment dependency. Missing configuration/provider capability returns a controlled error.
         */
        post: operations["createQuote"];
        delete?: never;
        options?: never;
        head?: never;
        patch?: never;
        trace?: never;
    };
    "/quotes/{quote_id}": {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        /**
         * getQuote
         * @description Planned first-party endpoint. Examples are synthetic and do not indicate live implementation.
         */
        get: operations["getQuote"];
        put?: never;
        post?: never;
        delete?: never;
        options?: never;
        head?: never;
        patch?: never;
        trace?: never;
    };
    "/coupons/validate": {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        get?: never;
        put?: never;
        /**
         * validateCoupon
         * @description An eligible coupon yields a newly priced immutable quote with a new ID. Denial returns eligible=false, denial_code and quote=null; it does not mutate the input quote. Never recalculate discount in the app.
         */
        post: operations["validateCoupon"];
        delete?: never;
        options?: never;
        head?: never;
        patch?: never;
        trace?: never;
    };
    "/payments/preparations": {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        get?: never;
        put?: never;
        /**
         * createPaymentPreparation
         * @description Derives amount from owned quote or active product price. Creates server-side payment preparation. Stripe client_secret is ephemeral, synthetic in fixtures, and must never be logged or persisted by mocks as a live secret.
         */
        post: operations["createPaymentPreparation"];
        delete?: never;
        options?: never;
        head?: never;
        patch?: never;
        trace?: never;
    };
    "/payments/preparations/{preparation_id}": {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        /**
         * getPaymentPreparation
         * @description Refreshes authoritative readiness after native Stripe SDK interaction. SDK success alone does not confirm a reservation. Poll processing preparations with the retry hint.
         */
        get: operations["getPaymentPreparation"];
        put?: never;
        post?: never;
        delete?: never;
        options?: never;
        head?: never;
        patch?: never;
        trace?: never;
    };
    "/trips/requests": {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        get?: never;
        put?: never;
        /**
         * Request a canonical trip pending administrator confirmation
         * @description Without quote_id preserves the original unpriced pending_quote request. With quote_id consumes an owned unexpired unused quote into one pending_confirmation canonical Trip, preserving its price. All supplied booking fields must equal the quote intent. Requires Idempotency-Key; retry same key/body after an unknown result. No charge, allocation or confirmation occurs.
         */
        post: operations["requestManualTrip"];
        delete?: never;
        options?: never;
        head?: never;
        patch?: never;
        trace?: never;
    };
    "/trips": {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        /**
         * listTrips
         * @description Planned first-party endpoint. Examples are synthetic and do not indicate live implementation.
         */
        get: operations["listTrips"];
        put?: never;
        /**
         * createTrip
         * @description Starts an owned quote reservation saga; response is always an operation, never a premature confirmation. Authorization readiness and quote expiration checked server-side. processing or recovery_pending must not be displayed as confirmed; same user intent uses same key.
         */
        post: operations["createTrip"];
        delete?: never;
        options?: never;
        head?: never;
        patch?: never;
        trace?: never;
    };
    "/trips/{trip_id}": {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        /**
         * getTrip
         * @description Planned first-party endpoint. Examples are synthetic and do not indicate live implementation.
         */
        get: operations["getTrip"];
        put?: never;
        post?: never;
        delete?: never;
        options?: never;
        head?: never;
        patch?: never;
        trace?: never;
    };
    "/trips/{trip_id}/status": {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        /**
         * getTripStatus
         * @description Planned first-party endpoint. Examples are synthetic and do not indicate live implementation.
         */
        get: operations["getTripStatus"];
        put?: never;
        post?: never;
        delete?: never;
        options?: never;
        head?: never;
        patch?: never;
        trace?: never;
    };
    "/reservation-operations/{operation_id}": {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        /**
         * getReservationOperation
         * @description Ownership-scoped poll. confirmed only after required Core, Moovs and payment capture/entitlement success. Provider timeout returns recovery_pending while server reconciles; never create a replacement request with a fresh key.
         */
        get: operations["getReservationOperation"];
        put?: never;
        post?: never;
        delete?: never;
        options?: never;
        head?: never;
        patch?: never;
        trace?: never;
    };
    "/trips/{trip_id}/cancellation-requests": {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        get?: never;
        put?: never;
        /**
         * requestTripCancellation
         * @description Request only; trip stays unchanged until cancellation is accepted. Refund eligibility and amount are server-controlled. Pending provider/refund reconciliation uses recovery_pending.
         */
        post: operations["requestTripCancellation"];
        delete?: never;
        options?: never;
        head?: never;
        patch?: never;
        trace?: never;
    };
    "/trips/{trip_id}/cancellation-requests/{request_id}": {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        /**
         * getCancellationRequest
         * @description Planned first-party endpoint. Examples are synthetic and do not indicate live implementation.
         */
        get: operations["getCancellationRequest"];
        put?: never;
        post?: never;
        delete?: never;
        options?: never;
        head?: never;
        patch?: never;
        trace?: never;
    };
    "/loyalty/balance": {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        /**
         * getLoyaltyBalance
         * @description Planned first-party endpoint. Examples are synthetic and do not indicate live implementation.
         */
        get: operations["getLoyaltyBalance"];
        put?: never;
        post?: never;
        delete?: never;
        options?: never;
        head?: never;
        patch?: never;
        trace?: never;
    };
    "/loyalty/transactions": {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        /**
         * listLoyaltyTransactions
         * @description Planned first-party endpoint. Examples are synthetic and do not indicate live implementation.
         */
        get: operations["listLoyaltyTransactions"];
        put?: never;
        post?: never;
        delete?: never;
        options?: never;
        head?: never;
        patch?: never;
        trace?: never;
    };
    "/referrals": {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        /**
         * getReferralSummary
         * @description Planned first-party endpoint. Examples are synthetic and do not indicate live implementation.
         */
        get: operations["getReferralSummary"];
        put?: never;
        post?: never;
        delete?: never;
        options?: never;
        head?: never;
        patch?: never;
        trace?: never;
    };
    "/promotions": {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        /**
         * listPromotions
         * @description Planned first-party endpoint. Examples are synthetic and do not indicate live implementation.
         */
        get: operations["listPromotions"];
        put?: never;
        post?: never;
        delete?: never;
        options?: never;
        head?: never;
        patch?: never;
        trace?: never;
    };
    "/products": {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        /**
         * listProducts
         * @description Planned first-party endpoint. Examples are synthetic and do not indicate live implementation.
         */
        get: operations["listProducts"];
        put?: never;
        post?: never;
        delete?: never;
        options?: never;
        head?: never;
        patch?: never;
        trace?: never;
    };
    "/black-card": {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        /**
         * Read the customer's latest Black Card allocation
         * @description Returns a null card for customers without an allocation. Balances reflect manually recorded completed trips.
         */
        get: operations["getBlackCard"];
        put?: never;
        post?: never;
        delete?: never;
        options?: never;
        head?: never;
        patch?: never;
        trace?: never;
    };
    "/memberships": {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        /**
         * listMemberships
         * @description Planned first-party endpoint. Examples are synthetic and do not indicate live implementation.
         */
        get: operations["listMemberships"];
        put?: never;
        post?: never;
        delete?: never;
        options?: never;
        head?: never;
        patch?: never;
        trace?: never;
    };
    "/memberships/{membership_id}": {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        /**
         * getMembership
         * @description Planned first-party endpoint. Examples are synthetic and do not indicate live implementation.
         */
        get: operations["getMembership"];
        put?: never;
        post?: never;
        delete?: never;
        options?: never;
        head?: never;
        patch?: never;
        trace?: never;
    };
    "/packages": {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        /**
         * listPackages
         * @description Planned first-party endpoint. Examples are synthetic and do not indicate live implementation.
         */
        get: operations["listPackages"];
        put?: never;
        post?: never;
        delete?: never;
        options?: never;
        head?: never;
        patch?: never;
        trace?: never;
    };
    "/packages/{package_id}": {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        /**
         * getPackage
         * @description Planned first-party endpoint. Examples are synthetic and do not indicate live implementation.
         */
        get: operations["getPackage"];
        put?: never;
        post?: never;
        delete?: never;
        options?: never;
        head?: never;
        patch?: never;
        trace?: never;
    };
    "/product-purchases": {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        get?: never;
        put?: never;
        /**
         * purchaseProduct
         * @description Starts purchase of current configured product price after server-verified payment readiness. Stripe Billing webhook state is authoritative for recurring memberships. Do not locally mark entitlement active from SDK success.
         */
        post: operations["purchaseProduct"];
        delete?: never;
        options?: never;
        head?: never;
        patch?: never;
        trace?: never;
    };
    "/product-purchases/{purchase_id}": {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        /**
         * getPurchaseOperation
         * @description Planned first-party endpoint. Examples are synthetic and do not indicate live implementation.
         */
        get: operations["getPurchaseOperation"];
        put?: never;
        post?: never;
        delete?: never;
        options?: never;
        head?: never;
        patch?: never;
        trace?: never;
    };
    "/messages": {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        /**
         * listInboxMessages
         * @description Customer app inbox API. Underlying table is app_inbox_messages, never generic WhatsApp chat messages.
         */
        get: operations["listInboxMessages"];
        put?: never;
        post?: never;
        delete?: never;
        options?: never;
        head?: never;
        patch?: never;
        trace?: never;
    };
    "/messages/{message_id}": {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        /**
         * getInboxMessage
         * @description Planned first-party endpoint. Examples are synthetic and do not indicate live implementation.
         */
        get: operations["getInboxMessage"];
        put?: never;
        post?: never;
        delete?: never;
        options?: never;
        head?: never;
        patch?: never;
        trace?: never;
    };
    "/messages/{message_id}/read": {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        get?: never;
        put?: never;
        /**
         * markInboxMessageRead
         * @description Idempotent state assignment; returns the original read_at on repeated reads. Does not trigger campaign delivery again.
         */
        post: operations["markInboxMessageRead"];
        delete?: never;
        options?: never;
        head?: never;
        patch?: never;
        trace?: never;
    };
    "/devices": {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        get?: never;
        put?: never;
        /**
         * registerDevice
         * @description Upserts rotated FCM token for an authenticated installation; never returns token. Ownership change invalidates previous owner delivery. Multiple installations supported.
         */
        post: operations["registerDevice"];
        delete?: never;
        options?: never;
        head?: never;
        patch?: never;
        trace?: never;
    };
    "/devices/{device_id}": {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        get?: never;
        put?: never;
        post?: never;
        /**
         * deleteDevice
         * @description Deletes an owned token. Unknown/non-owned device returns 404. Logout should unregister device before token revocation; backend also excludes revoked session devices.
         */
        delete: operations["deleteDevice"];
        options?: never;
        head?: never;
        patch?: never;
        trace?: never;
    };
    "/campaigns/popups": {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        /**
         * listEligiblePopups
         * @description Returns eligible active popups respecting authoritative segments and per-customer impression limits.
         */
        get: operations["listEligiblePopups"];
        put?: never;
        post?: never;
        delete?: never;
        options?: never;
        head?: never;
        patch?: never;
        trace?: never;
    };
    "/campaigns/popups/{popup_id}/impressions": {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        get?: never;
        put?: never;
        /**
         * recordPopupImpression
         * @description Records one visible popup impression, once per display intent. Server enforces campaign window and maximum impressions atomically; offline replay retains the same key.
         */
        post: operations["recordPopupImpression"];
        delete?: never;
        options?: never;
        head?: never;
        patch?: never;
        trace?: never;
    };
    "/assistant/messages": {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        get?: never;
        put?: never;
        /**
         * Send a message to the AI concierge assistant
         * @description Forwards one customer message to the server-side assistant workflow and returns its reply. Available only when capabilities.ai_assistant is true; otherwise returns 503 integration_unavailable. Clients generate one UUID per conversation and resend it with every message. Limited to 20 messages per customer per minute. Replies are plain text up to 4000 characters and are not persisted by the API.
         */
        post: operations["sendAssistantMessage"];
        delete?: never;
        options?: never;
        head?: never;
        patch?: never;
        trace?: never;
    };
}
export type webhooks = Record<string, never>;
export interface components {
    schemas: {
        Account: {
            /** @description Opaque identifier. Never parse or coerce to a JavaScript number. */
            id: string;
            email: string | null;
            phone: string | null;
            email_verified: boolean;
            phone_verified: boolean;
        };
        CustomerProfile: {
            /** @description Opaque identifier. Never parse or coerce to a JavaScript number. */
            id: string;
            account_id: string | null;
            name: string;
            email: string | null;
            phone: string | null;
            /** @enum {string} */
            preferred_language: "en" | "es";
            /** Format: date */
            birthday: string | null;
            /** @description Known values are documented; clients must render unknown future values safely. */
            source: string;
            /**
             * Format: date-time
             * @description RFC3339 UTC timestamp; null when unknown or historically ambiguous.
             */
            last_trip_at: string | null;
            /**
             * Format: date-time
             * @description RFC3339 UTC timestamp with Z suffix.
             */
            created_at: string;
        };
        AuthSession: {
            /** @constant */
            token_type: "Bearer";
            access_token: string;
            /**
             * Format: date-time
             * @description RFC3339 UTC timestamp; null when unknown or historically ambiguous.
             */
            expires_at: string | null;
            account: components["schemas"]["Account"];
            customer: components["schemas"]["CustomerProfile"];
        };
        AuthIdentity: {
            account: components["schemas"]["Account"];
            customer: components["schemas"]["CustomerProfile"];
        };
        AuthChallenge: {
            /** @description Opaque identifier. Never parse or coerce to a JavaScript number. */
            id: string;
            /** @description Known values are documented; clients must render unknown future values safely. */
            kind: string;
            /**
             * Format: date-time
             * @description RFC3339 UTC timestamp with Z suffix.
             */
            expires_at: string;
            retry_after_seconds: number;
            masked_destination: string | null;
            nonce: string | null;
        };
        /** @description A separately routed return leg. Its distance and price are never inferred by doubling outbound. */
        ReturnLeg: {
            pickup: components["schemas"]["Location"];
            dropoff: components["schemas"]["Location"];
            /**
             * Format: date-time
             * @description RFC3339 UTC timestamp; return pickup must follow outbound pickup.
             */
            scheduled_at: string;
        };
        /** @description Active configurable services, ordered by sort_order then slug. id equals public slug; airport keeps its published spelling. */
        ServiceType: {
            id: string;
            /** @enum {string} */
            slug: "point_to_point" | "airport" | "hourly" | "round_trip";
            name: string;
            description: string | null;
            sort_order: number;
        };
        /** @description Existing category code, never a vehicle ID. available means category pricing configuration is usable, not driver or vehicle allocation. No internal rates. */
        PricingVehicleCategory: {
            id: string;
            name: string;
            available: boolean;
            minimum_hours: number | null;
        };
        ServiceTypeListResponse: {
            data: components["schemas"]["ServiceType"][];
            meta: {
                correlation_id: string;
            };
        };
        PricingVehicleCategoryListResponse: {
            data: components["schemas"]["PricingVehicleCategory"][];
            meta: {
                correlation_id: string;
            };
        };
        LocationResponse: {
            data: components["schemas"]["Location"];
            meta: {
                correlation_id: string;
            };
        };
        /** @description Server-authoritative immutable quote amounts. total = subtotal - discounts - points_discount - membership_discount + fees + taxes + tip. discounts excludes the separately reported points and membership discounts. Total cannot be negative. All fixture prices are synthetic. */
        PricingBreakdown: {
            /** @description Integer currency minor units; USD cents. No binary floating-point money. */
            subtotal: number;
            /** @description Integer currency minor units; USD cents. No binary floating-point money. */
            discounts: number;
            /** @description Integer currency minor units; USD cents. No binary floating-point money. */
            points_discount: number;
            /** @description Integer currency minor units; USD cents. No binary floating-point money. */
            membership_discount: number;
            /** @description Integer currency minor units; USD cents. No binary floating-point money. */
            fees: number;
            /** @description Integer currency minor units; USD cents. No binary floating-point money. */
            taxes: number;
            /** @description Integer currency minor units; USD cents. No binary floating-point money. */
            tip: number;
            /** @description Integer currency minor units; USD cents. No binary floating-point money. */
            total: number;
            currency: string;
        };
        Location: {
            address: string;
            latitude: number | null;
            longitude: number | null;
            place_id: string | null;
        };
        VehicleOption: {
            /** @description Opaque identifier. Never parse or coerce to a JavaScript number. */
            id: string;
            name: string;
            /** @description Known values are documented; clients must render unknown future values safely. */
            category: string;
            description: string | null;
            /** Format: uri */
            image_url: string | null;
            passenger_capacity: number | null;
            carry_on_capacity: number | null;
            checked_luggage_capacity: number | null;
            available: boolean;
        };
        TripStatus: {
            /** @description Known values are documented; clients must render unknown future values safely. */
            code: string;
            label: string;
            /**
             * Format: date-time
             * @description RFC3339 UTC timestamp; null when unknown or historically ambiguous.
             */
            updated_at: string | null;
        };
        AssignedDriver: {
            name: string;
            phone: string | null;
            /** Format: uri */
            photo_url: string | null;
        };
        AssignedVehicle: {
            name: string;
            plate: string | null;
            color: string | null;
            /** Format: uri */
            image_url: string | null;
        };
        Trip: {
            /** @description Catalog preference snapshot, not allocation or availability guarantee. Absent or null on older trips. */
            requested_vehicle?: components["schemas"]["VehicleOption"] | null;
            /** @description Administrator supplied total; null until quotation. */
            quoted_total?: components["schemas"]["ManualQuotedTotal"] | null;
            /**
             * @description Explicit backend provenance; null or absent on legacy trips. Never infer manual confirmation from source.
             * @enum {string|null}
             */
            reservation_method?: "automatic" | "manual_request" | null;
            /** @description Opaque identifier. Never parse or coerce to a JavaScript number. */
            id: string;
            reference: string;
            /** @description Known values are documented; clients must render unknown future values safely. */
            source: string;
            customer_id: string | null;
            client_name: string;
            client_phone: string | null;
            client_email: string | null;
            /**
             * Format: date-time
             * @description RFC3339 UTC timestamp; null when unknown or historically ambiguous.
             */
            scheduled_at: string | null;
            /**
             * Format: date-time
             * @description RFC3339 UTC timestamp; null when unknown or historically ambiguous.
             */
            ended_at: string | null;
            /** @constant */
            timezone: "America/Los_Angeles";
            /** @description Known values are documented; clients must render unknown future values safely. */
            service_type: string;
            pickup: components["schemas"]["Location"];
            dropoff: components["schemas"]["Location"] | null;
            stops: components["schemas"]["Location"][];
            passenger_count: number | null;
            carry_on_luggage: number | null;
            checked_luggage: number | null;
            flight_number: string | null;
            notes: string | null;
            status: components["schemas"]["TripStatus"];
            /** @description Known values are documented; clients must render unknown future values safely. */
            reservation_state: string;
            /** @description Known values are documented; clients must render unknown future values safely. */
            payment_status: string;
            pricing: components["schemas"]["PricingBreakdown"] | null;
            moovs_reservation_id: string | null;
            assigned_driver: components["schemas"]["AssignedDriver"] | null;
            assigned_vehicle: components["schemas"]["AssignedVehicle"] | null;
            can_request_cancellation: boolean;
            /**
             * Format: date-time
             * @description RFC3339 UTC timestamp with Z suffix.
             */
            created_at: string;
            /** @description Confirmed hourly service duration in whole hours; null for other services or unknown historical trip duration. */
            service_hours: number | null;
            /** @description Accepted pricing quote ID; null/absent for legacy manually priced trips. */
            quote_id?: string | null;
            return_leg?: components["schemas"]["ReturnLeg"] | null;
        };
        /** @description Immutable owned USD quote; pricing contains public commercial amounts only. Internal per-mile rates, ZIP rules, leg calculations and snapshots are never exposed. Optional return_leg exists for round trips; older responses may omit it. */
        Quote: {
            /** @description Opaque identifier. Never parse or coerce to a JavaScript number. */
            id: string;
            /** @description Known values are documented; clients must render unknown future values safely. */
            status: string;
            /**
             * Format: date-time
             * @description RFC3339 UTC timestamp with Z suffix.
             */
            expires_at: string;
            /**
             * Format: date-time
             * @description RFC3339 UTC timestamp with Z suffix.
             */
            scheduled_at: string;
            /** @constant */
            timezone: "America/Los_Angeles";
            /** @description Known values are documented; clients must render unknown future values safely. */
            service_type: string;
            pickup: components["schemas"]["Location"];
            dropoff: components["schemas"]["Location"] | null;
            stops: components["schemas"]["Location"][];
            vehicle: components["schemas"]["VehicleOption"];
            pricing: components["schemas"]["PricingBreakdown"];
            coupon_code: string | null;
            points_to_redeem: number;
            membership_id: string | null;
            terms: string[];
            /**
             * Format: date-time
             * @description RFC3339 UTC timestamp with Z suffix.
             */
            created_at: string;
            /** @description Confirmed hourly service duration in whole hours; null for other services or unknown historical trip duration. */
            service_hours: number | null;
            return_leg?: components["schemas"]["ReturnLeg"] | null;
        } & unknown;
        LoyaltyBalance: {
            available_points: number;
            pending_points: number;
            held_points: number;
            lifetime_earned_points: number;
            tier: string | null;
            tier_name: string | null;
            redemption: {
                points_required: number;
                /** @description Integer currency minor units; USD cents. No binary floating-point money. */
                discount_amount: number;
                currency: string;
                enabled: boolean;
            };
            /**
             * Format: date-time
             * @description RFC3339 UTC timestamp with Z suffix.
             */
            as_of: string;
        };
        LoyaltyTransaction: {
            /** @description Opaque identifier. Never parse or coerce to a JavaScript number. */
            id: string;
            /** @description Known values are documented; clients must render unknown future values safely. */
            kind: string;
            points: number;
            /** @description Known values are documented; clients must render unknown future values safely. */
            status: string;
            description: string;
            trip_id: string | null;
            /**
             * Format: date-time
             * @description RFC3339 UTC timestamp with Z suffix.
             */
            created_at: string;
        };
        Promotion: {
            /** @description Opaque identifier. Never parse or coerce to a JavaScript number. */
            id: string;
            title: string;
            body: string;
            /** Format: uri */
            image_url: string | null;
            /**
             * Format: date-time
             * @description RFC3339 UTC timestamp; null when unknown or historically ambiguous.
             */
            starts_at: string | null;
            /**
             * Format: date-time
             * @description RFC3339 UTC timestamp; null when unknown or historically ambiguous.
             */
            ends_at: string | null;
            coupon_code: string | null;
            cta_label: string | null;
            deep_link: components["schemas"]["PushDeepLink"] | null;
            eligible: boolean;
        };
        Coupon: {
            code: string;
            /** @description Known values are documented; clients must render unknown future values safely. */
            discount_type: string;
            fixed_amount: number | null;
            percentage_basis_points: number | null;
            currency: string | null;
            /**
             * Format: date-time
             * @description RFC3339 UTC timestamp; null when unknown or historically ambiguous.
             */
            valid_from: string | null;
            /**
             * Format: date-time
             * @description RFC3339 UTC timestamp; null when unknown or historically ambiguous.
             */
            valid_until: string | null;
            /** @description Integer currency minor units; USD cents. No binary floating-point money. */
            minimum_spend: number;
            maximum_discount: number | null;
            usage_limit: number | null;
            per_customer_limit: number | null;
            service_restrictions: string[];
            eligible: boolean;
            denial_code: string | null;
        };
        CouponValidation: {
            coupon: components["schemas"]["Coupon"];
            quote: components["schemas"]["Quote"] | null;
        };
        ProductPrice: {
            /** @description Opaque identifier. Never parse or coerce to a JavaScript number. */
            id: string;
            /** @description Integer currency minor units; USD cents. No binary floating-point money. */
            amount: number;
            currency: string;
            /** @description Known values are documented; clients must render unknown future values safely. */
            interval: string;
        };
        Entitlement: {
            code: string;
            description: string;
            /** @description Known values are documented; clients must render unknown future values safely. */
            unit: string;
            total: number | null;
            remaining: number | null;
        };
        Product: {
            /** @description Opaque identifier. Never parse or coerce to a JavaScript number. */
            id: string;
            /** @description Known values are documented; clients must render unknown future values safely. */
            type: string;
            name: string;
            description: string;
            active: boolean;
            prices: components["schemas"]["ProductPrice"][];
            entitlements: components["schemas"]["Entitlement"][];
        };
        BlackCard: {
            member_number: string;
            /** Format: date */
            member_since: string;
            /** @enum {string} */
            status: "active" | "exhausted" | "cancelled";
            plan_name: string;
            trips_total: number;
            trips_used: number;
            /** @description Units still usable; a cancelled or exhausted card has zero available. */
            trips_remaining: number;
        };
        BlackCardResponse: {
            data: components["schemas"]["BlackCard"] | null;
            meta: {
                correlation_id: string;
            };
        };
        Membership: {
            /** @description Opaque identifier. Never parse or coerce to a JavaScript number. */
            id: string;
            product: components["schemas"]["Product"];
            /** @description Known values are documented; clients must render unknown future values safely. */
            status: string;
            /**
             * Format: date-time
             * @description RFC3339 UTC timestamp; null when unknown or historically ambiguous.
             */
            current_period_start: string | null;
            /**
             * Format: date-time
             * @description RFC3339 UTC timestamp; null when unknown or historically ambiguous.
             */
            current_period_end: string | null;
            cancel_at_period_end: boolean;
            entitlements: components["schemas"]["Entitlement"][];
            /**
             * Format: date-time
             * @description RFC3339 UTC timestamp with Z suffix.
             */
            updated_at: string;
        };
        Package: {
            /** @description Opaque identifier. Never parse or coerce to a JavaScript number. */
            id: string;
            product: components["schemas"]["Product"];
            /** @description Known values are documented; clients must render unknown future values safely. */
            status: string;
            /**
             * Format: date-time
             * @description RFC3339 UTC timestamp; null when unknown or historically ambiguous.
             */
            purchased_at: string | null;
            /**
             * Format: date-time
             * @description RFC3339 UTC timestamp; null when unknown or historically ambiguous.
             */
            expires_at: string | null;
            entitlements: components["schemas"]["Entitlement"][];
        };
        /** @description Allowlisted route descriptor. trip_details, membership_details, package_details and inbox_message require resource_id. Other screens require null. Server and client validate this conditional rule; never trust an arbitrary URL or grant access from a notification. */
        PushDeepLink: {
            /** @constant */
            version: 1;
            /** @enum {string} */
            screen: "trip_details" | "membership_details" | "package_details" | "inbox_message";
            resource_id: string;
        } | {
            /** @constant */
            version: 1;
            /** @enum {string} */
            screen: "home" | "booking" | "loyalty" | "referrals" | "promotions" | "inbox" | "support";
            resource_id: null;
        };
        PushNotification: {
            notification: {
                title: string;
                body: string;
            };
            data: {
                /** @constant */
                contract_version: "1";
                /** @description JSON-serialized PushDeepLink; FCM data values are strings. */
                deep_link: string;
                message_id: string;
            };
        };
        AppInboxMessage: {
            /** @description Opaque identifier. Never parse or coerce to a JavaScript number. */
            id: string;
            title: string;
            body: string;
            /** Format: uri */
            image_url: string | null;
            cta_label: string | null;
            deep_link: components["schemas"]["PushDeepLink"] | null;
            /**
             * Format: date-time
             * @description RFC3339 UTC timestamp; null when unknown or historically ambiguous.
             */
            read_at: string | null;
            /**
             * Format: date-time
             * @description RFC3339 UTC timestamp with Z suffix.
             */
            created_at: string;
            /**
             * Format: date-time
             * @description RFC3339 UTC timestamp; null when unknown or historically ambiguous.
             */
            expires_at: string | null;
        };
        PaymentPreparation: {
            /** @description Opaque identifier. Never parse or coerce to a JavaScript number. */
            id: string;
            /** @description Known values are documented; clients must render unknown future values safely. */
            purpose: string;
            /** @description Known values are documented; clients must render unknown future values safely. */
            status: string;
            quote_id: string | null;
            product_price_id: string | null;
            /** @description Integer currency minor units; USD cents. No binary floating-point money. */
            amount: number;
            currency: string;
            /** @constant */
            provider: "stripe";
            client_secret: string | null;
            /**
             * Format: date-time
             * @description RFC3339 UTC timestamp with Z suffix.
             */
            expires_at: string;
            /**
             * Format: date-time
             * @description RFC3339 UTC timestamp; null when unknown or historically ambiguous.
             */
            authorization_expires_at: string | null;
            retry_after_seconds: number | null;
        };
        OperationFailure: {
            code: string;
            message: string;
            retryable: boolean;
        };
        ReservationOperation: {
            /** @description Opaque identifier. Never parse or coerce to a JavaScript number. */
            id: string;
            /** @description Known values are documented; clients must render unknown future values safely. */
            status: string;
            trip: components["schemas"]["Trip"] | null;
            failure: components["schemas"]["OperationFailure"] | null;
            retry_after_seconds: number | null;
            /**
             * Format: date-time
             * @description RFC3339 UTC timestamp with Z suffix.
             */
            created_at: string;
            /**
             * Format: date-time
             * @description RFC3339 UTC timestamp with Z suffix.
             */
            updated_at: string;
        };
        CancellationRequest: {
            /** @description Opaque identifier. Never parse or coerce to a JavaScript number. */
            id: string;
            /** @description Opaque identifier. Never parse or coerce to a JavaScript number. */
            trip_id: string;
            /** @description Known values are documented; clients must render unknown future values safely. */
            status: string;
            reason: string | null;
            refund_amount: number | null;
            currency: string | null;
            failure: components["schemas"]["OperationFailure"] | null;
            retry_after_seconds: number | null;
            /**
             * Format: date-time
             * @description RFC3339 UTC timestamp with Z suffix.
             */
            created_at: string;
        };
        PurchaseOperation: {
            /** @description Opaque identifier. Never parse or coerce to a JavaScript number. */
            id: string;
            /** @description Known values are documented; clients must render unknown future values safely. */
            status: string;
            membership: components["schemas"]["Membership"] | null;
            package: components["schemas"]["Package"] | null;
            failure: components["schemas"]["OperationFailure"] | null;
            retry_after_seconds: number | null;
        };
        ReferralSummary: {
            code: string;
            /** Format: uri */
            share_url: string;
            registered_count: number;
            qualified_count: number;
            reward: {
                points: number;
                /** @constant */
                qualifying_event: "first_qualifying_completed_trip";
                enabled: boolean;
            };
        };
        DeviceToken: {
            /** @description Opaque identifier. Never parse or coerce to a JavaScript number. */
            id: string;
            /** @enum {string} */
            platform: "ios" | "android";
            installation_id: string;
            /**
             * Format: date-time
             * @description RFC3339 UTC timestamp with Z suffix.
             */
            updated_at: string;
        };
        Popup: {
            /** @description Opaque identifier. Never parse or coerce to a JavaScript number. */
            id: string;
            title: string;
            body: string;
            /** Format: uri */
            image_url: string | null;
            cta_label: string | null;
            deep_link: components["schemas"]["PushDeepLink"] | null;
            /**
             * Format: date-time
             * @description RFC3339 UTC timestamp with Z suffix.
             */
            starts_at: string;
            /**
             * Format: date-time
             * @description RFC3339 UTC timestamp; null when unknown or historically ambiguous.
             */
            ends_at: string | null;
            maximum_impressions: number;
            impressions_remaining: number;
        };
        PopupImpression: {
            /** @description Opaque identifier. Never parse or coerce to a JavaScript number. */
            id: string;
            /** @description Opaque identifier. Never parse or coerce to a JavaScript number. */
            popup_id: string;
            /**
             * Format: date-time
             * @description RFC3339 UTC timestamp with Z suffix.
             */
            recorded_at: string;
        };
        SupportConfiguration: {
            phone: string | null;
            templates: {
                en: string;
                es: string;
            };
        };
        Configuration: {
            /** @enum {string} */
            contract_version: "1.0.0" | "1.1.0" | "1.2.0";
            /** @constant */
            timezone: "America/Los_Angeles";
            supported_languages: ("en" | "es")[];
            supported_currencies: string[];
            capabilities: {
                /**
                 * @description Opt-in requests pending administrator quotation and confirmation. Absent means unavailable.
                 * @default false
                 */
                manual_reservation_requests: boolean;
                email_password_auth: boolean;
                phone_auth: boolean;
                google_sign_in: boolean;
                apple_sign_in: boolean;
                /** @description Authoritative owned quotes are ready. Does not enable automatic reservations or payments. */
                quotes: boolean;
                reservations: boolean;
                payments: boolean;
                saved_payment_methods: boolean;
                apple_pay: boolean;
                google_pay: boolean;
                loyalty: boolean;
                referrals: boolean;
                promotions: boolean;
                coupons: boolean;
                memberships: boolean;
                packages: boolean;
                push_notifications: boolean;
                campaign_popups: boolean;
                support_whatsapp: boolean;
                /**
                 * @description True when the server-side assistant workflow is configured. Absent means unavailable.
                 * @default false
                 */
                ai_assistant: boolean;
            };
            support: components["schemas"]["SupportConfiguration"];
            polling: {
                default_retry_after_seconds: number;
                maximum_retry_after_seconds: number;
            };
        };
        CursorMeta: {
            next_cursor: string | null;
            has_more: boolean;
            limit: number;
            /**
             * Format: date-time
             * @description RFC3339 UTC timestamp with Z suffix.
             */
            snapshot_at: string;
        };
        ApiError: {
            error: {
                code: string;
                message: string;
                details: {
                    [key: string]: string[];
                };
                retryable: boolean;
            };
            meta: {
                correlation_id: string;
                retry_after_seconds: number | null;
            };
        };
        /** @description Fixture-only description of HTTP path/query/headers for operations without request bodies; not an API payload. */
        RequestContext: {
            path: {
                [key: string]: string;
            };
            query: {
                [key: string]: string | number | boolean;
            };
            headers: {
                [key: string]: string;
            };
        };
        RegisterRequest: {
            name: string;
            /** Format: email */
            email: string;
            password: string;
            /** @enum {string} */
            preferred_language: "en" | "es";
            referral_code?: string;
        };
        LoginRequest: {
            /** Format: email */
            email: string;
            password: string;
        };
        PhoneChallengeRequest: {
            phone: string;
            /** @enum {string} */
            preferred_language: "en" | "es";
        };
        PhoneVerifyRequest: {
            /** @description Opaque identifier. Never parse or coerce to a JavaScript number. */
            challenge_id: string;
            code: string;
        };
        SocialChallengeRequest: {
            /** @enum {string} */
            provider: "google" | "apple";
        };
        SocialLoginRequest: {
            /** @description Opaque identifier. Never parse or coerce to a JavaScript number. */
            challenge_id: string;
            identity_token: string;
            /** @enum {string} */
            preferred_language: "en" | "es";
        };
        ProfileUpdateRequest: {
            name?: string;
            /** @enum {string} */
            preferred_language?: "en" | "es";
            /** Format: date */
            birthday?: string | null;
        };
        ContactChallengeRequest: {
            /** @enum {string} */
            kind: "email" | "phone";
            value: string;
        } & unknown;
        ContactVerifyRequest: {
            /** @description Opaque identifier. Never parse or coerce to a JavaScript number. */
            challenge_id: string;
            code: string;
        };
        /** @description Without quote_id preserves the original unpriced pending_quote request. With quote_id consumes an owned unexpired unused quote into one pending_confirmation canonical Trip, preserving its price. All supplied booking fields must equal the quote intent. Requires Idempotency-Key; retry same key/body after an unknown result. No charge, allocation or confirmation occurs. */
        ManualTripRequest: {
            /** @enum {string} */
            service_type: "point_to_point" | "hourly" | "airport" | "round_trip";
            /**
             * Format: date-time
             * @description RFC3339 UTC timestamp with Z suffix.
             */
            scheduled_at: string;
            /** @constant */
            timezone: "America/Los_Angeles";
            pickup: components["schemas"]["Location"];
            dropoff: components["schemas"]["Location"] | null;
            stops?: components["schemas"]["Location"][];
            /** @description Opaque identifier. Never parse or coerce to a JavaScript number. */
            vehicle_option_id: string;
            passenger_count: number;
            carry_on_luggage: number;
            checked_luggage: number;
            service_hours?: number;
            flight_number?: string | null;
            notes?: string | null;
            /** @description Opaque identifier. Never parse or coerce to a JavaScript number. */
            quote_id?: string;
            return_leg?: components["schemas"]["ReturnLeg"];
        } & (unknown & unknown);
        /** @description Accepted engine quote or explicit administrator quotation in currency minor units. Always backend authoritative; no internal rules. */
        ManualQuotedTotal: {
            amount_minor: number;
            currency: string;
        };
        /** @description Owned quote for one published vehicle option. Google verifies geography server-side. Empty stops are supported; unsupported stops, coupon/points/entitlement requests fail 422, never silently ignored. Whole-hour duration remains 1–24 and must satisfy category minimum. No client prices or distances accepted. */
        QuoteRequest: {
            /** @enum {string} */
            service_type: "point_to_point" | "hourly" | "airport" | "round_trip";
            /**
             * Format: date-time
             * @description RFC3339 UTC timestamp with Z suffix.
             */
            scheduled_at: string;
            /** @constant */
            timezone: "America/Los_Angeles";
            pickup: components["schemas"]["Location"];
            dropoff: components["schemas"]["Location"] | null;
            stops?: components["schemas"]["Location"][];
            /** @description Opaque identifier. Never parse or coerce to a JavaScript number. */
            vehicle_option_id: string;
            passenger_count: number;
            carry_on_luggage: number;
            checked_luggage: number;
            service_hours?: number;
            flight_number?: string | null;
            coupon_code?: string;
            points_to_redeem?: number;
            /** @description Opaque identifier. Never parse or coerce to a JavaScript number. */
            membership_id?: string;
            /** @description Opaque identifier. Never parse or coerce to a JavaScript number. */
            package_id?: string;
            return_leg?: components["schemas"]["ReturnLeg"];
        } & (unknown & unknown);
        CouponValidateRequest: {
            code: string;
            /** @description Opaque identifier. Never parse or coerce to a JavaScript number. */
            quote_id: string;
        };
        PaymentPreparationRequest: {
            /** @enum {string} */
            purpose: "trip" | "product_purchase";
            /** @description Opaque identifier. Never parse or coerce to a JavaScript number. */
            quote_id?: string;
            /** @description Opaque identifier. Never parse or coerce to a JavaScript number. */
            product_price_id?: string;
        } & ({
            /** @constant */
            purpose?: "trip";
        } | {
            /** @constant */
            purpose?: "product_purchase";
        });
        /** @description payment_preparation_id is required when the owned quote requires payment. Server verifies authorization/readiness and holds entitlements atomically. No customer/source/driver/provider IDs or money/state are accepted. */
        TripCreateRequest: {
            /** @description Opaque identifier. Never parse or coerce to a JavaScript number. */
            quote_id: string;
            /** @description Opaque identifier. Never parse or coerce to a JavaScript number. */
            payment_preparation_id?: string;
            notes?: string | null;
        };
        CancellationCreateRequest: {
            reason: string | null;
        };
        PurchaseRequest: {
            /** @description Opaque identifier. Never parse or coerce to a JavaScript number. */
            product_price_id: string;
            /** @description Opaque identifier. Never parse or coerce to a JavaScript number. */
            payment_preparation_id: string;
        };
        DeviceRegisterRequest: {
            token: string;
            /** @enum {string} */
            platform: "ios" | "android";
            installation_id: string;
            app_version: string;
            /** @enum {string} */
            preferred_language: "en" | "es";
        };
        PopupImpressionRequest: {
            installation_id: string;
        };
        AuthSessionResponse: {
            data: components["schemas"]["AuthSession"];
            meta: {
                correlation_id: string;
            };
        };
        AuthIdentityResponse: {
            data: components["schemas"]["AuthIdentity"];
            meta: {
                correlation_id: string;
            };
        };
        AuthChallengeResponse: {
            data: components["schemas"]["AuthChallenge"];
            meta: {
                correlation_id: string;
            };
        };
        CustomerProfileResponse: {
            data: components["schemas"]["CustomerProfile"];
            meta: {
                correlation_id: string;
            };
        };
        PlacesAutocompleteResponse: {
            data: {
                place_id: string;
                address: string;
            }[];
            meta: {
                correlation_id: string;
            };
        };
        AssistantMessageRequest: {
            /** @description Customer message; surrounding whitespace is trimmed and must not be empty. */
            message: string;
            /**
             * Format: uuid
             * @description Client-generated UUID identifying one conversation; reuse it for follow-up messages.
             */
            conversation_id: string;
            /** @enum {string} */
            locale: "en" | "es";
        };
        AssistantMessageResponse: {
            data: {
                reply: string;
                /** Format: uuid */
                conversation_id: string;
            };
            meta: {
                correlation_id: string;
            };
        };
        ConfigurationResponse: {
            data: components["schemas"]["Configuration"];
            meta: {
                correlation_id: string;
            };
        };
        VehicleOptionPage: {
            data: components["schemas"]["VehicleOption"][];
            meta: components["schemas"]["CursorMeta"];
        };
        QuoteResponse: {
            data: components["schemas"]["Quote"];
            meta: {
                correlation_id: string;
            };
        };
        CouponValidationResponse: {
            data: components["schemas"]["CouponValidation"];
            meta: {
                correlation_id: string;
            };
        };
        PaymentPreparationResponse: {
            data: components["schemas"]["PaymentPreparation"];
            meta: {
                correlation_id: string;
            };
        };
        ReservationOperationResponse: {
            data: components["schemas"]["ReservationOperation"];
            meta: {
                correlation_id: string;
            };
        };
        TripPage: {
            data: components["schemas"]["Trip"][];
            meta: components["schemas"]["CursorMeta"];
        };
        TripResponse: {
            data: components["schemas"]["Trip"];
            meta: {
                correlation_id: string;
            };
        };
        TripStatusResponse: {
            data: components["schemas"]["TripStatus"];
            meta: {
                correlation_id: string;
            };
        };
        CancellationRequestResponse: {
            data: components["schemas"]["CancellationRequest"];
            meta: {
                correlation_id: string;
            };
        };
        LoyaltyBalanceResponse: {
            data: components["schemas"]["LoyaltyBalance"];
            meta: {
                correlation_id: string;
            };
        };
        LoyaltyTransactionPage: {
            data: components["schemas"]["LoyaltyTransaction"][];
            meta: components["schemas"]["CursorMeta"];
        };
        ReferralSummaryResponse: {
            data: components["schemas"]["ReferralSummary"];
            meta: {
                correlation_id: string;
            };
        };
        PromotionPage: {
            data: components["schemas"]["Promotion"][];
            meta: components["schemas"]["CursorMeta"];
        };
        ProductPage: {
            data: components["schemas"]["Product"][];
            meta: components["schemas"]["CursorMeta"];
        };
        MembershipPage: {
            data: components["schemas"]["Membership"][];
            meta: components["schemas"]["CursorMeta"];
        };
        MembershipResponse: {
            data: components["schemas"]["Membership"];
            meta: {
                correlation_id: string;
            };
        };
        PackagePage: {
            data: components["schemas"]["Package"][];
            meta: components["schemas"]["CursorMeta"];
        };
        PackageResponse: {
            data: components["schemas"]["Package"];
            meta: {
                correlation_id: string;
            };
        };
        PurchaseOperationResponse: {
            data: components["schemas"]["PurchaseOperation"];
            meta: {
                correlation_id: string;
            };
        };
        AppInboxMessagePage: {
            data: components["schemas"]["AppInboxMessage"][];
            meta: components["schemas"]["CursorMeta"];
        };
        AppInboxMessageResponse: {
            data: components["schemas"]["AppInboxMessage"];
            meta: {
                correlation_id: string;
            };
        };
        DeviceTokenResponse: {
            data: components["schemas"]["DeviceToken"];
            meta: {
                correlation_id: string;
            };
        };
        PopupPage: {
            data: components["schemas"]["Popup"][];
            meta: components["schemas"]["CursorMeta"];
        };
        PopupImpressionResponse: {
            data: components["schemas"]["PopupImpression"];
            meta: {
                correlation_id: string;
            };
        };
    };
    responses: {
        /** @description malformed_request */
        Error400: {
            headers: {
                "X-Correlation-ID"?: string;
                [name: string]: unknown;
            };
            content: {
                "application/json": components["schemas"]["ApiError"];
            };
        };
        /** @description unauthenticated */
        Error401: {
            headers: {
                "X-Correlation-ID"?: string;
                [name: string]: unknown;
            };
            content: {
                "application/json": components["schemas"]["ApiError"];
            };
        };
        /** @description forbidden */
        Error403: {
            headers: {
                "X-Correlation-ID"?: string;
                [name: string]: unknown;
            };
            content: {
                "application/json": components["schemas"]["ApiError"];
            };
        };
        /** @description not_found */
        Error404: {
            headers: {
                "X-Correlation-ID"?: string;
                [name: string]: unknown;
            };
            content: {
                "application/json": components["schemas"]["ApiError"];
            };
        };
        /** @description idempotency_conflict */
        Error409: {
            headers: {
                "X-Correlation-ID"?: string;
                [name: string]: unknown;
            };
            content: {
                "application/json": components["schemas"]["ApiError"];
            };
        };
        /** @description quote_expired */
        Error410: {
            headers: {
                "X-Correlation-ID"?: string;
                [name: string]: unknown;
            };
            content: {
                "application/json": components["schemas"]["ApiError"];
            };
        };
        /** @description validation_failed */
        Error422: {
            headers: {
                "X-Correlation-ID"?: string;
                [name: string]: unknown;
            };
            content: {
                "application/json": components["schemas"]["ApiError"];
            };
        };
        /** @description rate_limited */
        Error429: {
            headers: {
                "X-Correlation-ID"?: string;
                "Retry-After"?: number;
                [name: string]: unknown;
            };
            content: {
                "application/json": components["schemas"]["ApiError"];
            };
        };
        /** @description integration_unavailable */
        Error503: {
            headers: {
                "X-Correlation-ID"?: string;
                "Retry-After"?: number;
                [name: string]: unknown;
            };
            content: {
                "application/json": components["schemas"]["ApiError"];
            };
        };
    };
    parameters: never;
    requestBodies: never;
    headers: never;
    pathItems: never;
}
export type $defs = Record<string, never>;
export interface operations {
    registerAccount: {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        requestBody: {
            content: {
                "application/json": components["schemas"]["RegisterRequest"];
            };
        };
        responses: {
            /** @description Success. */
            201: {
                headers: {
                    /** @description Request correlation identifier. */
                    "X-Correlation-ID"?: string;
                    [name: string]: unknown;
                };
                content: {
                    "application/json": components["schemas"]["AuthSessionResponse"];
                };
            };
            400: components["responses"]["Error400"];
            409: components["responses"]["Error409"];
            422: components["responses"]["Error422"];
            429: components["responses"]["Error429"];
            503: components["responses"]["Error503"];
        };
    };
    loginWithPassword: {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        requestBody: {
            content: {
                "application/json": components["schemas"]["LoginRequest"];
            };
        };
        responses: {
            /** @description Success. */
            200: {
                headers: {
                    /** @description Request correlation identifier. */
                    "X-Correlation-ID"?: string;
                    [name: string]: unknown;
                };
                content: {
                    "application/json": components["schemas"]["AuthSessionResponse"];
                };
            };
            400: components["responses"]["Error400"];
            422: components["responses"]["Error422"];
            429: components["responses"]["Error429"];
            503: components["responses"]["Error503"];
        };
    };
    getAuthIdentity: {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        requestBody?: never;
        responses: {
            /** @description Success. */
            200: {
                headers: {
                    /** @description Request correlation identifier. */
                    "X-Correlation-ID"?: string;
                    [name: string]: unknown;
                };
                content: {
                    "application/json": components["schemas"]["AuthIdentityResponse"];
                };
            };
            400: components["responses"]["Error400"];
            401: components["responses"]["Error401"];
            403: components["responses"]["Error403"];
            404: components["responses"]["Error404"];
            422: components["responses"]["Error422"];
            429: components["responses"]["Error429"];
            503: components["responses"]["Error503"];
        };
    };
    logoutCurrentSession: {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        requestBody?: never;
        responses: {
            /** @description Success; empty HTTP body. */
            204: {
                headers: {
                    [name: string]: unknown;
                };
                content?: never;
            };
            400: components["responses"]["Error400"];
            401: components["responses"]["Error401"];
            403: components["responses"]["Error403"];
            404: components["responses"]["Error404"];
            422: components["responses"]["Error422"];
            429: components["responses"]["Error429"];
            503: components["responses"]["Error503"];
        };
    };
    createPhoneChallenge: {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        requestBody: {
            content: {
                "application/json": components["schemas"]["PhoneChallengeRequest"];
            };
        };
        responses: {
            /** @description Accepted for asynchronous processing. */
            202: {
                headers: {
                    /** @description Request correlation identifier. */
                    "X-Correlation-ID"?: string;
                    /** @description Suggested polling interval in seconds. */
                    "Retry-After"?: number;
                    [name: string]: unknown;
                };
                content: {
                    "application/json": components["schemas"]["AuthChallengeResponse"];
                };
            };
            400: components["responses"]["Error400"];
            422: components["responses"]["Error422"];
            429: components["responses"]["Error429"];
            503: components["responses"]["Error503"];
        };
    };
    verifyPhone: {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        requestBody: {
            content: {
                "application/json": components["schemas"]["PhoneVerifyRequest"];
            };
        };
        responses: {
            /** @description Success. */
            200: {
                headers: {
                    /** @description Request correlation identifier. */
                    "X-Correlation-ID"?: string;
                    [name: string]: unknown;
                };
                content: {
                    "application/json": components["schemas"]["AuthSessionResponse"];
                };
            };
            400: components["responses"]["Error400"];
            /** @description idempotency_conflict */
            409: {
                headers: {
                    "X-Correlation-ID"?: string;
                    [name: string]: unknown;
                };
                content: {
                    "application/json": components["schemas"]["ApiError"];
                };
            };
            422: components["responses"]["Error422"];
            429: components["responses"]["Error429"];
            503: components["responses"]["Error503"];
        };
    };
    createSocialChallenge: {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        requestBody: {
            content: {
                "application/json": components["schemas"]["SocialChallengeRequest"];
            };
        };
        responses: {
            /** @description Success. */
            200: {
                headers: {
                    /** @description Request correlation identifier. */
                    "X-Correlation-ID"?: string;
                    [name: string]: unknown;
                };
                content: {
                    "application/json": components["schemas"]["AuthChallengeResponse"];
                };
            };
            400: components["responses"]["Error400"];
            422: components["responses"]["Error422"];
            429: components["responses"]["Error429"];
            503: components["responses"]["Error503"];
        };
    };
    loginWithGoogle: {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        requestBody: {
            content: {
                "application/json": components["schemas"]["SocialLoginRequest"];
            };
        };
        responses: {
            /** @description Success. */
            200: {
                headers: {
                    /** @description Request correlation identifier. */
                    "X-Correlation-ID"?: string;
                    [name: string]: unknown;
                };
                content: {
                    "application/json": components["schemas"]["AuthSessionResponse"];
                };
            };
            400: components["responses"]["Error400"];
            409: components["responses"]["Error409"];
            422: components["responses"]["Error422"];
            429: components["responses"]["Error429"];
            503: components["responses"]["Error503"];
        };
    };
    loginWithApple: {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        requestBody: {
            content: {
                "application/json": components["schemas"]["SocialLoginRequest"];
            };
        };
        responses: {
            /** @description Success. */
            200: {
                headers: {
                    /** @description Request correlation identifier. */
                    "X-Correlation-ID"?: string;
                    [name: string]: unknown;
                };
                content: {
                    "application/json": components["schemas"]["AuthSessionResponse"];
                };
            };
            400: components["responses"]["Error400"];
            409: components["responses"]["Error409"];
            422: components["responses"]["Error422"];
            429: components["responses"]["Error429"];
            503: components["responses"]["Error503"];
        };
    };
    getCustomerProfile: {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        requestBody?: never;
        responses: {
            /** @description Success. */
            200: {
                headers: {
                    /** @description Request correlation identifier. */
                    "X-Correlation-ID"?: string;
                    [name: string]: unknown;
                };
                content: {
                    "application/json": components["schemas"]["CustomerProfileResponse"];
                };
            };
            400: components["responses"]["Error400"];
            401: components["responses"]["Error401"];
            403: components["responses"]["Error403"];
            404: components["responses"]["Error404"];
            422: components["responses"]["Error422"];
            429: components["responses"]["Error429"];
            503: components["responses"]["Error503"];
        };
    };
    updateCustomerProfile: {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        requestBody: {
            content: {
                "application/json": components["schemas"]["ProfileUpdateRequest"];
            };
        };
        responses: {
            /** @description Success. */
            200: {
                headers: {
                    /** @description Request correlation identifier. */
                    "X-Correlation-ID"?: string;
                    [name: string]: unknown;
                };
                content: {
                    "application/json": components["schemas"]["CustomerProfileResponse"];
                };
            };
            400: components["responses"]["Error400"];
            401: components["responses"]["Error401"];
            403: components["responses"]["Error403"];
            404: components["responses"]["Error404"];
            422: components["responses"]["Error422"];
            429: components["responses"]["Error429"];
            503: components["responses"]["Error503"];
        };
    };
    createContactChallenge: {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        requestBody: {
            content: {
                "application/json": components["schemas"]["ContactChallengeRequest"];
            };
        };
        responses: {
            /** @description Accepted for asynchronous processing. */
            202: {
                headers: {
                    /** @description Request correlation identifier. */
                    "X-Correlation-ID"?: string;
                    /** @description Suggested polling interval in seconds. */
                    "Retry-After"?: number;
                    [name: string]: unknown;
                };
                content: {
                    "application/json": components["schemas"]["AuthChallengeResponse"];
                };
            };
            400: components["responses"]["Error400"];
            401: components["responses"]["Error401"];
            403: components["responses"]["Error403"];
            404: components["responses"]["Error404"];
            422: components["responses"]["Error422"];
            429: components["responses"]["Error429"];
            503: components["responses"]["Error503"];
        };
    };
    verifyContact: {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        requestBody: {
            content: {
                "application/json": components["schemas"]["ContactVerifyRequest"];
            };
        };
        responses: {
            /** @description Success. */
            200: {
                headers: {
                    /** @description Request correlation identifier. */
                    "X-Correlation-ID"?: string;
                    [name: string]: unknown;
                };
                content: {
                    "application/json": components["schemas"]["CustomerProfileResponse"];
                };
            };
            400: components["responses"]["Error400"];
            401: components["responses"]["Error401"];
            403: components["responses"]["Error403"];
            404: components["responses"]["Error404"];
            409: components["responses"]["Error409"];
            422: components["responses"]["Error422"];
            429: components["responses"]["Error429"];
            503: components["responses"]["Error503"];
        };
    };
    getConfiguration: {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        requestBody?: never;
        responses: {
            /** @description Success. */
            200: {
                headers: {
                    /** @description Request correlation identifier. */
                    "X-Correlation-ID"?: string;
                    [name: string]: unknown;
                };
                content: {
                    "application/json": components["schemas"]["ConfigurationResponse"];
                };
            };
            400: components["responses"]["Error400"];
            422: components["responses"]["Error422"];
            429: components["responses"]["Error429"];
            503: components["responses"]["Error503"];
        };
    };
    autocompletePlaces: {
        parameters: {
            query: {
                input: string;
                language: "en" | "es";
            };
            header?: never;
            path?: never;
            cookie?: never;
        };
        requestBody?: never;
        responses: {
            /** @description Up to five address suggestions. */
            200: {
                headers: {
                    /** @description Request correlation identifier. */
                    "X-Correlation-ID"?: string;
                    [name: string]: unknown;
                };
                content: {
                    "application/json": components["schemas"]["PlacesAutocompleteResponse"];
                };
            };
            401: components["responses"]["Error401"];
            422: components["responses"]["Error422"];
            429: components["responses"]["Error429"];
            503: components["responses"]["Error503"];
        };
    };
    resolvePlace: {
        parameters: {
            query: {
                place_id: string;
                /** @description UI locale; canonical address resolution is stable across locale for quote verification. */
                language?: "en" | "es";
            };
            header?: never;
            path?: never;
            cookie?: never;
        };
        requestBody?: never;
        responses: {
            /** @description Resolved selected location; ephemeral provider enrichment. */
            200: {
                headers: {
                    "X-Correlation-ID"?: string;
                    [name: string]: unknown;
                };
                content: {
                    "application/json": components["schemas"]["LocationResponse"];
                };
            };
            401: components["responses"]["Error401"];
            /** @description A selected place ID and supported language are required. */
            422: {
                headers: {
                    [name: string]: unknown;
                };
                content: {
                    "application/json": components["schemas"]["ApiError"];
                };
            };
            429: components["responses"]["Error429"];
            503: components["responses"]["Error503"];
        };
    };
    listVehicleOptions: {
        parameters: {
            query?: {
                /** @description Opaque cursor from the preceding page; do not decode. */
                cursor?: string;
                limit?: number;
            };
            header?: never;
            path?: never;
            cookie?: never;
        };
        requestBody?: never;
        responses: {
            /** @description Success. */
            200: {
                headers: {
                    /** @description Request correlation identifier. */
                    "X-Correlation-ID"?: string;
                    [name: string]: unknown;
                };
                content: {
                    "application/json": components["schemas"]["VehicleOptionPage"];
                };
            };
            400: components["responses"]["Error400"];
            401: components["responses"]["Error401"];
            403: components["responses"]["Error403"];
            404: components["responses"]["Error404"];
            422: components["responses"]["Error422"];
            429: components["responses"]["Error429"];
            503: components["responses"]["Error503"];
        };
    };
    listServiceTypes: {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        requestBody?: never;
        responses: {
            /** @description Active configured entries. */
            200: {
                headers: {
                    "X-Correlation-ID"?: string;
                    [name: string]: unknown;
                };
                content: {
                    "application/json": components["schemas"]["ServiceTypeListResponse"];
                };
            };
            401: components["responses"]["Error401"];
            429: components["responses"]["Error429"];
            503: components["responses"]["Error503"];
        };
    };
    listPricingVehicleCategories: {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        requestBody?: never;
        responses: {
            /** @description Active configured entries. */
            200: {
                headers: {
                    "X-Correlation-ID"?: string;
                    [name: string]: unknown;
                };
                content: {
                    "application/json": components["schemas"]["PricingVehicleCategoryListResponse"];
                };
            };
            401: components["responses"]["Error401"];
            429: components["responses"]["Error429"];
            503: components["responses"]["Error503"];
        };
    };
    createQuote: {
        parameters: {
            query?: never;
            header?: {
                /** @description Optional safe quote retry key. Same authenticated account, key and exact request replay the original quote; changed input conflicts. Without a key each request creates a new quote. Acceptance always requires its own intent key. */
                "Idempotency-Key"?: string;
            };
            path?: never;
            cookie?: never;
        };
        requestBody: {
            content: {
                "application/json": components["schemas"]["QuoteRequest"];
            };
        };
        responses: {
            /** @description Success. */
            201: {
                headers: {
                    /** @description Request correlation identifier. */
                    "X-Correlation-ID"?: string;
                    [name: string]: unknown;
                };
                content: {
                    "application/json": components["schemas"]["QuoteResponse"];
                };
            };
            400: components["responses"]["Error400"];
            401: components["responses"]["Error401"];
            403: components["responses"]["Error403"];
            404: components["responses"]["Error404"];
            409: components["responses"]["Error409"];
            422: components["responses"]["Error422"];
            429: components["responses"]["Error429"];
            503: components["responses"]["Error503"];
        };
    };
    getQuote: {
        parameters: {
            query?: never;
            header?: never;
            path: {
                quote_id: string;
            };
            cookie?: never;
        };
        requestBody?: never;
        responses: {
            /** @description Success. */
            200: {
                headers: {
                    /** @description Request correlation identifier. */
                    "X-Correlation-ID"?: string;
                    [name: string]: unknown;
                };
                content: {
                    "application/json": components["schemas"]["QuoteResponse"];
                };
            };
            400: components["responses"]["Error400"];
            401: components["responses"]["Error401"];
            403: components["responses"]["Error403"];
            404: components["responses"]["Error404"];
            410: components["responses"]["Error410"];
            422: components["responses"]["Error422"];
            429: components["responses"]["Error429"];
            503: components["responses"]["Error503"];
        };
    };
    validateCoupon: {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        requestBody: {
            content: {
                "application/json": components["schemas"]["CouponValidateRequest"];
            };
        };
        responses: {
            /** @description Success. */
            200: {
                headers: {
                    /** @description Request correlation identifier. */
                    "X-Correlation-ID"?: string;
                    [name: string]: unknown;
                };
                content: {
                    "application/json": components["schemas"]["CouponValidationResponse"];
                };
            };
            400: components["responses"]["Error400"];
            401: components["responses"]["Error401"];
            403: components["responses"]["Error403"];
            404: components["responses"]["Error404"];
            410: components["responses"]["Error410"];
            422: components["responses"]["Error422"];
            429: components["responses"]["Error429"];
            503: components["responses"]["Error503"];
        };
    };
    createPaymentPreparation: {
        parameters: {
            query?: never;
            header: {
                /** @description Generate a fresh UUID per user intent and retain it for retries. Same key and payload replay the original status/body. */
                "Idempotency-Key": string;
            };
            path?: never;
            cookie?: never;
        };
        requestBody: {
            content: {
                "application/json": components["schemas"]["PaymentPreparationRequest"];
            };
        };
        responses: {
            /** @description Success. */
            201: {
                headers: {
                    /** @description Request correlation identifier. */
                    "X-Correlation-ID"?: string;
                    [name: string]: unknown;
                };
                content: {
                    "application/json": components["schemas"]["PaymentPreparationResponse"];
                };
            };
            400: components["responses"]["Error400"];
            401: components["responses"]["Error401"];
            403: components["responses"]["Error403"];
            404: components["responses"]["Error404"];
            409: components["responses"]["Error409"];
            410: components["responses"]["Error410"];
            422: components["responses"]["Error422"];
            429: components["responses"]["Error429"];
            503: components["responses"]["Error503"];
        };
    };
    getPaymentPreparation: {
        parameters: {
            query?: never;
            header?: never;
            path: {
                preparation_id: string;
            };
            cookie?: never;
        };
        requestBody?: never;
        responses: {
            /** @description Success. */
            200: {
                headers: {
                    /** @description Request correlation identifier. */
                    "X-Correlation-ID"?: string;
                    [name: string]: unknown;
                };
                content: {
                    "application/json": components["schemas"]["PaymentPreparationResponse"];
                };
            };
            400: components["responses"]["Error400"];
            401: components["responses"]["Error401"];
            403: components["responses"]["Error403"];
            404: components["responses"]["Error404"];
            422: components["responses"]["Error422"];
            429: components["responses"]["Error429"];
            503: components["responses"]["Error503"];
        };
    };
    requestManualTrip: {
        parameters: {
            query?: never;
            header: {
                /** @description Generate a fresh UUID per user intent and retain it for retries. Same key and payload replay the original status/body. */
                "Idempotency-Key": string;
            };
            path?: never;
            cookie?: never;
        };
        requestBody: {
            content: {
                "application/json": components["schemas"]["ManualTripRequest"];
            };
        };
        responses: {
            /** @description One canonical Trip: pending_quote for legacy requests or pending_confirmation with accepted quote. Never automatic confirmation. */
            201: {
                headers: {
                    /** @description Request correlation identifier. */
                    "X-Correlation-ID"?: string;
                    [name: string]: unknown;
                };
                content: {
                    "application/json": components["schemas"]["TripResponse"];
                };
            };
            400: components["responses"]["Error400"];
            401: components["responses"]["Error401"];
            403: components["responses"]["Error403"];
            404: components["responses"]["Error404"];
            /** @description idempotency_conflict */
            409: {
                headers: {
                    "X-Correlation-ID"?: string;
                    [name: string]: unknown;
                };
                content: {
                    "application/json": components["schemas"]["ApiError"];
                };
            };
            410: components["responses"]["Error410"];
            422: components["responses"]["Error422"];
            429: components["responses"]["Error429"];
            503: components["responses"]["Error503"];
        };
    };
    listTrips: {
        parameters: {
            query?: {
                scope?: "upcoming" | "history" | "all";
                status?: "scheduled" | "driver_en_route" | "driver_arrived" | "in_progress" | "completed" | "cancelled";
                /** @description Opaque cursor from the preceding page; do not decode. */
                cursor?: string;
                limit?: number;
            };
            header?: never;
            path?: never;
            cookie?: never;
        };
        requestBody?: never;
        responses: {
            /** @description Success. */
            200: {
                headers: {
                    /** @description Request correlation identifier. */
                    "X-Correlation-ID"?: string;
                    [name: string]: unknown;
                };
                content: {
                    "application/json": components["schemas"]["TripPage"];
                };
            };
            400: components["responses"]["Error400"];
            401: components["responses"]["Error401"];
            403: components["responses"]["Error403"];
            404: components["responses"]["Error404"];
            422: components["responses"]["Error422"];
            429: components["responses"]["Error429"];
            503: components["responses"]["Error503"];
        };
    };
    createTrip: {
        parameters: {
            query?: never;
            header: {
                /** @description Generate a fresh UUID per user intent and retain it for retries. Same key and payload replay the original status/body. */
                "Idempotency-Key": string;
            };
            path?: never;
            cookie?: never;
        };
        requestBody: {
            content: {
                "application/json": components["schemas"]["TripCreateRequest"];
            };
        };
        responses: {
            /** @description Accepted for asynchronous processing. */
            202: {
                headers: {
                    /** @description Request correlation identifier. */
                    "X-Correlation-ID"?: string;
                    /** @description Suggested polling interval in seconds. */
                    "Retry-After"?: number;
                    [name: string]: unknown;
                };
                content: {
                    "application/json": components["schemas"]["ReservationOperationResponse"];
                };
            };
            400: components["responses"]["Error400"];
            401: components["responses"]["Error401"];
            403: components["responses"]["Error403"];
            404: components["responses"]["Error404"];
            /** @description idempotency_conflict */
            409: {
                headers: {
                    "X-Correlation-ID"?: string;
                    [name: string]: unknown;
                };
                content: {
                    "application/json": components["schemas"]["ApiError"];
                };
            };
            /** @description quote_expired */
            410: {
                headers: {
                    "X-Correlation-ID"?: string;
                    [name: string]: unknown;
                };
                content: {
                    "application/json": components["schemas"]["ApiError"];
                };
            };
            422: components["responses"]["Error422"];
            429: components["responses"]["Error429"];
            503: components["responses"]["Error503"];
        };
    };
    getTrip: {
        parameters: {
            query?: never;
            header?: never;
            path: {
                trip_id: string;
            };
            cookie?: never;
        };
        requestBody?: never;
        responses: {
            /** @description Success. */
            200: {
                headers: {
                    /** @description Request correlation identifier. */
                    "X-Correlation-ID"?: string;
                    [name: string]: unknown;
                };
                content: {
                    "application/json": components["schemas"]["TripResponse"];
                };
            };
            400: components["responses"]["Error400"];
            401: components["responses"]["Error401"];
            403: components["responses"]["Error403"];
            404: components["responses"]["Error404"];
            422: components["responses"]["Error422"];
            429: components["responses"]["Error429"];
            503: components["responses"]["Error503"];
        };
    };
    getTripStatus: {
        parameters: {
            query?: never;
            header?: never;
            path: {
                trip_id: string;
            };
            cookie?: never;
        };
        requestBody?: never;
        responses: {
            /** @description Success. */
            200: {
                headers: {
                    /** @description Request correlation identifier. */
                    "X-Correlation-ID"?: string;
                    [name: string]: unknown;
                };
                content: {
                    "application/json": components["schemas"]["TripStatusResponse"];
                };
            };
            400: components["responses"]["Error400"];
            401: components["responses"]["Error401"];
            403: components["responses"]["Error403"];
            404: components["responses"]["Error404"];
            422: components["responses"]["Error422"];
            429: components["responses"]["Error429"];
            503: components["responses"]["Error503"];
        };
    };
    getReservationOperation: {
        parameters: {
            query?: never;
            header?: never;
            path: {
                operation_id: string;
            };
            cookie?: never;
        };
        requestBody?: never;
        responses: {
            /** @description Success. */
            200: {
                headers: {
                    /** @description Request correlation identifier. */
                    "X-Correlation-ID"?: string;
                    [name: string]: unknown;
                };
                content: {
                    "application/json": components["schemas"]["ReservationOperationResponse"];
                };
            };
            400: components["responses"]["Error400"];
            401: components["responses"]["Error401"];
            403: components["responses"]["Error403"];
            404: components["responses"]["Error404"];
            422: components["responses"]["Error422"];
            429: components["responses"]["Error429"];
            503: components["responses"]["Error503"];
        };
    };
    requestTripCancellation: {
        parameters: {
            query?: never;
            header: {
                /** @description Generate a fresh UUID per user intent and retain it for retries. Same key and payload replay the original status/body. */
                "Idempotency-Key": string;
            };
            path: {
                trip_id: string;
            };
            cookie?: never;
        };
        requestBody: {
            content: {
                "application/json": components["schemas"]["CancellationCreateRequest"];
            };
        };
        responses: {
            /** @description Accepted for asynchronous processing. */
            202: {
                headers: {
                    /** @description Request correlation identifier. */
                    "X-Correlation-ID"?: string;
                    /** @description Suggested polling interval in seconds. */
                    "Retry-After"?: number;
                    [name: string]: unknown;
                };
                content: {
                    "application/json": components["schemas"]["CancellationRequestResponse"];
                };
            };
            400: components["responses"]["Error400"];
            401: components["responses"]["Error401"];
            403: components["responses"]["Error403"];
            404: components["responses"]["Error404"];
            409: components["responses"]["Error409"];
            422: components["responses"]["Error422"];
            429: components["responses"]["Error429"];
            503: components["responses"]["Error503"];
        };
    };
    getCancellationRequest: {
        parameters: {
            query?: never;
            header?: never;
            path: {
                trip_id: string;
                request_id: string;
            };
            cookie?: never;
        };
        requestBody?: never;
        responses: {
            /** @description Success. */
            200: {
                headers: {
                    /** @description Request correlation identifier. */
                    "X-Correlation-ID"?: string;
                    [name: string]: unknown;
                };
                content: {
                    "application/json": components["schemas"]["CancellationRequestResponse"];
                };
            };
            400: components["responses"]["Error400"];
            401: components["responses"]["Error401"];
            403: components["responses"]["Error403"];
            404: components["responses"]["Error404"];
            422: components["responses"]["Error422"];
            429: components["responses"]["Error429"];
            503: components["responses"]["Error503"];
        };
    };
    getLoyaltyBalance: {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        requestBody?: never;
        responses: {
            /** @description Success. */
            200: {
                headers: {
                    /** @description Request correlation identifier. */
                    "X-Correlation-ID"?: string;
                    [name: string]: unknown;
                };
                content: {
                    "application/json": components["schemas"]["LoyaltyBalanceResponse"];
                };
            };
            400: components["responses"]["Error400"];
            401: components["responses"]["Error401"];
            403: components["responses"]["Error403"];
            404: components["responses"]["Error404"];
            422: components["responses"]["Error422"];
            429: components["responses"]["Error429"];
            503: components["responses"]["Error503"];
        };
    };
    listLoyaltyTransactions: {
        parameters: {
            query?: {
                /** @description Opaque cursor from the preceding page; do not decode. */
                cursor?: string;
                limit?: number;
            };
            header?: never;
            path?: never;
            cookie?: never;
        };
        requestBody?: never;
        responses: {
            /** @description Success. */
            200: {
                headers: {
                    /** @description Request correlation identifier. */
                    "X-Correlation-ID"?: string;
                    [name: string]: unknown;
                };
                content: {
                    "application/json": components["schemas"]["LoyaltyTransactionPage"];
                };
            };
            400: components["responses"]["Error400"];
            401: components["responses"]["Error401"];
            403: components["responses"]["Error403"];
            404: components["responses"]["Error404"];
            422: components["responses"]["Error422"];
            429: components["responses"]["Error429"];
            503: components["responses"]["Error503"];
        };
    };
    getReferralSummary: {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        requestBody?: never;
        responses: {
            /** @description Success. */
            200: {
                headers: {
                    /** @description Request correlation identifier. */
                    "X-Correlation-ID"?: string;
                    [name: string]: unknown;
                };
                content: {
                    "application/json": components["schemas"]["ReferralSummaryResponse"];
                };
            };
            400: components["responses"]["Error400"];
            401: components["responses"]["Error401"];
            403: components["responses"]["Error403"];
            404: components["responses"]["Error404"];
            422: components["responses"]["Error422"];
            429: components["responses"]["Error429"];
            503: components["responses"]["Error503"];
        };
    };
    listPromotions: {
        parameters: {
            query?: {
                /** @description Opaque cursor from the preceding page; do not decode. */
                cursor?: string;
                limit?: number;
            };
            header?: never;
            path?: never;
            cookie?: never;
        };
        requestBody?: never;
        responses: {
            /** @description Success. */
            200: {
                headers: {
                    /** @description Request correlation identifier. */
                    "X-Correlation-ID"?: string;
                    [name: string]: unknown;
                };
                content: {
                    "application/json": components["schemas"]["PromotionPage"];
                };
            };
            400: components["responses"]["Error400"];
            401: components["responses"]["Error401"];
            403: components["responses"]["Error403"];
            404: components["responses"]["Error404"];
            422: components["responses"]["Error422"];
            429: components["responses"]["Error429"];
            503: components["responses"]["Error503"];
        };
    };
    listProducts: {
        parameters: {
            query?: {
                type?: "membership" | "package";
                /** @description Opaque cursor from the preceding page; do not decode. */
                cursor?: string;
                limit?: number;
            };
            header?: never;
            path?: never;
            cookie?: never;
        };
        requestBody?: never;
        responses: {
            /** @description Success. */
            200: {
                headers: {
                    /** @description Request correlation identifier. */
                    "X-Correlation-ID"?: string;
                    [name: string]: unknown;
                };
                content: {
                    "application/json": components["schemas"]["ProductPage"];
                };
            };
            400: components["responses"]["Error400"];
            401: components["responses"]["Error401"];
            403: components["responses"]["Error403"];
            404: components["responses"]["Error404"];
            422: components["responses"]["Error422"];
            429: components["responses"]["Error429"];
            503: components["responses"]["Error503"];
        };
    };
    getBlackCard: {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        requestBody?: never;
        responses: {
            /** @description Latest allocation, or null. */
            200: {
                headers: {
                    /** @description Request correlation identifier. */
                    "X-Correlation-ID"?: string;
                    [name: string]: unknown;
                };
                content: {
                    "application/json": components["schemas"]["BlackCardResponse"];
                };
            };
            401: components["responses"]["Error401"];
            429: components["responses"]["Error429"];
            503: components["responses"]["Error503"];
        };
    };
    listMemberships: {
        parameters: {
            query?: {
                /** @description Opaque cursor from the preceding page; do not decode. */
                cursor?: string;
                limit?: number;
            };
            header?: never;
            path?: never;
            cookie?: never;
        };
        requestBody?: never;
        responses: {
            /** @description Success. */
            200: {
                headers: {
                    /** @description Request correlation identifier. */
                    "X-Correlation-ID"?: string;
                    [name: string]: unknown;
                };
                content: {
                    "application/json": components["schemas"]["MembershipPage"];
                };
            };
            400: components["responses"]["Error400"];
            401: components["responses"]["Error401"];
            403: components["responses"]["Error403"];
            404: components["responses"]["Error404"];
            422: components["responses"]["Error422"];
            429: components["responses"]["Error429"];
            503: components["responses"]["Error503"];
        };
    };
    getMembership: {
        parameters: {
            query?: never;
            header?: never;
            path: {
                membership_id: string;
            };
            cookie?: never;
        };
        requestBody?: never;
        responses: {
            /** @description Success. */
            200: {
                headers: {
                    /** @description Request correlation identifier. */
                    "X-Correlation-ID"?: string;
                    [name: string]: unknown;
                };
                content: {
                    "application/json": components["schemas"]["MembershipResponse"];
                };
            };
            400: components["responses"]["Error400"];
            401: components["responses"]["Error401"];
            403: components["responses"]["Error403"];
            404: components["responses"]["Error404"];
            422: components["responses"]["Error422"];
            429: components["responses"]["Error429"];
            503: components["responses"]["Error503"];
        };
    };
    listPackages: {
        parameters: {
            query?: {
                /** @description Opaque cursor from the preceding page; do not decode. */
                cursor?: string;
                limit?: number;
            };
            header?: never;
            path?: never;
            cookie?: never;
        };
        requestBody?: never;
        responses: {
            /** @description Success. */
            200: {
                headers: {
                    /** @description Request correlation identifier. */
                    "X-Correlation-ID"?: string;
                    [name: string]: unknown;
                };
                content: {
                    "application/json": components["schemas"]["PackagePage"];
                };
            };
            400: components["responses"]["Error400"];
            401: components["responses"]["Error401"];
            403: components["responses"]["Error403"];
            404: components["responses"]["Error404"];
            422: components["responses"]["Error422"];
            429: components["responses"]["Error429"];
            503: components["responses"]["Error503"];
        };
    };
    getPackage: {
        parameters: {
            query?: never;
            header?: never;
            path: {
                package_id: string;
            };
            cookie?: never;
        };
        requestBody?: never;
        responses: {
            /** @description Success. */
            200: {
                headers: {
                    /** @description Request correlation identifier. */
                    "X-Correlation-ID"?: string;
                    [name: string]: unknown;
                };
                content: {
                    "application/json": components["schemas"]["PackageResponse"];
                };
            };
            400: components["responses"]["Error400"];
            401: components["responses"]["Error401"];
            403: components["responses"]["Error403"];
            404: components["responses"]["Error404"];
            422: components["responses"]["Error422"];
            429: components["responses"]["Error429"];
            503: components["responses"]["Error503"];
        };
    };
    purchaseProduct: {
        parameters: {
            query?: never;
            header: {
                /** @description Generate a fresh UUID per user intent and retain it for retries. Same key and payload replay the original status/body. */
                "Idempotency-Key": string;
            };
            path?: never;
            cookie?: never;
        };
        requestBody: {
            content: {
                "application/json": components["schemas"]["PurchaseRequest"];
            };
        };
        responses: {
            /** @description Accepted for asynchronous processing. */
            202: {
                headers: {
                    /** @description Request correlation identifier. */
                    "X-Correlation-ID"?: string;
                    /** @description Suggested polling interval in seconds. */
                    "Retry-After"?: number;
                    [name: string]: unknown;
                };
                content: {
                    "application/json": components["schemas"]["PurchaseOperationResponse"];
                };
            };
            400: components["responses"]["Error400"];
            401: components["responses"]["Error401"];
            403: components["responses"]["Error403"];
            404: components["responses"]["Error404"];
            409: components["responses"]["Error409"];
            422: components["responses"]["Error422"];
            429: components["responses"]["Error429"];
            503: components["responses"]["Error503"];
        };
    };
    getPurchaseOperation: {
        parameters: {
            query?: never;
            header?: never;
            path: {
                purchase_id: string;
            };
            cookie?: never;
        };
        requestBody?: never;
        responses: {
            /** @description Success. */
            200: {
                headers: {
                    /** @description Request correlation identifier. */
                    "X-Correlation-ID"?: string;
                    [name: string]: unknown;
                };
                content: {
                    "application/json": components["schemas"]["PurchaseOperationResponse"];
                };
            };
            400: components["responses"]["Error400"];
            401: components["responses"]["Error401"];
            403: components["responses"]["Error403"];
            404: components["responses"]["Error404"];
            422: components["responses"]["Error422"];
            429: components["responses"]["Error429"];
            503: components["responses"]["Error503"];
        };
    };
    listInboxMessages: {
        parameters: {
            query?: {
                unread_only?: boolean;
                /** @description Opaque cursor from the preceding page; do not decode. */
                cursor?: string;
                limit?: number;
            };
            header?: never;
            path?: never;
            cookie?: never;
        };
        requestBody?: never;
        responses: {
            /** @description Success. */
            200: {
                headers: {
                    /** @description Request correlation identifier. */
                    "X-Correlation-ID"?: string;
                    [name: string]: unknown;
                };
                content: {
                    "application/json": components["schemas"]["AppInboxMessagePage"];
                };
            };
            400: components["responses"]["Error400"];
            401: components["responses"]["Error401"];
            403: components["responses"]["Error403"];
            404: components["responses"]["Error404"];
            422: components["responses"]["Error422"];
            429: components["responses"]["Error429"];
            503: components["responses"]["Error503"];
        };
    };
    getInboxMessage: {
        parameters: {
            query?: never;
            header?: never;
            path: {
                message_id: string;
            };
            cookie?: never;
        };
        requestBody?: never;
        responses: {
            /** @description Success. */
            200: {
                headers: {
                    /** @description Request correlation identifier. */
                    "X-Correlation-ID"?: string;
                    [name: string]: unknown;
                };
                content: {
                    "application/json": components["schemas"]["AppInboxMessageResponse"];
                };
            };
            400: components["responses"]["Error400"];
            401: components["responses"]["Error401"];
            403: components["responses"]["Error403"];
            404: components["responses"]["Error404"];
            422: components["responses"]["Error422"];
            429: components["responses"]["Error429"];
            503: components["responses"]["Error503"];
        };
    };
    markInboxMessageRead: {
        parameters: {
            query?: never;
            header?: never;
            path: {
                message_id: string;
            };
            cookie?: never;
        };
        requestBody?: never;
        responses: {
            /** @description Success. */
            200: {
                headers: {
                    /** @description Request correlation identifier. */
                    "X-Correlation-ID"?: string;
                    [name: string]: unknown;
                };
                content: {
                    "application/json": components["schemas"]["AppInboxMessageResponse"];
                };
            };
            400: components["responses"]["Error400"];
            401: components["responses"]["Error401"];
            403: components["responses"]["Error403"];
            404: components["responses"]["Error404"];
            422: components["responses"]["Error422"];
            429: components["responses"]["Error429"];
            503: components["responses"]["Error503"];
        };
    };
    registerDevice: {
        parameters: {
            query?: never;
            header: {
                /** @description Generate a fresh UUID per user intent and retain it for retries. Same key and payload replay the original status/body. */
                "Idempotency-Key": string;
            };
            path?: never;
            cookie?: never;
        };
        requestBody: {
            content: {
                "application/json": components["schemas"]["DeviceRegisterRequest"];
            };
        };
        responses: {
            /** @description Success. */
            201: {
                headers: {
                    /** @description Request correlation identifier. */
                    "X-Correlation-ID"?: string;
                    [name: string]: unknown;
                };
                content: {
                    "application/json": components["schemas"]["DeviceTokenResponse"];
                };
            };
            400: components["responses"]["Error400"];
            401: components["responses"]["Error401"];
            403: components["responses"]["Error403"];
            404: components["responses"]["Error404"];
            409: components["responses"]["Error409"];
            422: components["responses"]["Error422"];
            429: components["responses"]["Error429"];
            503: components["responses"]["Error503"];
        };
    };
    deleteDevice: {
        parameters: {
            query?: never;
            header?: never;
            path: {
                device_id: string;
            };
            cookie?: never;
        };
        requestBody?: never;
        responses: {
            /** @description Success; empty HTTP body. */
            204: {
                headers: {
                    [name: string]: unknown;
                };
                content?: never;
            };
            400: components["responses"]["Error400"];
            401: components["responses"]["Error401"];
            403: components["responses"]["Error403"];
            404: components["responses"]["Error404"];
            422: components["responses"]["Error422"];
            429: components["responses"]["Error429"];
            503: components["responses"]["Error503"];
        };
    };
    listEligiblePopups: {
        parameters: {
            query?: {
                /** @description Opaque cursor from the preceding page; do not decode. */
                cursor?: string;
                limit?: number;
            };
            header?: never;
            path?: never;
            cookie?: never;
        };
        requestBody?: never;
        responses: {
            /** @description Success. */
            200: {
                headers: {
                    /** @description Request correlation identifier. */
                    "X-Correlation-ID"?: string;
                    [name: string]: unknown;
                };
                content: {
                    "application/json": components["schemas"]["PopupPage"];
                };
            };
            400: components["responses"]["Error400"];
            401: components["responses"]["Error401"];
            403: components["responses"]["Error403"];
            404: components["responses"]["Error404"];
            422: components["responses"]["Error422"];
            429: components["responses"]["Error429"];
            503: components["responses"]["Error503"];
        };
    };
    recordPopupImpression: {
        parameters: {
            query?: never;
            header: {
                /** @description Generate a fresh UUID per user intent and retain it for retries. Same key and payload replay the original status/body. */
                "Idempotency-Key": string;
            };
            path: {
                popup_id: string;
            };
            cookie?: never;
        };
        requestBody: {
            content: {
                "application/json": components["schemas"]["PopupImpressionRequest"];
            };
        };
        responses: {
            /** @description Success. */
            201: {
                headers: {
                    /** @description Request correlation identifier. */
                    "X-Correlation-ID"?: string;
                    [name: string]: unknown;
                };
                content: {
                    "application/json": components["schemas"]["PopupImpressionResponse"];
                };
            };
            400: components["responses"]["Error400"];
            401: components["responses"]["Error401"];
            403: components["responses"]["Error403"];
            404: components["responses"]["Error404"];
            409: components["responses"]["Error409"];
            422: components["responses"]["Error422"];
            429: components["responses"]["Error429"];
            503: components["responses"]["Error503"];
        };
    };
    sendAssistantMessage: {
        parameters: {
            query?: never;
            header?: never;
            path?: never;
            cookie?: never;
        };
        requestBody: {
            content: {
                "application/json": components["schemas"]["AssistantMessageRequest"];
            };
        };
        responses: {
            /** @description Assistant reply. */
            200: {
                headers: {
                    /** @description Request correlation identifier. */
                    "X-Correlation-ID"?: string;
                    [name: string]: unknown;
                };
                content: {
                    "application/json": components["schemas"]["AssistantMessageResponse"];
                };
            };
            401: components["responses"]["Error401"];
            422: components["responses"]["Error422"];
            429: components["responses"]["Error429"];
            503: components["responses"]["Error503"];
        };
    };
}
