<?php

namespace App\Services\Calendar;

use App\Domain\Admin\Read\MinorMoney;
use App\Services\Google\GoogleAuthException;
use App\Services\Google\GoogleServiceAccountTokens;
use Carbon\CarbonImmutable;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\Http;

/** Upserts one Google Calendar event per confirmed Trip; failures are recorded, never thrown. */
final class TripCalendarScheduler
{
    public const SCOPE = 'https://www.googleapis.com/auth/calendar.events';

    private const API = 'https://www.googleapis.com/calendar/v3/calendars/';

    public function __construct(private readonly GoogleServiceAccountTokens $tokens) {}

    public function configured(): bool
    {
        $id = config('google.calendar.id');

        return is_string($id) && trim($id) !== '' && $this->tokens->readable(config('google.calendar.credentials'));
    }

    public static function eventId(int $tripId): string
    {
        return 'trip'.str_pad((string) $tripId, 8, '0', STR_PAD_LEFT);
    }

    public function schedule(Connection $db, int $tripId): array
    {
        $trip = $db->table('trips')->where('id', $tripId)->select('*')
            ->selectRaw('CAST(total_amount AS CHAR) AS total_decimal')->first();
        if ($trip === null || ($trip->reservation_state ?? null) !== 'confirmed') {
            throw new \InvalidArgumentException('Only confirmed Trips can be scheduled.');
        }
        if (! $this->configured()) {
            return $this->store($db, $tripId, 'not_configured', null, 'calendar_not_configured');
        }

        try {
            $token = $this->tokens->token(self::SCOPE, config('google.calendar.credentials'));
        } catch (GoogleAuthException) {
            return $this->store($db, $tripId, 'failed', null, 'calendar_auth_failed');
        }

        try {
            $event = $this->event($trip);
            $base = self::API.rawurlencode(trim(config('google.calendar.id'))).'/events';
            $client = fn () => Http::withToken($token)->acceptJson()->timeout(10);
            $response = $client()->post($base.'?sendUpdates=none', $event);
            if ($response->status() === 409) {
                $response = $client()->put($base.'/'.$event['id'].'?sendUpdates=none', $event);
            }
        } catch (\Throwable) {
            return $this->store($db, $tripId, 'failed', null, 'calendar_request_failed');
        }
        if ($response->status() === 401) {
            $this->tokens->forget(self::SCOPE, config('google.calendar.credentials'));
        }
        if (! $response->successful()) {
            return $this->store($db, $tripId, 'failed', null, match ($response->status()) {
                401, 403 => 'calendar_auth_failed', 404 => 'calendar_not_found', default => 'calendar_request_failed',
            });
        }
        $link = $response->json('htmlLink');

        return $this->store($db, $tripId, 'scheduled', [
            'event_id' => $event['id'],
            'html_link' => is_string($link) && str_starts_with($link, 'https://') ? $link : null,
        ], null);
    }

    public function event(object $trip): array
    {
        $meta = json_decode($trip->metadata ?? '{}', true) ?: [];
        $manual = is_array($meta['manual_reservation'] ?? null) ? $meta['manual_reservation'] : [];
        $zone = config('google.calendar.timezone');
        $start = CarbonImmutable::parse($trip->scheduled_at, 'UTC')->setTimezone($zone);
        $hours = ($manual['service_type'] ?? null) === 'hourly' ? (int) ($manual['service_hours'] ?? 0) : 0;
        $end = $hours > 0 ? $start->addHours($hours) : $start->addMinutes(max(15, (int) config('google.calendar.default_duration_minutes')));
        $stops = json_decode($trip->stops ?? '[]', true);
        $stops = array_values(array_filter(array_map(fn ($stop) => is_array($stop) ? ($stop['address'] ?? null) : $stop,
            is_array($stops) ? $stops : []), fn ($stop) => is_string($stop) && trim($stop) !== ''));
        $reference = $trip->trip_number ?: '#'.$trip->id;
        $total = $trip->total_decimal ?? null;
        $total = $total === null ? null : MinorMoney::fromDecimal($total);
        $lines = array_filter([
            'Reserva' => $reference,
            'Servicio' => match ($manual['service_type'] ?? null) {
                'hourly' => 'Por horas'.($hours > 0 ? " ({$hours} h)" : ''), 'airport' => 'Aeropuerto',
                'point_to_point' => 'Punto a punto', default => $trip->trip_type ?? null,
            },
            'Origen' => $trip->pickup_address ?? null,
            'Paradas' => $stops === [] ? null : implode(' → ', $stops),
            'Destino' => $trip->dropoff_address ?? null,
            'Pasajeros' => $trip->passenger_count ?? null,
            'Equipaje' => isset($trip->carry_on_luggage) || isset($trip->checked_luggage)
                ? sprintf('%d de mano · %d documentado', $trip->carry_on_luggage ?? 0, $trip->checked_luggage ?? 0) : null,
            'Vehículo solicitado' => $manual['requested_vehicle']['name'] ?? null,
            'Vuelo' => $trip->flight_number ?? null,
            'Cliente' => $trip->client_name ?? null,
            'Teléfono' => $trip->client_phone ?? null,
            'Email' => $trip->client_email ?? null,
            'Notas' => $trip->notes ?? null,
            'Total confirmado' => $total === null ? null : '$'.number_format($total / 100, 2).' USD',
        ], fn ($value) => $value !== null && trim((string) $value) !== '');
        $description = implode("\n", array_map(fn ($label, $value) => "{$label}: {$value}", array_keys($lines), $lines));
        $description .= "\n\nAdmin: ".rtrim((string) config('app.url'), '/').'/admin/trips?q='.rawurlencode((string) $reference);

        return [
            'id' => self::eventId((int) $trip->id),
            'status' => 'confirmed',
            'summary' => implode(' · ', array_filter(['ESCOBARE LUX', $reference, $trip->client_name ?? null])),
            'location' => $trip->pickup_address ?? '',
            'description' => $description,
            'start' => ['dateTime' => $start->format('Y-m-d\TH:i:sP'), 'timeZone' => $zone],
            'end' => ['dateTime' => $end->format('Y-m-d\TH:i:sP'), 'timeZone' => $zone],
            'extendedProperties' => ['private' => ['trip_id' => (string) $trip->id]],
        ];
    }

    private function store(Connection $db, int $tripId, string $status, ?array $event, ?string $error): array
    {
        $calendar = ['status' => $status, 'event_id' => $event['event_id'] ?? null, 'html_link' => $event['html_link'] ?? null,
            'synced_at' => CarbonImmutable::now('UTC')->format('Y-m-d\TH:i:s\Z'), 'error_code' => $error];

        return $db->transaction(function () use ($db, $tripId, $calendar) {
            $trip = $db->table('trips')->where('id', $tripId)->lockForUpdate()->first(['id', 'metadata']);
            if ($trip === null) {
                return $calendar;
            }
            $meta = json_decode($trip->metadata ?? '{}', true, flags: JSON_THROW_ON_ERROR) ?: [];
            if ($calendar['status'] !== 'scheduled' && isset($meta['calendar']['event_id'])) {
                $calendar['event_id'] = $meta['calendar']['event_id'];
                $calendar['html_link'] = $meta['calendar']['html_link'] ?? null;
            }
            $meta['calendar'] = $calendar;
            $db->table('trips')->where('id', $tripId)->update(['metadata' => json_encode($meta, JSON_THROW_ON_ERROR),
                'updated_at' => now()]);

            return $calendar;
        });
    }
}
