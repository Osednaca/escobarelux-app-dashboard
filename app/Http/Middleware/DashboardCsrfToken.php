<?php

namespace App\Http\Middleware;

use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Symfony\Component\HttpFoundation\Cookie;

final class DashboardCsrfToken extends ValidateCsrfToken
{
    public const COOKIE = 'escobarelux_dashboard_xsrf';

    protected function newCookie($request, $config): Cookie
    {
        return new Cookie(
            self::COOKIE, $request->session()->token(),
            $this->availableAt(60 * $config['lifetime']), $config['path'],
            $config['domain'], $config['secure'], false, false,
            $config['same_site'] ?? null, $config['partitioned'] ?? false,
        );
    }

    public static function serialized(): bool
    {
        return EncryptCookies::serialized(self::COOKIE);
    }
}
