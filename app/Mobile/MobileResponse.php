<?php

namespace App\Mobile;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

final class MobileResponse
{
    public static function correlation(): string
    {
        if (! request()->attributes->has('mobile_correlation')) {
            request()->attributes->set('mobile_correlation', (string) Str::uuid());
        }

        return request()->attributes->get('mobile_correlation');
    }

    public static function data(mixed $data, int $status = 200, ?array $pagination = null): JsonResponse
    {
        $meta = ['correlation_id' => self::correlation()];
        if ($pagination !== null) {
            $meta = $pagination;
        }

        return response()->json(['data' => $data, 'meta' => $meta], $status);
    }

    public static function error(MobileApiException $exception): JsonResponse
    {
        $response = response()->json(['error' => ['code' => $exception->errorCode, 'message' => $exception->getMessage(), 'details' => (object) $exception->details, 'retryable' => $exception->retryable], 'meta' => ['correlation_id' => self::correlation(), 'retry_after_seconds' => $exception->retryAfter]], $exception->status);
        if ($exception->retryAfter !== null) {
            $response->header('Retry-After', (string) $exception->retryAfter);
        }

        return $response->header('Cache-Control', 'no-store, private');
    }
}
