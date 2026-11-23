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
            'acceptedQuote' => self::acceptedQuote($row),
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

    private static function acceptedQuote(object $row): ?array
    {
        $metadata = json_decode($row->metadata ?? '{}', true);
        $quote = is_array($metadata) ? ($metadata['pricing_quote'] ?? null) : null;
        if (! is_array($quote) || ! is_string($quote['id'] ?? null) || trim($quote['id']) === ''
            || strlen($quote['id']) > 128 || ! is_int($quote['pricing']['total'] ?? null)
            || $quote['pricing']['total'] < 1 || $quote['pricing']['total'] > 9999999999
            || ($quote['pricing']['currency'] ?? null) !== 'USD') {
            return null;
        }
        $return = $quote['return_leg'] ?? null;
        $returnLeg = null;
        if (is_array($return) && is_string($return['pickup']['address'] ?? null) && trim($return['pickup']['address']) !== ''
            && is_string($return['dropoff']['address'] ?? null) && trim($return['dropoff']['address']) !== '' && is_string($return['scheduled_at'] ?? null)
            && preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/D', $return['scheduled_at'])) {
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d\TH:i:s\Z', $return['scheduled_at'], new \DateTimeZone('UTC'));
            if ($date !== false && $date->format('Y-m-d\TH:i:s\Z') === $return['scheduled_at']) {
                $returnLeg = ['pickupAddress' => $return['pickup']['address'],
                    'dropoffAddress' => $return['dropoff']['address'], 'scheduledAt' => $return['scheduled_at']];
            }
        }

        // Commercial facts only: never expose internal rules, provider data or actors.
        return ['id' => $quote['id'], 'totalMinor' => $quote['pricing']['total'],
            'currency' => 'USD', 'returnLeg' => $returnLeg];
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
