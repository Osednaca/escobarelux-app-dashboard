<?php

namespace Tests\Feature;

use App\Auth\ReadOnlyCoreUserProvider;
use App\Http\Middleware\DashboardCsrfToken;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class DashboardSessionBootTest extends TestCase
{
    public static function forwardedProtocols(): array
    {
        return [
            'IPv4 loopback proxy' => ['127.0.0.1', 'https', 'https'],
            'IPv6 loopback proxy' => ['::1', 'https', 'https'],
            'non-loopback peer' => ['192.0.2.10', 'https', 'http'],
            'direct local request' => ['127.0.0.1', null, 'http'],
        ];
    }

    #[DataProvider('forwardedProtocols')]
    public function test_dashboard_assets_and_redirects_respect_only_loopback_forwarded_protocol(
        string $peer,
        ?string $forwardedProtocol,
        string $expectedScheme,
    ): void {
        $publicPath = storage_path('framework/vite-regression');
        File::ensureDirectoryExists($publicPath.'/build');
        File::put($publicPath.'/build/manifest.json', json_encode([
            'resources/js/app.tsx' => [
                'file' => 'assets/app-test.js',
                'src' => 'resources/js/app.tsx',
                'isEntry' => true,
                'css' => ['assets/app-test.css'],
            ],
        ], JSON_THROW_ON_ERROR));
        $this->app->usePublicPath($publicPath);

        $this->withServerVariables(['REMOTE_ADDR' => $peer]);
        $this->withHeaders([
            'X-Forwarded-Host' => 'other.example.test',
            'X-Forwarded-For' => '192.0.2.42',
        ]);
        if ($forwardedProtocol !== null) {
            $this->withHeader('X-Forwarded-Proto', $forwardedProtocol);
        }

        $origin = 'http://dashboard.example.test';
        $expectedOrigin = $expectedScheme.'://dashboard.example.test';
        $this->get($origin.'/admin/login')->assertOk()
            ->assertSee('src="'.$expectedOrigin.'/build/assets/app-test.js"', false)
            ->assertSee('href="'.$expectedOrigin.'/build/assets/app-test.css"', false)
            ->assertDontSee('other.example.test', false);
        $this->get($origin.'/admin')->assertRedirect($expectedOrigin.'/admin/login');
        $this->assertSame($peer, $this->app['request']->ip());
        $this->assertSame(0, $this->app['db']->attempts);
    }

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
