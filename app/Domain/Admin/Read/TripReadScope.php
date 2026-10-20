<?php

namespace App\Domain\Admin\Read;

use Illuminate\Database\Query\Builder;

final class TripReadScope
{
    public static function apply(Builder $query, ReadFilters $filters): Builder
    {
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

        return $query;
    }
}
