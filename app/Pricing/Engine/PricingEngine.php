<?php

namespace App\Pricing\Engine;

/** Shared deterministic fare authority; the caller owns identity, Maps and storage. */
final class PricingEngine
{
    public function calculate(array $input, array $configuration): array
    {
        $service = $input['service_type'] ?? null;
        if (! in_array($service, ['point_to_point', 'airport', 'hourly', 'round_trip'], true)) {
            throw new PricingException('invalid_service', 'service_type', 'Select a supported service.');
        }
        $category = $configuration['category'] ?? null;
        $rates = $configuration['rates'] ?? [];
        if (! is_string($category) || $category === '' || ($rates['is_active'] ?? false) !== true
            || ($rates['currency'] ?? null) !== 'USD'
            || (isset($input['category']) && $input['category'] !== $category)) {
            throw new PricingException('pricing_unavailable', 'vehicle_option_id', 'Pricing is unavailable for this vehicle category.');
        }
        if ($service === 'hourly') {
            return $this->hourly($input, $category, $rates);
        }

        $legs = $input['legs'] ?? [];
        $expectedKinds = $service === 'round_trip' ? ['outbound', 'return'] : ['outbound'];
        if (! is_array($legs) || count($legs) !== count($expectedKinds)
            || count(array_filter($legs, 'is_array')) !== count($legs)
            || array_column($legs, 'kind') !== $expectedKinds) {
            throw new PricingException('invalid_legs', 'legs', 'Supply the required independent trip legs.');
        }
        $minimum = PricingMath::money($rates['minimum_trip_minor'] ?? 0, true);
        $tiers = $this->tiers($configuration['tiers'] ?? [], $category);
        $zones = $this->zones($configuration['zones'] ?? []);
        $zoneRates = $this->zoneRates($configuration['zone_rates'] ?? [], $category);
        $priced = [];
        $total = 0;
        foreach ($legs as $leg) {
            $pricedLeg = $this->leg($leg, $rates, $minimum, $tiers, $zones, $zoneRates);
            $total += $pricedLeg['total_minor'];
            $priced[] = $pricedLeg;
        }

        return ['total_minor' => PricingMath::total($total), 'currency' => 'USD', 'legs' => $priced,
            'snapshot' => ['service_type' => $service, 'category' => $category, 'rounding' => 'half_up_per_leg']];
    }

    private function hourly(array $input, string $category, array $rates): array
    {
        $hours = $input['service_hours'] ?? null;
        $minimum = $rates['minimum_hours'] ?? null;
        if (! is_int($minimum) || $minimum < 1 || $minimum > 24) {
            throw new PricingException('pricing_configuration_invalid', 'minimum_hours', 'A valid minimum duration is required.');
        }
        if (! is_int($hours) || $hours < $minimum || $hours > 24) {
            throw new PricingException('minimum_hours', 'service_hours', 'The requested duration must meet the configured minimum.');
        }
        $rate = PricingMath::money($rates['price_per_hour_minor'] ?? null);
        $total = PricingMath::total(PricingMath::multiply($rate, $hours));

        return ['total_minor' => $total, 'currency' => 'USD', 'legs' => [], 'snapshot' => [
            'service_type' => 'hourly', 'category' => $category, 'calculation_method' => 'hourly',
            'price_per_hour_minor' => $rate, 'requested_hours' => $hours, 'minimum_hours' => $minimum,
            'total_minor' => $total,
        ]];
    }

