<?php

namespace EscobareLux\Core\Trips;

use Carbon\CarbonImmutable;
use EscobareLux\Core\Pricing\AcceptedQuotePrice;
use Illuminate\Database\Connection;
use Illuminate\Validation\ValidationException;

/** Manual requests are canonical Trips, with no provider or payment side effects. */
final class ManualTripService
{
    public const PENDING = ['pending_quote', 'pending_confirmation'];

    public function request(Connection $db, int $customerId, int $actorId, array $payload): object
    {
        return $db->transaction(function () use ($db, $customerId, $actorId, $payload) {
            $customer = $db->table('customers')->where('id', $customerId)->where('user_id', $actorId)->lockForUpdate()->first();
            if ($customer === null) {
                throw ValidationException::withMessages(['customer' => 'The customer identity must be linked.']);
            }
            $option = $db->table('mobile_vehicle_options')->where('id', $payload['vehicle_option_id'])
                ->where('published', true)->lockForUpdate()->first();
            if ($option === null) {
                throw ValidationException::withMessages(['vehicle_option_id' => 'Select a published vehicle preference.']);
            }
            foreach (['passenger_capacity' => 'passenger_count', 'carry_on_capacity' => 'carry_on_luggage',
                'checked_luggage_capacity' => 'checked_luggage'] as $capacity => $field) {
                if ($option->$capacity !== null && $payload[$field] > (int) $option->$capacity) {
                    throw ValidationException::withMessages([$field => 'The requested capacity exceeds the published vehicle specification.']);
                }
            }
            $scheduled = CarbonImmutable::parse($payload['scheduled_at'])->utc();
            if ($scheduled->lessThanOrEqualTo(CarbonImmutable::now('UTC'))) {
                throw ValidationException::withMessages(['scheduled_at' => 'Select a future pickup time.']);
            }
            $local = $scheduled->setTimezone('America/Los_Angeles');
            $requested = array_intersect_key((array) $option, array_flip(['id', 'name', 'category', 'description',
                'image_url', 'passenger_capacity', 'carry_on_capacity', 'checked_luggage_capacity', 'available']));
            $requested['available'] = (bool) $requested['available'];
            foreach (['passenger_capacity', 'carry_on_capacity', 'checked_luggage_capacity'] as $field) {
                if ($requested[$field] !== null) {
                    $requested[$field] = (int) $requested[$field];
                }
            }
            $metadata = ['manual_reservation' => [
                'method' => 'manual_request', 'requested_vehicle' => $requested, 'service_type' => $payload['service_type'],
                'service_hours' => $payload['service_hours'] ?? null,
                'pickup' => $payload['pickup'], 'dropoff' => $payload['dropoff'], 'stops' => $payload['stops'] ?? [],
            ]];
            $id = $db->table('trips')->insertGetId([
                'customer_id' => $customerId, 'user_id' => null, 'created_by_user_id' => $actorId,
                'created_via' => 'mobile_app', 'trip_number' => $this->number($db),
                'reservation_state' => 'pending_quote', 'requested_vehicle_option_id' => $option->id,
                'suv_id' => null, 'suv_number' => 'Unassigned', 'client_name' => $customer->name,
                'client_phone' => $customer->phone ?? '', 'client_email' => $customer->email,
                'scheduled_at' => $scheduled->format('Y-m-d H:i:s'), 'date' => $local->toDateString(),
                'pickup_time' => $local->format('H:i:s'), 'dropoff_time' => null,
                'pickup_address' => $payload['pickup']['address'], 'dropoff_address' => $payload['dropoff']['address'] ?? '',
                'stops' => json_encode($payload['stops'] ?? [], JSON_THROW_ON_ERROR),
                'trip_type' => match ($payload['service_type']) {
                    'hourly' => 'Hourly', 'airport' => 'Airport', default => 'Point-to-Point'
                },
                'passenger_count' => $payload['passenger_count'], 'carry_on_luggage' => $payload['carry_on_luggage'],
                'checked_luggage' => $payload['checked_luggage'], 'flight_number' => $payload['flight_number'] ?? null,
                'notes' => $payload['notes'] ?? null, 'metadata' => json_encode($metadata, JSON_THROW_ON_ERROR),
                'current_status' => 'scheduled', 'assignment_status' => 'pending',
                'base_fare' => null, 'total_amount' => null, 'tip_amount' => '0.00',
                'payment_type' => 'Unspecified', 'payment_method' => 'Unspecified', 'payment_status' => 'Unpaid',
                'created_at' => now(), 'updated_at' => now(),
            ]);

            return $db->table('trips')->find($id);
        });
    }

