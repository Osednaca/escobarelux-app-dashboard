<?php

namespace Tests\Feature;

use App\Mobile\MobileUser;
use EscobareLux\Core\Models\Customer;
use Tests\Support\MobileSqlTestCase;

final class MobileAuthTest extends MobileSqlTestCase
{
    private function registration(array $extra = []): array
    {
        return $extra + ['name' => 'Test Customer', 'email' => 'customer@example.test', 'password' => 'Test-password-123!', 'preferred_language' => 'es'];
    }

    public function test_register_login_profile_and_current_session_revocation(): void
    {
        $registration = $this->postJson('/api/v1/auth/register', $this->registration())->assertCreated()->assertJsonPath('data.account.email_verified', false)->assertJsonPath('data.customer.source', 'mobile_app');
        $token = $registration->json('data.access_token');
        $this->assertSame('customer', $this->sql->table('users')->first()->role);
        $this->assertNotSame($token, $this->sql->table('mobile_access_tokens')->first()->token);
        $second = $this->postJson('/api/v1/auth/login', ['email' => 'CUSTOMER@example.test', 'password' => 'Test-password-123!'])->assertOk()->json('data.access_token');
        $headers = ['Authorization' => 'Bearer '.$token];
        $this->getJson('/api/v1/auth/me', $headers)->assertOk()->assertJsonMissingPath('data.access_token');
        $this->patchJson('/api/v1/profile', ['name' => 'Updated', 'birthday' => '1990-02-01'], $headers)->assertOk()->assertJsonPath('data.name', 'Updated');
        $this->postJson('/api/v1/auth/logout', [], $headers)->assertNoContent();
        $this->getJson('/api/v1/auth/me', $headers)->assertUnauthorized();
        $this->getJson('/api/v1/profile', ['Authorization' => 'Bearer '.$second])->assertOk();
    }

    public function test_staff_and_historical_identity_collisions_are_not_linked(): void
    {
        $this->sql->table('users')->insert(['name' => 'Staff', 'email' => 'CUSTOMER@example.test', 'password' => password_hash('Test-password-123!', PASSWORD_BCRYPT), 'role' => 'admin']);
        $this->postJson('/api/v1/auth/register', $this->registration())->assertStatus(409)->assertJsonPath('error.code', 'identity_link_required');
        $this->postJson('/api/v1/auth/login', ['email' => 'customer@example.test', 'password' => 'Test-password-123!'])->assertUnauthorized();
        Customer::create(['name' => 'Historic', 'email' => 'legacy@example.test']);
        $this->postJson('/api/v1/auth/register', $this->registration(['email' => 'legacy@example.test']))->assertStatus(409);
        $this->assertSame(1, $this->sql->table('users')->count());
        $this->assertNull(Customer::first()->user_id);
    }

    public function test_validation_ownership_and_capability_gates(): void
    {
        $this->getJson('/api/v1/configuration')->assertOk()->assertJsonPath('data.capabilities.email_password_auth', true)->assertJsonPath('data.capabilities.google_sign_in', false);
        $this->postJson('/api/v1/auth/register', $this->registration(['role' => 'admin']))->assertUnprocessable();
        $this->postJson('/api/v1/auth/register', $this->registration(['password' => 'short']))->assertUnprocessable();
        $this->getJson('/api/v1/profile')->assertUnauthorized();
        $this->postJson('/api/v1/auth/google', ['identity_token' => 'synthetic', 'challenge_id' => 'synthetic', 'preferred_language' => 'en'])->assertStatus(503)->assertJsonPath('error.code', 'integration_unavailable');
        $a = $this->postJson('/api/v1/auth/register', $this->registration())->assertCreated()->json('data');
        $b = $this->postJson('/api/v1/auth/register', $this->registration(['email' => 'other@example.test']))->assertCreated()->json('data');
        $this->assertNotSame($a['customer']['id'], $b['customer']['id']);
        $this->patchJson('/api/v1/profile', ['customer_id' => $b['customer']['id']], ['Authorization' => 'Bearer '.$a['access_token']])->assertUnprocessable();
    }

    public function test_expired_and_staff_tokens_cannot_access_customer_routes(): void
    {
        $data = $this->postJson('/api/v1/auth/register', $this->registration())->assertCreated()->json('data');
        $this->sql->table('mobile_access_tokens')->update(['expires_at' => now()->subMinute()]);
        $this->getJson('/api/v1/profile', ['Authorization' => 'Bearer '.$data['access_token']])->assertUnauthorized();
        $user = MobileUser::first();
        $user->role = 'admin';
        $user->save();
        $token = $user->createToken('test', ['mobile'])->plainTextToken;
        $this->getJson('/api/v1/profile', ['Authorization' => 'Bearer '.$token])->assertUnauthorized();
    }

    public function test_rate_limit_and_malformed_json_have_safe_errors(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/v1/auth/login', ['email' => 'customer@example.test', 'password' => 'wrong'])->assertUnauthorized();
        }
        $this->postJson('/api/v1/auth/login', ['email' => 'customer@example.test', 'password' => 'wrong'])->assertStatus(429)->assertHeader('Retry-After')->assertJsonPath('error.code', 'rate_limited');
        $this->call('POST', '/api/v1/auth/register', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'], '{invalid')->assertStatus(422)->assertJsonPath('error.code', 'validation_failed');
    }
}