    private function leg(array $leg, array $rates, int $minimum, array $tiers, array $zones, array $zoneRates): array
    {
        $distance = PricingMath::metres($leg['distance_meters'] ?? null);
        $origin = $this->zip($leg['origin_zip'] ?? null);
        $destination = $this->zip($leg['destination_zip'] ?? null);
        $originZone = $origin === null ? null : ($zones[$origin] ?? null);
        $destinationZone = $destination === null ? null : ($zones[$destination] ?? null);
        $snapshot = ['distance_metres' => PricingMath::decimal($distance),
            'distance_miles_numerator' => $distance, 'distance_miles_denominator' => PricingMath::MILLIMETRES_PER_MILE,
            'origin_zip' => $origin, 'destination_zip' => $destination,
            'origin_zone_id' => $originZone, 'destination_zone_id' => $destinationZone];
        if ($originZone !== null && $destinationZone !== null) {
            $key = $this->pair($originZone, $destinationZone);
            if (isset($zoneRates[$key])) {
                $rule = $zoneRates[$key];
                $price = PricingMath::money($rule['fixed_price_minor']);

                return ['kind' => $leg['kind'], 'total_minor' => $price, 'calculation_method' => 'zone_pricing',
                    'snapshot' => $snapshot + ['zone_rate_id' => $rule['id'], 'fixed_price_minor' => $price,
                        'minimum_applied' => false, 'total_minor' => $price]];
            }
        }
        $scaledDistance = PricingMath::multiply($distance, 1000);
        $tier = null;
        foreach ($tiers as $candidate) {
            $lower = PricingMath::multiply($candidate['_min'], PricingMath::MILLIMETRES_PER_MILE);
            $upper = $candidate['_max'] === null ? null : PricingMath::multiply($candidate['_max'], PricingMath::MILLIMETRES_PER_MILE);
            if (($candidate['_min'] === 0 ? $scaledDistance >= $lower : $scaledDistance > $lower)
                && ($upper === null || $scaledDistance <= $upper)) {
                $tier = $candidate;
                break;
            }
        }
        $rate = $tier === null ? PricingMath::money($rates['price_per_mile_minor'] ?? null) : $tier['price_minor'];
        $fixed = $tier !== null && $tier['calculation_type'] === 'fixed';
        $calculated = $fixed ? $rate : PricingMath::perMile($distance, $rate);
        $price = PricingMath::total(max($calculated, $minimum));

        return ['kind' => $leg['kind'], 'total_minor' => $price,
            'calculation_method' => $tier === null ? 'standard_per_mile' : 'distance_'.$tier['calculation_type'],
            'snapshot' => $snapshot + ['distance_tier_id' => $tier['id'] ?? null,
                'tier_min_miles' => $tier === null ? null : PricingMath::decimal($tier['_min']),
                'tier_max_miles' => $tier === null || $tier['_max'] === null ? null : PricingMath::decimal($tier['_max']),
                'price_per_mile_minor' => $fixed ? null : $rate, 'fixed_price_minor' => $fixed ? $rate : null,
                'calculated_minor' => $calculated, 'minimum_trip_minor' => $minimum,
                'minimum_applied' => $calculated < $minimum, 'total_minor' => $price]];
    }

    private function tiers(array $rows, string $category): array
    {
        $tiers = [];
        foreach ($rows as $row) {
            if (($row['is_active'] ?? false) !== true || (isset($row['category']) && $row['category'] !== $category)) {
                continue;
            }
            $row['_min'] = PricingMath::miles($row['min_miles'] ?? null);
            $row['_max'] = ($row['max_miles'] ?? null) === null ? null : PricingMath::miles($row['max_miles']);
            if (($row['_max'] !== null && $row['_max'] <= $row['_min'])
                || ! in_array($row['calculation_type'] ?? null, ['fixed', 'per_mile'], true)) {
                $this->invalid('tiers');
            }
            PricingMath::money($row['price_minor'] ?? null);
            $tiers[] = $row;
        }
        usort($tiers, fn (array $a, array $b) => $a['_min'] <=> $b['_min']);
        foreach ($tiers as $index => $tier) {
            if ($index > 0 && ($tiers[$index - 1]['_max'] === null || $tier['_min'] < $tiers[$index - 1]['_max'])) {
                $this->invalid('tiers');
            }
        }

        return $tiers;
    }

    private function zones(array $rows): array
    {
        $map = [];
        foreach ($rows as $row) {
            if (($row['is_active'] ?? false) !== true) {
                continue;
            }
            foreach ($row['zip_codes'] ?? [] as $zip) {
                $zip = $this->zip($zip);
                if ($zip === null || isset($map[$zip])) {
                    $this->invalid('zones');
                }
                $map[$zip] = (string) $row['id'];
            }
        }

        return $map;
    }

    private function zoneRates(array $rows, string $category): array
    {
        $map = [];
        foreach ($rows as $row) {
            if (($row['is_active'] ?? false) !== true || ($row['category'] ?? null) !== $category) {
                continue;
            }
            $key = $this->pair((string) $row['origin_zone_id'], (string) $row['destination_zone_id']);
            if (isset($map[$key])) {
                $this->invalid('zone_rates');
            }
            PricingMath::money($row['fixed_price_minor'] ?? null);
            $map[$key] = $row;
        }

        return $map;
    }

    private function pair(string $first, string $second): string
    {
        $ids = [$first, $second];
        sort($ids, SORT_STRING);

        return json_encode($ids, JSON_THROW_ON_ERROR);
    }

    private function zip(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        if (! is_string($value) || preg_match('/^[0-9]{5}(?:-[0-9]{4})?$/D', $value) !== 1) {
            $this->invalid('zip_code');
        }

        return substr($value, 0, 5);
    }

    private function invalid(string $field): never
    {
        throw new PricingException('pricing_configuration_invalid', $field, 'Pricing configuration is ambiguous or invalid.');
    }
}
