<?php

namespace App\Mobile;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

final class MobileMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        MobileResponse::correlation();
        try {
            if (in_array($request->method(), ['POST', 'PATCH', 'PUT']) && $request->getContent() !== '') {
                if (! $request->isJson()) {
                    throw new MobileApiException('validation_failed', 'A JSON object is required.', 422);
                }
                $json = json_decode($request->getContent());
                if (json_last_error() !== JSON_ERROR_NONE || (! $json instanceof \stdClass && $json !== [])) {
                    throw new MobileApiException('validation_failed', 'A valid JSON object is required.', 422);
                }
            }

            return $next($request)->header('Cache-Control', 'no-store, private')->header('X-Correlation-ID', MobileResponse::correlation());
        } catch (MobileApiException $exception) {
            return MobileResponse::error($exception);
        } catch (ValidationException $exception) {
            return MobileResponse::error(new MobileApiException('validation_failed', 'Please check the supplied fields.', 422, false, $exception->errors()));
        } catch (\Throwable $exception) {
            if ($exception instanceof HttpExceptionInterface && $exception->getStatusCode() === 429) {
                return MobileResponse::error(new MobileApiException('rate_limited', 'Please try again later.', 429, true, [], max(1, (int) ($exception->getHeaders()['Retry-After'] ?? 60))));
            }

            return MobileResponse::error(new MobileApiException('integration_unavailable', 'This service is temporarily unavailable.', 503, true));
        }
    }
}
