<?php

namespace App\Mobile;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;

final class PlacesAutocompleteController
{
    public function __invoke(Request $request)
    {
        $input = $request->validate([
            'input' => ['required', 'string', 'min:2', 'max:200'],
            'language' => ['required', Rule::in(['en', 'es'])],
        ]);
        $query = trim($input['input']);
        if (mb_strlen($query) < 2) {
            throw new MobileApiException('validation_failed', 'Please check the supplied fields.', 422);
        }

        $limit = 'mobile-places:'.$request->user()->getKey();
        if (RateLimiter::tooManyAttempts($limit, 30)) {
            throw new MobileApiException('rate_limited', 'Please try again later.', 429, true, [], max(1, RateLimiter::availableIn($limit)));
        }
        RateLimiter::hit($limit, 60);

        $key = config('mobile.google_places_key');
        if (! is_string($key) || trim($key) === '') {
            throw new MobileApiException('integration_unavailable', 'This service is temporarily unavailable.', 503, true, [], 30);
        }

        try {
            $response = Http::timeout(5)->acceptJson()->withHeaders([
                'X-Goog-Api-Key' => $key,
                'X-Goog-FieldMask' => 'suggestions.placePrediction.placeId,suggestions.placePrediction.text.text',
            ])->post('https://places.googleapis.com/v1/places:autocomplete', [
                'input' => $query,
                'languageCode' => $input['language'],
                'includedRegionCodes' => ['us'],
            ]);
            if (! $response->successful()) {
                throw new \RuntimeException('Places request failed');
            }
            $suggestions = $response->json('suggestions', []);
            if (! is_array($suggestions)) {
                throw new \RuntimeException('Invalid Places response');
            }
            $result = [];
            foreach ($suggestions as $suggestion) {
                $prediction = is_array($suggestion) ? ($suggestion['placePrediction'] ?? null) : null;
                $id = is_array($prediction) ? ($prediction['placeId'] ?? null) : null;
                $address = is_array($prediction) ? ($prediction['text']['text'] ?? null) : null;
                if (is_string($id) && $id !== '' && is_string($address) && $address !== '') {
                    $result[] = ['place_id' => $id, 'address' => $address];
                }
                if (count($result) === 5) {
                    break;
                }
            }
        } catch (\Throwable) {
            throw new MobileApiException('integration_unavailable', 'This service is temporarily unavailable.', 503, true, [], 30);
        }

        return MobileResponse::data($result);
    }
}
