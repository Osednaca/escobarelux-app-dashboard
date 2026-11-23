<?php

namespace EscobareLux\Core\Pricing;

use Illuminate\Database\Connection;
use Illuminate\Validation\ValidationException;

/** A focused guard for Eloquent/domain boundaries; unmarked legacy Trips do no SQL. */
final class AcceptedQuotePrice
{
    public static function marked(mixed $metadata): bool
    {
        $meta = self::metadata($metadata);

        return array_key_exists('pricing_quote', $meta);
    }

    public static function assertUnchanged(Connection $db, int $tripId, mixed $originalMetadata, array $proposed): void
    {
        $original = self::metadata($originalMetadata);
        if (! array_key_exists('pricing_quote', $original)) {
            return;
        }
        $marker = $original['pricing_quote'];
        $after = self::metadata($proposed['metadata'] ?? null)['pricing_quote'] ?? null;
        if (! is_array($marker) || ! is_string($marker['id'] ?? null) || self::canonical($marker) !== self::canonical($after)) {
            self::reject();
        }
        try {
            $quote = $db->table('pricing_quotes')->where('accepted_trip_id', $tripId)->first(['uuid', 'total_minor', 'currency', 'status']);
        } catch (\Throwable) {
            self::reject();
        }
        if ($quote === null || $quote->uuid !== $marker['id'] || $quote->currency !== 'USD'
            || $quote->status !== 'accepted' || (int) $quote->total_minor < 1) {
            self::reject();
        }
        $total = (int) $quote->total_minor;
        if (self::minor($proposed['base_fare'] ?? null) !== $total
            || self::minor($proposed['total_amount'] ?? null) !== $total
            || self::minor($proposed['tip_amount'] ?? null) !== 0
            || ($marker['pricing']['total'] ?? null) !== $total || ($marker['pricing']['currency'] ?? null) !== 'USD') {
            self::reject();
        }
    }

    private static function metadata(mixed $value): array
    {
        if (is_string($value)) {
            $value = json_decode($value, true);
        }

        return is_array($value) ? $value : [];
    }

    private static function canonical(mixed $value): string
    {
        $sort = function ($item) use (&$sort) {
            if (! is_array($item)) {
                return $item;
            }
            if (! array_is_list($item)) {
                ksort($item);
            }

            return array_map($sort, $item);
        };

        return json_encode($sort($value), JSON_THROW_ON_ERROR);
    }

    private static function minor(mixed $value): ?int
    {
        // Legacy Dispatch writes may contain an unchanged float amount.
        // Convert representation only; do not perform float arithmetic or rounding.
        if (is_float($value)) {
            if (! is_finite($value)) {
                return null;
            }
            $value = (string) $value;
        }
        if ((! is_string($value) && ! is_int($value)) || ! preg_match('/^(\d{1,8})(?:\.(\d{1,2}))?$/D', (string) $value, $match)) {
            return null;
        }

        return (int) $match[1] * 100 + (int) str_pad($match[2] ?? '', 2, '0');
    }

    private static function reject(): never
    {
        throw ValidationException::withMessages(['pricing_quote' => 'The customer-accepted quote and price are immutable; obtain a new customer acceptance.']);
    }
}
