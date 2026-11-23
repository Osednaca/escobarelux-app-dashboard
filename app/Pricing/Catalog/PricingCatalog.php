<?php

namespace App\Pricing\Catalog;

use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Shared administrative configuration boundary; no provider operations occur here. */
final class PricingCatalog
{
    private const TABLES = ['service_types' => 'service_types', 'rates' => 'vehicle_category_rates',
        'tiers' => 'distance_pricing_tiers', 'zones' => 'pricing_zones', 'zone_rates' => 'zone_pricing_rates'];

    public function read(): array
    {
        $db = $this->connection();

        return $db->transaction(function () use ($db) {
            $revision = $db->table('pricing_revisions')->where('id', 1)->sharedLock()->value('revision');
            if ($revision === null) {
                throw new RuntimeException('Pricing configuration is not installed.');
            }
            $result = ['revision' => (int) $revision, 'categories' => $this->categories($db), 'vehicles' => $this->vehicles($db)];
            foreach (self::TABLES as $resource => $table) {
                $result[$resource] = $db->table($table)->orderBy('id')->get()->map(fn (object $row) => $this->row($resource, (array) $row, $db))->all();
            }

            return $result;
        });
    }

    public function save(string $resource, array $input, int $actorId, ?int $id = null): array
    {
        $table = $this->table($resource);
        $db = $this->connection();

        return $db->transaction(function () use ($db, $table, $resource, $input, $actorId, $id) {
            $revision = $db->table('pricing_revisions')->where('id', 1)->lockForUpdate()->first();
            if ($revision === null) {
                throw new RuntimeException('Pricing configuration is not installed.');
            }
            // SQL collations can be case-insensitive: compare the actual role strictly.
            if ($db->table('users')->where('id', $actorId)->value('role') !== 'admin') {
                CatalogValidation::fail('administrator', 'An existing administrator must perform this action.');
            }
            $stored = $id === null ? null : $db->table($table)->where('id', $id)->first();
            if ($id !== null && $stored === null) {
                CatalogValidation::fail('id', 'The pricing record was not found.');
            }
            $before = $stored === null ? null : $this->row($resource, (array) $stored, $db);
            $values = CatalogValidation::values($resource, $input, $before, $this->categories($db));
            $this->validateRelations($db, $resource, $values, $id);
            $zips = $values['zip_codes'] ?? null;
            unset($values['zip_codes']);
            $values['updated_at'] = now();
            if ($id === null) {
                $id = $db->table($table)->insertGetId($values + ['created_at' => now()]);
            } else {
                $db->table($table)->where('id', $id)->update($values);
            }
            if ($resource === 'zones') {
                $db->table('pricing_zone_zip_codes')->where('pricing_zone_id', $id)->delete();
                foreach ($zips as $zip) {
                    $db->table('pricing_zone_zip_codes')->insert(['pricing_zone_id' => $id, 'zip_code' => $zip,
                        'active_zip' => $values['is_active'] ? $zip : null, 'created_at' => now(), 'updated_at' => now()]);
                }
            }
            $after = $this->row($resource, (array) $db->table($table)->find($id), $db);
            $nextRevision = (int) $revision->revision + 1;
            $db->table('pricing_audit_logs')->insert(['revision' => $nextRevision, 'actor_user_id' => $actorId,
                'resource' => $resource, 'resource_id' => $id, 'before' => $before === null ? null : json_encode($before, JSON_THROW_ON_ERROR),
                'after' => json_encode($after, JSON_THROW_ON_ERROR), 'created_at' => now()]);
            $db->table('pricing_revisions')->where('id', 1)->update(['revision' => $nextRevision, 'updated_at' => now()]);

            return $after;
        });
    }

    public function deactivate(string $resource, int $id, int $actorId): array
    {
        return $this->save($resource, ['is_active' => false], $actorId, $id);
    }

