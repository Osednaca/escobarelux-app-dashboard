<?php

namespace App\Pricing\Catalog;

use Illuminate\Validation\ValidationException;

/** Strict configuration values; money and decimal boundaries never pass through floats. */
final class CatalogValidation
{
    public const SERVICES = ['point_to_point', 'airport', 'hourly', 'round_trip'];

    public const FIELDS = [
        'service_types' => ['slug', 'name', 'description', 'is_active', 'sort_order'],
        'rates' => ['category', 'price_per_mile_minor', 'minimum_trip_minor', 'price_per_hour_minor', 'minimum_hours', 'currency', 'is_active'],
        'tiers' => ['category', 'min_miles', 'max_miles', 'calculation_type', 'price_minor', 'is_active'],
        'zones' => ['name', 'description', 'is_active', 'zip_codes'],
        'zone_rates' => ['origin_zone_id', 'destination_zone_id', 'category', 'fixed_price_minor', 'is_active'],
    ];

    public static function values(string $resource, array $input, ?array $before, array $categories): array
    {
        foreach (array_diff(array_keys($input), self::FIELDS[$resource]) as $field) {
            self::fail((string) $field, 'This field is not editable.');
        }
        $defaults = match ($resource) {
            'service_types' => ['description' => null, 'is_active' => true, 'sort_order' => 0],
            'rates' => ['price_per_mile_minor' => null, 'minimum_trip_minor' => 0, 'price_per_hour_minor' => null, 'minimum_hours' => 1, 'currency' => 'USD', 'is_active' => false],
            default => ['description' => null, 'is_active' => true],
        };
        $values = array_intersect_key(array_replace($defaults, $before ?? [], $input), array_flip(self::FIELDS[$resource]));
        if (! is_bool($values['is_active'])) {
            self::fail('is_active', 'Supply a boolean.');
        }
        if (isset($values['category']) || in_array($resource, ['rates', 'tiers', 'zone_rates'], true)) {
            $deactivating = ! $values['is_active'] && $before !== null && ($before['category'] ?? null) === ($values['category'] ?? null);
            if (! is_string($values['category'] ?? null) || (! in_array($values['category'], $categories, true) && ! $deactivating)) {
                self::fail('category', 'Select an existing published vehicle category.');
            }
        }
        foreach (['name' => 120, 'description' => 2000] as $field => $length) {
            if (! in_array($field, self::FIELDS[$resource], true)) {
                continue;
            }
            $value = $values[$field] ?? null;
            if ($field === 'description' && is_string($value) && trim($value) === '') {
                $values[$field] = null;

                continue;
            }
            if ($field === 'description' && $value === null) {
                continue;
            }
            if (! is_string($value) || trim($value) === '' || mb_strlen(trim($value)) > $length) {
                self::fail($field, "Supply text up to {$length} characters.");
            }
            $values[$field] = trim($value);
        }
        if ($resource === 'service_types') {
            if (! in_array($values['slug'] ?? null, self::SERVICES, true)
                || ($before !== null && $before['slug'] !== $values['slug'])) {
                self::fail('slug', 'The service behaviour identifier cannot be changed.');
            }
            self::integer($values['sort_order'], 'sort_order', 0, 10000);
        }
        if ($resource === 'rates') {
            foreach (['price_per_mile_minor', 'price_per_hour_minor'] as $field) {
                if ($values[$field] !== null) {
                    self::integer($values[$field], $field, 1);
                }
            }
            self::integer($values['minimum_trip_minor'], 'minimum_trip_minor', 0);
            self::integer($values['minimum_hours'], 'minimum_hours', 1, 24);
            if ($values['currency'] !== 'USD') {
                self::fail('currency', 'Only USD is supported.');
            }
        }
        if ($resource === 'tiers') {
            $values['min_miles'] = self::miles($values['min_miles'] ?? null, 'min_miles');
            $values['max_miles'] = ($values['max_miles'] ?? null) === null ? null : self::miles($values['max_miles'], 'max_miles');
            if ($values['max_miles'] !== null && self::mileUnits($values['max_miles']) <= self::mileUnits($values['min_miles'])) {
                self::fail('max_miles', 'The upper boundary must exceed the lower boundary.');
            }
            if (! in_array($values['calculation_type'] ?? null, ['fixed', 'per_mile'], true)) {
                self::fail('calculation_type', 'Select fixed or per_mile.');
            }
            self::integer($values['price_minor'] ?? null, 'price_minor', 1);
        }
        if ($resource === 'zones') {
            $values['zip_codes'] = self::zips($values['zip_codes'] ?? null);
        }
        if ($resource === 'zone_rates') {
            foreach (['origin_zone_id', 'destination_zone_id'] as $field) {
                self::integer($values[$field] ?? null, $field, 1, PHP_INT_MAX);
            }
            if ($values['origin_zone_id'] === $values['destination_zone_id']) {
                self::fail('destination_zone_id', 'Select two different zones.');
            }
            if ($values['origin_zone_id'] > $values['destination_zone_id']) {
                [$values['origin_zone_id'], $values['destination_zone_id']] = [$values['destination_zone_id'], $values['origin_zone_id']];
            }
            self::integer($values['fixed_price_minor'] ?? null, 'fixed_price_minor', 1);
        }

        return $values;
    }

    public static function zips(mixed $input): array
    {
        if (is_string($input)) {
            $input = preg_split('/[\s,;]+/', trim($input), flags: PREG_SPLIT_NO_EMPTY);
        }
        if (! is_array($input) || ! array_is_list($input) || count($input) < 1 || count($input) > 1000) {
            self::fail('zip_codes', 'Supply between 1 and 1000 United States ZIP codes.');
        }
        $zips = [];
        foreach ($input as $zip) {
            if (! is_string($zip) || ! preg_match('/^(\d{5})(?:-?\d{4})?$/D', trim($zip), $match)) {
                self::fail('zip_codes', 'ZIP codes must contain five digits or a valid ZIP+4.');
            }
            $zips[] = $match[1];
        }
        $zips = array_values(array_unique($zips));
        sort($zips, SORT_STRING);

        return $zips;
    }

    public static function mileUnits(string $miles): int
    {
        [$whole, $fraction] = array_pad(explode('.', $miles), 2, '');

        return (int) $whole * 1000 + (int) str_pad($fraction, 3, '0');
    }

    private static function miles(mixed $value, string $field): string
    {
        $value = is_int($value) ? (string) $value : $value;
        if (! is_string($value) || ! preg_match('/^(0|[1-9]\d{0,5})(?:\.(\d{1,3}))?$/D', $value)) {
            self::fail($field, 'Supply nonnegative miles up to 999999.999, with at most three decimals.');
        }
        [$whole, $fraction] = array_pad(explode('.', $value), 2, '');

        return $whole.'.'.str_pad($fraction, 3, '0');
    }

    private static function integer(mixed $value, string $field, int $minimum, int $maximum = 9999999999): void
    {
        if (! is_int($value) || $value < $minimum || $value > $maximum) {
            self::fail($field, "Supply an integer from {$minimum} to {$maximum}.");
        }
    }

    public static function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
