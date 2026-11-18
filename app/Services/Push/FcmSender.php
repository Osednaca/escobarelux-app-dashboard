<?php

namespace App\Services\Push;

use App\Services\Google\GoogleAuthException;
use App\Services\Google\GoogleServiceAccountTokens;
use GuzzleHttp\Promise\EachPromise;
use GuzzleHttp\Utils;
use Illuminate\Http\Client\Promises\LazyPromise;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/** FCM HTTP v1 sender. Tokens and provider bodies are never logged, stored or returned. */
final class FcmSender
{
    public const SCOPE = 'https://www.googleapis.com/auth/firebase.messaging';

    public const CONCURRENCY = 50;

    /** PushDeepLink screens that require an opaque string resource_id. */
    public const DETAIL_SCREENS = ['trip_details', 'membership_details', 'package_details', 'inbox_message'];

    /** PushDeepLink screens whose resource_id must be null. */
    public const SCREENS = ['home', 'booking', 'loyalty', 'referrals', 'promotions', 'inbox', 'support'];

    public function __construct(private readonly GoogleServiceAccountTokens $tokens) {}

    public function configured(): bool
    {
        $project = config('google.firebase.project_id');

        return is_string($project) && preg_match('/^[a-z0-9-]{4,64}$/D', trim($project)) === 1
            && $this->tokens->readable(config('google.firebase.credentials'));
    }

    public function appEnabled(): bool
    {
        return config('mobile.push_enabled') === true && $this->configured();
    }

    /** @return array{notification: array, data: array<string, string>} */
    public static function message(string $title, string $body, string $screen, ?string $resourceId, string $messageId): array
    {
        $link = ['version' => 1, 'screen' => $screen, 'resource_id' => in_array($screen, self::DETAIL_SCREENS, true) ? $resourceId : null];

        return [
            'notification' => ['title' => $title, 'body' => $body],
            'data' => [
                'contract_version' => '1',
                'deep_link' => json_encode($link, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'message_id' => $messageId,
            ],
        ];
    }

    /**
     * @param  array<string, string>  $tokens  device id => FCM registration token
     * @return array{sent: int, failed: int, invalid: list<string>}
     */
    public function send(array $tokens, array $message): array
    {
        $result = ['sent' => 0, 'failed' => 0, 'invalid' => []];
        if ($tokens === []) {
            return $result;
        }
        $credentials = config('google.firebase.credentials');
        try {
            $access = $this->tokens->token(self::SCOPE, $credentials);
        } catch (GoogleAuthException) {
            return ['sent' => 0, 'failed' => count($tokens), 'invalid' => []];
        }
        $url = 'https://fcm.googleapis.com/v1/projects/'.rawurlencode(trim(config('google.firebase.project_id'))).'/messages:send';
        // One shared handler lets curl-multi run each window concurrently (as Http::pool does);
        // the guarded test runtime has no transport, so faked requests keep the factory handler.
        try {
            $handler = Utils::chooseHandler();
        } catch (\RuntimeException) {
            $handler = null;
        }
        $requests = function () use ($tokens, $message, $url, $access, $handler) {
            foreach ($tokens as $id => $token) {
                $promise = Http::withToken($access)->acceptJson()->timeout(10)
                    ->when($handler !== null, fn ($request) => $request->setHandler($handler))
                    ->async()->post($url, ['message' => $message + [
                        'token' => $token,
                        'android' => ['priority' => 'high'],
                        'apns' => ['headers' => ['apns-priority' => '10'], 'payload' => ['aps' => ['sound' => 'default']]],
                    ]]);
                yield (string) $id => $promise instanceof LazyPromise ? $promise->buildPromise() : $promise;
            }
        };
        $unauthorized = false;
        $settle = function ($response, string $id) use (&$result, &$unauthorized) {
            if ($response instanceof Response && $response->successful()) {
                $result['sent']++;
            } elseif ($response instanceof Response && $this->invalidToken($response)) {
                $result['invalid'][] = $id;
            } else {
                $unauthorized = $unauthorized || ($response instanceof Response && $response->status() === 401);
                $result['failed']++;
            }
        };
        (new EachPromise($requests(), ['concurrency' => self::CONCURRENCY, 'fulfilled' => $settle, 'rejected' => $settle]))
            ->promise()->wait();
        if ($unauthorized) {
            $this->tokens->forget(self::SCOPE, $credentials);
        }

        return $result;
    }

    private function invalidToken(Response $response): bool
    {
        $details = $response->json('error.details');
        $details = is_array($details) ? array_filter($details, 'is_array') : [];
        $codes = array_column($details, 'errorCode');
        if ($response->status() === 404 || in_array('UNREGISTERED', $codes, true)) {
            return true;
        }
        if ($response->status() !== 400 || ($response->json('error.status') !== 'INVALID_ARGUMENT' && ! in_array('INVALID_ARGUMENT', $codes, true))) {
            return false;
        }
        // INVALID_ARGUMENT also covers payload errors; only a token-only (or unspecified) violation is a bad token.
        $fields = [];
        foreach ($details as $detail) {
            foreach (is_array($detail['fieldViolations'] ?? null) ? $detail['fieldViolations'] : [] as $violation) {
                $fields[] = is_array($violation) ? (string) ($violation['field'] ?? '') : '';
            }
        }

        return array_diff($fields, ['message.token']) === [];
    }
}
