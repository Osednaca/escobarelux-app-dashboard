<?php

namespace App\Mobile;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Validator;

final class MobileCursor
{
    public static function paginate($query, Request $request, callable $serialize, array $filters = [])
    {
        $input = Validator::make($request->query(), ['limit' => 'sometimes|integer|min:1|max:100', 'cursor' => 'sometimes|string|max:4096'])->validate();
        $limit = (int) ($input['limit'] ?? 20);
        $scope = hash('sha256', json_encode([$request->path(), $request->user()?->getAuthIdentifier(), $filters, $limit]));
        $state = ['scope' => $scope, 'snapshot' => now()->utc()->format('Y-m-d\TH:i:s.u\Z'), 'expires' => time() + config('mobile.cursor_ttl', 3600), 'last' => null];
        if (isset($input['cursor'])) {
            try {
                $state = json_decode(Crypt::decryptString($input['cursor']), true, 512, JSON_THROW_ON_ERROR);
                if ($state['scope'] !== $scope || $state['expires'] < time()) {
                    throw new \RuntimeException;
                }
            } catch (\Throwable) {
                throw new MobileApiException('invalid_cursor', 'Please refresh this list.', 422);
            }
        }
        $query = clone $query;
        $query->where('created_at', '<=', CarbonImmutable::parse($state['snapshot']));
        if ($state['last']) {
            $query->where(function ($q) use ($state) {
                $q->where('created_at', '<', $state['last'][0])->orWhere(function ($q) use ($state) {
                    $q->where('created_at', $state['last'][0])->where('id', '<', $state['last'][1]);
                });
            });
        }
        $rows = $query->reorder()->orderByDesc('created_at')->orderByDesc('id')->limit($limit + 1)->get();
        $more = $rows->count() > $limit;
        $rows = $rows->take($limit);
        $cursor = null;
        if ($more) {
            $last = $rows->last();
            $state['last'] = [(string) $last->created_at, (string) $last->id];
            $cursor = Crypt::encryptString(json_encode($state, JSON_THROW_ON_ERROR));
        }

        return MobileResponse::data($rows->map($serialize)->values()->all(), 200, ['next_cursor' => $cursor, 'has_more' => $more, 'limit' => $limit, 'snapshot_at' => $state['snapshot']]);
    }
}
