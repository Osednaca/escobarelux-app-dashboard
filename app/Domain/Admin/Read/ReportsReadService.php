<?php

namespace App\Domain\Admin\Read;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ReportsReadService
{
    public const TYPES = ['trips', 'customers', 'amounts'];

    public function __construct(
        private readonly TripReadService $trips,
        private readonly CustomerReadService $customers,
    ) {}

    public function read(string $report, ReadFilters $filters): array
    {
        if (! in_array($report, self::TYPES, true)) {
            throw ValidationException::withMessages(['report' => 'Selecciona un reporte disponible.']);
        }
        $result = match ($report) {
            'trips' => $this->trips->page($filters),
            // Customer linkage totals are lifetime values, not a fictional period report.
            'customers' => $this->customers->page(ReadFilters::customers([
                'q' => $filters->search, 'page' => $filters->page, 'per_page' => $filters->perPage,
            ])),
            'amounts' => $this->amounts($filters),
        };

        return ['kind' => 'reports', 'report' => $report, 'result' => $result];
    }

    private function amounts(ReadFilters $filters): array
    {
        $manual = DB::connection(CoreReadValues::connection())->getSchemaBuilder()->hasColumn('trips', 'reservation_state');
        $rows = TripReadScope::apply(DB::connection(CoreReadValues::connection())->table('trips'), $filters)
            ->when($manual, fn ($query) => $query->where(fn ($query) => $query->whereNull('reservation_state')->orWhereNotIn('reservation_state', ['pending_quote', 'pending_confirmation'])))
            ->select('payment_status')->selectRaw('COUNT(*) AS trip_count')
            ->selectRaw('CAST(COALESCE(ROUND(SUM(total_amount), 2), 0) AS CHAR) AS recorded_total')
            ->groupBy('payment_status')->orderBy('payment_status')->get();

        return ['kind' => 'amounts', 'items' => $rows->map(fn ($row) => [
            'paymentStatus' => $row->payment_status, 'tripCount' => (int) $row->trip_count,
            'recordedTotalMinor' => MinorMoney::fromDecimal($row->recorded_total),
        ])->all(), 'filters' => $filters->toArray(), 'currency' => 'USD'];
    }
}
