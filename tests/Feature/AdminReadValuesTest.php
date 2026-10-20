<?php

namespace Tests\Feature;

use App\Domain\Admin\Read\CoreReadValues;
use App\Domain\Admin\Read\MinorMoney;
use App\Domain\Admin\Read\ReadFilters;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;
use UnexpectedValueException;

final class AdminReadValuesTest extends TestCase
{
    public static function exactDecimals(): array
    {
        return [['0', 0], ['0.01', 1], ['200.25', 20025], ['-1.05', -105],
            ['001.2', 120], [5, 500], ['90071992547409.91', 9007199254740991]];
    }

    #[DataProvider('exactDecimals')]
    public function test_decimal_conversion_uses_exact_safe_minor_units(mixed $decimal, int $minor): void
    {
        $this->assertSame($minor, MinorMoney::fromDecimal($decimal));
    }

    public static function malformedDecimals(): array
    {
        return [[null], [0.10], ['1.001'], ['1,000.00'], ['1e4'], ['invalid'], ['90071992547409.92']];
    }

    #[DataProvider('malformedDecimals')]
    public function test_invalid_precision_or_unsafe_values_never_become_fabricated_zero(mixed $decimal): void
    {
        $this->expectException(UnexpectedValueException::class);
        MinorMoney::fromDecimal($decimal);
    }

    public static function invalidFilters(): array
    {
        return [[['q' => str_repeat('x', 101)]], [['q' => ['array']]], [['page' => 0]], [['page' => 100001]],
            [['page' => '']], [['page' => null]], [['per_page' => '']], [['per_page' => null]],
            [['per_page' => 1000]]];
    }

    #[DataProvider('invalidFilters')]
    public function test_invalid_filters_fail_before_any_connection_request(array $input): void
    {
        try {
            ReadFilters::customers($input);
            $this->fail('Invalid read filters were accepted.');
        } catch (ValidationException) {
            $this->assertSame(0, $this->app['db']->attempts);
        }
    }

    public function test_valid_customer_filters_and_nullable_timestamps_are_explicit(): void
    {
        $filters = ReadFilters::customers(['q' => '  Alpha  ', 'page' => 2, 'per_page' => 50]);

        $this->assertSame(['q' => 'Alpha', 'from' => null, 'to' => null,
            'status' => null, 'source' => null], $filters->toArray());
        $this->assertSame(2, $filters->page);
        $this->assertSame(50, $filters->perPage);
        $this->assertSame(['q' => '', 'from' => null, 'to' => null, 'status' => null, 'source' => null],
            ReadFilters::customers([])->toArray());
        $this->assertNull(CoreReadValues::utc(null));
        $this->assertSame('2026-11-01T08:30:00Z', CoreReadValues::utc('2026-11-01 08:30:00'));
        $this->assertSame(0, $this->app['db']->attempts);
    }
}
