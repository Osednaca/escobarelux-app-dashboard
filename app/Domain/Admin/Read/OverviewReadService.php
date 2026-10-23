<?php

namespace App\Domain\Admin\Read;

use Carbon\CarbonImmutable;
use EscobareLux\Core\Models\Customer;
use Illuminate\Support\Facades\DB;

final class OverviewReadService
{
    public function __construct(private readonly TripReadService $trips) {}

    public function read(ReadFilters $filters): array
    {
        $today = CarbonImmutable::now(config('core.service_timezone', 'America/Los_Angeles'));
        if ($filters->from === null) {
            $filters = ReadFilters::trips(array_replace($filters->toArray(), [
                'from' => $today->subDays(29)->toDateString(), 'to' => $today->toDateString(),
            ]));
        }
        $query = TripReadScope::apply(DB::connection(CoreReadValues::connection())->table('trips'), $filters);
        $manual = DB::connection(CoreReadValues::connection())->getSchemaBuilder()->hasColumn('trips', 'reservation_state');
        $recorded = $manual ? "CASE WHEN reservation_state IN ('pending_quote', 'pending_confirmation') THEN NULL ELSE total_amount END" : 'total_amount';
        $totals = (clone $query)->selectRaw('COUNT(*) AS trip_count')
            ->selectRaw('COALESCE(SUM(CASE WHEN customer_id IS NULL THEN 1 ELSE 0 END), 0) AS unlinked_count')
            ->selectRaw('COALESCE(SUM(CASE WHEN current_status IN (?, ?) THEN 1 ELSE 0 END), 0) AS completed_count', TripStatusLabels::FINISHED)
            ->selectRaw("CAST(COALESCE(ROUND(SUM({$recorded}), 2), 0) AS CHAR) AS recorded_total")->first();
        $statuses = (clone $query)->select('current_status')->selectRaw('COUNT(*) AS trip_count')
            ->groupBy('current_status')->orderBy('current_status')->get()->map(fn ($row) => [
                'value' => $row->current_status, 'label' => TripStatusLabels::label($row->current_status), 'count' => (int) $row->trip_count,
            ])->all();

        return [
            'kind' => 'overview', 'filters' => $filters->toArray(),
            'summary' => [
                'tripCount' => (int) $totals->trip_count,
                'customerCount' => Customer::on(CoreReadValues::connection())->count(),
                'unlinkedTripCount' => (int) $totals->unlinked_count,
                'completedTripCount' => (int) $totals->completed_count,
                'recordedTotalMinor' => MinorMoney::fromDecimal($totals->recorded_total), 'currency' => 'USD',
            ],
            'statuses' => $statuses,
            'recentTrips' => $this->trips->recent($filters),
            // The retrospective metric period does not hide future operational records.
            'upcomingTrips' => $this->trips->upcoming($filters, $today->toDateString()),
        ];
    }
}
