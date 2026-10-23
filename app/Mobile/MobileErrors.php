<?php

namespace App\Mobile;

use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

final class MobileErrors
{
    public static function render(\Throwable $exception)
    {
        if ($exception instanceof MobileApiException) {
            return MobileResponse::error($exception);
        }
        if ($exception instanceof ValidationException) {
            return MobileResponse::error(new MobileApiException('validation_failed', 'Please check the supplied fields.', 422, false, $exception->errors()));
        }
        $status = $exception instanceof HttpExceptionInterface ? $exception->getStatusCode() : 503;
        $code = match ($status) {
            401 => 'unauthenticated', 403 => 'forbidden', 404 => 'not_found', 405 => 'method_not_allowed', 429 => 'rate_limited', default => 'integration_unavailable',
        };

        return MobileResponse::error(new MobileApiException($code, 'Unable to complete this request.', $status, $status >= 500 || $status === 429, [], $status === 429 ? max(1, (int) ($exception->getHeaders()['Retry-After'] ?? 60)) : null));
    }
}
