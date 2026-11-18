<?php

namespace App\Http\Controllers;

use App\Domain\Admin\Read\CoreReadValues;
use App\Http\Requests\QuoteManualTripRequest;
use App\Services\Calendar\TripCalendarScheduler;
use EscobareLux\Core\Trips\ManualTripService;
use Illuminate\Database\Connection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class AdminManualTripController
{
    public function quote(QuoteManualTripRequest $request, string $trip, ManualTripService $service): RedirectResponse
    {
        $db = DB::connection(CoreReadValues::connection());
        abort_unless(CoreReadValues::validId($trip) && $db->table('trips')->where('id', $trip)->exists(), 404);
        $service->quote($db, (int) $trip, (int) $request->user('dashboard')->getAuthIdentifier(),
            (int) $request->validated('amount_minor'), $request->validated('currency'));

        return redirect()->route('dashboard.home', ['section' => 'trips']);
    }

    public function confirm(Request $request, string $trip, ManualTripService $service, TripCalendarScheduler $calendar): RedirectResponse
    {
        $db = DB::connection(CoreReadValues::connection());
        abort_unless(CoreReadValues::validId($trip) && $db->table('trips')->where('id', $trip)->exists(), 404);
        // The confirmation transaction commits before any provider request; Calendar never rolls it back.
        $service->confirm($db, (int) $trip, (int) $request->user('dashboard')->getAuthIdentifier());

        return $this->scheduled($db, (int) $trip, $calendar, 'Reserva confirmada');
    }

    public function calendarSync(string $trip, TripCalendarScheduler $calendar): RedirectResponse
    {
        $db = DB::connection(CoreReadValues::connection());
        abort_unless(CoreReadValues::validId($trip) && $db->table('trips')->where('id', $trip)->exists(), 404);
        if ($db->table('trips')->where('id', $trip)->value('reservation_state') !== 'confirmed') {
            throw ValidationException::withMessages(['calendar' => 'Solo las reservas confirmadas se pueden agendar.']);
        }

        return $this->scheduled($db, (int) $trip, $calendar, 'Agenda actualizada');
    }

    private function scheduled(Connection $db, int $trip, TripCalendarScheduler $calendar, string $done): RedirectResponse
    {
        try {
            $status = $calendar->schedule($db, $trip)['status'];
        } catch (\Throwable) {
            $status = 'failed';
        }
        [$level, $message] = match ($status) {
            'scheduled' => ['success', "{$done} y agendada en Google Calendar."],
            'not_configured' => ['warning', "{$done}. Google Calendar no está configurado; no se creó el evento."],
            default => ['warning', "{$done}, pero no se pudo agendar en Google Calendar. Usa «Reintentar agenda»."],
        };

        return redirect()->route('dashboard.home', ['section' => 'trips'])->with($level, $message);
    }
}
