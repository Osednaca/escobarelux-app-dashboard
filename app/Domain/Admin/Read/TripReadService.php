<?php

namespace App\Domain\Admin\Read;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class TripReadService
{
    public function page(ReadFilters $filters): array
    {
        $query = $this->query();
        if ($filters->search !== '') {
            $query->where(function (Builder $query) use ($filters) {
                $search = '%'.$filters->search.'%';
                $query->where('trip_number', 'like', $search)->orWhere('client_name', 'like', $search)
                    ->orWhere('client_email', 'like', $search)->orWhere('client_phone', 'like', $search)
                    ->orWhere('pickup_address', 'like', $search)->orWhere('dropoff_address', 'like', $search);
            });
        }
        if ($filters->from !== null) {
            $query->whereBetween('date', [$filters->from, $filters->to]);
        }
        if ($filters->status !== null) {
            $query->where('current_status', $filters->status);
        }
        if ($filters->source !== null) {
            $query->where('created_via', $filters->source);
        }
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

    private function query(): Builder
    {
        // Query the canonical table without Dispatch's model events, numbering or provider hooks.
        return DB::connection(CoreReadValues::connection())->table('trips')->select([
            'id', 'trip_number', 'customer_id', 'client_name', 'client_email', 'client_phone',
            'date', 'pickup_time', 'dropoff_time', 'scheduled_at', 'ended_at',
            'pickup_address', 'dropoff_address', 'trip_type', 'current_status', 'assignment_status',
            'created_via', 'payment_status', 'payment_method', 'payment_recipient', 'moovs_reservation_id',
        ])->selectRaw('CAST(base_fare AS CHAR) AS base_fare_decimal')
            ->selectRaw('CAST(tip_amount AS CHAR) AS tip_decimal')
            ->selectRaw('CAST(total_amount AS CHAR) AS total_decimal');
    }
}
