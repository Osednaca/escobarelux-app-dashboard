<?php

namespace App\Services\GoogleMaps;

use Illuminate\Container\Container;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/** Log a bounded diagnostic vocabulary, never provider content or exception objects. */
final class GoogleMapsDiagnostics
{
    private const OPERATIONS = ['autocomplete', 'place_details', 'compute_routes'];

    private const CATEGORIES = ['provider_http', 'transport', 'invalid_response', 'configuration'];

    private const STATUSES = ['CANCELLED', 'UNKNOWN', 'INVALID_ARGUMENT', 'DEADLINE_EXCEEDED',
        'NOT_FOUND', 'ALREADY_EXISTS', 'PERMISSION_DENIED', 'UNAUTHENTICATED', 'RESOURCE_EXHAUSTED',
        'FAILED_PRECONDITION', 'ABORTED', 'OUT_OF_RANGE', 'UNIMPLEMENTED', 'INTERNAL', 'UNAVAILABLE', 'DATA_LOSS'];

    private const REASONS = ['ACCESS_DENIED', 'SERVICE_DISABLED', 'BILLING_DISABLED', 'API_KEY_INVALID',
        'API_KEY_SERVICE_BLOCKED', 'API_KEY_HTTP_REFERRER_BLOCKED', 'API_KEY_IP_ADDRESS_BLOCKED',
        'API_KEY_ANDROID_APP_BLOCKED', 'API_KEY_IOS_APP_BLOCKED', 'RATE_LIMIT_EXCEEDED',
        'RESOURCE_QUOTA_EXCEEDED', 'CONSUMER_SUSPENDED', 'CONSUMER_INVALID'];

    public static function failure(string $operation, string $category, ?int $httpStatus = null,
        #[\SensitiveParameter] ?array $provider = null): GoogleMapsUnavailable
    {
        $reason = null;
        $details = $provider['error']['details'] ?? [];
        foreach (is_array($details) ? $details : [] as $detail) {
            if (is_array($detail) && ($detail['@type'] ?? null) === 'type.googleapis.com/google.rpc.ErrorInfo') {
                $reason = $detail['reason'] ?? null;
                break;
            }
        }
        $context = self::sanitize(['correlation_id' => self::correlation(), 'operation' => $operation,
            'category' => $category, 'http_status' => $httpStatus,
            'provider_status' => $provider['error']['status'] ?? null, 'provider_reason' => $reason]);
        try {
            Log::warning('google_maps.failure', $context);
        } catch (\Throwable) {
            // A failed log sink must not replace the safe public provider exception.
        }

        return new GoogleMapsUnavailable($context);
    }

    public static function sanitize(#[\SensitiveParameter] array $context): array
    {
        $correlation = $context['correlation_id'] ?? null;
        $status = $context['http_status'] ?? null;

        return ['correlation_id' => is_string($correlation) && Str::isUuid($correlation) ? $correlation : (string) Str::uuid(),
            'operation' => self::value($context['operation'] ?? null, self::OPERATIONS),
            'category' => self::value($context['category'] ?? null, self::CATEGORIES),
            'http_status' => is_int($status) && $status >= 100 && $status <= 599 ? $status : null,
            'provider_status' => self::value($context['provider_status'] ?? null, self::STATUSES),
            'provider_reason' => self::value($context['provider_reason'] ?? null, self::REASONS)];
    }

    private static function value(mixed $value, array $allowed): string
    {
        return is_string($value) && in_array($value, $allowed, true) ? $value : 'UNKNOWN';
    }

    private static function correlation(): string
    {
        $app = Container::getInstance();
        if ($app->bound('request') && ($request = $app->make('request')) instanceof Request) {
            $value = $request->attributes->get('mobile_correlation');
            if (! is_string($value) || ! Str::isUuid($value)) {
                $value = (string) Str::uuid();
                $request->attributes->set('mobile_correlation', $value);
            }

            return $value;
        }

        return (string) Str::uuid();
    }
}
