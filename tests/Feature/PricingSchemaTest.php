<?php

namespace Tests\Feature;

use Composer\InstalledVersions;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\Support\PricingSqlTestCase;

final class PricingSchemaTest extends PricingSqlTestCase
{
    public function test_additive_schema_initializes_only_service_behaviours_and_revision(): void
    {
        $this->assertSame(['point_to_point', 'airport', 'hourly', 'round_trip'],
            $this->sql->table('service_types')->orderBy('sort_order')->pluck('slug')->all());
        $this->assertSame(0, (int) $this->sql->table('pricing_revisions')->where('id', 1)->value('revision'));
        foreach (['vehicle_category_rates', 'distance_pricing_tiers', 'pricing_zones', 'pricing_zone_zip_codes',
            'zone_pricing_rates', 'pricing_quotes', 'pricing_audit_logs'] as $table) {
            $this->assertSame(0, $this->sql->table($table)->count());
        }
        $this->assertSame('SYNTHETIC-1', $this->sql->table('trips')->where('id', 1)->value('trip_number'));
        $this->assertSame(['id', 'trip_number'], $this->sql->getSchemaBuilder()->getColumnListing('trips'));
        $this->assertSame(2, $this->sql->table('users')->count());
        $this->assertSame(hash_file('sha256', base_path('packages/core/'.self::PRICING_MIGRATION)),
            hash_file('sha256', InstalledVersions::getInstallPath('escobarelux/core').'/'.self::PRICING_MIGRATION));
        $this->assertSame([], $this->app['migrator']->paths());
        Http::assertNothingSent();
    }

    public function test_down_rejects_before_any_schema_or_data_mutation(): void
    {
        $before = $this->sql->getSchemaBuilder()->getTableListing();
        try {
            (require base_path('packages/core/'.self::PRICING_MIGRATION))->down();
            $this->fail('Destructive pricing rollback must not be available.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('Preserve pricing', $exception->getMessage());
        }
        $this->assertSame($before, $this->sql->getSchemaBuilder()->getTableListing());
        $this->assertSame(4, $this->sql->table('service_types')->count());
    }

    public function test_sql_enforces_exclusive_active_zip_but_allows_inactive_membership(): void
    {
        $first = $this->sql->table('pricing_zones')->insertGetId(['name' => 'First']);
        $second = $this->sql->table('pricing_zones')->insertGetId(['name' => 'Second']);
        $this->sql->table('pricing_zone_zip_codes')->insert(['pricing_zone_id' => $first, 'zip_code' => '00501', 'active_zip' => '00501']);
        $this->sql->table('pricing_zone_zip_codes')->insert(['pricing_zone_id' => $second, 'zip_code' => '00501', 'active_zip' => null]);
        $this->expectException(QueryException::class);
        $this->sql->table('pricing_zone_zip_codes')->where('pricing_zone_id', $second)->update(['active_zip' => '00501']);
    }

    public function test_accepted_quote_preserves_trip_foreign_key_and_unique_consumption(): void
    {
        $customer = $this->sql->table('customers')->insertGetId(['user_id' => 2, 'name' => 'Synthetic rider']);
        $this->sql->table('pricing_quotes')->insert(['uuid' => '20d51554-b28d-4695-aa71-721829df7f1c',
            'customer_id' => $customer, 'user_id' => 2, 'service_type' => 'airport', 'category' => 'suv', 'vehicle_option_id' => 'suv_1',
            'request' => '{}', 'request_fingerprint' => str_repeat('a', 64), 'public_quote' => '{}', 'snapshot' => '{"legs":[]}',
            'total_minor' => 12345, 'currency' => 'USD', 'expires_at' => '2026-12-01 12:00:00', 'accepted_trip_id' => 1]);
        $this->expectException(QueryException::class);
        $this->sql->table('trips')->where('id', 1)->delete();
    }

    public function test_a_trip_cannot_be_attached_to_two_quotes(): void
    {
        $customer = $this->sql->table('customers')->insertGetId(['user_id' => 2, 'name' => 'Synthetic rider']);
        $quote = ['uuid' => '20d51554-b28d-4695-aa71-721829df7f1c', 'customer_id' => $customer, 'user_id' => 2,
            'service_type' => 'airport', 'category' => 'suv', 'vehicle_option_id' => 'suv_1', 'request' => '{}',
            'request_fingerprint' => str_repeat('a', 64), 'public_quote' => '{}', 'snapshot' => '{}',
            'total_minor' => 12345, 'expires_at' => '2026-12-01 12:00:00', 'accepted_trip_id' => 1];
        $this->sql->table('pricing_quotes')->insert($quote);
        $this->expectException(QueryException::class);
        $this->sql->table('pricing_quotes')->insert(array_replace($quote, ['uuid' => '20d51554-b28d-4695-aa71-721829df7f1d']));
    }
}
