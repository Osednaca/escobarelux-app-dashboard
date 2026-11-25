<?php

use App\Auth\CoreAuthenticationUnavailable;
use App\Http\Middleware\DashboardCsrfToken;
use App\Mobile\MobileApiException;
use App\Mobile\MobileErrors;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Http\Request;

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        apiPrefix: 'api/v1',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: ['127.0.0.1', '::1'], headers: Request::HEADER_X_FORWARDED_PROTO);
        $middleware->web(replace: [ValidateCsrfToken::class => DashboardCsrfToken::class]);
        $middleware->redirectGuestsTo(fn () => route('dashboard.login'));
        $middleware->redirectUsersTo(fn () => route('dashboard.home'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontReport(MobileApiException::class);
        $exceptions->dontReportWhen(fn (Throwable $exception) => request()->is('api/v1/*'));
        $exceptions->render(function (Throwable $exception, Request $request) {
            if (! $request->is('api/v1/*')) {
                return null;
            }

            return MobileErrors::render($exception);
        });
        $exceptions->dontReport(CoreAuthenticationUnavailable::class);
        $exceptions->render(function (CoreAuthenticationUnavailable $exception, Request $request) {
            return response($exception->getMessage(), 503)
                ->header('Cache-Control', 'no-store, private');
        });
    })
    ->create();

$app->dontMergeFrameworkConfiguration();

return $app;
