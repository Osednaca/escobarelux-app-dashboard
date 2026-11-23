<?php

namespace App\Mobile;

use App\Services\GoogleMaps\GoogleMapsService;
use App\Services\GoogleMaps\GoogleMapsUnavailable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;

final class PlacesAutocompleteController
{
    public function __invoke(Request $request, GoogleMapsService $maps)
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

        try {
            $result = $maps->autocomplete($query, $input['language']);
        } catch (GoogleMapsUnavailable) {
            throw new MobileApiException('integration_unavailable', 'This service is temporarily unavailable.', 503, true, [], 30);
        }

        return MobileResponse::data($result);
    }
}
