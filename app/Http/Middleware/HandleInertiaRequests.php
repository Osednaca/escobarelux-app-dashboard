<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

final class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'dashboard';

    public function share(Request $request): array
    {
        // No identity, business records, credentials or provider configuration.
        return ['preview' => ['enabled' => true, 'synthetic' => true]];
    }
}
