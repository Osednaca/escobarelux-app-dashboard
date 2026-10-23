<?php

namespace Tests\Feature;

use App\Auth\CoreUser;
use App\Auth\ReadOnlyCoreUserProvider;
use App\Policies\DashboardAccessPolicy;
use Illuminate\Hashing\BcryptHasher;
use Tests\TestCase;

final class CoreAuthenticationBootTest extends TestCase
{
    public function test_identity_policy_and_provider_boot_without_database_or_new_routes(): void
    {
        $provider = new ReadOnlyCoreUserProvider($this->app['db'], new BcryptHasher);
        $identity = new CoreUser('41', 'Synthetic administrator', 'admin', 'not-a-valid-hash');

        $this->assertTrue((new DashboardAccessPolicy)->view($identity));
        $this->assertNull($provider->retrieveByToken(41, 'never-recalled'));
        $this->assertNull($provider->retrieveById([]));
        $this->assertNull($provider->retrieveById('41 OR 1=1'));
        foreach ([[], ['email' => []], ['email' => ''], ['email' => 'x', 'password' => []]] as $credentials) {
            $this->assertNull($provider->retrieveByCredentials($credentials));
        }
        $this->assertFalse($provider->validateCredentials($identity, ['password' => 'synthetic-only-password']));
        $this->assertFalse($provider->validateCredentials($identity, []));
        $provider->rehashPasswordIfRequired($identity, ['password' => 'not-persisted'], true);

        $this->assertSame(0, $this->app['db']->attempts);
        $this->assertSame(['dashboard' => ['driver' => 'session', 'provider' => 'core_users'], 'sanctum' => ['driver' => 'sanctum', 'provider' => null]], config('auth.guards'));
        $this->assertSame(['core_users' => ['driver' => 'core-readonly']], config('auth.providers'));
    }
}
