<?php

namespace App\Mobile\Trips;

use App\Mobile\MobileApiException;
use App\Mobile\MobileIdempotency;
use App\Mobile\MobileResponse;
use App\Pricing\Quotes\AcceptedQuoteService;
use App\Pricing\Quotes\PricingReadiness;
use EscobareLux\Core\Trips\ManualTripService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class ManualTripController
{
    public function __invoke(ManualTripRequest $request, ManualTripService $service, AcceptedQuoteService $accepted): JsonResponse
    {
        if (! self::ready()) {
            throw new MobileApiException('integration_unavailable', 'Requests are temporarily unavailable.', 503, true);
        }

        if ($request->filled('quote_id') && ! PricingReadiness::installed()) {
            throw new MobileApiException('integration_unavailable', 'Quote acceptance is temporarily unavailable.', 503, true);
        }

        return MobileIdempotency::run($request, 'manual-trip-request', function () use ($request, $service, $accepted) {
            $db = DB::connection(config('core.connection'));
            $customerId = (int) $request->user()->customerId();
            $userId = (int) $request->user()->id;
            $payload = $request->validated();
            $trip = isset($payload['quote_id']) ? $accepted->accept($db, $customerId, $userId, $payload)
                : $service->request($db, $customerId, $userId, $payload);

            return MobileResponse::data(TripDto::fromRow($trip), 201);
        });
    }

    public static function ready(): bool
    {
        try {
            $schema = Schema::connection(config('core.connection'));
            if (! $schema->hasColumns('trips', ['reservation_state', 'requested_vehicle_option_id', 'metadata'])
                || ! $schema->hasTable('trip_number_sequences') || ! $schema->hasTable('mobile_vehicle_options')) {
                return false;
            }
            $prices = array_filter($schema->getColumns('trips'), fn ($column) => in_array($column['name'], ['base_fare', 'total_amount'], true));

            return count($prices) === 2 && count(array_filter($prices, fn ($column) => $column['nullable'])) === 2;
        } catch (\Throwable) {
            return false;
        }
    }
}
