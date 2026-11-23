<?php

namespace App\Http\Controllers;

use App\Http\Requests\AdminPricingRequest;
use App\Mobile\MobileApiException;
use App\Mobile\Pricing\PlaceResolveController;
use App\Mobile\Pricing\QuoteRequest;
use App\Pricing\Catalog\PricingCatalog;
use App\Pricing\Quotes\QuoteService;
use App\Services\GoogleMaps\GoogleMapsService;
use App\Services\GoogleMaps\GoogleMapsUnavailable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use PDOException;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

final class AdminPricingController
{
    public function index(PricingCatalog $catalog, string $resource = 'service-types')
    {
        abort_unless($resource === 'simulator' || isset(AdminPricingRequest::RESOURCES[$resource]), 404);
        try {
            $configuration = $catalog->read();
        } catch (PDOException|RuntimeException) {
            $configuration = null;
        }

        return Inertia::render('Admin/Pricing', ['section' => $resource, 'available' => $configuration !== null,
            'catalog' => $configuration, 'vehicles' => $configuration['vehicles'] ?? []]);
    }

    public function store(AdminPricingRequest $request, PricingCatalog $catalog, string $resource)
    {
        return $this->write($request, fn () => $catalog->save($request->resource(), $request->validated(), $this->actor($request)), $resource);
    }

    public function update(AdminPricingRequest $request, PricingCatalog $catalog, string $resource, int $id)
    {
        return $this->write($request, fn () => $catalog->save($request->resource(), $request->validated(), $this->actor($request), $id), $resource);
    }

    public function destroy(Request $request, PricingCatalog $catalog, string $resource, int $id)
    {
        return $this->write($request, fn () => $catalog->deactivate(AdminPricingRequest::RESOURCES[$resource], $id, $this->actor($request)), $resource);
    }

    public function simulate(QuoteRequest $request, QuoteService $service)
    {
        try {
            $this->freshAdministrator($request);
            $this->limit($request, 'simulate', 20);

            return response()->json(['data' => $service->preview($request->validated())]);
        } catch (MobileApiException $exception) {
            return response()->json(['message' => $exception->getMessage(), 'code' => $exception->errorCode], $exception->status);
        } catch (HttpExceptionInterface $exception) {
            throw $exception;
        } catch (PDOException|RuntimeException) {
            return $this->unavailable();
        }
    }

    public function places(Request $request, GoogleMapsService $maps)
    {
        $input = $request->validate(['input' => 'required|string|min:2|max:200', 'language' => 'required|in:en,es']);
        $query = trim($input['input']);
        if (mb_strlen($query) < 2) {
            throw ValidationException::withMessages(['input' => 'Enter at least two characters.']);
        }
        try {
            $this->freshAdministrator($request);
            $this->limit($request, 'places', 30);

            return response()->json(['data' => $maps->autocomplete($query, $input['language'])]);
        } catch (GoogleMapsUnavailable|PDOException) {
            return $this->unavailable();
        }
    }

    public function resolvePlace(Request $request, GoogleMapsService $maps)
    {
        $placeId = PlaceResolveController::placeId($request);
        try {
            $this->freshAdministrator($request);
            $this->limit($request, 'places', 30);

            return response()->json(['data' => PlaceResolveController::location($maps->resolve(['place_id' => $placeId]))]);
        } catch (GoogleMapsUnavailable|PDOException) {
            return $this->unavailable();
        }
    }

    private function write(Request $request, callable $operation, string $resource)
    {
        try {
            $result = $operation();
        } catch (PDOException|RuntimeException) {
            return $this->unavailable();
        }

        return $request->expectsJson() ? response()->json(['data' => $result])
            : redirect()->route('dashboard.pricing', ['resource' => $resource])->with('success', 'Configuración de precios guardada.');
    }

    private function actor(Request $request): int
    {
        return (int) $request->user('dashboard')->getAuthIdentifier();
    }

    private function freshAdministrator(Request $request): void
    {
        abort_unless(DB::connection(config('core.connection'))->table('users')->where('id', $this->actor($request))->value('role') === 'admin', 403);
    }

    private function limit(Request $request, string $operation, int $maximum): void
    {
        $key = 'pricing-admin:'.$operation.':'.$this->actor($request);
        abort_if(RateLimiter::tooManyAttempts($key, $maximum), 429, 'Please try again later.',
            ['Retry-After' => (string) max(1, RateLimiter::availableIn($key))]);
        RateLimiter::hit($key, 60);
    }

    private function unavailable()
    {
        return response()->json(['message' => 'El módulo de precios no está disponible temporalmente.'], 503);
    }
}
