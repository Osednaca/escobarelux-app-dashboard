<?php

namespace App\Services\Google;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/** OAuth 2.0 service-account flow (RS256 JWT bearer) without an SDK dependency. */
final class GoogleServiceAccountTokens
{
    public function __construct(private readonly ?string $credentials = null) {}

    public function withCredentials(?string $path): self
    {
        return new self($path);
    }

    public function path(?string $override = null): ?string
    {
        $path = $override ?: $this->credentials ?: config('google.credentials');
        if (! is_string($path) || trim($path) === '') {
            return null;
        }
        $path = trim($path);

        return preg_match('#^([a-zA-Z]:)?[/\\\\]#', $path) === 1 ? $path : base_path($path);
    }

    public function readable(?string $override = null): bool
    {
        $path = $this->path($override);

        return $path !== null && is_file($path) && is_readable($path);
    }

    public function token(array|string $scopes, ?string $override = null): string
    {
        $scope = implode(' ', (array) $scopes);
        $account = $this->account($override);
        $key = $this->cacheKey($account, $scope);
        $cached = Cache::get($key);
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $now = time();
        $segments = [
            $this->encode(['alg' => 'RS256', 'typ' => 'JWT']),
            $this->encode(['iss' => $account['client_email'], 'scope' => $scope, 'aud' => $account['token_uri'],
                'iat' => $now, 'exp' => $now + 3600]),
        ];
        $private = openssl_pkey_get_private($account['private_key']);
        if ($private === false || ! openssl_sign(implode('.', $segments), $signature, $private, OPENSSL_ALGO_SHA256)) {
            throw new GoogleAuthException('The service account private key is invalid.');
        }
        $segments[] = $this->base64($signature);

        try {
            $response = Http::asForm()->acceptJson()->timeout(10)->post($account['token_uri'], [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer', 'assertion' => implode('.', $segments),
            ]);
        } catch (\Throwable) {
            throw new GoogleAuthException('The Google token endpoint is unreachable.');
        }
        $token = $response->successful() ? $response->json('access_token') : null;
        if (! is_string($token) || $token === '') {
            throw new GoogleAuthException('Google rejected the service account credentials.');
        }
        $ttl = (int) ($response->json('expires_in') ?? 3600) - 60;
        if ($ttl > 0) {
            Cache::put($key, $token, $ttl);
        }

        return $token;
    }

    public function forget(array|string $scopes, ?string $override = null): void
    {
        Cache::forget($this->cacheKey($this->account($override), implode(' ', (array) $scopes)));
    }

    private function cacheKey(array $account, string $scope): string
    {
        return 'google-sa-token:'.sha1($account['client_email'].'|'.$account['token_uri'].'|'.$scope);
    }

    /** @return array{client_email: string, private_key: string, token_uri: string} */
    private function account(?string $override): array
    {
        if (! $this->readable($override)) {
            throw new GoogleAuthException('The service account credentials file is missing or unreadable.');
        }
        $json = json_decode((string) file_get_contents($this->path($override)), true);
        $account = is_array($json) ? $json : [];
        $account['token_uri'] = ($account['token_uri'] ?? null) ?: 'https://oauth2.googleapis.com/token';
        foreach (['client_email', 'private_key', 'token_uri'] as $field) {
            if (! is_string($account[$field] ?? null) || trim($account[$field]) === '') {
                throw new GoogleAuthException('The service account credentials file is invalid.');
            }
        }
        if (! str_starts_with($account['token_uri'], 'https://')) {
            throw new GoogleAuthException('The service account token endpoint must use HTTPS.');
        }

        return array_intersect_key($account, array_flip(['client_email', 'private_key', 'token_uri']));
    }

    private function encode(array $value): string
    {
        return $this->base64(json_encode($value, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
    }

    private function base64(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
