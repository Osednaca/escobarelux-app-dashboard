<?php

use App\Mobile\MobileCustomerMiddleware;
use App\Mobile\PlacesAutocompleteController;
use App\Mobile\Trips\ManualTripController;
use App\Mobile\Trips\TripApiController;
use Illuminate\Support\Facades\Route;

Route::middleware(MobileCustomerMiddleware::class)->group(function () {
    Route::get('places/autocomplete', PlacesAutocompleteController::class)->name('mobile.places.autocomplete');
    Route::get('vehicles', [TripApiController::class, 'vehicles'])->name('mobile.vehicles');
    Route::get('trips', [TripApiController::class, 'index'])->name('mobile.trips');
    Route::post('trips/requests', ManualTripController::class)->name('mobile.trips.requests');
    Route::get('trips/{trip_id}', [TripApiController::class, 'show'])->name('mobile.trip');
    Route::get('trips/{trip_id}/status', [TripApiController::class, 'status'])->name('mobile.trip-status');

    foreach (['quotes', 'payments/preparations', 'trips', 'product-purchases', 'coupons/validate',
        'trips/{trip_id}/cancellation-requests'] as $path) {
        Route::post($path, [TripApiController::class, 'unavailable'])->name('mobile.write.'.str_replace('/', '.', $path));
    }
    foreach (['quotes/{quote_id}', 'payments/preparations/{preparation_id}',
        'reservation-operations/{operation_id}', 'product-purchases/{purchase_id}',
        'trips/{trip_id}/cancellation-requests/{request_id}'] as $path) {
        Route::get($path, [TripApiController::class, 'missing'])->name('mobile.read.'.str_replace('/', '.', $path));
    }
});
