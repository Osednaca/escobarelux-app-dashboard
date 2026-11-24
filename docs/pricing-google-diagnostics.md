# Safe Google pricing diagnostics

The Google Maps adapter emits one warning named `google_maps.failure` for a
provider, transport, configuration or response-validation failure. The existing
public exception message, API status/envelope, timeouts, lack of retries and
request-local caching behaviour remain unchanged. No pricing rule or quote data
is modified by this diagnostic feature.

## Where to look

The existing `single` channel writes warnings to
`storage/logs/customer-platform.log`, not `laravel.log`. It must be writable by
the application. API exception reporting is deliberately suppressed elsewhere;
this explicit warning is independent of exception-reporting suppression. Do not
enable raw HTTP/debug/exception logging to investigate a fare failure.

Every event contains exactly these fields:

| Field | Accepted content |
| --- | --- |
| `correlation_id` | Existing request correlation UUID, or a generated UUID. Request headers are not trusted as identifiers. |
| `operation` | `autocomplete`, `place_details`, `compute_routes`. |
| `category` | `configuration`, `transport`, `provider_http`, `invalid_response`. |
| `http_status` | Integer 100–599 when a response exists; otherwise null. |
| `provider_status` | Explicit allowlisted Google status, otherwise `UNKNOWN`. |
| `provider_reason` | Explicit allowlisted typed `google.rpc.ErrorInfo` reason, otherwise `UNKNOWN`. The provider's domain is not recorded. |

No URL, query, key, header, request/response body, provider message, customer
identifier, address, ZIP, Place ID, coordinate, SQL or exception object is logged.
Exception serialization retains only its constant safe message and bounded
diagnostics; raw trace arguments and chained HTTP exceptions are excluded.

Example technical event (illustrative UUID):

```json
{
  "correlation_id": "e88ac655-9cb5-4d24-ac33-7842418a5593",
  "operation": "compute_routes",
  "category": "provider_http",
  "http_status": 403,
  "provider_status": "PERMISSION_DENIED",
  "provider_reason": "ACCESS_DENIED"
}
```

`ACCESS_DENIED` is included because the authorized live investigation observed
that exact reason. It identifies a rejected Google operation; it does not alone
prove that billing, service enablement or a specific key restriction is the cause.
Google Cloud changes require separate operator authorization. Unknown codes are
never copied verbatim into the log, even if they resemble an error reason.

### Observed live failure and operator action

The authorized investigation made five Google calls with the existing effective
server key: autocomplete and Details succeeded for both public locations, then
Compute Routes returned **403 / PERMISSION_DENIED / ACCESS_DENIED**. Both verified
locations had US ZIP information. No quote, Trip, payment, database connection or
Google project setting was created/changed. Cached and environment key values were
compared only for equality and matched; the cached quote/resolve handlers were current.

In the Google Cloud project that owns this same key, check that **Routes API is
enabled** and **Routes API is permitted by the key's API restrictions**, preserving
the existing Places API permissions and appropriate application restrictions.
Project billing must also satisfy Google's prerequisites. Generic ACCESS_DENIED
does not identify which of these settings is responsible. Follow Google's
[Routes setup and key guide](https://developers.google.com/maps/documentation/routes/get-api-key)
and [error guidance](https://developers.google.com/maps/documentation/routes/handle-errors).
No console session or credential restriction was changed by the diagnostic code.

After access is corrected, retry the existing booking. A subsequent adapter failure
emits the safe warning above, correlated with the API response's existing UUID.
The logging change introduces no new mobile DTO or payment/reservation behavior.

Malformed JSON/route data or invalid country/coordinates emit `invalid_response`.
Missing configuration/unusable input emits `configuration`; transport exceptions
emit `transport` without retaining their messages. A failure already diagnosed
by the adapter is rethrown without a second warning. Successful calls emit none.
If the logger itself fails, the safe public exception still wins.

## Verification and references

`GoogleMapsDiagnosticsTest` uses isolated application configuration and mocked
HTTP only. It checks known 403/429 reasons, observed `ACCESS_DENIED`, unknown and
malicious provider fields, transport/shape/configuration failures, exactly-once
logging, safe correlations, serialization, log-sink failures and no success logs.
Run the repository's guarded PHPUnit command with
`--filter 'GoogleMapsDiagnosticsTest|PricingGoogleMapsTest|PlacesAutocompleteTest'`.
The existing provider behaviour tests are retained.

Observed verification: focused provider/diagnostics tests **50 / 249 assertions**,
PHP lint/Pint/whitespace PASS. Final guarded backend suite **463 tests / 4,579
assertions**, zero failures/errors/skips, 61.030 seconds / 72 MB. No further live
provider request was used to test logging; privacy/error branches use mocked HTTP.

The parsing uses the documented `error.status` and typed `error.details` fields:
[Google PHP error details](https://docs.cloud.google.com/php/getting-started/troubleshooting)
and [Google ErrorReason values](https://docs.cloud.google.com/php/docs/reference/common-protos/latest/Api.ErrorReason).
No arbitrary error messages or metadata from those payloads are retained.
