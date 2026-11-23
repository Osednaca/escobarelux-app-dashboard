<?php

namespace App\Pricing\Engine;

/** Integer rational arithmetic. One mile is exactly 1,609,344 millimetres. */
final class PricingMath
{
    public const MILLIMETRES_PER_MILE = 1609344;

    public const MAX_MINOR = 9999999999;

    public static function metres(mixed $value): int
    {
        return self::scaled($value, 1000000000, 'distance_meters', 'invalid_distance');
    }

    public static function miles(mixed $value): int
    {
        return self::scaled($value, 9999999, 'tiers', 'pricing_configuration_invalid');
    }

    public static function money(mixed $value, bool $zero = false): int
    {
        if (! is_int($value) || $value < ($zero ? 0 : 1) || $value > self::MAX_MINOR) {
            throw new PricingException('pricing_configuration_invalid', 'rates', 'A valid USD rate is required.');
        }

        return $value;
    }

    public static function multiply(int $left, int $right): int
    {
        if ($left < 0 || $right < 0 || ($right !== 0 && $left > intdiv(PHP_INT_MAX, $right))) {
            throw new PricingException('price_out_of_range', 'pricing', 'The calculated price exceeds the supported range.');
        }

        return $left * $right;
    }

    public static function perMile(int $millimetres, int $rate): int
    {
        $numerator = self::multiply($millimetres, $rate);
        $quotient = intdiv($numerator, self::MILLIMETRES_PER_MILE);
        $remainder = $numerator % self::MILLIMETRES_PER_MILE;

        return $quotient + ($remainder >= intdiv(self::MILLIMETRES_PER_MILE, 2) ? 1 : 0);
    }

    public static function total(int $value): int
    {
        if ($value < 1 || $value > self::MAX_MINOR) {
            throw new PricingException('price_out_of_range', 'pricing', 'The calculated price is outside the supported range.');
        }

        return $value;
    }

    public static function decimal(int $scaled): string
    {
        return intdiv($scaled, 1000).'.'.str_pad((string) ($scaled % 1000), 3, '0', STR_PAD_LEFT);
    }

    private static function scaled(mixed $value, int $maximum, string $field, string $error): int
    {
        if ((! is_int($value) && ! is_string($value))
            || preg_match('/^(0|[1-9][0-9]{0,9})(?:\.([0-9]{1,3}))?$/D', (string) $value, $parts) !== 1
            || (int) $parts[1] > $maximum) {
            throw new PricingException($error, $field, 'Supply a nonnegative distance with at most three decimal places.');
        }

        return ((int) $parts[1] * 1000) + (int) str_pad($parts[2] ?? '', 3, '0');
    }
}
