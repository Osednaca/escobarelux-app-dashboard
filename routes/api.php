<?php

use App\Mobile\MobileMiddleware;
use Illuminate\Support\Facades\Route;

Route::middleware(MobileMiddleware::class)->group(function () {
    require __DIR__.'/mobile-auth.php';
    foreach (['mobile-engagement.php', 'mobile-trips.php', 'mobile-assistant.php'] as $file) {
        if (is_file(__DIR__.'/'.$file)) {
            require __DIR__.'/'.$file;
        }
    }
});
