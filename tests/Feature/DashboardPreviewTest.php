<?php

namespace Tests\Feature;

use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class DashboardPreviewTest extends TestCase
{
    public function test_preview_is_disabled_by_default(): void
    {
        $this->assertFalse(config('dashboard.preview_enabled'));
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1']);
        $this->get('/preview/admin')->assertNotFound();
        $this->assertIsolated();
    }

    public static function rejectedOrigins(): array
    {
        return [
            'production loopback' => ['production', '127.0.0.1'],
            'staging loopback' => ['staging', '::1'],
            'local LAN' => ['local', '192.168.1.50'],
            'testing remote' => ['testing', '203.0.113.8'],
            'missing peer' => ['local', ''],
            'mapped IPv4' => ['local', '::ffff:127.0.0.1'],
        ];
    }

    #[DataProvider('rejectedOrigins')]
    public function test_enabled_preview_rejects_other_environments_and_raw_peers(string $environment, string $peer): void
    {
        $this->enable($environment, $peer);
        $this->withHeaders(['X-Forwarded-For' => '127.0.0.1', 'Forwarded' => 'for="::1"']);
        $this->get('/preview/admin')->assertNotFound();
        $this->assertIsolated();
    }

    public function test_inertia_preview_exposes_only_section_and_synthetic_context(): void
    {
        $this->enable('testing', '127.0.0.1');
        $response = $this->withHeaders(['X-Inertia' => 'true'])->get('/preview/admin/customers');
        $response->assertOk()->assertHeader('X-Inertia', 'true');
        $response->assertJsonPath('component', 'Admin/Dashboard');
        $response->assertJsonPath('props.section', 'customers');
        $response->assertJsonPath('props.preview', ['enabled' => true, 'synthetic' => true]);
        $this->assertSame(['preview', 'section'], array_keys($response->json('props')));
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertFalse($response->headers->has('Set-Cookie'));
        $this->assertFalse(config('inertia.ssr.enabled'));
        $this->assertFalse(config('inertia.devtools.enabled'));
        $this->assertIsolated();
    }

    public function test_initial_html_boots_react_without_business_or_provider_access(): void
    {
        $this->enable('local', '::1');
        $this->withoutVite();
        $this->get('/preview/admin')->assertOk()
            ->assertSee('<html lang="es">', false)
            ->assertSee('data-page="app"', false)
            ->assertSee('<div id="app"></div>', false)
            ->assertSee('Admin\\/Dashboard', false);
        $this->assertIsolated();
    }

    public function test_only_allowlisted_preview_read_pages_exist_and_mobile_auth_is_independent(): void
    {
        $this->enable('testing', '127.0.0.1');
        $this->withHeaders(['X-Inertia' => 'true']);
        foreach (config('dashboard.sections') as $section) {
            $this->get('/preview/admin/'.$section)->assertOk()->assertJsonPath('props.section', $section);
        }
        $this->get('/preview/admin/not-a-section')->assertNotFound();
        $this->get('/preview/admin/customers/1')->assertNotFound();
        foreach (['POST', 'PUT', 'PATCH', 'DELETE'] as $method) {
            $this->call($method, '/preview/admin/customers')->assertStatus(405);
        }
        $this->get('/_inertia/devtools/entries')->assertNotFound();
        $this->get('/up')->assertOk();
        $this->assertIsolated();
        $this->getJson('/api/v1/configuration')->assertOk()->assertJsonPath('data.capabilities.email_password_auth', false);
        $this->postJson('/api/v1/trips', ['quote_id' => 'sample'])->assertUnauthorized();
        $this->assertSame(1, $this->app['db']->attempts);
    }

    public function test_preview_never_resolves_a_database_backed_session(): void
    {
        $this->enable('testing', '127.0.0.1');
        config(['session.driver' => 'database']);
        $this->withHeaders(['X-Inertia' => 'true'])->get('/preview/admin/trips')->assertOk();
        $this->assertSame('database', config('session.driver'));
        $this->assertIsolated();
    }

    private function enable(string $environment, string $peer): void
    {
        config(['dashboard.preview_enabled' => true]);
        $this->app->instance('env', $environment);
        $this->withServerVariables(['REMOTE_ADDR' => $peer]);
        $version = app(HandleInertiaRequests::class)->version(Request::create('/preview/admin'));
        $this->withHeaders(['X-Inertia-Version' => $version ?? '']);
    }

    private function assertIsolated(): void
    {
        $this->assertSame(0, $this->app['db']->attempts);
        $this->assertSame([], $this->app->make('migrator')->paths());
        Http::assertNothingSent();
    }
}
