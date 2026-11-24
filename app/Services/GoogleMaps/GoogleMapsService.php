<?php

namespace App\Services\GoogleMaps;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/** Request-scoped only: never register as a singleton or persist its Google content. */
class GoogleMapsService
{
    private array $places = [];

    private array $routes = [];

    public function autocomplete(#[\SensitiveParameter] string $input, string $language): array
    {
        $response = $this->send('POST', 'https://places.googleapis.com/v1/places:autocomplete', [
            'input' => $input, 'languageCode' => $language, 'includedRegionCodes' => ['us'],
        ], 'suggestions.placePrediction.placeId,suggestions.placePrediction.text.text', 'autocomplete');
        $suggestions = $response->json('suggestions', []);
        if (! is_array($suggestions)) {
            throw GoogleMapsDiagnostics::failure('autocomplete', 'invalid_response', $response->status());
        }
        $result = [];
        foreach ($suggestions as $suggestion) {
            $prediction = is_array($suggestion) ? ($suggestion['placePrediction'] ?? null) : null;
            $id = is_array($prediction) ? ($prediction['placeId'] ?? null) : null;
            $address = is_array($prediction) ? ($prediction['text']['text'] ?? null) : null;
            if (is_string($id) && trim($id) !== '' && is_string($address) && trim($address) !== '') {
                $result[] = ['place_id' => $id, 'address' => $address];
            }
            if (count($result) === 5) {
                break;
            }
        }

        return $result;
    }

    public function resolve(#[\SensitiveParameter] array $location): array
    {
        $id = $location['place_id'] ?? null;
        if (! is_string($id) || trim($id) === '' || strlen($id) > 255 || preg_match('/[\x00-\x20\x7f]/', $id)) {
            throw GoogleMapsDiagnostics::failure('place_details', 'configuration');
        }
        if (isset($this->places[$id])) {
            return $this->places[$id];
        }
        // A client address, ZIP or coordinate is never an authority for pricing.
        $response = $this->send('GET', 'https://places.googleapis.com/v1/places/'.rawurlencode($id), [],
            'id,formattedAddress,location,addressComponents', 'place_details');
        $data = $response->json();
        if (! is_array($data) || ($data['id'] ?? null) !== $id
            || ! is_string($data['formattedAddress'] ?? null) || trim($data['formattedAddress']) === ''
            || ! is_array($data['addressComponents'] ?? null)) {
            throw GoogleMapsDiagnostics::failure('place_details', 'invalid_response', $response->status());
        }
        $lat = $data['location']['latitude'] ?? null;
        $lng = $data['location']['longitude'] ?? null;
        if ((! is_int($lat) && ! is_float($lat)) || (! is_int($lng) && ! is_float($lng))
            || ! is_finite((float) $lat) || ! is_finite((float) $lng) || abs($lat) > 90 || abs($lng) > 180) {
            throw GoogleMapsDiagnostics::failure('place_details', 'invalid_response', $response->status());
        }
        $country = null;
        $zip = null;
        foreach ($data['addressComponents'] as $component) {
            if (! is_array($component) || ! is_array($component['types'] ?? null)) {
                continue;
            }
            if (in_array('country', $component['types'], true)) {
                $country = $component['shortText'] ?? null;
            }
            if (in_array('postal_code', $component['types'], true)) {
                $postal = $component['longText'] ?? $component['shortText'] ?? null;
                $zip = is_string($postal) && preg_match('/^\d{5}(?:-\d{4})?$/D', $postal) ? substr($postal, 0, 5) : null;
            }
        }
        if ($country !== 'US') {
            throw GoogleMapsDiagnostics::failure('place_details', 'invalid_response', $response->status());
        }

        return $this->places[$id] = [
            'place_id' => $id, 'address' => $data['formattedAddress'],
            'latitude' => $lat, 'longitude' => $lng, 'zip_code' => $zip, 'country' => 'US',
        ];
    }

    public function leg(#[\SensitiveParameter] array $pickup, #[\SensitiveParameter] array $dropoff): array
    {
        $origin = $this->resolve($pickup);
        $destination = $this->resolve($dropoff);
        $key = json_encode([$origin['place_id'], $destination['place_id']], JSON_THROW_ON_ERROR);
        if (isset($this->routes[$key])) {
            return $this->routes[$key];
        }
        $response = $this->send('POST', 'https://routes.googleapis.com/directions/v2:computeRoutes', [
            'origin' => ['placeId' => $origin['place_id']], 'destination' => ['placeId' => $destination['place_id']],
            'travelMode' => 'DRIVE', 'routingPreference' => 'TRAFFIC_UNAWARE', 'computeAlternativeRoutes' => false,
        ], 'routes.distanceMeters,routes.duration', 'compute_routes', 8);
        $route = $response->json('routes.0');
        $distance = is_array($route) ? ($route['distanceMeters'] ?? null) : null;
        $duration = is_array($route) ? ($route['duration'] ?? null) : null;
        if (! is_int($distance) || $distance < 0 || $distance > 10000000
            || ! is_string($duration) || ! preg_match('/^(\d{1,7})(?:\.(\d{1,9}))?s$/D', $duration, $seconds)) {
            throw GoogleMapsDiagnostics::failure('compute_routes', 'invalid_response', $response->status());
        }
        // Monetary calculations use integer metres; duration is informational only.
        $durationSeconds = (int) $seconds[1] + (isset($seconds[2]) && (int) $seconds[2] > 0 ? 1 : 0);

        return $this->routes[$key] = ['origin' => $origin, 'destination' => $destination,
            'distance_meters' => $distance, 'duration_seconds' => $durationSeconds];
    }

    private function client(string $mask, string $operation, int $timeout): PendingRequest
    {
        $key = config('mobile.google_places_key');
        if (! is_string($key) || trim($key) === '') {
            throw GoogleMapsDiagnostics::failure($operation, 'configuration');
        }

        return Http::connectTimeout(3)->timeout($timeout)->withoutRedirecting()->acceptJson()->withHeaders([
            'X-Goog-Api-Key' => $key, 'X-Goog-FieldMask' => $mask,
        ]);
    }

    private function send(string $method, #[\SensitiveParameter] string $url, #[\SensitiveParameter] array $body,
        string $mask, string $operation, int $timeout = 5): Response
    {
        try {
            $client = $this->client($mask, $operation, $timeout);
            $response = $method === 'GET' ? $client->get($url) : $client->post($url, $body);
        } catch (GoogleMapsUnavailable $exception) {
            throw $exception; // Configuration failure has already emitted its one diagnostic.
        } catch (\Throwable) {
            throw GoogleMapsDiagnostics::failure($operation, 'transport');
        }
        try {
            $payload = $response->json();
        } catch (\Throwable) {
            $payload = null;
        }
        if (! $response->successful()) {
            throw GoogleMapsDiagnostics::failure($operation, 'provider_http', $response->status(), is_array($payload) ? $payload : null);
        }
        if (! is_array($payload)) {
            throw GoogleMapsDiagnostics::failure($operation, 'invalid_response', $response->status());
        }

        return $response;
    }
}
