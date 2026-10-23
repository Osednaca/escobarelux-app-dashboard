<?php

namespace App\Mobile\Engagement;

use App\Mobile\MobileApiException;
use App\Mobile\MobileCursor;
use App\Mobile\MobileIdempotency;
use App\Mobile\MobileResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class EngagementController
{
    public function catalog(Request $request)
    {
        $kind = $request->route('kind');
        $customer = $request->user()->customerId();
        $query = EngagementStore::audience(EngagementStore::active(EngagementStore::table('mobile_'.$kind)), $customer);
        $filters = [];
        if ($kind === 'products') {
            $type = $request->query('type', 'membership');
            if (! in_array($type, ['membership', 'package'], true)) {
                throw ValidationException::withMessages(['type' => 'Invalid product type.']);
            }
            $query->where('type', $type);
            $filters['type'] = $type;
        }

        return MobileCursor::paginate($query, $request, fn ($row) => PublishedPayload::validate(array_replace(EngagementStore::payload($row), ['id' => (string) $row->id], $kind === 'promotions' ? ['eligible' => true, 'starts_at' => EngagementStore::utc($row->starts_at), 'ends_at' => EngagementStore::utc($row->ends_at)] : ['active' => true, 'type' => $row->type]), $kind === 'promotions' ? 'Promotion' : 'Product'), $filters);
    }

    public function holdings(Request $request)
    {
        $table = 'mobile_'.$request->route('kind');
        $query = EngagementStore::owned($table, $request->user()->customerId());
        $serialize = fn ($row) => PublishedPayload::validate(array_replace(EngagementStore::payload($row), ['id' => (string) $row->id]), $table === 'mobile_memberships' ? 'Membership' : 'Package');
        if ($id = $request->route('id')) {
            return MobileResponse::data($serialize(EngagementStore::found($query->where('id', $id)->first())));
        }

        return MobileCursor::paginate($query, $request, $serialize);
    }

    public function balance(Request $request)
    {
        $customer = $request->user()->customerId();
        $policy = EngagementStore::owned('mobile_loyalty_accounts', $customer)->first();
        if (! $policy) {
            throw new MobileApiException('integration_unavailable', 'This benefit is not available yet.', 503, true);
        }
        $terms = EngagementStore::payload($policy);
        $posted = $pending = $held = $lifetime = 0;
        foreach (EngagementStore::owned('mobile_loyalty_transactions', $customer)->get() as $row) {
            $entry = PublishedPayload::validate(array_replace(EngagementStore::payload($row), ['id' => (string) $row->id, 'created_at' => EngagementStore::utc($row->created_at)]), 'LoyaltyTransaction');
            if ($entry['status'] === 'posted') {
                $posted += $entry['points'];
                $lifetime += max(0, $entry['points']);
            } elseif ($entry['status'] === 'pending') {
                $pending += $entry['points'];
            } elseif ($entry['status'] === 'held') {
                $held += $entry['points'];
            } elseif ($entry['status'] !== 'reversed') {
                throw new MobileApiException('integration_unavailable', 'This benefit is temporarily unavailable.', 503, true);
            }
        }

        return MobileResponse::data(PublishedPayload::validate([
            'available_points' => $posted - $held, 'pending_points' => $pending, 'held_points' => $held,
            'lifetime_earned_points' => $lifetime, 'tier' => $terms['tier'] ?? null, 'tier_name' => $terms['tier_name'] ?? null,
            'redemption' => $terms['redemption'] ?? null, 'as_of' => now()->utc()->format('Y-m-d\TH:i:s\Z'),
        ], 'LoyaltyBalance'));
    }

    public function referrals(Request $request)
    {
        return $this->configuredAccount($request, 'mobile_referral_accounts');
    }

    private function configuredAccount(Request $request, string $table)
    {
        $row = EngagementStore::owned($table, $request->user()->customerId())->first();
        if ($row === null) {
            throw new MobileApiException('integration_unavailable', 'This benefit is not available yet.', 503, true);
        }

        return MobileResponse::data(PublishedPayload::validate(EngagementStore::payload($row), 'ReferralSummary'));
    }

    public function transactions(Request $request)
    {
        return MobileCursor::paginate(EngagementStore::owned('mobile_loyalty_transactions', $request->user()->customerId()), $request,
            fn ($row) => PublishedPayload::validate(array_replace(EngagementStore::payload($row), ['id' => (string) $row->id, 'created_at' => EngagementStore::utc($row->created_at)]), 'LoyaltyTransaction'));
    }

    public function messages(Request $request)
    {
        $query = EngagementStore::visible(EngagementStore::owned('app_inbox_messages', $request->user()->customerId()));
        $value = $request->query('unread_only', 'false');
        if (! in_array($value, ['true', 'false', '1', '0', true, false, 1, 0], true)) {
            throw ValidationException::withMessages(['unread_only' => 'Expected a boolean.']);
        }
        $unread = in_array($value, ['true', '1', true, 1], true);
        if ($unread) {
            $query->whereNull('read_at');
        }

        return MobileCursor::paginate($query, $request, EngagementStore::message(...), ['unread_only' => $unread]);
    }

    public function message(Request $request, string $id)
    {
        $query = EngagementStore::visible(EngagementStore::owned('app_inbox_messages', $request->user()->customerId()))->where('id', $id);
        if ($request->isMethod('POST')) {
            // Conditional assignment makes the first timestamp survive concurrent/repeated reads.
            (clone $query)->whereNull('read_at')->update(['read_at' => now(), 'updated_at' => now()]);
        }

        return MobileResponse::data(EngagementStore::message(EngagementStore::found($query->first())));
    }

    public function registerDevice(EngagementRequest $request)
    {
        return MobileIdempotency::run($request, 'registerDevice', function () use ($request) {
            $data = $request->validated();
            $hash = hash('sha256', $data['token']);
            $existing = EngagementStore::table('mobile_devices')->where('installation_id', $data['installation_id'])->lockForUpdate()->first();
            // A token can have only one active destination, including on account switch.
            EngagementStore::table('mobile_devices')->where('token_hash', $hash)->where('installation_id', '!=', $data['installation_id'])->delete();
            $id = $existing?->id ?? (string) Str::uuid();
            $values = [
                'id' => $id, 'customer_id' => $request->user()->customerId(), 'user_id' => $request->user()->getAuthIdentifier(),
                'session_id' => $request->user()->currentAccessToken()->id,
                'installation_id' => $data['installation_id'], 'token_hash' => $hash,
                'encrypted_token' => Crypt::encryptString($data['token']), 'platform' => $data['platform'],
                'app_version' => $data['app_version'], 'preferred_language' => $data['preferred_language'],
                'created_at' => $existing?->created_at ?? now(), 'updated_at' => now(),
            ];
            EngagementStore::table('mobile_devices')->updateOrInsert(['installation_id' => $data['installation_id']], $values);

            return MobileResponse::data(['id' => $id, 'platform' => $data['platform'], 'installation_id' => $data['installation_id'], 'updated_at' => now()->utc()->format('Y-m-d\TH:i:s\Z')], 201);
        });
    }

    public function deleteDevice(Request $request, string $id)
    {
        $deleted = EngagementStore::owned('mobile_devices', $request->user()->customerId())->where('id', $id)->delete();
        if (! $deleted) {
            throw new MobileApiException('not_found', 'Resource not found.', 404);
        }

        return response()->noContent();
    }

    public function popups(Request $request)
    {
        $customer = $request->user()->customerId();

        return MobileCursor::paginate(EngagementStore::popups($customer), $request, fn ($row) => PublishedPayload::validate(array_replace(EngagementStore::payload($row), [
            'id' => (string) $row->id, 'starts_at' => EngagementStore::utc($row->starts_at), 'ends_at' => EngagementStore::utc($row->ends_at),
            'maximum_impressions' => (int) $row->maximum_impressions, 'impressions_remaining' => EngagementStore::remaining($row, $customer),
        ]), 'Popup'));
    }

    public function impression(EngagementRequest $request, string $id)
    {
        return MobileIdempotency::run($request, 'recordPopupImpression', function () use ($request, $id) {
            $customer = $request->user()->customerId();
            // Serialize all intents for a campaign before checking its authoritative quota.
            EngagementStore::found(EngagementStore::table('mobile_popups')->where('id', $id)->lockForUpdate()->first());
            EngagementStore::found(EngagementStore::popups($customer)->where('id', $id)->first());
            $impression = (string) Str::uuid();
            EngagementStore::table('mobile_popup_impressions')->insert([
                'id' => $impression, 'popup_id' => $id, 'customer_id' => $customer,
                'installation_id' => $request->validated('installation_id'), 'created_at' => now(), 'updated_at' => now(),
            ]);

            return MobileResponse::data(['id' => $impression, 'popup_id' => $id, 'recorded_at' => now()->utc()->format('Y-m-d\TH:i:s\Z')], 201);
        });
    }
}
