<?php

use App\Mobile\BlackCardController;
use App\Mobile\Engagement\EngagementController;
use App\Mobile\MobileCustomerMiddleware;
use Illuminate\Support\Facades\Route;

Route::middleware(MobileCustomerMiddleware::class)->group(function () {
    Route::get('black-card', BlackCardController::class);
    Route::get('loyalty/balance', [EngagementController::class, 'balance']);
    Route::get('loyalty/transactions', [EngagementController::class, 'transactions']);
    Route::get('referrals', [EngagementController::class, 'referrals']);
    foreach (['promotions', 'products'] as $kind) {
        Route::get($kind, [EngagementController::class, 'catalog'])->defaults('kind', $kind);
    }
    foreach (['memberships', 'packages'] as $kind) {
        Route::get($kind, [EngagementController::class, 'holdings'])->defaults('kind', $kind);
        Route::get($kind.'/{id}', [EngagementController::class, 'holdings'])->defaults('kind', $kind);
    }
    Route::get('messages', [EngagementController::class, 'messages']);
    Route::get('messages/{id}', [EngagementController::class, 'message']);
    Route::post('messages/{id}/read', [EngagementController::class, 'message']);
    Route::post('devices', [EngagementController::class, 'registerDevice'])->name('mobile.registerDevice');
    Route::delete('devices/{id}', [EngagementController::class, 'deleteDevice']);
    Route::get('campaigns/popups', [EngagementController::class, 'popups']);
    Route::post('campaigns/popups/{id}/impressions', [EngagementController::class, 'impression'])->name('mobile.recordPopupImpression');
});
