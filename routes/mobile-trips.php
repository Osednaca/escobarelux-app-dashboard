<?php

use App\Mobile\MobileCustomerMiddleware;
use App\Mobile\PlacesAutocompleteController;
use App\Mobile\Pricing\PlaceResolveController;
use App\Mobile\Pricing\QuoteController;
use App\Mobile\Trips\ManualTripController;
use App\Mobile\Trips\TripApiController;
use Illuminate\Support\Facades\Route;

Route::middleware(MobileCustomerMiddleware::class)->group(function () {
    Route::get('places/autocomplete', PlacesAutocompleteController::class)->name('mobile.places.autocomplete');
    Route::get('places/resolve', PlaceResolveController::class)->name('mobile.places.resolve');
    Route::get('vehicles', [TripApiController::class, 'vehicles'])->name('mobile.vehicles');
    Route::get('service-types', [QuoteController::class, 'services'])->name('mobile.service-types');
    Route::get('vehicle-categories', [QuoteController::class, 'categories'])->name('mobile.vehicle-categories');
    Route::post('quotes', [QuoteController::class, 'store'])->name('mobile.write.quotes');
    Route::get('quotes/{quote_id}', [QuoteController::class, 'show'])->name('mobile.read.quotes.{quote_id}');
    Route::get('trips', [TripApiController::class, 'index'])->name('mobile.trips');
    Route::post('trips/requests', ManualTripController::class)->name('mobile.trips.requests');
    Route::get('trips/{trip_id}', [TripApiController::class, 'show'])->name('mobile.trip');
    Route::get('trips/{trip_id}/status', [TripApiController::class, 'status'])->name('mobile.trip-status');

    foreach (['payments/preparations', 'trips', 'product-purchases', 'coupons/validate',
        'trips/{trip_id}/cancellation-requests'] as $path) {
        Route::post($path, [TripApiController::class, 'unavailable'])->name('mobile.write.'.str_replace('/', '.', $path));
    }
    foreach (['payments/preparations/{preparation_id}',
        'reservation-operations/{operation_id}', 'product-purchases/{purchase_id}',
        'trips/{trip_id}/cancellation-requests/{request_id}'] as $path) {
        Route::get($path, [TripApiController::class, 'missing'])->name('mobile.read.'.str_replace('/', '.', $path));
    }
});
