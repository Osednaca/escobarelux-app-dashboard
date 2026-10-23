<?php

namespace App\Domain\Admin\Read;

use EscobareLux\Core\Models\Customer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

final class CustomerReadService
{
    public function page(ReadFilters $filters): array
    {
        $query = $this->query();
        if ($filters->search !== '') {
            $query->where(function (Builder $query) use ($filters) {
                $search = '%'.$filters->search.'%';
                $query->where('name', 'like', $search)->orWhere('email', 'like', $search)->orWhere('phone', 'like', $search);
            });
        }
        $page = $query->orderBy('name')->orderBy('id')->paginate($filters->perPage, ['*'], 'page', $filters->page);

        return ['kind' => 'customers', 'items' => $page->getCollection()->map($this->project(...))->all(),
            'pagination' => CoreReadValues::pagination($page), 'filters' => $filters->toArray()];
    }

    public function find(string $id): ?array
    {
        if (! CoreReadValues::validId($id)) {
            return null;
        }
        $customer = $this->query()->whereKey($id)->first();

        return $customer === null ? null : $this->project($customer);
    }

    private function query(): Builder
    {
        $connection = CoreReadValues::connection();
        $linkedTrips = fn () => DB::connection($connection)->table('trips')->whereColumn('trips.customer_id', 'customers.id');
        $manual = DB::connection($connection)->getSchemaBuilder()->hasColumn('trips', 'reservation_state');
        $recordedTrips = $linkedTrips()->when($manual, fn ($query) => $query->where(fn ($query) => $query->whereNull('reservation_state')->orWhereNotIn('reservation_state', ['pending_quote', 'pending_confirmation'])));

        return Customer::on($connection)->select([
            'id', 'user_id', 'name', 'email', 'phone', 'preferred_language', 'source', 'last_trip_at',
        ])->selectSub($linkedTrips()->selectRaw('COUNT(*)'), 'linked_trip_count')
            ->selectSub($recordedTrips->selectRaw('CAST(COALESCE(ROUND(SUM(total_amount), 2), 0) AS CHAR)'), 'linked_trip_total')
            ->selectSub($linkedTrips()->selectRaw('MAX(date)'), 'latest_service_date');
    }

    private function project(Customer $customer): array
    {
        return [
            'id' => (string) $customer->id, 'name' => $customer->name,
            'email' => $customer->email, 'phone' => $customer->phone,
            'preferredLanguage' => $customer->preferred_language, 'source' => $customer->source,
            'hasAccount' => $customer->user_id !== null,
            'lastTripAt' => CoreReadValues::utc($customer->getRawOriginal('last_trip_at')),
            'tripCount' => (int) $customer->linked_trip_count,
            'recordedTotalMinor' => MinorMoney::fromDecimal($customer->linked_trip_total),
            'lastServiceDate' => $customer->latest_service_date,
        ];
    }
}
