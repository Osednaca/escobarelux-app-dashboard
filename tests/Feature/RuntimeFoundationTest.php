<?php

namespace Tests\Feature;

use App\Http\Middleware\RequireDashboardPreview;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Client\StrayRequestException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Symfony\Component\Console\Output\BufferedOutput;
use Tests\Support\BlockedDatabaseManager;
use Tests\TestCase;

final class RuntimeFoundationTest extends TestCase
{
    public function test_health_boots_without_a_database_or_provider_request(): void
    {
        $this->get('/up')->assertOk();

        $this->assertInstanceOf(BlockedDatabaseManager::class, $this->app['db']);
        $this->assertSame(0, $this->app['db']->attempts);
        Http::assertNothingSent();
    }

    public function test_published_mobile_operations_are_not_mock_runtime_endpoints(): void
    {
        $this->getJson('/api/v1/configuration')->assertOk()->assertJsonPath('data.capabilities.email_password_auth', false);
        $this->postJson('/api/v1/trips', ['quote_id' => 'synthetic'])->assertUnauthorized();
        $this->get('/')->assertRedirect('/admin/login');

        $this->assertSame(1, $this->app['db']->attempts); // Readiness is refused before PDO.
    }

    public function test_console_route_listing_contains_only_liveness_preview_and_protected_host_routes(): void
    {
        $output = new BufferedOutput;
        $result = $this->app->make(Kernel::class)->call('route:list', ['--json' => true], $output);
        $routes = json_decode($output->fetch(), true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame(0, $result);
        $host = array_values(array_filter($routes, fn ($route) => ! str_starts_with($route['uri'], 'api/v1/')));
        $this->assertSame(['/', 'admin/campaigns/inbox', 'admin/campaigns/inbox/audience', 'admin/campaigns/inbox/customers', 'admin/campaigns/push', 'admin/campaigns/push/audience', 'admin/campaigns/push/customers', 'admin/login', 'admin/login', 'admin/logout', 'admin/pricing/places', 'admin/pricing/places/resolve', 'admin/pricing/simulator', 'admin/pricing/{resource?}', 'admin/pricing/{resource}', 'admin/pricing/{resource}/{id}', 'admin/pricing/{resource}/{id}', 'admin/products', 'admin/products/assignments', 'admin/products/assignments/{assignment}/cancel', 'admin/products/assignments/{assignment}/usage', 'admin/products/plans', 'admin/products/plans/{plan}', 'admin/trips/{trip}/calendar-sync', 'admin/trips/{trip}/confirm', 'admin/trips/{trip}/quote', 'admin/{section?}', 'preview/admin/{section?}', 'up'], array_column($host, 'uri'));
        $this->assertCount(52, array_filter($routes, fn ($route) => str_starts_with($route['uri'], 'api/v1/')));
        $this->assertSame('GET|HEAD', $host[0]['method']);
        $this->assertSame('GET|HEAD', $host[7]['method']);
        $this->assertContains(RequireDashboardPreview::class, collect($host)->firstWhere('uri', 'preview/admin/{section?}')['middleware']);
        $this->assertSame(0, $this->app['db']->attempts);
    }

    public function test_runtime_has_no_starter_identity_or_database_fallback(): void
    {
        $this->assertSame('mysql', config('database.default'));
        $this->assertSame(['mysql'], array_keys(config('database.connections')));
        $this->assertEmpty(config('database.connections.mysql.database'));
        $this->assertSame(['core_users' => ['driver' => 'core-readonly']], config('auth.providers'));
        $this->assertSame([], $this->app->make('migrator')->paths());
        $this->assertSame([], glob(database_path('migrations/*.php')));
        $this->assertFileDoesNotExist(base_path('app/Models/User.php'));
        $this->assertFalse($this->app->configurationIsCached());
    }

    public function test_local_state_uses_customer_namespace_and_isolated_storage(): void
    {
        $this->assertSame('array', config('cache.default'));
        $this->assertSame('array', config('session.driver'));
        $this->assertSame('sync', config('queue.default'));
        $this->assertSame('null', config('queue.failed.driver'));
        $this->assertSame('escobarelux_customer_session', config('session.cookie'));
        $this->assertSame('escobarelux_customer_cache_', config('cache.prefix'));
        $this->assertStringContainsString('escobarelux-customer-tests-', storage_path());
        $this->assertNotSame(base_path('storage'), storage_path());
    }

    public static function connectionNames(): array
    {
        return [[null], ['mysql'], ['sqlite'], ['unknown']];
    }

    #[DataProvider('connectionNames')]
    public function test_every_database_connection_is_rejected_before_a_connector(?string $name): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Database connections are prohibited');

        DB::connection($name);
    }

    public function test_unfaked_laravel_http_is_rejected_without_handler_discovery(): void
    {
        $this->expectException(StrayRequestException::class);

        Http::get('https://network.invalid');
    }

    public function test_on_demand_database_configuration_cannot_bypass_the_guard(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Database connections are prohibited');

        DB::build(['driver' => 'mysql']);
    }

    public function test_http_fakes_remain_usable_with_network_functions_disabled(): void
    {
        Http::fake(['https://provider.invalid/*' => Http::response(['synthetic' => true])]);

        $response = Http::get('https://provider.invalid/test');

        $this->assertTrue($response->json('synthetic'));
        Http::assertSentCount(1);
    }

    public function test_php_network_transports_are_disabled(): void
    {
        $this->assertFalse(filter_var(ini_get('allow_url_fopen'), FILTER_VALIDATE_BOOLEAN));

        foreach (['curl_exec', 'curl_multi_exec', 'fsockopen', 'pfsockopen', 'stream_socket_client'] as $function) {
            $this->assertFalse(function_exists($function));
        }
    }
}
