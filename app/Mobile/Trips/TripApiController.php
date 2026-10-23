<?php

namespace App\Mobile\Trips;

use App\Domain\Admin\Read\CoreReadValues;
use App\Mobile\MobileApiException;
use App\Mobile\MobileCursor;
use App\Mobile\MobileResponse;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class TripApiController
{
    public function vehicles(Request $request): JsonResponse
    {
        $query = DB::connection(CoreReadValues::connection())->table('mobile_vehicle_options')->where('published', true);

        return MobileCursor::paginate($query, $request, static fn (object $row) => [
            'id' => (string) $row->id, 'name' => $row->name, 'category' => $row->category,
            'description' => $row->description, 'image_url' => $row->image_url,
            'passenger_capacity' => $row->passenger_capacity === null ? null : (int) $row->passenger_capacity,
            'carry_on_capacity' => $row->carry_on_capacity === null ? null : (int) $row->carry_on_capacity,
            'checked_luggage_capacity' => $row->checked_luggage_capacity === null ? null : (int) $row->checked_luggage_capacity,
            'available' => (bool) $row->available,
        ], ['resource' => 'vehicles']);
    }

    public function index(Request $request): JsonResponse
    {
        $request->validate(['scope' => 'sometimes|in:upcoming,history,all',
            'status' => 'sometimes|in:pending_quote,pending_confirmation,scheduled,driver_en_route,driver_arrived,in_progress,completed,cancelled']);
        $scope = $request->query('scope', 'all');
        $query = $this->owned($request);
        $terminal = ['trip_complete', 'document_uploaded', 'cancelled'];
        $active = ['on_my_way', 'on_location', 'passenger_on_board'];
        $now = now('UTC')->format('Y-m-d H:i:s');
        if ($scope === 'upcoming') {
            $query->where(fn (Builder $q) => $q->whereIn('current_status', $active)
                ->orWhere(fn (Builder $q) => $q->whereNotIn('current_status', $terminal)
                    ->where('scheduled_at', '>=', $now)));
        } elseif ($scope === 'history') {
            $query->where(fn (Builder $q) => $q->whereIn('current_status', $terminal)
                ->orWhere(fn (Builder $q) => $q->whereNotIn('current_status', $active)
                    ->where(fn (Builder $q) => $q->whereNull('scheduled_at')->orWhere('scheduled_at', '<', $now))));
        }
        if ($request->filled('status')) {
            if (in_array($request->query('status'), ['pending_quote', 'pending_confirmation'], true)) {
                if (! ManualTripController::ready()) {
                    $query->whereRaw('1 = 0');
                } else {
                    $query->where('reservation_state', $request->query('status'));
                }
            } else {
                $raw = array_keys(array_filter(TripDto::STATUSES, fn (array $status) => $status[0] === $request->query('status')));
                $query->whereIn('current_status', $raw);
                if ($request->query('status') === 'scheduled' && ManualTripController::ready()) {
                    $query->where(fn (Builder $q) => $q->whereNull('reservation_state')->orWhereNotIn('reservation_state', ['pending_quote', 'pending_confirmation']));
                }
            }
        }

        return MobileCursor::paginate($query, $request, TripDto::fromRow(...), [
            'resource' => 'trips', 'scope' => $scope, 'status' => $request->query('status'),
        ]);
    }

    public function show(Request $request, string $trip_id): JsonResponse
    {
        return MobileResponse::data(TripDto::fromRow($this->find($request, $trip_id)));
    }

    public function status(Request $request, string $trip_id): JsonResponse
    {
        return MobileResponse::data(TripDto::status($this->find($request, $trip_id)));
    }

    public function unavailable(TripWriteRequest $request): never
    {
        if ($request->route('trip_id') !== null) {
            $this->find($request, $request->route('trip_id'));
        }
        // No verified provider transport or fare authority is installed. Do not create
        // quotes, payment attempts, operation records or canonical Trips speculatively.
        throw new MobileApiException('integration_unavailable', 'This service is temporarily unavailable.', 503, true);
    }

    public function missing(Request $request): never
    {
        if ($request->route('trip_id') !== null) {
            $this->find($request, $request->route('trip_id'));
        }
        // This runtime has never issued these resources. A missing resource is not
        // a processing operation, a confirmed reservation or a synthetic fixture.
        throw new MobileApiException('not_found', 'The requested resource was not found.', 404);
    }

    private function owned(Request $request): Builder
    {
        $connection = DB::connection(CoreReadValues::connection());

        return $connection->table('trips')->select('trips.*')
            ->selectSub($connection->table('users')->select('name')->whereColumn('users.id', 'trips.user_id')
                ->where('role', 'driver')->limit(1), 'assigned_driver_name')
            ->selectSub($connection->table('users')->select('phone')->whereColumn('users.id', 'trips.user_id')
                ->where('role', 'driver')->limit(1), 'assigned_driver_phone')
            ->where('customer_id', $request->user()->customerId());
    }

    private function find(Request $request, string $id): object
    {
        $row = CoreReadValues::validId($id) ? $this->owned($request)->where('id', $id)->first() : null;
        if ($row === null) {
            throw new MobileApiException('not_found', 'The requested trip was not found.', 404);
        }

        return $row;
    }
}
