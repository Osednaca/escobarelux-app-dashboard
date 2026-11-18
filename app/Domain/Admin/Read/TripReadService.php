<?php

namespace App\Domain\Admin\Read;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class TripReadService
{
    public function page(ReadFilters $filters): array
    {
        $query = TripReadScope::apply($this->query(), $filters);
        $page = $query->orderByDesc('date')->orderByDesc('pickup_time')->orderByDesc('id')
            ->paginate($filters->perPage, ['*'], 'page', $filters->page);

        return ['kind' => 'trips', 'items' => array_map(TripProjection::fromRow(...), $page->items()),
            'pagination' => CoreReadValues::pagination($page), 'filters' => $filters->toArray()];
    }

    public function find(string $id): ?array
    {
        if (! CoreReadValues::validId($id)) {
            return null;
        }
        $row = $this->query()->where('id', $id)->first();

        return $row === null ? null : TripProjection::fromRow($row);
    }

    public function recent(ReadFilters $filters): array
    {
        $rows = TripReadScope::apply($this->query(), $filters)
            ->orderByDesc('date')->orderByDesc('pickup_time')->orderByDesc('id')->limit(5)->get();

        return $rows->map(TripProjection::fromRow(...))->all();
    }

    public function upcoming(ReadFilters $filters, string $serviceToday): array
    {
        $future = ReadFilters::trips(array_replace($filters->toArray(), ['from' => null, 'to' => null]));
        $rows = TripReadScope::apply($this->query(), $future)->where('date', '>=', $serviceToday)
            ->whereNotIn('current_status', TripStatusLabels::FINISHED)
            ->orderBy('date')->orderBy('pickup_time')->orderBy('id')->limit(5)->get();

        return $rows->map(TripProjection::fromRow(...))->all();
    }

    private function query(): Builder
    {
        // Query the canonical table without Dispatch's model events, numbering or provider hooks.
        $db = DB::connection(CoreReadValues::connection());
        $manual = $db->getSchemaBuilder()->hasColumn('trips', 'reservation_state');

        return $db->table('trips')->select([
            'id', 'trip_number', 'customer_id', 'client_name', 'client_email', 'client_phone',
            'date', 'pickup_time', 'dropoff_time', 'scheduled_at', 'ended_at',
            'pickup_address', 'dropoff_address', 'trip_type', 'current_status', 'assignment_status',
            'created_via', 'payment_status', 'payment_method', 'payment_recipient', 'moovs_reservation_id',
        ])->when($manual, fn ($query) => $query->addSelect('reservation_state', 'requested_vehicle_option_id', 'metadata'))
            ->selectRaw('CAST(base_fare AS CHAR) AS base_fare_decimal')
            ->selectRaw('CAST(tip_amount AS CHAR) AS tip_decimal')
            ->selectRaw('CAST(total_amount AS CHAR) AS total_decimal');
    }
}
