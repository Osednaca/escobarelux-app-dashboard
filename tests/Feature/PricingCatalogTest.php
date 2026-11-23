<?php

namespace Tests\Feature;

use App\Pricing\Catalog\PricingCatalog;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Tests\Support\PricingSqlTestCase;

final class PricingCatalogTest extends PricingSqlTestCase
{
    public function test_reads_only_actual_published_categories_without_seeding_prices(): void
    {
        $read = (new PricingCatalog)->read();
        $this->assertSame(['suv'], $read['categories']);
        $this->assertSame([], $read['rates']);
        $this->assertSame([], $read['tiers']);
        $this->assertSame(0, $read['revision']);
        $this->assertCount(4, $read['service_types']);
        $this->assertSame('suv_1', $read['vehicles'][0]['id']);
        $this->assertFalse($read['vehicles'][0]['available']);
        $this->assertArrayNotHasKey('published', $read['vehicles'][0]);
        Http::assertNothingSent();
    }

    public function test_administrator_write_records_atomic_audit_and_preserves_existing_core(): void
    {
        $beforeUsers = $this->sql->table('users')->get()->all();
        $beforeTrips = $this->sql->table('trips')->get()->all();
        $rate = (new PricingCatalog)->save('rates', $this->rate(), 1);
        $this->assertSame(700, $rate['price_per_mile_minor']);
        $this->assertSame(7900, $rate['minimum_trip_minor']);
        $this->assertTrue($rate['is_active']);
        $read = (new PricingCatalog)->read();
        $this->assertSame(1, $read['revision']);
        $audit = $this->sql->table('pricing_audit_logs')->first();
        $this->assertSame(1, (int) $audit->actor_user_id);
        $this->assertNull($audit->before);
        $this->assertSame($rate, json_decode($audit->after, true));
        $updated = (new PricingCatalog)->save('rates', ['price_per_mile_minor' => 710], 1, $rate['id']);
        $audit = $this->sql->table('pricing_audit_logs')->orderByDesc('id')->first();
        $this->assertSame($rate, json_decode($audit->before, true));
        $this->assertSame($updated, json_decode($audit->after, true));
        $this->assertSame(2, (new PricingCatalog)->read()['revision']);
        $this->assertEquals($beforeUsers, $this->sql->table('users')->get()->all());
        $this->assertEquals($beforeTrips, $this->sql->table('trips')->get()->all());
        Http::assertNothingSent();
    }

    public function test_rejects_customer_and_case_variant_roles_without_mutating_configuration(): void
    {
        $this->invalid(fn () => (new PricingCatalog)->save('rates', $this->rate(), 2), 'administrator');
        $this->sql->table('users')->where('id', 1)->update(['role' => 'Admin']);
        $this->invalid(fn () => (new PricingCatalog)->save('rates', $this->rate(), 1), 'administrator');
        $this->assertSame(0, (new PricingCatalog)->read()['revision']);
        $this->assertSame(0, $this->sql->table('pricing_audit_logs')->count());
    }

    public function test_rejects_invalid_money_categories_and_internal_field_injection(): void
    {
        foreach ([['price_per_mile_minor' => 7.5], ['minimum_trip_minor' => -1], ['currency' => 'EUR'],
            ['category' => 'private'], ['category' => 'invented'], ['minimum_hours' => 0], ['minimum_hours' => 25],
            ['price_per_hour_minor' => '9000'], ['price_per_mile_minor' => 10000000000], ['is_active' => 1],
            ['id' => 123]] as $override) {
            $key = array_key_first($override);
            $this->invalid(fn () => (new PricingCatalog)->save('rates', array_replace($this->rate(), $override), 1), $key);
        }
        $this->assertSame(0, $this->sql->table('vehicle_category_rates')->count());
        $this->assertSame(0, $this->sql->table('pricing_audit_logs')->count());
    }

    public function test_service_identity_is_immutable_and_display_fields_are_editable(): void
    {
        $catalog = new PricingCatalog;
        $service = $catalog->save('service_types', ['name' => 'Traslado', 'description' => '', 'sort_order' => 9], 1, 1);
        $this->assertSame('point_to_point', $service['slug']);
        $this->assertSame('Traslado', $service['name']);
        $this->assertNull($service['description']);
        $this->invalid(fn () => $catalog->save('service_types', ['slug' => 'hourly'], 1, 1), 'slug');
        $this->assertFalse($catalog->deactivate('service_types', 1, 1)['is_active']);
    }

    public function test_retired_category_can_be_disabled_without_reactivating_unknown_catalogue_options(): void
    {
        $catalog = new PricingCatalog;
        $rate = $catalog->save('rates', $this->rate(), 1);
        $this->sql->table('mobile_vehicle_options')->where('id', 'suv_1')->update(['published' => false]);
        $this->assertFalse($catalog->deactivate('rates', $rate['id'], 1)['is_active']);
        $this->invalid(fn () => $catalog->save('rates', ['is_active' => true], 1, $rate['id']), 'category');
        $this->assertSame([], $catalog->read()['categories']);
    }

    public function test_category_can_use_only_fixed_zone_or_tier_rates_without_a_distance_fallback(): void
    {
        $rate = (new PricingCatalog)->save('rates', array_replace($this->rate(),
            ['price_per_mile_minor' => null, 'price_per_hour_minor' => null]), 1);
        $this->assertTrue($rate['is_active']);
        $this->assertNull($rate['price_per_mile_minor']);
        $this->assertNull($rate['price_per_hour_minor']);
    }

