<?php

namespace App\Mobile\Engagement;

use App\Mobile\MobileApiException;

/** Validates configured DTOs against the shipped, verbatim OpenAPI schema subset. */
final class PublishedPayload
{
    public static function validate(array $payload, string $name): array
    {
        $schemas = json_decode(file_get_contents(__DIR__.'/Contract/schemas.json'), true, 512, JSON_THROW_ON_ERROR);
        if (! self::matches($payload, $schemas[$name], $schemas)) {
            throw new MobileApiException('integration_unavailable', 'This content is temporarily unavailable.', 503, true);
        }

        return $payload;
    }

    private static function matches(mixed $value, array $schema, array $schemas): bool
    {
        if (isset($schema['$ref'])) {
            return self::matches($value, $schemas[basename($schema['$ref'])], $schemas);
        }
        foreach (['oneOf', 'anyOf'] as $union) {
            if (isset($schema[$union])) {
                $matches = count(array_filter($schema[$union], fn ($s) => self::matches($value, $s, $schemas)));

                return $union === 'oneOf' ? $matches === 1 : $matches >= 1;
            }
        }
        $types = (array) ($schema['type'] ?? []);
        $valid = false;
        foreach ($types as $type) {
            $valid = $valid || match ($type) {
                'null' => $value === null,
                'string' => is_string($value),
                'integer' => is_int($value),
                'number' => is_int($value) || is_float($value),
                'boolean' => is_bool($value),
                'array' => is_array($value) && array_is_list($value),
                'object' => is_array($value),
                default => false,
            };
        }
        if (! $valid || (array_key_exists('const', $schema) && $value !== $schema['const']) || (isset($schema['enum']) && ! in_array($value, $schema['enum'], true))) {
            return false;
        }
        if ($value === null) {
            return true;
        }
        if (is_string($value)) {
            if (mb_strlen($value) < ($schema['minLength'] ?? 0) || mb_strlen($value) > ($schema['maxLength'] ?? PHP_INT_MAX)) {
                return false;
            }
            if (isset($schema['pattern']) && ! preg_match('~'.$schema['pattern'].'~D', $value)) {
                return false;
            }
            if (($schema['format'] ?? null) === 'uri' && ! filter_var($value, FILTER_VALIDATE_URL)) {
                return false;
            }
            if (($schema['format'] ?? null) === 'date-time' && (! preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(\.\d+)?Z$/D', $value) || strtotime($value) === false)) {
                return false;
            }
        }
        if (is_int($value) || is_float($value)) {
            return $value >= ($schema['minimum'] ?? -PHP_FLOAT_MAX) && $value <= ($schema['maximum'] ?? PHP_FLOAT_MAX);
        }
        if (is_array($value) && isset($schema['properties'])) {
            if (array_diff($schema['required'] ?? [], array_keys($value)) || (($schema['additionalProperties'] ?? true) === false && array_diff(array_keys($value), array_keys($schema['properties'])))) {
                return false;
            }
            foreach ($value as $key => $child) {
                if (isset($schema['properties'][$key]) && ! self::matches($child, $schema['properties'][$key], $schemas)) {
                    return false;
                }
            }
        } elseif (is_array($value) && isset($schema['items'])) {
            foreach ($value as $child) {
                if (! self::matches($child, $schema['items'], $schemas)) {
                    return false;
                }
            }
        }

        return true;
    }
}
