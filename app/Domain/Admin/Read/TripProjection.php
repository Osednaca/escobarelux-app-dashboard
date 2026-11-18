<?php

namespace App\Domain\Admin\Read;

final class TripProjection
{
    public static function fromRow(object $row): array
    {
        return [
            'id' => (string) $row->id,
            'tripNumber' => $row->trip_number,
            'customerId' => $row->customer_id === null ? null : (string) $row->customer_id,
            'clientName' => $row->client_name,
            'clientEmail' => $row->client_email,
            'clientPhone' => $row->client_phone,
            'serviceDate' => $row->date,
            'pickupTime' => $row->pickup_time === null ? null : substr($row->pickup_time, 0, 5),
            'dropoffTime' => $row->dropoff_time === null ? null : substr($row->dropoff_time, 0, 5),
            'scheduledAt' => CoreReadValues::utc($row->scheduled_at),
            'endedAt' => CoreReadValues::utc($row->ended_at),
            'pickupAddress' => $row->pickup_address,
            'dropoffAddress' => $row->dropoff_address,
            'service' => $row->trip_type,
            'currentStatus' => $row->current_status,
            'statusLabel' => match ($row->reservation_state ?? null) {
                'pending_quote' => 'Pendiente de cotización',
                'pending_confirmation' => 'Pendiente de confirmación',
                'confirmed' => $row->current_status === 'scheduled' ? 'Confirmada' : TripStatusLabels::label($row->current_status),
                default => TripStatusLabels::label($row->current_status),
            },
            'reservationState' => $row->reservation_state ?? null,
            'requestedVehicleOptionId' => $row->requested_vehicle_option_id ?? null,
            'calendar' => self::calendar($row),
            'assignmentStatus' => $row->assignment_status,
            'source' => $row->created_via,
            'paymentStatus' => $row->payment_status,
            'paymentMethod' => $row->payment_method,
            'paymentRecipient' => $row->payment_recipient,
            'baseFareMinor' => $row->base_fare_decimal === null ? null : MinorMoney::fromDecimal($row->base_fare_decimal),
            'tipMinor' => MinorMoney::fromDecimal($row->tip_decimal),
            'totalMinor' => $row->total_decimal === null ? null : MinorMoney::fromDecimal($row->total_decimal),
            'currency' => 'USD',
            'moovsReservationId' => $row->moovs_reservation_id,
        ];
    }

    private static function calendar(object $row): ?array
    {
        $calendar = (json_decode($row->metadata ?? '{}', true) ?: [])['calendar'] ?? null;
        if (! is_array($calendar) || ! in_array($calendar['status'] ?? null, ['scheduled', 'failed', 'not_configured'], true)) {
            return null;
        }
        $link = $calendar['html_link'] ?? null;

        return ['status' => $calendar['status'], 'errorCode' => is_string($calendar['error_code'] ?? null) ? $calendar['error_code'] : null,
            'syncedAt' => is_string($calendar['synced_at'] ?? null) ? $calendar['synced_at'] : null,
            'htmlLink' => is_string($link) && str_starts_with($link, 'https://') ? $link : null];
    }
}
