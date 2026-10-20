<?php

namespace Tests\Feature;

use App\Auth\CoreUser;
use App\Auth\ReadOnlyCoreUserProvider;
use App\Policies\DashboardAccessPolicy;
use Illuminate\Auth\SessionGuard;
use Illuminate\Cookie\CookieJar;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Hashing\BcryptHasher;
use Illuminate\Http\Request;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\CustomerSqlTestCase;

final class CoreAuthenticationTest extends CustomerSqlTestCase
{
    private ReadOnlyCoreUserProvider $provider;

    private BcryptHasher $hasher;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sql->getSchemaBuilder()->table('users', function (Blueprint $table): void {
            $table->string('name');
            $table->string('email')->collation('NOCASE')->unique();
            $table->string('password');
            $table->string('role')->collation('NOCASE');
            $table->string('remember_token')->nullable();
            $table->timestamps();
        });
        $this->hasher = new BcryptHasher(['rounds' => 5]);
        $this->provider = new ReadOnlyCoreUserProvider($this->memoryManager, $this->hasher);
        $this->sql->table('users')->insert([
            'id' => 41, 'name' => 'Synthetic administrator', 'email' => 'admin@example.test',
            'password' => password_hash('synthetic-only-password', PASSWORD_BCRYPT, ['cost' => 4]),
            'role' => 'admin', 'remember_token' => 'synthetic-dispatch-token',
            'created_at' => '2026-10-01 12:34:56', 'updated_at' => '2026-10-01 12:34:56',
        ]);
    }

    public function test_reads_existing_core_identity_without_serializing_credentials_or_rehashing(): void
    {
        $before = $this->snapshot();
        $this->sql->enableQueryLog();
        $user = $this->provider->retrieveByCredentials(['email' => ' ADMIN@example.test ', 'password' => 'synthetic-only-password']);

        $this->assertInstanceOf(CoreUser::class, $user);
        $this->assertSame('41', $user->getAuthIdentifier());
        $this->assertSame('id', $user->getAuthIdentifierName());
        $this->assertSame('password', $user->getAuthPasswordName());
        $this->assertTrue($this->provider->validateCredentials($user, ['password' => 'synthetic-only-password']));
        $this->assertFalse($this->provider->validateCredentials($user, ['password' => 'incorrect']));
        $this->assertTrue($this->hasher->needsRehash($user->getAuthPassword()));
        $this->provider->rehashPasswordIfRequired($user, ['password' => 'synthetic-only-password'], true);

        $this->assertSame(['id' => '41', 'name' => 'Synthetic administrator', 'role' => 'admin'], $user->jsonSerialize());
        $encoded = json_encode($user, JSON_THROW_ON_ERROR);
        $this->assertStringNotContainsString($user->getAuthPassword(), $encoded);
        $this->assertStringNotContainsString('synthetic-dispatch-token', $encoded);
        $this->assertStringNotContainsString('admin@example.test', $encoded);
        $this->assertSame($before, $this->snapshot());
        $this->assertOnlySelects();
    }

    #[DataProvider('deniedRoles')]
    public function test_only_exact_admin_can_be_retrieved_or_pass_the_policy(string $role): void
    {
        $this->sql->table('users')->where('id', 41)->update(['role' => $role]);
        $before = $this->snapshot();
        $this->sql->enableQueryLog();

        if (in_array($role, ['Admin', 'ADMIN'], true)) {
            $this->assertSame(1, $this->sql->table('users')->where('role', 'admin')->count());
        }

        $this->assertNull($this->provider->retrieveById(41));
        $this->assertNull($this->provider->retrieveByCredentials(['email' => 'admin@example.test', 'password' => 'synthetic-only-password']));
        $identity = new CoreUser('41', 'Synthetic', $role, $before[0]['password']);
        $this->assertFalse((new DashboardAccessPolicy)->view($identity));
        $this->assertFalse($this->provider->validateCredentials($identity, ['password' => 'synthetic-only-password']));
        $this->assertSame($before, $this->snapshot());
        $this->assertOnlySelects();
    }

    public static function deniedRoles(): array
    {
        return array_map(fn ($role) => [$role], ['driver', 'owner', 'dispatcher', 'marketing', 'support', 'customer', 'Admin', 'ADMIN', ' admin ', '']);
    }

    public function test_identifier_lookup_rechecks_deleted_and_revoked_accounts(): void
    {
        $this->assertTrue((new DashboardAccessPolicy)->view($this->provider->retrieveById('41')));
        $this->sql->table('users')->where('id', 41)->update(['role' => 'driver']);
        $this->assertNull($this->provider->retrieveById('41'));
        $this->sql->table('users')->where('id', 41)->delete();
        $this->assertNull($this->provider->retrieveById('41'));
    }

    public function test_credential_queries_cannot_accept_arbitrary_selectors_or_closures(): void
    {
        $called = false;
        $user = $this->provider->retrieveByCredentials([
            'email' => 'admin@example.test', 'password' => 'synthetic-only-password',
            'role' => 'driver', 'unexpected' => function () use (&$called): void {
                $called = true;
            },
        ]);

        $this->assertSame('41', $user->id);
        $this->assertFalse($called);
        $this->assertNull($this->provider->retrieveByCredentials(['email' => "' OR 1=1 --", 'password' => 'synthetic-only-password']));
    }

    public function test_real_session_guard_login_and_local_logout_leave_core_rows_unchanged(): void
    {
        $before = $this->snapshot();
        $this->sql->enableQueryLog();
        $store = new Store('dashboard-test', new ArraySessionHandler(120));
        $guard = new SessionGuard('dashboard', $this->provider, $store);
        $cookies = new CookieJar;
        $guard->setCookieJar($cookies);
        $guard->setRequest(Request::create('/admin/login'));

        $this->assertFalse($guard->attempt(['email' => 'admin@example.test', 'password' => 'incorrect']));
        $this->assertTrue($guard->attempt(['email' => 'admin@example.test', 'password' => 'synthetic-only-password'], false));
        $this->assertSame('41', $guard->id());
        $this->assertSame('41', $store->get($guard->getName()));
        $guard->logoutCurrentDevice();

        $this->assertNull($store->get($guard->getName()));
        $this->assertFalse($guard->check());
        $this->assertSame([], $cookies->getQueuedCookies());
        $this->assertSame($before, $this->snapshot());
        $this->assertOnlySelects();
    }

    public function test_provider_rejects_remember_token_writes_without_touching_rows(): void
    {
        $before = $this->snapshot();
        $user = $this->provider->retrieveById(41);
        $this->sql->enableQueryLog();
        $this->assertNull($this->provider->retrieveByToken(41, 'synthetic-dispatch-token'));
        $this->assertNull($user->getRememberToken());
        $this->assertSame('', $user->getRememberTokenName());

        foreach ([fn () => $this->provider->updateRememberToken($user, 'replacement'), fn () => $user->setRememberToken('replacement')] as $operation) {
            try {
                $operation();
                $this->fail('Remember-me must be refused.');
            } catch (LogicException $exception) {
                $this->assertSame('The dashboard does not support remember-me tokens.', $exception->getMessage());
            }
        }

        $this->assertSame($before, $this->snapshot());
        $this->assertOnlySelects();
    }

    private function snapshot(): array
    {
        return $this->sql->table('users')->orderBy('id')->get()->map(fn ($row) => (array) $row)->all();
    }

    private function assertOnlySelects(): void
    {
        foreach ($this->sql->getQueryLog() as $query) {
            $this->assertStringStartsWith('select ', strtolower(ltrim($query['query'])));
        }
    }
}
