<?php

namespace App\Mobile;

use EscobareLux\Core\Models\Customer;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

final class MobileAuthController
{
    private function limit(Request $request): void
    {
        $ipKey = 'mobile-auth-ip:'.hash('sha256', $request->ip());
        if (RateLimiter::tooManyAttempts($ipKey, 60)) {
            throw new MobileApiException('rate_limited', 'Please try again later.', 429, true, [], max(1, RateLimiter::availableIn($ipKey)));
        }
        RateLimiter::hit($ipKey, 60);
        $key = 'mobile-auth:'.hash('sha256', $request->ip().'|'.strtolower((string) $request->input('email', '')));
        if (RateLimiter::tooManyAttempts($key, 10)) {
            throw new MobileApiException('rate_limited', 'Please try again later.', 429, true, [], max(1, RateLimiter::availableIn($key)));
        }
        RateLimiter::hit($key, 60);
    }

    public function register(Request $request)
    {
        $this->limit($request);
        $input = MobileInput::validate($request, ['name' => 'required|string|max:160', 'email' => 'required|email|max:254', 'password' => 'required|string|min:12|max:128', 'preferred_language' => 'required|in:en,es', 'referral_code' => 'sometimes|string|max:64']);
        $input['email'] = strtolower(trim($input['email']));
        $db = DB::connection(config('core.connection'));
        try {
            return $db->transaction(function () use ($input) {
                if (MobileUser::whereRaw('LOWER(email) = ?', [$input['email']])->exists() || Customer::where('normalized_email', $input['email'])->orWhereRaw('LOWER(email) = ?', [$input['email']])->exists()) {
                    throw new MobileApiException('identity_link_required', 'Please contact support to verify your identity.', 409);
                }
                // Referral attribution requires a configured qualifying policy, never a local award.
                if (isset($input['referral_code'])) {
                    throw new MobileApiException('integration_unavailable', 'Referral registration is not available yet.', 503);
                }
                $user = new MobileUser;
                $user->forceFill(['name' => $input['name'], 'email' => $input['email'], 'password' => Hash::make($input['password']), 'role' => 'customer']);
                $user->save();
                $customer = new Customer(['name' => $input['name'], 'email' => $input['email'], 'preferred_language' => $input['preferred_language'], 'source' => 'mobile_app']);
                $customer->user_id = $user->getKey();
                $customer->save();

                return MobileResponse::data($this->session($user), 201);
            });
        } catch (UniqueConstraintViolationException) {
            throw new MobileApiException('identity_link_required', 'Please contact support to verify your identity.', 409);
        }
    }

    public function login(Request $request)
    {
        $this->limit($request);
        $input = MobileInput::validate($request, ['email' => 'required|email|max:254', 'password' => 'required|string|max:128']);
        $user = MobileUser::whereRaw('LOWER(email) = ?', [strtolower(trim($input['email']))])->first();
        $valid = Hash::check($input['password'], $user?->password ?? '$2y$12$h9Be0WcOprW3oBNJOM0eP.d9PXILIfzajH8dcPnhyxa0Um1dj.AfS');
        if (! $user || $user->role !== 'customer' || ! $valid) {
            // Same response for absent users, staff and invalid passwords.
            throw new MobileApiException('invalid_credentials', 'The supplied credentials are invalid.', 401);
        }

        return MobileResponse::data($this->session($user));
    }

    private function session(MobileUser $user): array
    {
        $identity = $this->identity($user);

        return ['token_type' => 'Bearer', 'access_token' => $user->createToken('mobile', ['mobile'])->plainTextToken, 'expires_at' => null] + $identity;
    }

    private function identity(MobileUser $user): array
    {
        return ['account' => ['id' => (string) $user->id, 'email' => $user->email, 'phone' => $user->phone, 'email_verified' => $user->email_verified_at !== null, 'phone_verified' => false], 'customer' => self::profileData($user->customer())];
    }

    public static function profileData(Customer $customer): array
    {
        return ['id' => (string) $customer->id, 'account_id' => $customer->user_id === null ? null : (string) $customer->user_id, 'name' => $customer->name, 'email' => $customer->email, 'phone' => $customer->phone, 'preferred_language' => $customer->preferred_language, 'birthday' => $customer->birthday?->format('Y-m-d'), 'source' => $customer->source ?? 'unknown', 'last_trip_at' => $customer->last_trip_at?->utc()->format('Y-m-d\TH:i:s\Z'), 'created_at' => $customer->created_at->utc()->format('Y-m-d\TH:i:s\Z')];
    }

    public function me(Request $request)
    {
        return MobileResponse::data($this->identity($request->user()));
    }

    public function profile(Request $request)
    {
        return MobileResponse::data(self::profileData($request->user()->customer()));
    }

    public function update(Request $request)
    {
        $input = MobileInput::validate($request, ['name' => 'sometimes|required|string|max:160', 'preferred_language' => 'sometimes|required|in:en,es', 'birthday' => 'sometimes|nullable|date_format:Y-m-d']);
        if (! $input) {
            throw new MobileApiException('validation_failed', 'Supply at least one profile field.', 422);
        }
        $customer = $request->user()->customer();
        $customer->fill($input)->save();

        return MobileResponse::data(self::profileData($customer));
    }

    public function logout(Request $request)
    {
        $db = DB::connection(config('core.connection'));
        if ($db->getSchemaBuilder()->hasTable('mobile_devices')) {
            $db->table('mobile_devices')->where('user_id', $request->user()->id)->where('session_id', $request->user()->currentAccessToken()->getKey())->delete();
        }
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }

    public function unavailable(Request $request)
    {
        $this->limit($request);
        $operation = $request->path();
        $challenge = ['challenge_id' => 'required|string|max:128', 'code' => ['required', 'regex:/^[0-9]{6}$/']];
        $rules = match ($operation) {
            'api/v1/auth/phone/challenges' => ['phone' => ['required', 'regex:/^\+[1-9][0-9]{7,14}$/'], 'preferred_language' => 'required|in:en,es'],
            'api/v1/auth/phone/verify', 'api/v1/profile/contact-verifications' => $challenge,
            'api/v1/auth/social/challenges' => ['provider' => 'required|in:google,apple'],
            'api/v1/auth/google', 'api/v1/auth/apple' => ['challenge_id' => 'required|string|max:128', 'identity_token' => 'required|string', 'preferred_language' => 'required|in:en,es'],
            'api/v1/profile/contact-challenges' => ['kind' => 'required|in:email,phone', 'value' => $request->input('kind') === 'email' ? 'required|email|max:254' : ['required', 'regex:/^\+[1-9][0-9]{7,14}$/']],
        };
        $input = MobileInput::validate($request, $rules);

        return MobileResponse::data(app(MobileVerificationGateway::class)->execute($operation, $input, $request->user()));
    }
}
