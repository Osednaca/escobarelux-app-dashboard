<?php

namespace App\Mobile\Trips;

use App\Domain\Admin\Read\CoreReadValues;
use App\Domain\Admin\Read\MinorMoney;
use App\Mobile\MobileApiException;

final class TripDto
{
    public const STATUSES = [
        'scheduled' => ['scheduled', 'Scheduled'],
        'on_my_way' => ['driver_en_route', 'Driver en route'],
        'on_location' => ['driver_arrived', 'Driver arrived'],
        'passenger_on_board' => ['in_progress', 'In progress'],
        'trip_complete' => ['completed', 'Completed'],
        'document_uploaded' => ['completed', 'Completed'],
        'cancelled' => ['cancelled', 'Cancelled'],
    ];

    public static function status(object $row): array
    {
        $manual = self::manual($row);
        if ($manual !== null && in_array($row->reservation_state ?? null, ['pending_quote', 'pending_confirmation'], true)) {
            $state = $row->reservation_state;

            return ['code' => $state, 'label' => $state === 'pending_quote' ? 'Pending quotation' : 'Pending administrator confirmation',
                'updated_at' => $state === 'pending_confirmation' ? CoreReadValues::utc($manual['quoted_at'] ?? null) : CoreReadValues::utc($row->created_at)];
        }
        [$code, $label] = self::STATUSES[$row->current_status] ?? ['unknown', 'Status unavailable'];

        // updated_at is a generic row modification, not evidence of a status transition.
        return ['code' => $code, 'label' => $label, 'updated_at' => CoreReadValues::utc($manual['confirmed_at'] ?? null)];
    }

    public static function fromRow(object $row): array
    {
        if (empty($row->created_at)) {
            throw new MobileApiException('integration_unavailable', 'Trip information is temporarily unavailable.', 503, true);
        }
        $status = self::status($row);
        $manual = self::manual($row);
        $meta = json_decode($row->metadata ?? '{}', true);
        $accepted = is_array($meta['pricing_quote'] ?? null) ? $meta['pricing_quote'] : null;
        $stops = json_decode($row->stops ?? '[]', true);
        $locations = [];
        foreach (is_array($stops) ? $stops : [] as $stop) {
            if (is_array($stop) && is_string($stop['address'] ?? null)) {
                $locations[] = self::location($stop['address']);
            }
        }

        return [
            'id' => (string) $row->id,
            'reference' => (string) $row->trip_number,
            'source' => $row->created_via === 'dispatch' ? 'admin' : $row->created_via,
            'customer_id' => (string) $row->customer_id,
            'client_name' => (string) $row->client_name,
            'client_phone' => $row->client_phone ?: null,
            'client_email' => $row->client_email ?? null,
            'scheduled_at' => CoreReadValues::utc($row->scheduled_at ?? null),
            'ended_at' => CoreReadValues::utc($row->ended_at ?? null),
            'timezone' => 'America/Los_Angeles',
            'service_type' => $manual['service_type'] ?? $row->trip_type ?? 'unknown',
            'pickup' => $manual['pickup'] ?? self::location($row->pickup_address ?? ''),
            'dropoff' => $manual !== null ? $manual['dropoff'] : (empty($row->dropoff_address) ? null : self::location($row->dropoff_address)),
            'stops' => $manual['stops'] ?? $locations,
            'passenger_count' => isset($row->passenger_count) ? (int) $row->passenger_count : null,
            'carry_on_luggage' => isset($row->carry_on_luggage) ? (int) $row->carry_on_luggage : null,
            'checked_luggage' => isset($row->checked_luggage) ? (int) $row->checked_luggage : null,
            'flight_number' => $row->flight_number ?? null,
            'notes' => $row->notes ?? null,
            'status' => $status,
            // A dispatch status is not proof that required booking/payment/provider
            // orchestration succeeded. Legacy rows have no reservation receipt.
            'reservation_state' => $status['code'] === 'cancelled' ? 'cancelled' : ($manual !== null ? $row->reservation_state : 'unknown'),
            'reservation_method' => $manual !== null ? 'manual_request' : null,
            'requested_vehicle' => $manual['requested_vehicle'] ?? null,
            'quoted_total' => $manual !== null && isset($manual['quoted_at'], $manual['quote_currency']) && $row->total_amount !== null
                ? ['amount_minor' => MinorMoney::fromDecimal((string) $row->total_amount), 'currency' => $manual['quote_currency']] : null,
            'payment_status' => match (strtolower($row->payment_status ?? '')) {
                'paid' => 'paid', 'unpaid', 'pending' => 'pending',
                'refunded' => 'refunded', default => 'unknown',
            },
            // Legacy totals cannot establish tax/discount components of a quote.
            'pricing' => $accepted['pricing'] ?? null,
            'moovs_reservation_id' => $row->moovs_reservation_id ?? null,
            'assigned_driver' => ($row->assignment_status ?? null) === 'accepted' && ! empty($row->assigned_driver_name)
                ? ['name' => $row->assigned_driver_name, 'phone' => $row->assigned_driver_phone ?: null, 'photo_url' => null]
                : null,
            'assigned_vehicle' => null,
            'can_request_cancellation' => false,
            'created_at' => CoreReadValues::utc($row->created_at),
            'service_hours' => $manual['service_hours'] ?? null,
            ...($accepted === null ? [] : ['quote_id' => $accepted['id'], 'return_leg' => $accepted['return_leg'] ?? null]),
        ];
    }

    private static function manual(object $row): ?array
    {
        $meta = json_decode($row->metadata ?? '{}', true);
        $manual = is_array($meta) ? ($meta['manual_reservation'] ?? null) : null;

        return is_array($manual) && ($manual['method'] ?? null) === 'manual_request' ? $manual : null;
    }

    private static function location(string $address): array
    {
        return ['address' => $address, 'latitude' => null, 'longitude' => null, 'place_id' => null];
    }
}
