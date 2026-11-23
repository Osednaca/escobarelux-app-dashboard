<?php

namespace Tests\Feature;

use App\Pricing\Engine\PricingEngine;
use App\Pricing\Engine\PricingException;
use App\Pricing\Engine\PricingMath;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class PricingEngineTest extends TestCase
{
    public static function distanceCases(): array
    {
        return [
            'twenty miles' => ['32186.880', 14000, false],
            'thirty miles' => ['48280.320', 21000, false],
            'five mile minimum' => ['8046.720', 7900, false],
            'eight fixed' => ['12874.752', 7900, true],
            'ten included first boundary' => ['16093.440', 7900, true],
            'ten point five' => ['16898.112', 9000, true],
            'thirteen included second boundary' => ['20921.472', 9000, true],
            'fourteen whole distance per mile' => ['22530.816', 9800, true],
            'twenty tier applies entire distance' => ['32186.880', 14000, true],
            'zero distance still configured minimum' => [0, 7900, true],
            'google integer metres preserve precision' => [32187, 14000, false],
        ];
    }

    #[DataProvider('distanceCases')]
    public function test_distance_priority_boundaries_and_minimum(mixed $metres, int $expected, bool $tiers): void
    {
        $configuration = $this->configuration();
        $configuration['tiers'] = $tiers ? $this->tiers() : [];
        $result = (new PricingEngine)->calculate($this->input($metres), $configuration);

        $this->assertSame($expected, $result['total_minor']);
        $this->assertSame($expected, $result['legs'][0]['total_minor']);
        $this->assertSame('USD', $result['currency']);
        $this->assertSame(1609344, $result['legs'][0]['snapshot']['distance_miles_denominator']);
        $this->assertSame(0, $this->app['db']->attempts);
    }

    public static function zoneCases(): array
    {
        return [
            'normal' => ['90045', '92802', 25000, null],
            'reverse direction' => ['92802', '90045', 25000, null],
            'zip plus four' => ['90045-1234', '92802-0101', 25000, null],
            'zone below mileage and minimum' => ['90045', '92802', 100, null],
            'zone above mileage' => ['90045', '92802', 99000, null],
            'missing zip' => [null, '92802', 25000, 'missing'],
            'unmatched zone' => ['90210', '92802', 25000, 'missing'],
            'inactive zone' => ['90045', '92802', 25000, 'zone'],
            'inactive rule' => ['90045', '92802', 25000, 'rule'],
            'different category' => ['90045', '92802', 25000, 'category'],
        ];
    }

    #[DataProvider('zoneCases')]
    public function test_zone_priority_is_bidirectional_and_never_changes_to_higher_or_lower_fare(?string $origin, ?string $destination, int $price, ?string $disabled): void
    {
        $configuration = $this->zones($this->configuration());
        $configuration['tiers'] = $this->tiers();
        $configuration['zone_rates'][0]['fixed_price_minor'] = $price;
        if ($disabled === 'zone') {
            $configuration['zones'][0]['is_active'] = false;
        } elseif ($disabled === 'rule') {
            $configuration['zone_rates'][0]['is_active'] = false;
        } elseif ($disabled === 'category') {
            $configuration['zone_rates'][0]['category'] = 'sprinter';
        }
        $input = $this->input('8046.720');
        $input['legs'][0]['origin_zip'] = $origin;
        $input['legs'][0]['destination_zip'] = $destination;
        $result = (new PricingEngine)->calculate($input, $configuration);

        $this->assertSame($disabled === null ? $price : 7900, $result['total_minor']);
        $this->assertSame($disabled === null ? 'zone_pricing' : 'distance_fixed', $result['legs'][0]['calculation_method']);
        if ($disabled === null) {
            $this->assertFalse($result['legs'][0]['snapshot']['minimum_applied']);
        }
    }

    public function test_zip_leading_zeroes_survive_and_distance_gaps_fall_back_to_standard_rate(): void
    {
        $configuration = $this->zones($this->configuration());
        $configuration['zones'][0]['zip_codes'] = ['00501'];
        $input = $this->input(1);
        $input['legs'][0]['origin_zip'] = '00501-0001';
        $input['legs'][0]['destination_zip'] = '92802';
        $result = (new PricingEngine)->calculate($input, $configuration);
        $this->assertSame('00501', $result['legs'][0]['snapshot']['origin_zip']);
        $this->assertSame(25000, $result['total_minor']);

        $configuration['tiers'] = [$this->tiers()[0]];
        $result = (new PricingEngine)->calculate($this->input('32186.880'), $configuration);
        $this->assertSame(14000, $result['total_minor']);
        $this->assertSame('standard_per_mile', $result['legs'][0]['calculation_method']);
    }

    public function test_hourly_uses_only_hourly_rates_and_rejects_hours_below_minimum(): void
    {
        $configuration = $this->configuration();
        $configuration['tiers'] = [['intentionally_irrelevant' => true]];
        $configuration['zones'] = [['intentionally_irrelevant' => true]];
        foreach ([3 => 27000, 5 => 45000] as $hours => $expected) {
            $result = (new PricingEngine)->calculate(['service_type' => 'hourly', 'service_hours' => $hours], $configuration);
            $this->assertSame($expected, $result['total_minor']);
            $this->assertSame([], $result['legs']);
            $this->assertSame(9000, $result['snapshot']['price_per_hour_minor']);
        }
        $this->assertFailure(['service_type' => 'hourly', 'service_hours' => 2], $configuration, 'minimum_hours');
        $configuration['rates']['price_per_hour_minor'] = null;
        $this->assertFailure(['service_type' => 'hourly', 'service_hours' => 3], $configuration, 'pricing_configuration_invalid');
    }

    public function test_airport_uses_same_engine_without_surcharge_and_fixed_tiers_still_respect_minimum(): void
    {
        $configuration = $this->configuration();
        $configuration['tiers'] = $this->tiers();
        $configuration['rates']['minimum_trip_minor'] = 10000;
        $input = $this->input('8046.720');
        $input['service_type'] = 'airport';
        $result = (new PricingEngine)->calculate($input, $configuration);
        $this->assertSame(10000, $result['total_minor']);
        $this->assertTrue($result['legs'][0]['snapshot']['minimum_applied']);
        $this->assertSame(7900, $result['legs'][0]['snapshot']['calculated_minor']);

        $configuration['tiers'][0]['is_active'] = false;
        $configuration['rates']['minimum_trip_minor'] = 0;
        $result = (new PricingEngine)->calculate($input, $configuration);
        $this->assertSame(3500, $result['total_minor']);
        $this->assertSame('standard_per_mile', $result['legs'][0]['calculation_method']);
    }

    public function test_round_trip_prices_independent_legs_and_applies_minimum_to_each(): void
    {
        $input = ['service_type' => 'round_trip', 'legs' => [
            ['kind' => 'outbound', 'distance_meters' => '32186.880', 'origin_zip' => null, 'destination_zip' => null],
            ['kind' => 'return', 'distance_meters' => '35405.568', 'origin_zip' => null, 'destination_zip' => null],
        ]];
        $result = (new PricingEngine)->calculate($input, $this->configuration());
        $this->assertSame(29400, $result['total_minor']);
        $this->assertSame([14000, 15400], array_column($result['legs'], 'total_minor'));

        $configuration = $this->zones($this->configuration());
        $input['legs'][0]['origin_zip'] = '90045';
        $input['legs'][0]['destination_zip'] = '92802';
        $input['legs'][1]['origin_zip'] = '92802';
        $input['legs'][1]['destination_zip'] = '90045';
        $this->assertSame(50000, (new PricingEngine)->calculate($input, $configuration)['total_minor']);

        $input['legs'][1]['origin_zip'] = '90210';
        $input['legs'][1]['distance_meters'] = '32186.880';
        $this->assertSame(39000, (new PricingEngine)->calculate($input, $configuration)['total_minor']);
        foreach ($input['legs'] as &$leg) {
            $leg['origin_zip'] = null;
            $leg['distance_meters'] = 1;
        }
        unset($leg);
        $this->assertSame(15800, (new PricingEngine)->calculate($input, $configuration)['total_minor']);
    }

    public function test_rounding_is_half_up_only_at_final_leg_amount_and_snapshot_is_deterministic(): void
    {
        $configuration = $this->configuration();
        $configuration['rates']['minimum_trip_minor'] = 0;
        $configuration['rates']['price_per_mile_minor'] = 101;
        $input = $this->input('804.672'); // Exactly half a mile: 50.5 cents.
        $one = (new PricingEngine)->calculate($input, $configuration);
        $this->assertSame(51, $one['total_minor']);
        $this->assertSame($one, (new PricingEngine)->calculate($input, $configuration));
        $input['service_type'] = 'round_trip';
        $input['legs'][] = array_replace($input['legs'][0], ['kind' => 'return']);
        $this->assertSame(102, (new PricingEngine)->calculate($input, $configuration)['total_minor']);
    }

    public static function invalidDistances(): array
    {
        return [[-1], [1.2], ['1.0001'], ['-0.1'], ['1e3'], ['NaN'], [null], [true], [PHP_INT_MAX]];
    }

    #[DataProvider('invalidDistances')]
    public function test_invalid_distances_are_not_converted_into_zero(mixed $distance): void
    {
        $this->assertFailure($this->input($distance), $this->configuration(), 'invalid_distance');
    }

    public function test_ambiguous_or_inactive_configuration_never_falls_back_to_another_category(): void
    {
        $configuration = $this->configuration();
        $configuration['rates']['is_active'] = false;
        $this->assertFailure($this->input(10000), $configuration, 'pricing_unavailable');
        $configuration = $this->configuration();
        $input = $this->input(10000) + ['category' => 'sedan'];
        $this->assertFailure($input, $configuration, 'pricing_unavailable');

        foreach (['overlap', 'unlimited', 'negative', 'equal', 'negative_price'] as $invalid) {
            $configuration = $this->configuration();
            $configuration['tiers'] = $this->tiers();
            match ($invalid) {
                'overlap' => $configuration['tiers'][1]['min_miles'] = '9',
                'unlimited' => $configuration['tiers'][0]['max_miles'] = null,
                'negative' => $configuration['tiers'][0]['min_miles'] = '-1',
                'equal' => $configuration['tiers'][1]['max_miles'] = '10',
                'negative_price' => $configuration['tiers'][1]['price_minor'] = -1,
            };
            $this->assertFailure($this->input(10000), $configuration, 'pricing_configuration_invalid');
        }

        $configuration = $this->zones($this->configuration());
        $configuration['zones'][1]['zip_codes'][] = '90045';
        $this->assertFailure($this->input(10000), $configuration, 'pricing_configuration_invalid');
        $configuration = $this->zones($this->configuration());
        $configuration['zones'][0]['zip_codes'] = ['not-a-zip'];
        $this->assertFailure($this->input(10000), $configuration, 'pricing_configuration_invalid');
        $configuration = $this->zones($this->configuration());
        $configuration['zone_rates'][] = array_replace($configuration['zone_rates'][0], ['origin_zone_id' => 2, 'destination_zone_id' => 1]);
        $this->assertFailure($this->input(10000), $configuration, 'pricing_configuration_invalid');
    }

    public function test_missing_and_float_rates_overflow_zero_totals_and_wrong_leg_shapes_fail_safely(): void
    {
        $configuration = $this->configuration();
        $configuration['rates']['price_per_mile_minor'] = null;
        $this->assertFailure($this->input(10000), $configuration, 'pricing_configuration_invalid');
        $configuration['rates']['price_per_mile_minor'] = 7.0;
        $this->assertFailure($this->input(10000), $configuration, 'pricing_configuration_invalid');
        $configuration['rates']['price_per_mile_minor'] = PricingMath::MAX_MINOR;
        $this->assertFailure($this->input(1000000000), $configuration, 'price_out_of_range');
        $configuration = $this->configuration();
        $configuration['rates']['minimum_trip_minor'] = 0;
        $this->assertFailure($this->input(0), $configuration, 'price_out_of_range');
        $this->assertFailure(['service_type' => 'round_trip', 'legs' => $this->input(1)['legs']], $configuration, 'invalid_legs');
        $this->assertFailure(['service_type' => 'point_to_point', 'legs' => 'invalid'], $configuration, 'invalid_legs');
        $this->assertFailure(['service_type' => 'invented'], $configuration, 'invalid_service');
    }

    private function assertFailure(array $input, array $configuration, string $code): void
    {
        try {
            (new PricingEngine)->calculate($input, $configuration);
            $this->fail('An invalid fare was accepted.');
        } catch (PricingException $exception) {
            $this->assertSame($code, $exception->errorCode);
            $this->assertNotSame('', $exception->field);
        }
    }

    private function input(mixed $metres): array
    {
        return ['service_type' => 'point_to_point', 'legs' => [
            ['kind' => 'outbound', 'distance_meters' => $metres, 'origin_zip' => null, 'destination_zip' => null],
        ]];
    }

    private function configuration(): array
    {
        return ['category' => 'suv', 'rates' => ['price_per_mile_minor' => 700, 'minimum_trip_minor' => 7900,
            'price_per_hour_minor' => 9000, 'minimum_hours' => 3, 'currency' => 'USD', 'is_active' => true],
            'tiers' => [], 'zones' => [], 'zone_rates' => []];
    }

    private function tiers(): array
    {
        return [
            ['id' => 1, 'min_miles' => '0', 'max_miles' => '10', 'calculation_type' => 'fixed', 'price_minor' => 7900, 'is_active' => true],
            ['id' => 2, 'min_miles' => '10', 'max_miles' => '13', 'calculation_type' => 'fixed', 'price_minor' => 9000, 'is_active' => true],
            ['id' => 3, 'min_miles' => '13', 'max_miles' => null, 'calculation_type' => 'per_mile', 'price_minor' => 700, 'is_active' => true],
        ];
    }

    private function zones(array $configuration): array
    {
        $configuration['zones'] = [
            ['id' => 1, 'is_active' => true, 'zip_codes' => ['90045']],
            ['id' => 2, 'is_active' => true, 'zip_codes' => ['92802']],
        ];
        $configuration['zone_rates'] = [
            ['id' => 1, 'origin_zone_id' => 1, 'destination_zone_id' => 2, 'category' => 'suv', 'fixed_price_minor' => 25000, 'is_active' => true],
        ];

        return $configuration;
    }
}
