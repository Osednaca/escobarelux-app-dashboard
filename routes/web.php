<?php

use App\Http\Controllers\AdminBlackCardController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AdminInboxController;
use App\Http\Controllers\AdminManualTripController;
use App\Http\Controllers\AdminPricingController;
use App\Http\Controllers\AdminPushCampaignController;
use App\Http\Controllers\AdminSessionController;
use App\Http\Controllers\DashboardPreviewController;
use App\Http\Middleware\HandleAdminInertiaRequests;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\RequireDashboardPreview;
use App\Http\Requests\AdminPricingRequest;
use Illuminate\Support\Facades\Route;

// Synthetic local preview: no authentication, persistent session or business API.
Route::withoutMiddleware('web')
    ->middleware(RequireDashboardPreview::class)
    ->group(function () {
        Route::get('/preview/admin/{section?}', DashboardPreviewController::class)
            ->middleware(HandleInertiaRequests::class)
            ->name('dashboard.preview');
    });

Route::middleware(HandleAdminInertiaRequests::class)->group(function () {
    Route::middleware('guest:dashboard')->group(function () {
        Route::get('/admin/login', [AdminSessionController::class, 'create'])->name('dashboard.login');
        Route::post('/admin/login', [AdminSessionController::class, 'store'])->name('dashboard.login.store');
    });

    Route::middleware(['auth:dashboard', 'can:access-dashboard'])->group(function () {
        Route::get('/', fn () => redirect()->route('dashboard.home'))->name('dashboard.entry');
        Route::post('/admin/logout', [AdminSessionController::class, 'destroy'])->name('dashboard.logout');
        Route::get('/admin/products', [AdminBlackCardController::class, 'index'])->name('dashboard.black-card');
        Route::post('/admin/products/plans', [AdminBlackCardController::class, 'savePlan']);
        Route::put('/admin/products/plans/{plan}', [AdminBlackCardController::class, 'savePlan'])->whereNumber('plan');
        Route::post('/admin/products/assignments', [AdminBlackCardController::class, 'assign']);
        Route::post('/admin/products/assignments/{assignment}/usage', [AdminBlackCardController::class, 'consume'])->whereNumber('assignment');
        Route::post('/admin/products/assignments/{assignment}/cancel', [AdminBlackCardController::class, 'cancel'])->whereNumber('assignment');
        Route::post('/admin/trips/{trip}/quote', [AdminManualTripController::class, 'quote'])->whereNumber('trip')->name('dashboard.trips.quote');
        Route::post('/admin/trips/{trip}/confirm', [AdminManualTripController::class, 'confirm'])->whereNumber('trip')->name('dashboard.trips.confirm');
        Route::post('/admin/trips/{trip}/calendar-sync', [AdminManualTripController::class, 'calendarSync'])->whereNumber('trip')->name('dashboard.trips.calendar');
        Route::post('/admin/campaigns/push', [AdminPushCampaignController::class, 'send'])->name('dashboard.push.send');
        Route::post('/admin/campaigns/push/audience', [AdminPushCampaignController::class, 'preview'])->name('dashboard.push.audience');
        Route::get('/admin/campaigns/push/customers', [AdminPushCampaignController::class, 'customers'])->name('dashboard.push.customers');
        Route::post('/admin/campaigns/inbox', [AdminInboxController::class, 'publish'])->name('dashboard.inbox.publish');
        Route::post('/admin/campaigns/inbox/audience', [AdminInboxController::class, 'preview'])->name('dashboard.inbox.audience');
        Route::get('/admin/campaigns/inbox/customers', [AdminInboxController::class, 'customers'])->name('dashboard.inbox.customers');
        Route::get('/admin/pricing/places/resolve', [AdminPricingController::class, 'resolvePlace'])->name('dashboard.pricing.places.resolve');
        Route::get('/admin/pricing/places', [AdminPricingController::class, 'places'])->name('dashboard.pricing.places');
        Route::post('/admin/pricing/simulator', [AdminPricingController::class, 'simulate'])->name('dashboard.pricing.simulator');
        Route::get('/admin/pricing/{resource?}', [AdminPricingController::class, 'index'])->name('dashboard.pricing');
        Route::post('/admin/pricing/{resource}', [AdminPricingController::class, 'store'])
            ->whereIn('resource', array_keys(AdminPricingRequest::RESOURCES))->name('dashboard.pricing.store');
        Route::put('/admin/pricing/{resource}/{id}', [AdminPricingController::class, 'update'])
            ->whereIn('resource', array_keys(AdminPricingRequest::RESOURCES))->whereNumber('id')->name('dashboard.pricing.update');
        Route::delete('/admin/pricing/{resource}/{id}', [AdminPricingController::class, 'destroy'])
            ->whereIn('resource', array_keys(AdminPricingRequest::RESOURCES))->whereNumber('id')->name('dashboard.pricing.destroy');
        Route::get('/admin/{section?}', AdminDashboardController::class)->name('dashboard.home');
    });
});
