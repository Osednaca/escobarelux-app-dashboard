<?php

namespace Tests\Feature;

use App\Auth\CoreUser;
use App\Http\Middleware\HandleAdminInertiaRequests;
use App\Pricing\Catalog\PricingCatalog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Tests\Support\PricingSqlTestCase;

final class PricingAdminTest extends PricingSqlTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['mobile.google_places_key' => 'synthetic-google-key']);
    }

    public function test_guest_and_non_administrators_cannot_read_or_change_pricing(): void
    {
        $this->sql->enableQueryLog();
        foreach (['/admin/pricing', '/admin/pricing/simulator', '/admin/pricing/places?input=LAX&language=en'] as $url) {
            $this->get($url)->assertRedirect('/admin/login');
        }
        $this->post('/admin/pricing/vehicle-rates', [])->assertRedirect('/admin/login');
        $this->assertSame([], $this->sql->getQueryLog());
        foreach (['driver', 'customer'] as $role) {
            $this->actingAs(new CoreUser('2', 'Synthetic identity', $role, 'unused'), 'dashboard');
            $this->get('/admin/pricing')->assertForbidden();
            $this->postJson('/admin/pricing/vehicle-rates', $this->rate())->assertForbidden();
            $this->postJson('/admin/pricing/simulator', $this->payload())->assertForbidden();
        }
        $this->assertSame([], $this->sql->getQueryLog());
        Http::assertNothingSent();
    }

    public function test_all_pricing_sections_publish_only_real_catalogue_and_safe_admin_props(): void
    {
        $this->admin();
        foreach (['service-types', 'vehicle-rates', 'distance-pricing', 'zones', 'zone-pricing', 'simulator'] as $resource) {
            $this->get('/admin/pricing/'.$resource, ['X-Inertia' => 'true'])->assertOk()
                ->assertJsonPath('component', 'Admin/Pricing')->assertJsonPath('props.section', $resource)
                ->assertJsonPath('props.available', true)->assertJsonPath('props.catalog.rates', [])
                ->assertJsonPath('props.catalog.categories', ['suv'])->assertJsonPath('props.vehicles.0.id', 'suv_1')
                ->assertJsonPath('props.auth.user.id', '1')->assertJsonPath('props.auth.user.role', 'admin')
                ->assertHeader('Cache-Control', 'no-store, private');
        }
        $this->get('/admin/pricing/unknown')->assertNotFound();
        $this->postJson('/admin/pricing/unknown', [])->assertStatus(405);
        $this->assertSame(0, $this->sql->table('pricing_quotes')->count());
        Http::assertNothingSent();
    }

    public function test_missing_schema_produces_an_honest_unavailable_page_and_safe_failed_write(): void
    {
        $this->admin();
        $this->sql->getSchemaBuilder()->drop('pricing_revisions');
        $this->get('/admin/pricing', ['X-Inertia' => 'true'])->assertOk()
            ->assertJsonPath('props.available', false)->assertJsonPath('props.catalog', null)
            ->assertJsonPath('props.vehicles', []);
        $this->postJson('/admin/pricing/vehicle-rates', $this->rate())->assertStatus(503)
            ->assertDontSee('SQLSTATE')->assertDontSee('synthetic-google-key');
        $this->assertSame(0, $this->sql->table('vehicle_category_rates')->count());
    }

    public function test_create_update_and_deactivate_are_audited_without_deleting_history(): void
    {
        $this->admin();
        $before = $this->sql->table('users')->get()->all();
        $response = $this->postJson('/admin/pricing/vehicle-rates', $this->rate())->assertOk()
            ->assertJsonPath('data.price_per_mile_minor', 700)->assertJsonPath('data.currency', 'USD');
        $id = $response->json('data.id');
        $this->putJson('/admin/pricing/vehicle-rates/'.$id, ['minimum_trip_minor' => 8100])->assertOk()
            ->assertJsonPath('data.minimum_trip_minor', 8100);
        $this->deleteJson('/admin/pricing/vehicle-rates/'.$id)->assertOk()->assertJsonPath('data.is_active', false);
        $this->assertSame(1, $this->sql->table('vehicle_category_rates')->count());
        $this->assertSame(3, $this->sql->table('pricing_audit_logs')->count());
        $this->assertSame(3, (int) $this->sql->table('pricing_revisions')->value('revision'));
        $this->assertEquals($before, $this->sql->table('users')->get()->all());
        $this->post('/admin/pricing/zones', ['name' => 'Synthetic zone', 'zip_codes' => '90045'])
            ->assertRedirect('/admin/pricing/zones')->assertSessionHas('success');
        Http::assertNothingSent();
    }

    public function test_validation_uses_catalogue_invariants_and_does_not_mutate_on_failure(): void
    {
        $this->admin();
        foreach ([['price_per_mile_minor' => -1], ['price_per_mile_minor' => '700'], ['category' => 'invented'],
            ['actor_user_id' => 2], ['currency' => 'EUR']] as $override) {
            $this->postJson('/admin/pricing/vehicle-rates', array_replace($this->rate(), $override))->assertStatus(422)
                ->assertJsonValidationErrors(array_key_first($override));
        }
        $this->postJson('/admin/pricing/zones', ['name' => 'First', 'zip_codes' => '90045, 00501-1234'])->assertOk();
        $this->postJson('/admin/pricing/zones', ['name' => 'Conflict', 'zip_codes' => '90045'])->assertStatus(422)->assertJsonValidationErrors('zip_codes');
        $this->putJson('/admin/pricing/service-types/1', ['slug' => 'hourly'])->assertStatus(422)->assertJsonValidationErrors('slug');
        $this->assertSame(1, $this->sql->table('pricing_audit_logs')->count());
        $this->assertSame(0, $this->sql->table('vehicle_category_rates')->count());
    }

    public function test_fresh_role_and_real_csrf_are_required_for_administrative_writes(): void
    {
        $this->admin();
        $this->sql->table('users')->where('id', 1)->update(['role' => 'driver']);
        $this->postJson('/admin/pricing/vehicle-rates', $this->rate())->assertStatus(422)->assertJsonValidationErrors('administrator');
        $this->getJson('/admin/pricing/places?input=LAX&language=en')->assertForbidden();
        $this->postJson('/admin/pricing/simulator', $this->payload())->assertForbidden();
        $this->sql->table('users')->where('id', 1)->update(['role' => 'admin']);
        $this->app->instance('env', 'local');
        $this->postJson('/admin/pricing/vehicle-rates', $this->rate())->assertStatus(419);
        $this->withSession(['_token' => 'synthetic-pricing-csrf']);
        $this->postJson('/admin/pricing/vehicle-rates', $this->rate(), ['X-CSRF-TOKEN' => 'synthetic-pricing-csrf'])->assertOk();
        $this->assertSame(1, $this->sql->table('pricing_audit_logs')->count());
        Http::assertNothingSent();
    }

    public function test_simulator_uses_real_engine_and_mocked_google_without_persisting_quotes_or_trips(): void
    {
        $this->admin();
        (new PricingCatalog)->save('rates', $this->rate(), 1);
        $this->fakeGoogle();
        $this->postJson('/admin/pricing/simulator', $this->payload())->assertOk()
            ->assertJsonPath('data.total_minor', 7900)->assertJsonPath('data.currency', 'USD')
            ->assertJsonPath('data.calculation.legs.0.calculation_method', 'standard_per_mile')
            ->assertJsonPath('data.geography.0.distance_meters', 1000)->assertJsonPath('data.vehicle.id', 'suv_1');
        $this->assertSame(0, $this->sql->table('pricing_quotes')->count());
        $this->assertSame(1, $this->sql->table('trips')->count());
        $this->assertSame(1, $this->sql->table('pricing_audit_logs')->count());
        Http::assertSentCount(3);
        $this->postJson('/admin/pricing/simulator', $this->payload() + ['total_minor' => 1])->assertStatus(422)
            ->assertJsonValidationErrors('total_minor');
    }

    public function test_simulator_and_places_fail_safely_and_limit_provider_usage(): void
    {
        $this->admin();
        (new PricingCatalog)->save('rates', $this->rate(), 1);
        Http::fake(['*' => Http::response(['error' => 'synthetic-provider-secret'], 500)]);
        $this->postJson('/admin/pricing/simulator', $this->payload())->assertStatus(503)
            ->assertDontSee('synthetic-provider-secret')->assertDontSee('synthetic-google-key');
        RateLimiter::hit('pricing-admin:simulate:1', 60);
        for ($attempt = 1; $attempt < 20; $attempt++) {
            RateLimiter::hit('pricing-admin:simulate:1', 60);
        }
        $this->postJson('/admin/pricing/simulator', $this->payload())->assertStatus(429)->assertHeader('Retry-After');
        $this->getJson('/admin/pricing/places?input=LAX&language=en')->assertStatus(503)->assertDontSee('synthetic-provider-secret');
        $this->assertSame(0, $this->sql->table('pricing_quotes')->count());
    }

    public function test_admin_autocomplete_reuses_google_adapter_with_private_key_excluded(): void
    {
        $this->admin();
        Http::fake(['https://places.googleapis.com/v1/places:autocomplete' => Http::response([
            'suggestions' => [['placePrediction' => ['placeId' => 'synthetic-place', 'text' => ['text' => 'Synthetic airport']]]],
        ])]);
        $this->getJson('/admin/pricing/places?input=LAX&language=es')->assertOk()
            ->assertExactJson(['data' => [['place_id' => 'synthetic-place', 'address' => 'Synthetic airport']]])
            ->assertDontSee('synthetic-google-key');
        Http::assertSentCount(1);
        $this->getJson('/admin/pricing/places?input=L&language=en')->assertStatus(422)->assertJsonValidationErrors('input');
    }

    public function test_admin_resolve_binds_selected_suggestion_without_leaking_geography_internals(): void
    {
        $this->get('/admin/pricing/places/resolve?place_id=synthetic-pickup')->assertRedirect('/admin/login');
        $this->admin();
        $this->fakeGoogle();
        $resolved = $this->getJson('/admin/pricing/places/resolve?place_id=synthetic-pickup')->assertOk()
            ->assertExactJson(['data' => ['address' => 'Verified synthetic address', 'place_id' => 'synthetic-pickup',
                'latitude' => 34.05, 'longitude' => -118.25]])->assertDontSee('90045')->assertDontSee('synthetic-google-key');
        $this->assertSame('Verified synthetic address', $resolved->json('data.address'));
        Http::assertSentCount(1);
        for ($attempt = 0; $attempt < 30; $attempt++) {
            RateLimiter::hit('pricing-admin:places:1', 60);
        }
        $this->getJson('/admin/pricing/places/resolve?place_id=synthetic-pickup')->assertStatus(429);
        Http::assertSentCount(1);
        $this->assertSame(0, $this->sql->table('pricing_quotes')->count());
    }

    private function admin(): void
    {
        $this->actingAs(new CoreUser('1', 'Synthetic administrator', 'admin', 'unused'), 'dashboard');
        $version = app(HandleAdminInertiaRequests::class)->version(Request::create('/admin/pricing'));
        $this->withHeaders(['X-Inertia' => 'true', 'X-Inertia-Version' => $version ?? '']);
    }

    private function rate(): array
    {
        return ['category' => 'suv', 'price_per_mile_minor' => 700, 'minimum_trip_minor' => 7900,
            'price_per_hour_minor' => 9000, 'minimum_hours' => 3, 'currency' => 'USD', 'is_active' => true];
    }

    private function payload(): array
    {
        $location = fn (string $id) => ['address' => 'Verified synthetic address', 'place_id' => $id, 'latitude' => null, 'longitude' => null];

        return ['service_type' => 'point_to_point', 'scheduled_at' => '2030-12-01T12:00:00Z', 'timezone' => 'America/Los_Angeles',
            'vehicle_option_id' => 'suv_1', 'passenger_count' => 2, 'carry_on_luggage' => 0, 'checked_luggage' => 0,
            'pickup' => $location('synthetic-pickup'), 'dropoff' => $location('synthetic-dropoff')];
    }

    private function fakeGoogle(): void
    {
        Http::fake(function ($request) {
            if (str_contains($request->url(), 'routes.googleapis.com')) {
                return Http::response(['routes' => [['distanceMeters' => 1000, 'duration' => '120s']]]);
            }
            $id = basename($request->url());

            return Http::response(['id' => $id, 'formattedAddress' => 'Verified synthetic address',
                'location' => ['latitude' => 34.05, 'longitude' => -118.25], 'addressComponents' => [
                    ['types' => ['country'], 'shortText' => 'US'], ['types' => ['postal_code'], 'longText' => '90045'],
                ]]);
        });
    }
}
