<?php

namespace App\Mobile;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

final class MobileIdempotency
{
    /** Read-only probe before provider work; the mutation still uses run's lock. */
    public static function replay(Request $request, string $operation)
    {
        [$key, $hash] = self::intent($request);
        $row = DB::connection(config('core.connection'))->table('mobile_idempotency')
            ->where(['user_id' => $request->user()->id, 'operation' => $operation, 'intent_key' => $key])->first();
        if ($row === null) {
            return null;
        }
        if (! hash_equals($row->request_hash, $hash)) {
            throw new MobileApiException('idempotency_conflict', 'Use the original request for this intent.', 409);
        }

        return $row->response_status === null ? null : self::response($request, $row);
    }

    public static function run(Request $request, string $operation, callable $callback)
    {
        [$key, $hash] = self::intent($request);
        $db = DB::connection(config('core.connection'));

        return $db->transaction(function () use ($request, $operation, $key, $hash, $db, $callback) {
            $scope = ['user_id' => $request->user()->id, 'operation' => $operation, 'intent_key' => $key];
            $db->table('mobile_idempotency')->insertOrIgnore($scope + ['request_hash' => $hash, 'created_at' => now(), 'updated_at' => now()]);
            $row = $db->table('mobile_idempotency')->where($scope)->lockForUpdate()->first();
            if (! hash_equals($row->request_hash, $hash)) {
                throw new MobileApiException('idempotency_conflict', 'Use the original request for this intent.', 409);
            }
            if ($row->response_status !== null) {
                return self::response($request, $row);
            }
            // Provider work must happen before this row lock and domain transaction.
            $response = $callback();
            $db->table('mobile_idempotency')->where('id', $row->id)->update(['response_status' => $response->getStatusCode(), 'response_body' => $response->getContent(), 'updated_at' => now()]);

            return $response;
        });
    }

    private static function intent(Request $request): array
    {
        $key = $request->header('Idempotency-Key');
        Validator::make(['idempotency_key' => $key], ['idempotency_key' => 'required|string|min:16|max:128'])->validate();
        $key = hash('sha256', $key);
        $normalize = function ($value) use (&$normalize) {
            if (! is_array($value)) {
                return $value;
            }
            if (! array_is_list($value)) {
                ksort($value);
            }

            return array_map($normalize, $value);
        };
        $hash = hash('sha256', json_encode([$request->method(), $request->path(), $normalize($request->json()->all())], JSON_THROW_ON_ERROR));

        return [$key, $hash];
    }

    private static function response(Request $request, object $row)
    {
        $body = json_decode($row->response_body, true);
        if (isset($body['meta']['correlation_id'])) {
            $request->attributes->set('mobile_correlation', $body['meta']['correlation_id']);
        }

        return response()->json($body, $row->response_status);
    }
}
