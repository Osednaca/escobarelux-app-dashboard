<?php

namespace Tests\Feature;

use App\Domain\Admin\Read\AvailabilityReadService;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Http;
use Tests\Support\CustomerSqlTestCase;

final class AdminAvailabilityReadTest extends CustomerSqlTestCase
{
    public function test_missing_support_settings_stay_null_and_do_not_create_defaults(): void
    {
        $this->createSettings();
        $this->sql->table('settings')->insert(['key' => 'lax_pickup_fee', 'value' => '20.00']);
        $this->sql->enableQueryLog();

        $this->assertSame([
            'kind' => 'settings', 'support' => ['phone' => null, 'templateEn' => null, 'templateEs' => null],
            'configured' => false,
        ], $this->app->make(AvailabilityReadService::class)->settings());
        $queries = $this->sql->getQueryLog();
        $this->assertCount(1, $queries);
        $this->assertMatchesRegularExpression('/^select\b/i', $queries[0]['query']);
        $this->assertSame([
            'customer_app.support_phone', 'customer_app.support_template_en', 'customer_app.support_template_es',
        ], $queries[0]['bindings']);
        $this->assertSame(1, $this->sql->table('settings')->count());
        $this->assertSame(0, $this->memoryManager->rejectedRequests);
        Http::assertNothingSent();
    }

    public function test_only_reserved_support_keys_are_projected_without_unrelated_secrets(): void
    {
        $this->createSettings();
        $this->sql->table('settings')->insert([
            ['key' => 'customer_app.support_phone', 'value' => ' +12135550123 '],
            ['key' => 'customer_app.support_template_en', 'value' => 'Help with trip {trip_reference}'],
            ['key' => 'customer_app.support_template_es', 'value' => 'Ayuda con el viaje {trip_reference}'],
            ['key' => 'stripe.secret', 'value' => 'synthetic-private-marker'],
        ]);
        $before = $this->sql->table('settings')->get()->map(fn ($row) => (array) $row)->all();
        $data = $this->app->make(AvailabilityReadService::class)->settings();

        $this->assertTrue($data['configured']);
        $this->assertSame('+12135550123', $data['support']['phone']);
        $this->assertSame('Help with trip {trip_reference}', $data['support']['templateEn']);
        $this->assertSame('Ayuda con el viaje {trip_reference}', $data['support']['templateEs']);
        $this->assertStringNotContainsString('synthetic-private-marker', json_encode($data));
        $this->assertSame($before, $this->sql->table('settings')->get()->map(fn ($row) => (array) $row)->all());
    }

    public function test_partial_or_invalid_configuration_is_not_claimed_ready(): void
    {
        $this->createSettings();
        $this->sql->table('settings')->insert([
            ['key' => 'customer_app.support_phone', 'value' => '2135550123'],
            ['key' => 'customer_app.support_template_en', 'value' => '   '],
        ]);
        $data = $this->app->make(AvailabilityReadService::class)->settings();

        $this->assertFalse($data['configured']);
        $this->assertSame('2135550123', $data['support']['phone']);
        $this->assertNull($data['support']['templateEn']);
        $this->assertNull($data['support']['templateEs']);
    }

    public function test_integrations_and_unavailable_sections_do_not_probe_absent_tables_or_providers(): void
    {
        $this->sql->enableQueryLog();
        $service = $this->app->make(AvailabilityReadService::class);
        $data = $service->integrations();

        $this->assertSame('integrations', $data['kind']);
        $this->assertSame(['moovs', 'stripe', 'firebase', 'social', 'google_calendar'], array_column($data['items'], 'id'));
        $this->assertSame('documentation_pending', $data['items'][0]['status']);
        $this->assertSame(['not_implemented', 'not_configured', 'not_implemented'], array_column(array_slice($data['items'], 1, 3), 'status'));
        $this->assertSame('not_configured', $data['items'][4]['status']);
        foreach (config('dashboard.sections') as $section) {
            if (in_array($section, ['overview', 'customers', 'trips', 'reports', 'integrations', 'settings'], true)) {
                continue;
            }
            $unavailable = $service->unavailable($section);
            $this->assertSame(['kind', 'title', 'reason'], array_keys($unavailable));
            $this->assertSame('unavailable', $unavailable['kind']);
            $this->assertNotEmpty($unavailable['reason']);
        }
        $this->assertSame([], $this->sql->getQueryLog());
        Http::assertNothingSent();
    }

    public function test_missing_settings_schema_is_an_error_instead_of_a_demo_fallback(): void
    {
        $this->expectException(QueryException::class);
        $this->app->make(AvailabilityReadService::class)->settings();
    }

    private function createSettings(): void
    {
        $this->sql->getSchemaBuilder()->create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
        });
    }
}
