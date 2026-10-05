<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class RequireDashboardPreview
{
    public function handle(Request $request, Closure $next): Response
    {
        // Inertia and Laravel response factories require a store even without web
        // session middleware. This request has no persistent state or cookies.
        $sessions = app('session');
        $originalDriver = $sessions->getDefaultDriver();
        $sessions->setDefaultDriver('array');
        app()->instance('session.store', $sessions->driver('array'));

        try {
            // Inspect the socket peer, never proxy headers or Request::ip().
            abort_unless(
                config('dashboard.preview_enabled') === true
                && app()->environment(['local', 'testing'])
                && in_array($request->server('REMOTE_ADDR'), ['127.0.0.1', '::1'], true),
                404,
            );

            $response = $next($request);
            $response->headers->set('Cache-Control', 'no-store, private');
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');

            return $response;
        } finally {
            $sessions->setDefaultDriver($originalDriver);
        }
    }
}