    private function validateRelations(Connection $db, string $resource, array $values, ?int $id): void
    {
        if (in_array($resource, ['service_types', 'rates'], true)) {
            $column = $resource === 'service_types' ? 'slug' : 'category';
            if ($db->table(self::TABLES[$resource])->where($column, $values[$column])->when($id !== null, fn ($q) => $q->where('id', '!=', $id))->exists()) {
                CatalogValidation::fail($column, 'This pricing configuration already exists.');
            }
        }
        if ($resource === 'tiers' && $values['is_active']) {
            $low = CatalogValidation::mileUnits($values['min_miles']);
            $high = $values['max_miles'] === null ? PHP_INT_MAX : CatalogValidation::mileUnits($values['max_miles']);
            $tiers = $db->table('distance_pricing_tiers')->where('category', $values['category'])->where('is_active', true)
                ->when($id !== null, fn ($q) => $q->where('id', '!=', $id))->get();
            foreach ($tiers as $tier) {
                $otherLow = CatalogValidation::mileUnits((string) $tier->min_miles);
                $otherHigh = $tier->max_miles === null ? PHP_INT_MAX : CatalogValidation::mileUnits((string) $tier->max_miles);
                // Intervals are (lower, upper], except zero belongs to the first.
                if ($low < $otherHigh && $otherLow < $high) {
                    CatalogValidation::fail('min_miles', 'Active distance ranges cannot overlap.');
                }
            }
        }
        if ($resource === 'zones' && $values['is_active']) {
            if ($db->table('pricing_zone_zip_codes')->whereIn('active_zip', $values['zip_codes'])
                ->when($id !== null, fn ($q) => $q->where('pricing_zone_id', '!=', $id))->exists()) {
                CatalogValidation::fail('zip_codes', 'A ZIP code already belongs to another active zone.');
            }
        }
        if ($resource === 'zone_rates') {
            foreach (['origin_zone_id', 'destination_zone_id'] as $field) {
                if (! $db->table('pricing_zones')->where('id', $values[$field])->exists()) {
                    CatalogValidation::fail($field, 'Select an existing pricing zone.');
                }
            }
            if ($db->table('zone_pricing_rates')->where('origin_zone_id', $values['origin_zone_id'])
                ->where('destination_zone_id', $values['destination_zone_id'])->where('category', $values['category'])
                ->when($id !== null, fn ($q) => $q->where('id', '!=', $id))->exists()) {
                CatalogValidation::fail('destination_zone_id', 'A bidirectional rate already exists for this category and zone pair.');
            }
        }
    }

    private function categories(Connection $db): array
    {
        return $db->table('mobile_vehicle_options')->where('published', true)->distinct()->orderBy('category')->pluck('category')->all();
    }

    private function vehicles(Connection $db): array
    {
        return $db->table('mobile_vehicle_options')->where('published', true)->orderBy('id')->get([
            'id', 'name', 'category', 'description', 'image_url', 'passenger_capacity', 'carry_on_capacity',
            'checked_luggage_capacity', 'available',
        ])->map(function (object $row) {
            $vehicle = (array) $row;
            $vehicle['available'] = (bool) $vehicle['available'];
            foreach (['passenger_capacity', 'carry_on_capacity', 'checked_luggage_capacity'] as $field) {
                $vehicle[$field] = $vehicle[$field] === null ? null : (int) $vehicle[$field];
            }

            return $vehicle;
        })->all();
    }

    private function row(string $resource, array $row, Connection $db): array
    {
        $row['id'] = (int) $row['id'];
        $row['is_active'] = (bool) $row['is_active'];
        foreach (['price_per_mile_minor', 'minimum_trip_minor', 'price_per_hour_minor', 'minimum_hours',
            'price_minor', 'fixed_price_minor', 'sort_order', 'origin_zone_id', 'destination_zone_id'] as $field) {
            if (array_key_exists($field, $row) && $row[$field] !== null) {
                $row[$field] = (int) $row[$field];
            }
        }
        foreach (['min_miles', 'max_miles'] as $field) {
            if (array_key_exists($field, $row) && $row[$field] !== null) {
                // SQL drivers can return integral DECIMAL values without trailing zeros.
                $row[$field] = (string) $row[$field];
            }
        }
        if ($resource === 'zones') {
            $row['zip_codes'] = $db->table('pricing_zone_zip_codes')->where('pricing_zone_id', $row['id'])->orderBy('zip_code')->pluck('zip_code')->all();
        }

        return $row;
    }

    private function table(string $resource): string
    {
        return self::TABLES[$resource] ?? throw new RuntimeException('Unknown pricing resource.');
    }

    private function connection(): Connection
    {
        return DB::connection(config('core.connection'));
    }
}
