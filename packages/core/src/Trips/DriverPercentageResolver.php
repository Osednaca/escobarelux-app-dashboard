<?php

namespace EscobareLux\Core\Trips;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;

final class DriverPercentageResolver
{
    public function resolve(bool $driverPresent, mixed $currentPercentage, mixed $capturedPercentage = null, mixed $deletedAt = null): DriverPercentage
    {
        if ($driverPresent) {
            // Preserve the existing living-driver numeric/null precedence exactly.
            return new DriverPercentage($currentPercentage ? (float) $currentPercentage : 0.0, 'current_driver');
        }

        $percentage = $this->captureValue($capturedPercentage);
        if ($percentage === null || ! $this->hasProvenance($deletedAt)) {
            return new DriverPercentage(null, null);
        }

        return new DriverPercentage($percentage, 'deletion_capture');
    }

    public function captureValue(mixed $value): ?float
    {
        if (! (is_int($value) || is_float($value) || is_string($value))
            || ! preg_match('/^\d{1,3}(?:\.\d{1,2})?$/D', (string) $value)) {
            return null;
        }

        $number = (float) $value;

        return is_finite($number) && $number >= 0 && $number <= 255 ? $number : null;
    }

    private function hasProvenance(mixed $value): bool
    {
        if ($value instanceof DateTimeInterface) {
            return true;
        }
        if (! is_string($value)) {
            return false;
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $value, new DateTimeZone('UTC'));

        return $date !== false && DateTimeImmutable::getLastErrors() === false
            && $date->format('Y-m-d H:i:s') === $value;
    }
}
