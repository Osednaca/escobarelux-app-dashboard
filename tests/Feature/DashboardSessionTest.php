<?php

namespace Tests\Feature;

use App\Http\Middleware\DashboardCsrfToken;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Tests\Support\CustomerSqlTestCase;

final class DashboardSessionTest extends CustomerSqlTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->sql->getSchemaBuilder()->table('users', function (Blueprint $table): void {
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->string('role');
            $table->string('remember_token')->nullable();
            $table->timestamps();
        });
        $this->sql->table('users')->insert([
            'id' => 41, 'name' => 'Synthetic administrator', 'email' => 'admin@example.test',
            'password' => password_hash('synthetic-only-password', PASSWORD_BCRYPT, ['cost' => 4]),
            'role' => 'admin', 'remember_token' => 'synthetic-dispatch-token',
            'created_at' => '2026-10-01 12:34:56', 'updated_at' => '2026-10-01 12:34:56',
        ]);
    }

    public function test_login_regenerates_own_session_and_logout_preserves_every_core_field(): void
    {
        $before = $this->snapshot();
        $this->sql->enableQueryLog();
        $this->get('/admin/login')->assertOk()->assertSee('Admin\\/Login', false);
        $oldSession = session()->getId();
        $oldToken = session()->token();
        $this->login()->assertRedirect('/admin');
        $this->assertNotSame($oldSession, session()->getId());
        $this->assertAuthenticatedAs(Auth::guard('dashboard')->user(), 'dashboard');
        $this->get('/admin/integrations')->assertOk()->assertSee('Synthetic administrator');
        $this->get('/admin/login')->assertRedirect('/admin');

        $signedInSession = session()->getId();
        $response = $this->post('/admin/logout')->assertRedirect('/admin/login');
        $this->assertNotSame($signedInSession, session()->getId());
        $this->assertNotSame($oldToken, session()->token());
        $this->assertGuest('dashboard');
        $this->assertSame($before, $this->snapshot());
        $this->assertOnlySelects();
        foreach ($response->headers->getCookies() as $cookie) {
            $this->assertContains($cookie->getName(), [config('session.cookie'), DashboardCsrfToken::COOKIE]);
        }
    }

    public function test_invalid_credentials_use_generic_error_without_flashing_password_or_remembering(): void
    {
        $before = $this->snapshot();
        $this->login('incorrect')->assertSessionHasErrors(['email' => 'No se pudo iniciar sesión con estas credenciales.']);
        $this->assertGuest('dashboard');
        $this->assertNull(session()->getOldInput('password'));
        $this->post('/admin/login', $this->credentials() + ['remember' => true])->assertSessionHasErrors('remember');
        $this->assertGuest('dashboard');
        $this->assertSame($before, $this->snapshot());
    }

    public function test_driver_and_unknown_roles_cannot_authenticate(): void
    {
        foreach (['driver', 'owner', 'Admin', 'customer'] as $role) {
            $this->sql->table('users')->where('id', 41)->update(['role' => $role]);
            $before = $this->snapshot();
            $this->login()->assertSessionHasErrors(['email' => 'No se pudo iniciar sesión con estas credenciales.']);
            $this->assertGuest('dashboard');
            $this->assertSame($before, $this->snapshot());
        }
    }

    public function test_five_failures_throttle_subsequent_attempts_before_core_query(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->login('incorrect')->assertSessionHasErrors('email');
        }
        $this->sql->enableQueryLog();
        $this->login()->assertSessionHasErrors('email');
        $this->assertStringStartsWith('Demasiados intentos.', session('errors')->first('email'));
        $this->assertSame([], $this->sql->getQueryLog());
        $this->assertGuest('dashboard');
    }

    public function test_each_fresh_request_rechecks_role_and_deleted_identity(): void
    {
        $this->login()->assertRedirect('/admin');
        $this->sql->table('users')->where('id', 41)->update(['role' => 'driver']);
        Auth::forgetGuards();
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->assertGuest('dashboard');

        $this->sql->table('users')->where('id', 41)->update(['role' => 'admin']);
        Auth::forgetGuards();
        $this->get('/admin/integrations')->assertOk();
        $this->sql->table('users')->where('id', 41)->delete();
        Auth::forgetGuards();
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_real_csrf_handshake_is_isolated_from_dispatch_cookies(): void
    {
        // Laravel skips CSRF in testing; local executes the real middleware.
        $this->app->instance('env', 'local');
        $initial = $this->withUnencryptedCookie('XSRF-TOKEN', 'dispatch-cookie-must-survive')
            ->get('/admin/login')->assertOk();
        $cookies = collect($initial->headers->getCookies())->keyBy->getName();
        $this->assertEqualsCanonicalizing([config('session.cookie'), DashboardCsrfToken::COOKIE], $cookies->keys()->all());
        $this->assertFalse($cookies->has('XSRF-TOKEN'));
        $this->assertFalse($cookies[DashboardCsrfToken::COOKIE]->isHttpOnly());
        $this->assertTrue($cookies[config('session.cookie')]->isHttpOnly());
        $this->assertNull($cookies[config('session.cookie')]->getDomain());
        $this->withUnencryptedCookie(config('session.cookie'), $cookies[config('session.cookie')]->getValue());

        $this->login()->assertStatus(419);
        $this->withHeader('X-XSRF-TOKEN', 'invalid')->login()->assertStatus(419);
        $signedIn = $this->withHeader('X-XSRF-TOKEN', $cookies[DashboardCsrfToken::COOKIE]->getValue())
            ->login()->assertRedirect('/admin');
        $this->assertAuthenticated('dashboard');

        $signedInCookies = collect($signedIn->headers->getCookies())->keyBy->getName();
        $this->withUnencryptedCookie(config('session.cookie'), $signedInCookies[config('session.cookie')]->getValue());
        $this->withoutHeader('X-XSRF-TOKEN')->post('/admin/logout')->assertStatus(419);
        $this->withHeader('X-XSRF-TOKEN', $signedInCookies[DashboardCsrfToken::COOKIE]->getValue())
            ->post('/admin/logout')->assertRedirect('/admin/login');
        $this->assertGuest('dashboard');
    }

    public function test_missing_core_table_returns_safe_failure_instead_of_query_bindings(): void
    {
        $this->sql->getSchemaBuilder()->drop('users');
        $response = $this->login()->assertStatus(503);
        $response->assertDontSee('SQL')->assertDontSee('admin@example.test')->assertDontSee('synthetic-only-password');
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertGuest('dashboard');
    }

    private function login(string $password = 'synthetic-only-password')
    {
        return $this->post('/admin/login', $this->credentials($password));
    }

    private function credentials(string $password = 'synthetic-only-password'): array
    {
        return ['email' => 'admin@example.test', 'password' => $password];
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