    public function quote(Connection $db, int $tripId, int $adminId, int $amountMinor, string $currency = 'USD'): object
    {
        return $db->transaction(function () use ($db, $tripId, $adminId, $amountMinor, $currency) {
            $this->admin($db, $adminId);
            $trip = $this->pending($db, $tripId);
            if ($currency !== 'USD' || $amountMinor < 1 || $amountMinor > 9999999999) {
                throw ValidationException::withMessages(['amount_minor' => 'Supply a positive USD amount within the supported range.']);
            }
            $meta = json_decode($trip->metadata ?? '{}', true, flags: JSON_THROW_ON_ERROR);
            if (AcceptedQuotePrice::marked($meta)) {
                throw ValidationException::withMessages(['amount_minor' => 'The customer has already accepted this quote; a new acceptance is required to change its price.']);
            }
            $meta['manual_reservation']['quoted_at'] = now('UTC')->toIso8601String();
            $meta['manual_reservation']['quoted_by'] = $adminId;
            $meta['manual_reservation']['quote_currency'] = $currency;
            $amount = intdiv($amountMinor, 100).'.'.str_pad((string) ($amountMinor % 100), 2, '0', STR_PAD_LEFT);
            $db->table('trips')->where('id', $tripId)->update([
                'base_fare' => $amount, 'total_amount' => $amount, 'reservation_state' => 'pending_confirmation',
                'metadata' => json_encode($meta, JSON_THROW_ON_ERROR), 'updated_at' => now(),
            ]);

            return $db->table('trips')->find($tripId);
        });
    }

    public function confirm(Connection $db, int $tripId, int $adminId): object
    {
        return $db->transaction(function () use ($db, $tripId, $adminId) {
            $this->admin($db, $adminId);
            $trip = $this->pending($db, $tripId, true);
            $meta = json_decode($trip->metadata ?? '{}', true, flags: JSON_THROW_ON_ERROR);
            AcceptedQuotePrice::assertUnchanged($db, $tripId, $trip->metadata, ['metadata' => $trip->metadata,
                'base_fare' => (string) $trip->base_fare, 'total_amount' => (string) $trip->total_amount,
                'tip_amount' => (string) $trip->tip_amount]);
            if ($trip->total_amount === null || ! preg_match('/[1-9]/', (string) $trip->total_amount)
                || ($meta['manual_reservation']['quote_currency'] ?? null) !== 'USD'
                || ! isset($meta['manual_reservation']['quoted_at'])) {
                throw ValidationException::withMessages(['reservation_state' => 'Quote the request before confirmation.']);
            }
            if ($trip->reservation_state === 'confirmed') {
                return $trip;
            }
            if ($trip->reservation_state !== 'pending_confirmation') {
                throw ValidationException::withMessages(['reservation_state' => 'Quote the request before confirmation.']);
            }
            $meta['manual_reservation']['confirmed_at'] = now('UTC')->toIso8601String();
            $meta['manual_reservation']['confirmed_by'] = $adminId;
            $db->table('trips')->where('id', $tripId)->update(['reservation_state' => 'confirmed',
                'payment_status' => 'Unpaid', 'metadata' => json_encode($meta, JSON_THROW_ON_ERROR), 'updated_at' => now()]);

            return $db->table('trips')->find($tripId);
        });
    }

    private function pending(Connection $db, int $id, bool $allowConfirmed = false): object
    {
        $trip = $db->table('trips')->where('id', $id)->lockForUpdate()->first();
        $meta = json_decode($trip->metadata ?? '{}', true);
        $states = $allowConfirmed ? [...self::PENDING, 'confirmed'] : self::PENDING;
        if ($trip === null || $trip->created_via !== 'mobile_app' || ! in_array($trip->reservation_state, $states, true)
            || ($meta['manual_reservation']['method'] ?? null) !== 'manual_request') {
            throw ValidationException::withMessages(['reservation_state' => 'This request is not pending administrator review.']);
        }
        if ($trip->reservation_state !== 'confirmed'
            && CarbonImmutable::parse($trip->scheduled_at, 'UTC')->lessThanOrEqualTo(CarbonImmutable::now('UTC'))) {
            throw ValidationException::withMessages(['reservation_state' => 'The pickup time has passed; review the request with the customer.']);
        }

        return $trip;
    }

    private function admin(Connection $db, int $id): void
    {
        if (! $db->table('users')->where('id', $id)->where('role', 'admin')->exists()) {
            throw ValidationException::withMessages(['administrator' => 'An administrator must perform this action.']);
        }
    }

    private function number(Connection $db): string
    {
        $db->table('trip_number_sequences')->insertOrIgnore(['sequence_key' => 'mobile', 'last_number' => 0,
            'created_at' => now(), 'updated_at' => now()]);
        $row = $db->table('trip_number_sequences')->where('sequence_key', 'mobile')->lockForUpdate()->first();
        $next = (int) $row->last_number + 1;
        $db->table('trip_number_sequences')->where('sequence_key', 'mobile')->update(['last_number' => $next, 'updated_at' => now()]);

        return 'MOB-'.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }
}
