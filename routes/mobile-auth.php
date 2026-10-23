<?php

use App\Mobile\MobileAuthController;
use App\Mobile\MobileConfigurationController;
use App\Mobile\MobileCustomerMiddleware;
use Illuminate\Support\Facades\Route;

Route::get('configuration', MobileConfigurationController::class);
Route::post('auth/register', [MobileAuthController::class, 'register']);
Route::post('auth/login', [MobileAuthController::class, 'login']);
foreach (['auth/phone/challenges', 'auth/phone/verify', 'auth/social/challenges', 'auth/google', 'auth/apple'] as $path) {
    Route::post($path, [MobileAuthController::class, 'unavailable']);
}
Route::middleware(MobileCustomerMiddleware::class)->group(function () {
    Route::get('auth/me', [MobileAuthController::class, 'me']);
    Route::post('auth/logout', [MobileAuthController::class, 'logout']);
    Route::get('profile', [MobileAuthController::class, 'profile']);
    Route::patch('profile', [MobileAuthController::class, 'update']);
    Route::post('profile/contact-challenges', [MobileAuthController::class, 'unavailable']);
    Route::post('profile/contact-verifications', [MobileAuthController::class, 'unavailable']);
});
