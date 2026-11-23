<?php

namespace App\Pricing\Quotes;

use Illuminate\Support\Facades\DB;

final class PricingReadiness
{
    public static function installed(): bool
    {
        try {
            $schema = DB::connection(config('core.connection'))->getSchemaBuilder();
            foreach (['pricing_quotes', 'pricing_revisions', 'service_types', 'vehicle_category_rates',
                'distance_pricing_tiers', 'pricing_zones', 'pricing_zone_zip_codes', 'zone_pricing_rates',
                'mobile_vehicle_options'] as $table) {
                if (! $schema->hasTable($table)) {
                    return false;
                }
            }

            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    public static function enabled(): bool
    {
        $key = config('mobile.google_places_key');
        if (! is_string($key) || trim($key) === '' || ! self::installed()) {
            return false;
        }
        try {
            $db = DB::connection(config('core.connection'));

            return $db->table('pricing_revisions')->where('id', 1)->exists()
                && $db->table('service_types')->where('is_active', true)->exists()
                && $db->table('vehicle_category_rates')->where('is_active', true)
                    ->whereIn('category', $db->table('mobile_vehicle_options')->where('published', true)->select('category'))->exists();
        } catch (\Throwable) {
            return false;
        }
    }
}
