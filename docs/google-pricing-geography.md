# Verified Google geography for pricing

Verified against official Google documentation on 2026-11-23. The adapter reuses
`mobile.google_places_key` / `GOOGLE_API_KEY`, the existing server-only autocomplete
configuration. Enable Places API (New) and Routes API for its Google Cloud project,
restrict the key to those APIs and the backend's network as appropriate, and supply
it outside Git. No provider key belongs in a mobile response or log. No new SDK,
environment variable, paid provider request or account configuration was performed.

## Transport and validation

`App\Services\GoogleMaps\GoogleMapsService` is an ordinary, request-scoped service.
Do not register it as a singleton in a long-running application server. Its methods:

- `autocomplete(input, language)` preserves the existing five-result place ID and
  address DTO; the authenticated controller retains validation and rate limiting.
- `resolve(location)` accepts a selected Place ID, fetches verified address
  components and coordinates, and requires a United States country component.
  Caller-supplied address text, coordinates and ZIP are not pricing authorities.
  Coordinates-only locations cannot be priced by this adapter: the mobile client
  must retain the selected Place ID. Missing or invalid verified ZIP remains null
  and permits distance pricing; no zone or ZIP is inferred from address text.
- `leg(pickup, dropoff)` resolves both places and requests a real driving route.
  It returns `origin`, `destination`, integer `distance_meters` and integer
  `duration_seconds`. Fractional duration rounds upward for display; it does not
  affect fare calculation. A round trip calls each direction independently.

Place Details uses `GET https://places.googleapis.com/v1/places/{encoded-id}` and
the explicit field mask `id,formattedAddress,location,addressComponents`.
Country comes from `country.shortText`, ZIP from `postal_code.longText` or
`shortText`. Five-digit strings retain leading zeroes; ZIP+4 reduces to five digits.
The fields and header authentication follow [Place Details (New)](https://developers.google.com/maps/documentation/places/web-service/place-details).

Compute Routes uses `POST https://routes.googleapis.com/directions/v2:computeRoutes`,
verified `origin.placeId` / `destination.placeId`, `DRIVE`, `TRAFFIC_UNAWARE`, no
alternate routes, and `routes.distanceMeters,routes.duration` as its field mask.
Traffic cannot become an implicit dynamic-price rule. See [Compute Routes](https://developers.google.com/maps/documentation/routes/compute_route_directions)
and [field masks](https://developers.google.com/maps/documentation/routes/choose_fields).
Distance remains integer metres; the pricing engine handles the exact
`metres / 1609.344` calculation and final monetary rounding.

Only fixed HTTPS Google endpoints are used. Credentials are sent in headers;
redirects are disabled. Connect timeout is three seconds, Places timeout five,
Routes eight. Automatic retries are deliberately absent, including quota and
connection failures, to avoid duplicate billed requests. HTTP failures, missing
routes, malformed values, negative/excessive distances, unknown country and invalid
coordinates throw a constant `GoogleMapsUnavailable` with no chained provider
exception or raw payload. The API maps it to its existing safe retryable error.
There is no straight-line-distance, zero-price or arbitrary-distance fallback.

## Content lifetime and audit boundary

The adapter only deduplicates verified Place IDs and directed routes inside its
request instance. It writes no database/cache/files and never logs payloads.
Google's [Places policies](https://developers.google.com/maps/documentation/places/web-service/policies)
and [Routes policies](https://developers.google.com/maps/documentation/routes/policies)
restrict persistent storage of provider content. Place IDs have an explicit
indefinite-storage exception. Some services permit coordinate caching for up to
30 days under the applicable [service-specific terms](https://cloud.google.com/maps-platform/terms/maps-service-terms);
this implementation does not use that exception or claim it applies to addresses,
ZIPs, distance or duration.

Accordingly, callers must separate customer-submitted booking intent from temporary
Google enrichment. Do not copy returned formatted addresses, coordinates, ZIPs,
route metrics or raw responses into permanent `pricing_snapshot`, audit JSON or
Trip metadata. Keep the accepted price, internal tariff/rule decisions, identifiers
and customer-provided booking intent. Historical road metrics cannot be promised
as a retained audit artifact with this adapter; their retention requires separately
verified permission and an enforced retention design. A fresh administrator
simulation may display transient verified geography with Google attribution.

When displaying Google content without a Google map, follow the official
attribution requirements. The mobile agent must retain existing autocomplete
attribution; never present provider results as independently authored geography.

## Observed checks and rollback

Guarded `PricingGoogleMapsTest` and existing `PlacesAutocompleteTest` use mocked
HTTP only. They cover verified-vs-forged geography, ZIP handling, foreign/invalid
places, independent return routes, request-only memoization, invalid route payloads,
missing configuration and safe quota/transport failures. No real provider, Core,
quota or billing validation is claimed. Exact command/results accompany the work
unit in `odd/tasks/pricing-engine.md`.

Rollback the new Google Maps service/exception/test and this guide, restoring the
autocomplete controller's preceding inline transport if necessary. No schema,
production data, secret or Dispatch rollback is involved.
