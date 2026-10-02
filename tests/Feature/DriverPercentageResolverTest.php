<?php

namespace Tests\Feature;

use DateTimeImmutable;
use EscobareLux\Core\Trips\DriverPercentageResolver;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DriverPercentageResolverTest extends TestCase
{
    public static function livingDrivers(): array
    {
        return [[null, 0.0], [0, 0.0], ['0', 0.0], [50, 50.0], ['80', 80.0], [200, 200.0], [255, 255.0]];
    }

    #[DataProvider('livingDrivers')]
    public function test_living_driver_uses_current_percentage_even_with_different_capture(mixed $current, float $expected): void
    {
        $result = (new DriverPercentageResolver)->resolve(true, $current, '60.00', '2026-10-02 12:00:00');

        $this->assertTrue($result->isKnown());
        $this->assertSame($expected, $result->percentage);
        $this->assertSame('current_driver', $result->source);
    }

    public static function validCaptures(): array
    {
        return [[0, 0.0], ['0.00', 0.0], ['50.25', 50.25], ['200.00', 200.0], ['255.00', 255.0]];
    }

    #[DataProvider('validCaptures')]
    public function test_absent_driver_uses_only_valid_capture_with_provenance(mixed $capture, float $expected): void
    {
        $result = (new DriverPercentageResolver)->resolve(false, 80, $capture, '2026-10-02 12:00:00');

        $this->assertTrue($result->isKnown());
        $this->assertSame($expected, $result->percentage);
        $this->assertSame('deletion_capture', $result->source);
    }

    public static function invalidCaptures(): array
    {
        return [[null], [-1], [256], ['999.00'], [NAN], [INF], ['garbage'], [true], [[]], ['50.123'], ['1e2'], [' 50']];
    }

    #[DataProvider('invalidCaptures')]
    public function test_bad_capture_remains_unknown_without_current_or_legacy_fallback(mixed $capture): void
    {
        $result = (new DriverPercentageResolver)->resolve(false, 80, $capture, '2026-10-02 12:00:00');

        $this->assertFalse($result->isKnown());
        $this->assertNull($result->percentage);
        $this->assertNull($result->source);
    }

    public static function missingProvenance(): array
    {
        return [[null], [''], ['not-a-time'], ['2026-02-30 12:00:00'], ['2026-10-02'], ['2026-10-02T12:00:00Z']];
    }

    #[DataProvider('missingProvenance')]
    public function test_capture_without_valid_deletion_time_is_unknown(mixed $time): void
    {
        $this->assertFalse((new DriverPercentageResolver)->resolve(false, 80, '50.00', $time)->isKnown());
    }

    public function test_host_datetime_cast_is_valid_provenance(): void
    {
        $result = (new DriverPercentageResolver)->resolve(false, null, 50, new DateTimeImmutable('2026-10-02 12:00:00 UTC'));

        $this->assertSame(50.0, $result->percentage);
    }
}
