<?php

namespace App\Pricing\Quotes;

use App\Mobile\MobileApiException;
use Carbon\CarbonImmutable;
use EscobareLux\Core\Trips\ManualTripService;
use Illuminate\Database\Connection;

/** Consumes a stored offer into the existing Trip; never confirms, charges or routes. */
final class AcceptedQuoteService
{
    public function __construct(private readonly ManualTripService $manual) {}

    public function accept(Connection $db, int $customerId, int $userId, array $payload): object
    {
        return $db->transaction(function () use ($db, $customerId, $userId, $payload) {
            $quote = $db->table('pricing_quotes')->where('uuid', $payload['quote_id'])
                ->where('customer_id', $customerId)->where('user_id', $userId)->lockForUpdate()->first();
            if ($quote === null) {
                throw new MobileApiException('not_found', 'The requested quote was not found.', 404);
            }
            if ($quote->status !== 'available' || $quote->accepted_trip_id !== null) {
                throw new MobileApiException('quote_already_used', 'This quote has already been used.', 409);
            }
            if (CarbonImmutable::parse($quote->expires_at, 'UTC')->lessThanOrEqualTo(CarbonImmutable::now('UTC'))) {
                throw new MobileApiException('quote_expired', 'Request a fresh quote and review its price before accepting.', 409);
            }
            $intent = json_decode($quote->request, true, flags: JSON_THROW_ON_ERROR);
            if (! hash_equals($quote->request_fingerprint, QuoteService::fingerprint(QuoteService::intent($payload)))
                || ! hash_equals($quote->request_fingerprint, QuoteService::fingerprint($intent))) {
                throw new MobileApiException('quote_unavailable', 'The booking details differ from the quote; request a new quote.', 409);
            }
            $public = json_decode($quote->public_quote, true, flags: JSON_THROW_ON_ERROR);
            $snapshot = json_decode($quote->snapshot, true, flags: JSON_THROW_ON_ERROR);
            $pricing = $public['pricing'] ?? null;
            if ($quote->currency !== 'USD' || (int) $quote->total_minor < 1 || (int) $quote->total_minor > 9999999999
                || ! is_array($pricing) || ($pricing['currency'] ?? null) !== 'USD'
                || ($pricing['total'] ?? null) !== (int) $quote->total_minor) {
                throw new MobileApiException('quote_unavailable', 'This offer cannot be accepted.', 409);
            }
            // Reuse the normalized, quoted intent, never caller coordinates or prices.
            $trip = $this->manual->request($db, $customerId, $userId, $intent + ['notes' => $payload['notes'] ?? null]);
            $meta = json_decode($trip->metadata, true, flags: JSON_THROW_ON_ERROR);
            $acceptedAt = CarbonImmutable::now('UTC')->toIso8601ZuluString();
            $meta['manual_reservation']['quoted_at'] = $acceptedAt;
            $meta['manual_reservation']['quote_currency'] = 'USD';
            $meta['manual_reservation']['requested_vehicle'] = $public['vehicle'];
            $meta['pricing_quote'] = ['id' => $quote->uuid, 'accepted_at' => $acceptedAt, 'accepted_by' => $userId,
                'pricing' => $pricing, 'snapshot' => $snapshot];
            if (isset($intent['return_leg'])) {
                $meta['pricing_quote']['return_leg'] = $intent['return_leg'];
            }
            $minor = (int) $quote->total_minor;
            $amount = intdiv($minor, 100).'.'.str_pad((string) ($minor % 100), 2, '0', STR_PAD_LEFT);
            $db->table('trips')->where('id', $trip->id)->update(['reservation_state' => 'pending_confirmation',
                'base_fare' => $amount, 'total_amount' => $amount, 'tip_amount' => '0.00',
                'metadata' => json_encode($meta, JSON_THROW_ON_ERROR), 'updated_at' => now()]);
            $db->table('pricing_quotes')->where('id', $quote->id)->update(['accepted_trip_id' => $trip->id,
                'status' => 'accepted', 'updated_at' => now()]);

            return $db->table('trips')->find($trip->id);
        });
    }
}
