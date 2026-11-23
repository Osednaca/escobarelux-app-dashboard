<?php

namespace App\Mobile\Pricing;

use App\Mobile\MobileApiException;
use App\Mobile\MobileResponse;
use App\Services\GoogleMaps\GoogleMapsService;
use App\Services\GoogleMaps\GoogleMapsUnavailable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

/** Selected Google details are returned ephemerally, never cached or logged. */
final class PlaceResolveController
{
    public function __invoke(Request $request, GoogleMapsService $maps)
    {
        $placeId = self::placeId($request);
        $key = 'mobile-pricing-places:'.$request->user()->customerId();
        if (RateLimiter::tooManyAttempts($key, 30)) {
            throw new MobileApiException('rate_limited', 'Please try again later.', 429, true, [],
                max(1, RateLimiter::availableIn($key)));
        }
        RateLimiter::hit($key, 60);
        try {
            return MobileResponse::data(self::location($maps->resolve(['place_id' => $placeId])));
        } catch (GoogleMapsUnavailable) {
            throw new MobileApiException('pricing_unavailable', 'Verified geography is temporarily unavailable.', 503, true, [], 30);
        }
    }

    public static function placeId(Request $request): string
    {
        $input = $request->validate([
            'place_id' => ['required', 'string', 'min:1', 'max:255', 'regex:/^[^\x00-\x20\x7f]+$/D'],
            'language' => 'sometimes|in:en,es',
        ]);

        // Resolve/quote use the same canonical provider locale. An autocomplete
        // UI language must not produce a different address during verification.
        return $input['place_id'];
    }

    public static function location(array $place): array
    {
        return array_intersect_key($place, array_flip(['address', 'place_id', 'latitude', 'longitude']));
    }
}
