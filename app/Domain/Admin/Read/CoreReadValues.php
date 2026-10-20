<?php

namespace App\Domain\Admin\Read;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use LogicException;

final class CoreReadValues
{
    public static function connection(): string
    {
        $name = config('core.connection') ?? config('database.default');
        if (! is_string($name) || trim($name) === '') {
            throw new LogicException('An explicit Core connection is required.');
        }

        return $name;
    }

    public static function utc(mixed $value): ?string
    {
        // Only existing UTC fields use this conversion. Local service date/time never do.
        return $value === null ? null : CarbonImmutable::parse($value, 'UTC')->utc()->format('Y-m-d\TH:i:s\Z');
    }

    public static function pagination(LengthAwarePaginator $page): array
    {
        return ['page' => $page->currentPage(), 'perPage' => $page->perPage(),
            'total' => $page->total(), 'lastPage' => $page->lastPage()];
    }

    public static function validId(string $id): bool
    {
        return preg_match('/^[1-9][0-9]{0,19}$/D', $id) === 1;
    }
}
