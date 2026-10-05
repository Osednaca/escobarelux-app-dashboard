<?php

use App\Providers\AppServiceProvider;
use App\Providers\MoovsServiceProvider;
use Inertia\ServiceProvider;

return [
    AppServiceProvider::class,
    MoovsServiceProvider::class,
    ServiceProvider::class,
];
