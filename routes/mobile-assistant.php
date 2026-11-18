<?php

use App\Mobile\AssistantController;
use App\Mobile\MobileCustomerMiddleware;
use Illuminate\Support\Facades\Route;

Route::middleware(MobileCustomerMiddleware::class)->group(function () {
    Route::post('assistant/messages', AssistantController::class)->name('mobile.assistant.messages');
});
