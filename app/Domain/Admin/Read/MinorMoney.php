<?php

namespace App\Domain\Admin\Read;

use UnexpectedValueException;

final class MinorMoney
{
    public static function fromDecimal(mixed $value): int
    {
        // PDO MySQL decimals and SQL CAST expressions are strings, never PHP arithmetic floats.
        if ((! is_string($value) && ! is_int($value))
            || ! preg_match('/^(-?)(\d+)(?:\.(\d{1,2}))?$/D', (string) $value, $parts)) {
            throw new UnexpectedValueException('Core monetary value is not an exact decimal amount.');
        }
        $digits = ltrim($parts[2].str_pad($parts[3] ?? '', 2, '0'), '0') ?: '0';
        $maximum = '9007199254740991';
        if (strlen($digits) > strlen($maximum)
            || (strlen($digits) === strlen($maximum) && strcmp($digits, $maximum) > 0)) {
            throw new UnexpectedValueException('Core monetary value exceeds the dashboard integer range.');
        }

        return ($parts[1] === '-' ? -1 : 1) * (int) $digits;
    }
}
