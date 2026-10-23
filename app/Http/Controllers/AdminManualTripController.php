<?php

namespace App\Http\Controllers;

use App\Domain\Admin\Read\CoreReadValues;
use App\Http\Requests\QuoteManualTripRequest;
use EscobareLux\Core\Trips\ManualTripService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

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

    public function confirm(Request $request, string $trip, ManualTripService $service): RedirectResponse
    {
        $db = DB::connection(CoreReadValues::connection());
        abort_unless(CoreReadValues::validId($trip) && $db->table('trips')->where('id', $trip)->exists(), 404);
        $service->confirm($db, (int) $trip, (int) $request->user('dashboard')->getAuthIdentifier());

        return redirect()->route('dashboard.home', ['section' => 'trips']);
    }
}
