<?php

namespace App\Mobile;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;

final class AssistantController
{
    public static function webhookUrl(): ?string
    {
        $url = config('mobile.assistant.webhook_url');
        if (! is_string($url) || ($url = trim($url)) === '' || ! filter_var($url, FILTER_VALIDATE_URL)) {
            return null;
        }
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));

        return $scheme === 'https' || ($scheme === 'http' && app()->environment(['local', 'testing'])) ? $url : null;
    }

    public function __invoke(Request $request)
    {
        $input = MobileInput::validate($request, [
            'message' => ['required', 'string', 'max:1000'],
            'conversation_id' => ['required', 'string', 'uuid'],
            'locale' => ['required', Rule::in(['en', 'es'])],
        ]);
        $message = trim($input['message']);
        $conversation = strtolower($input['conversation_id']);

        $limit = 'mobile-assistant:'.$request->user()->getKey();
        if (RateLimiter::tooManyAttempts($limit, 20)) {
            throw new MobileApiException('rate_limited', 'Please try again later.', 429, true, [], max(1, RateLimiter::availableIn($limit)));
        }
        RateLimiter::hit($limit, 60);

        $url = self::webhookUrl();
        if ($url === null) {
            throw new MobileApiException('integration_unavailable', 'The assistant is not available right now.', 503);
        }

        $customer = $request->user()->customer();
        $name = trim((string) $customer->name);
        $secret = config('mobile.assistant.secret');
        $headers = is_string($secret) && $secret !== '' ? [(string) config('mobile.assistant.auth_header', 'X-Escobarelux-Assistant-Key') => $secret] : [];
        try {
            $response = Http::timeout(max(1, (int) config('mobile.assistant.timeout', 25)))->acceptJson()->withHeaders($headers)->post($url, [
                'session_id' => 'customer-'.$customer->getKey().':'.$conversation,
                'conversation_id' => $conversation,
                'message' => $message,
                'locale' => $input['locale'],
                'customer' => ['id' => (string) $customer->getKey(), 'first_name' => $name === '' ? null : mb_substr(preg_split('/\s+/u', $name)[0], 0, 80)],
                'source' => 'escobarelux-mobile',
                'sent_at' => now()->utc()->format('Y-m-d\TH:i:s\Z'),
            ]);
            $reply = $response->successful() ? self::reply($response->json()) : null;
        } catch (\Throwable) {
            $reply = null;
        }
        if ($reply === null) {
            throw new MobileApiException('integration_unavailable', 'The assistant is not available right now.', 503, true, [], 30);
        }

        return MobileResponse::data(['reply' => $reply, 'conversation_id' => $conversation]);
    }

    private static function reply(mixed $body): ?string
    {
        if (is_array($body) && array_is_list($body)) {
            $body = $body[0] ?? null;
        }
        foreach (['reply', 'output', 'text'] as $key) {
            $value = is_array($body) ? ($body[$key] ?? null) : null;
            if (is_string($value) && ($value = trim($value)) !== '') {
                return mb_substr($value, 0, 4000);
            }
        }

        return null;
    }
}
