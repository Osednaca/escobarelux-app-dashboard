<?php

namespace App\Pricing\Quotes;

use App\Mobile\MobileApiException;
use App\Pricing\Catalog\PricingCatalog;
use App\Pricing\Engine\PricingEngine;
use App\Pricing\Engine\PricingException;
use App\Services\GoogleMaps\GoogleMapsService;
use App\Services\GoogleMaps\GoogleMapsUnavailable;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class QuoteService
{
    public function __construct(private readonly PricingCatalog $catalog,
        private readonly PricingEngine $engine, private readonly GoogleMapsService $maps) {}

    /** Shared with the administrator simulator; Google geography is ephemeral. */
    public function preview(array $payload): array
    {
        $configuration = $this->catalog->read();
        $service = collect($configuration['service_types'])->first(fn ($row) => $row['slug'] === $payload['service_type'] && $row['is_active']);
        $vehicle = DB::connection(config('core.connection'))->table('mobile_vehicle_options')
            ->where('id', $payload['vehicle_option_id'])->where('published', true)->first();
        if ($service === null || $vehicle === null) {
            throw new MobileApiException('quote_unavailable', 'This service or vehicle cannot be quoted.', 422);
        }
        $rates = collect($configuration['rates'])->first(fn ($row) => $row['category'] === $vehicle->category && $row['is_active']);
        if ($rates === null) {
            throw new MobileApiException('quote_unavailable', 'Pricing is not configured for this vehicle category.', 422);
        }
        if ($payload['service_type'] === 'hourly' && ($payload['service_hours'] ?? 0) < $rates['minimum_hours']) {
            throw ValidationException::withMessages(['service_hours' => 'The requested duration must meet the configured minimum.']);
        }
        foreach (['passenger_capacity' => 'passenger_count', 'carry_on_capacity' => 'carry_on_luggage',
            'checked_luggage_capacity' => 'checked_luggage'] as $capacity => $field) {
            if ($vehicle->$capacity !== null && $payload[$field] > (int) $vehicle->$capacity) {
                throw ValidationException::withMessages([$field => 'The requested capacity exceeds the published vehicle specification.']);
            }
        }
        try {
            $geography = [];
            $legs = [];
            if ($payload['service_type'] === 'hourly') {
                $geography[] = $this->verifiedLocation($payload['pickup'], 'pickup');
                if ($payload['dropoff'] !== null) {
                    $this->verifiedLocation($payload['dropoff'], 'dropoff');
                }
            } else {
                $journeys = [['kind' => 'outbound', 'pickup' => $payload['pickup'], 'dropoff' => $payload['dropoff']]];
                if ($payload['service_type'] === 'round_trip') {
                    $journeys[] = ['kind' => 'return', 'pickup' => $payload['return_leg']['pickup'], 'dropoff' => $payload['return_leg']['dropoff']];
                }
                // Bind every operational address before asking for any road route.
                // Suggestions can be POI aliases; the client first resolves its
                // selected Place ID and then submits that canonical address.
                foreach ($journeys as $journey) {
                    $prefix = $journey['kind'] === 'return' ? 'return_leg.' : '';
                    $this->verifiedLocation($journey['pickup'], $prefix.'pickup');
                    $this->verifiedLocation($journey['dropoff'], $prefix.'dropoff');
                }
                foreach ($journeys as $journey) {
                    $geo = $this->maps->leg($journey['pickup'], $journey['dropoff']);
                    $geography[] = ['kind' => $journey['kind']] + $geo;
                    $legs[] = ['kind' => $journey['kind'], 'distance_meters' => $geo['distance_meters'],
                        'origin_zip' => $geo['origin']['zip_code'], 'destination_zip' => $geo['destination']['zip_code']];
                }
            }
            $calculation = $this->engine->calculate(['service_type' => $payload['service_type'],
                'service_hours' => $payload['service_hours'] ?? null, 'legs' => $legs],
                ['category' => $vehicle->category, 'rates' => $rates] + $configuration);
        } catch (GoogleMapsUnavailable) {
            throw new MobileApiException('pricing_unavailable', 'Verified geography is temporarily unavailable.', 503, true, [], 30);
        } catch (PricingException $exception) {
            if ($exception->errorCode === 'minimum_hours') {
                throw ValidationException::withMessages([$exception->field => $exception->getMessage()]);
            }
            throw new MobileApiException('quote_unavailable', 'A quote cannot be calculated for this selection.', 422);
        }

        return ['total_minor' => $calculation['total_minor'], 'currency' => 'USD',
            'revision' => $configuration['revision'], 'calculation' => $calculation,
            'geography' => $geography, 'vehicle' => self::vehicle($vehicle)];
    }

    /** Called only after provider calls finish, inside a short idempotent transaction. */
    public function persist(array $payload, array $preview, int $customerId, int $userId): array
    {
        $db = DB::connection(config('core.connection'));

        return $db->transaction(function () use ($db, $payload, $preview, $customerId, $userId) {
            $revision = $db->table('pricing_revisions')->where('id', 1)->lockForUpdate()->value('revision');
            if ($revision === null || (int) $revision !== $preview['revision']) {
                throw new MobileApiException('quote_unavailable', 'Pricing changed; request a new quote.', 409, true);
            }
            $option = $db->table('mobile_vehicle_options')->where('id', $payload['vehicle_option_id'])
                ->where('category', $preview['vehicle']['category'])->where('published', true)->lockForUpdate()->first();
            if (! $db->table('customers')->where('id', $customerId)->where('user_id', $userId)->exists() || $option === null) {
                throw new MobileApiException('quote_unavailable', 'This selection cannot be quoted.', 409);
            }
            foreach (['passenger_capacity' => 'passenger_count', 'carry_on_capacity' => 'carry_on_luggage',
                'checked_luggage_capacity' => 'checked_luggage'] as $capacity => $field) {
                if ($option->$capacity !== null && $payload[$field] > (int) $option->$capacity) {
                    throw new MobileApiException('quote_unavailable', 'This vehicle specification changed; request a new quote.', 409, true);
                }
            }
            $created = CarbonImmutable::now('UTC');
            $scheduled = CarbonImmutable::parse($payload['scheduled_at'])->utc();
            if ($scheduled->lessThanOrEqualTo($created)) {
                throw ValidationException::withMessages(['scheduled_at' => 'Select a future pickup time.']);
            }
            $ttl = max(60, min(3600, (int) config('pricing.quote_ttl_seconds', 900)));
            $expires = $created->addSeconds($ttl)->min($scheduled);
            $id = (string) Str::uuid();
            $intent = self::intent($payload);
            $quote = ['id' => $id, 'status' => 'available', 'expires_at' => $expires->toIso8601ZuluString(),
                'scheduled_at' => $scheduled->toIso8601ZuluString(), 'timezone' => 'America/Los_Angeles',
                'service_type' => $payload['service_type'], 'pickup' => $intent['pickup'], 'dropoff' => $intent['dropoff'],
                'stops' => [], 'vehicle' => $preview['vehicle'], 'pricing' => self::pricing($preview['total_minor']),
                'coupon_code' => null, 'points_to_redeem' => 0, 'membership_id' => null,
                'terms' => ['The accepted price is held; the request still requires administrator confirmation.',
                    'No payment or vehicle assignment is made by accepting this quote.'],
                'created_at' => $created->toIso8601ZuluString(), 'service_hours' => $payload['service_hours'] ?? null];
            if (isset($intent['return_leg'])) {
                $quote['return_leg'] = $intent['return_leg'];
            }
            $db->table('pricing_quotes')->insert(['uuid' => $id, 'customer_id' => $customerId, 'user_id' => $userId,
                'service_type' => $payload['service_type'], 'category' => $preview['vehicle']['category'],
                'vehicle_option_id' => $payload['vehicle_option_id'], 'request' => json_encode($intent, JSON_THROW_ON_ERROR),
                'request_fingerprint' => self::fingerprint($intent), 'public_quote' => json_encode($quote, JSON_THROW_ON_ERROR),
                'snapshot' => json_encode(self::commercialSnapshot($preview), JSON_THROW_ON_ERROR),
                'total_minor' => $preview['total_minor'], 'currency' => 'USD', 'expires_at' => $expires->format('Y-m-d H:i:s'),
                'status' => 'available', 'created_at' => $created, 'updated_at' => $created]);

            return $quote;
        });
    }

    public function find(string $id, int $customerId, int $userId): array
    {
        $row = PricingReadiness::installed() && Str::isUuid($id)
            ? DB::connection(config('core.connection'))->table('pricing_quotes')->where('uuid', $id)
                ->where('customer_id', $customerId)->where('user_id', $userId)->first() : null;
        if ($row === null) {
            throw new MobileApiException('not_found', 'The requested quote was not found.', 404);
        }
        $quote = json_decode($row->public_quote, true, flags: JSON_THROW_ON_ERROR);
        $quote['status'] = $row->status !== 'available' ? 'unavailable'
            : (CarbonImmutable::parse($row->expires_at, 'UTC')->lessThanOrEqualTo(CarbonImmutable::now('UTC')) ? 'expired' : 'available');

        return $quote;
    }

    public static function intent(array $payload): array
    {
        $intent = array_intersect_key($payload, array_flip(['service_type', 'scheduled_at', 'timezone',
            'vehicle_option_id', 'pickup', 'dropoff', 'passenger_count', 'carry_on_luggage', 'checked_luggage', 'return_leg']));
        $intent['scheduled_at'] = CarbonImmutable::parse($intent['scheduled_at'])->utc()->toIso8601ZuluString();
        $intent['stops'] = $payload['stops'] ?? [];
        $intent['service_hours'] = $payload['service_hours'] ?? null;
        $intent['flight_number'] = $payload['flight_number'] ?? null;
        // A client echo of transient Google coordinates is still provider content.
        // Booking stores the bound customer-selected address and Place ID only.
        $location = static fn (?array $value): ?array => $value === null ? null : [
            'address' => $value['address'], 'place_id' => $value['place_id'], 'latitude' => null, 'longitude' => null,
        ];
        $intent['pickup'] = $location($intent['pickup']);
        $intent['dropoff'] = $location($intent['dropoff']);
        if (isset($intent['return_leg'])) {
            $intent['return_leg']['scheduled_at'] = CarbonImmutable::parse($intent['return_leg']['scheduled_at'])->utc()->toIso8601ZuluString();
            $intent['return_leg']['pickup'] = $location($intent['return_leg']['pickup']);
            $intent['return_leg']['dropoff'] = $location($intent['return_leg']['dropoff']);
        }

        return $intent;
    }

    public static function fingerprint(array $intent): string
    {
        $sort = function ($value) use (&$sort) {
            if (! is_array($value)) {
                return $value;
            }
            if (! array_is_list($value)) {
                ksort($value);
            }

            return array_map($sort, $value);
        };

        return hash('sha256', json_encode($sort($intent), JSON_THROW_ON_ERROR));
    }

    private function verifiedLocation(array $location, string $field): array
    {
        $resolved = $this->maps->resolve($location);
        $normalize = static fn (string $address): string => mb_strtolower(trim(preg_replace('/\s+/u', ' ', $address)), 'UTF-8');
        if ($normalize($location['address']) !== $normalize($resolved['address'])) {
            throw ValidationException::withMessages([$field.'.address' => 'Select the address again from the verified suggestions.']);
        }

        return $resolved;
    }

    private static function vehicle(object $row): array
    {
        $result = array_intersect_key((array) $row, array_flip(['id', 'name', 'category', 'description',
            'image_url', 'passenger_capacity', 'carry_on_capacity', 'checked_luggage_capacity', 'available']));
        foreach (['passenger_capacity', 'carry_on_capacity', 'checked_luggage_capacity'] as $field) {
            $result[$field] = $result[$field] === null ? null : (int) $result[$field];
        }
        $result['available'] = (bool) $result['available'];

        return $result;
    }

    private static function pricing(int $total): array
    {
        return ['subtotal' => $total, 'discounts' => 0, 'points_discount' => 0, 'membership_discount' => 0,
            'fees' => 0, 'taxes' => 0, 'tip' => 0, 'total' => $total, 'currency' => 'USD'];
    }

    private static function commercialSnapshot(array $preview): array
    {
        $allowed = array_flip(['service_type', 'category', 'rounding', 'calculation_method', 'kind', 'total_minor',
            'price_per_hour_minor', 'requested_hours', 'minimum_hours', 'origin_zone_id', 'destination_zone_id',
            'zone_rate_id', 'fixed_price_minor', 'minimum_applied', 'distance_tier_id', 'tier_min_miles',
            'tier_max_miles', 'price_per_mile_minor', 'calculated_minor', 'minimum_trip_minor']);
        $calculation = $preview['calculation'];

        return ['revision' => $preview['revision'], 'geography_provenance' => 'google_verified_request_only',
            'calculation' => array_intersect_key($calculation['snapshot'], $allowed),
            'legs' => array_map(fn ($leg) => ['kind' => $leg['kind'], 'total_minor' => $leg['total_minor'],
                'calculation_method' => $leg['calculation_method'],
                'snapshot' => array_intersect_key($leg['snapshot'], $allowed)], $calculation['legs'])];
    }
}
