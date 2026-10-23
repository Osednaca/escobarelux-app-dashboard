<?php

namespace App\Mobile;

use Closure;
use Illuminate\Http\Request;

final class MobileCustomerMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        $token = $request->bearerToken() ? MobileToken::findToken($request->bearerToken()) : null;
        $user = $token?->tokenable;
        if (! $token || ! $user instanceof MobileUser || $user->role !== 'customer' || ($token->expires_at && $token->expires_at->isPast()) || ! $token->can('mobile')) {
            throw new MobileApiException('unauthenticated', 'Please sign in again.', 401);
        }
        $user->customer();
        $user->withAccessToken($token);
        $request->setUserResolver(fn () => $user);

        return $next($request);
    }
}