    public function test_audit_failure_rolls_back_the_configuration_and_revision(): void
    {
        // This deliberately broken table exists only in the guarded memory fixture.
        $this->sql->getSchemaBuilder()->drop('pricing_audit_logs');
        try {
            (new PricingCatalog)->save('rates', $this->rate(), 1);
            $this->fail('Audit failure must reject the complete mutation.');
        } catch (QueryException) {
            $this->assertSame(0, $this->sql->table('vehicle_category_rates')->count());
            $this->assertSame(0, (int) $this->sql->table('pricing_revisions')->value('revision'));
        }
    }

    public function test_zip_normalization_active_exclusivity_and_reactivation_are_atomic(): void
    {
        $catalog = new PricingCatalog;
        $first = $catalog->save('zones', ['name' => 'First', 'zip_codes' => "00501-1234, 90045\n00501"], 1);
        $this->assertSame(['00501', '90045'], $first['zip_codes']);
        $second = $catalog->save('zones', ['name' => 'Second', 'zip_codes' => ['00501'], 'is_active' => false], 1);
        $revision = $catalog->read()['revision'];
        $this->invalid(fn () => $catalog->save('zones', ['is_active' => true], 1, $second['id']), 'zip_codes');
        $this->assertSame($revision, $catalog->read()['revision']);
        $this->assertFalse($catalog->read()['zones'][1]['is_active']);
        $catalog->deactivate('zones', $first['id'], 1);
        $this->assertTrue($catalog->save('zones', ['is_active' => true], 1, $second['id'])['is_active']);
        $this->assertSame(1, $this->sql->table('pricing_zone_zip_codes')->where('active_zip', '00501')->count());
        foreach (['1234', 'ABCDE', '90045-bad', ['90045', 501], []] as $zips) {
            $this->invalid(fn () => $catalog->save('zones', ['name' => 'Invalid', 'zip_codes' => $zips], 1), 'zip_codes');
        }
    }

    public function test_ranges_allow_shared_boundaries_and_gaps_but_reject_overlap_and_duplicate_unlimited(): void
    {
        $catalog = new PricingCatalog;
        $catalog->save('tiers', $this->tier('0', '10'), 1);
        $catalog->save('tiers', $this->tier('10', '13'), 1);
        $catalog->save('tiers', array_replace($this->tier('13', null), ['calculation_type' => 'per_mile']), 1);
        $this->assertCount(3, $catalog->read()['tiers']);
        foreach ([['9.999', '11'], ['20', null], ['0', '0'], ['-1', '1'], ['1.0001', '2']] as [$min, $max]) {
            $field = $min === '0' && $max === '0' ? 'max_miles' : 'min_miles';
            $this->invalid(fn () => $catalog->save('tiers', $this->tier($min, $max), 1), $field);
        }
        $inactive = $catalog->save('tiers', $this->tier('1', '2') + ['is_active' => false], 1);
        $this->invalid(fn () => $catalog->save('tiers', ['is_active' => true], 1, $inactive['id']), 'min_miles');
        $catalog->deactivate('tiers', 3, 1);
        $catalog->save('tiers', $this->tier('20.001', '30'), 1);
        $this->assertCount(5, $catalog->read()['tiers']);
    }

    public function test_zone_pair_is_bidirectional_and_duplicate_reverse_is_rejected(): void
    {
        $catalog = new PricingCatalog;
        $first = $catalog->save('zones', ['name' => 'First', 'zip_codes' => ['90045']], 1);
        $second = $catalog->save('zones', ['name' => 'Second', 'zip_codes' => ['92802']], 1);
        $values = ['origin_zone_id' => $second['id'], 'destination_zone_id' => $first['id'],
            'category' => 'suv', 'fixed_price_minor' => 25000, 'is_active' => true];
        $rate = $catalog->save('zone_rates', $values, 1);
        $this->assertSame($first['id'], $rate['origin_zone_id']);
        $this->assertSame($second['id'], $rate['destination_zone_id']);
        $this->invalid(fn () => $catalog->save('zone_rates', array_replace($values,
            ['origin_zone_id' => $first['id'], 'destination_zone_id' => $second['id']]), 1), 'destination_zone_id');
        $this->invalid(fn () => $catalog->save('zone_rates', array_replace($values, ['origin_zone_id' => 999]), 1), 'destination_zone_id');
        $catalog->deactivate('zone_rates', $rate['id'], 1);
        $this->assertSame(1, $this->sql->table('zone_pricing_rates')->count());
    }

    private function rate(): array
    {
        return ['category' => 'suv', 'price_per_mile_minor' => 700, 'minimum_trip_minor' => 7900,
            'price_per_hour_minor' => 9000, 'minimum_hours' => 3, 'currency' => 'USD', 'is_active' => true];
    }

    private function tier(string $min, ?string $max): array
    {
        return ['category' => 'suv', 'min_miles' => $min, 'max_miles' => $max, 'calculation_type' => 'fixed', 'price_minor' => 7900];
    }

    private function invalid(callable $callback, string $field): void
    {
        try {
            $callback();
            $this->fail('Invalid pricing configuration was accepted.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey($field, $exception->errors());
        }
    }
}
