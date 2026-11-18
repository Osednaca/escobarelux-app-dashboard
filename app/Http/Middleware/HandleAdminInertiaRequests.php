<?php

namespace App\Http\Middleware;

use App\Auth\CoreUser;
use Closure;
use Illuminate\Http\Request;
use Inertia\Middleware;
use Symfony\Component\HttpFoundation\Response;

final class HandleAdminInertiaRequests extends Middleware
{
    protected $rootView = 'dashboard';

    public function share(Request $request): array
    {
        return [...parent::share($request), 'auth' => function () use ($request): array {
            $user = $request->user('dashboard');

            return ['user' => $user instanceof CoreUser ? $user->jsonSerialize() : null];
        }, 'flash' => fn (): array => [
            'success' => $request->hasSession() ? $request->session()->get('success') : null,
            'warning' => $request->hasSession() ? $request->session()->get('warning') : null,
        ]];
    }

    public function handle(Request $request, Closure $next): Response
    {
        $response = parent::handle($request, $next);
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');

        return $response;
    }
}
