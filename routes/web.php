<?php

use App\Http\Controllers\DashboardPreviewController;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\RequireDashboardPreview;
use Illuminate\Support\Facades\Route;

// Synthetic local preview: no authentication, persistent session or business API.
Route::withoutMiddleware('web')
    ->middleware(RequireDashboardPreview::class)
    ->group(function () {
        Route::get('/', fn () => redirect('/admin'))->name('dashboard.preview.entry');
        Route::get('/admin/{section?}', DashboardPreviewController::class)
            ->middleware(HandleInertiaRequests::class)
            ->name('dashboard.preview');
    });
