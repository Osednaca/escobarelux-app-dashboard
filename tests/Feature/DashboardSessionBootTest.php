<?php

namespace Tests\Feature;

use App\Auth\ReadOnlyCoreUserProvider;
use App\Http\Middleware\DashboardCsrfToken;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

final class DashboardSessionBootTest extends TestCase
{
    public function test_guests_never_query_core_and_authenticated_pages_never_render_fixtures(): void
    {
        $this->withoutVite();
        $this->get('/admin/login')->assertOk()->assertSee('Admin\\/Login', false);
        foreach (['/', '/admin', '/admin/customers', '/admin/trips'] as $path) {
            $this->get($path)->assertRedirect('/admin/login');
        }
        $this->post('/admin/logout')->assertRedirect('/admin/login');
        $this->assertSame(0, $this->app['db']->attempts);
        $this->assertInstanceOf(ReadOnlyCoreUserProvider::class, Auth::guard('dashboard')->getProvider());
        $this->assertFalse(config('hashing.rehash_on_login'));
        $this->assertSame([], config('auth.passwords'));
    }

    public function test_production_config_forces_own_file_sessions_and_limiter(): void
    {
        // Inspect saved config independently of the intentional memory test override.
        $session = require config_path('session.php');
        $cache = require config_path('cache.php');
        $this->assertSame('file', $session['driver']);
        $this->assertSame('file', $cache['limiter']);
        $this->assertSame(storage_path('framework/sessions'), $session['files']);
        $this->assertSame('escobarelux_customer_session', $session['cookie']);
        $this->assertNull($session['domain']);
        $this->assertTrue($session['http_only']);
        $this->assertSame('lax', $session['same_site']);
        $this->assertNotSame('XSRF-TOKEN', DashboardCsrfToken::COOKIE);
        $client = file_get_contents(resource_path('js/app.tsx'));
        $this->assertStringContainsString("xsrfCookieName: '".DashboardCsrfToken::COOKIE."'", $client);
        $this->assertStringContainsString("xsrfHeaderName: 'X-XSRF-TOKEN'", $client);
    }
}
