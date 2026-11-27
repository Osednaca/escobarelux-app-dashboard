<?php

namespace Tests\Feature;

use App\Services\Moovs\MoovsClient;
use App\Services\Moovs\MoovsCustomerService;
use App\Services\Moovs\MoovsSyncService;
use App\Services\Moovs\MoovsTripService;
use App\Services\Moovs\MoovsUnavailableException;
use App\Services\Moovs\MoovsVehicleService;
use App\Services\Moovs\UnavailableMoovsClient;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class MoovsAvailabilityTest extends TestCase
{
    public function test_container_binds_the_actual_unavailable_client_without_side_effects(): void
    {
        $client = $this->app->make(MoovsClient::class);

        $this->assertInstanceOf(UnavailableMoovsClient::class, $client);
        $this->assertSame($client, $this->app->make(MoovsClient::class));
        $this->assertFalse($client->isAvailable());
        $this->assertSame(0, $this->app['db']->attempts);
        Http::assertNothingSent();
    }

    public static function serviceClasses(): array
    {
        return [
            'customer' => [MoovsCustomerService::class],
            'trip' => [MoovsTripService::class],
            'vehicle' => [MoovsVehicleService::class],
            'sync' => [MoovsSyncService::class],
        ];
    }

    #[DataProvider('serviceClasses')]
    public function test_every_named_service_refuses_use_even_with_accidental_enable_flags(string $class): void
    {
        config(['moovs.enabled' => true, 'services.moovs.enabled' => true]);
        $service = $this->app->make($class);

        $this->assertFalse($service->isAvailable());

        try {
            $service->assertReady();
            $this->fail('The unavailable Moovs service accepted use.');
        } catch (MoovsUnavailableException $exception) {
            $this->assertSame('This integration is currently unavailable.', $exception->getMessage());
            $this->assertSame('integration_unavailable', $exception::ERROR_CODE);
            $this->assertSame(503, $exception::HTTP_STATUS);
            $this->assertTrue($exception::RETRYABLE);
            $this->assertSame(30, $exception::RETRY_AFTER_SECONDS);
        }

        $this->assertSame(0, $this->app['db']->attempts);
        Http::assertNothingSent();
    }

    public function test_client_refusal_is_deterministic_and_has_no_provider_payload(): void
    {
        $client = $this->app->make(MoovsClient::class);

        for ($attempt = 0; $attempt < 2; $attempt++) {
            try {
                $client->assertReady();
                $this->fail('The unavailable client accepted use.');
            } catch (MoovsUnavailableException $exception) {
                $this->assertSame('This integration is currently unavailable.', $exception->getMessage());
                $this->assertNull($exception->getPrevious());
            }
        }

        $this->assertSame(0, $this->app['db']->attempts);
        Http::assertNothingSent();
    }

    public function test_placeholders_expose_no_api_route_or_migration_path(): void
    {
        $this->get('/up')->assertOk();
        $this->getJson('/api/v1/configuration')->assertOk()->assertJsonPath('data.capabilities.reservations', false);
        $this->postJson('/api/v1/trips', ['quote_id' => 'synthetic'])->assertUnauthorized();
        // The host has gated preview routes; Moovs still adds no API routes.
        $this->assertSame(['up', 'preview/admin/{section?}', 'admin/login', 'admin/login', '/', 'admin/logout', 'admin/products', 'admin/products/plans', 'admin/products/plans/{plan}', 'admin/products/assignments', 'admin/products/assignments/{assignment}/usage', 'admin/products/assignments/{assignment}/cancel', 'admin/trips/{trip}/quote', 'admin/trips/{trip}/confirm', 'admin/trips/{trip}/calendar-sync', 'admin/campaigns/push', 'admin/campaigns/push/audience', 'admin/campaigns/push/customers', 'admin/campaigns/inbox', 'admin/campaigns/inbox/audience', 'admin/campaigns/inbox/customers', 'admin/pricing/places/resolve', 'admin/pricing/places', 'admin/pricing/simulator', 'admin/pricing/{resource?}', 'admin/pricing/{resource}', 'admin/pricing/{resource}/{id}', 'admin/pricing/{resource}/{id}', 'admin/{section?}'], collect($this->app['router']->getRoutes())->map->uri()->reject(fn ($uri) => str_starts_with($uri, 'api/v1/'))->values()->all());
        $this->assertSame([], $this->app->make('migrator')->paths());
        $this->assertSame(1, $this->app['db']->attempts); // Configuration readiness only; PDO remains blocked.
        Http::assertNothingSent();
    }
}
