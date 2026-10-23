<?php

namespace App\Mobile\Engagement;

use App\Mobile\MobileApiException;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class EngagementStore
{
    public static function table(string $table): Builder
    {
        return DB::connection(config('core.connection'))->table($table);
    }

    public static function owned(string $table, string $customer): Builder
    {
        return self::table($table)->where('customer_id', $customer);
    }

    public static function visible(Builder $query): Builder
    {
        return $query->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    public static function active(Builder $query): Builder
    {
        return $query->where('active', true)
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()));
    }

    public static function audience(Builder $query, string $customer): Builder
    {
        return $query->where(fn ($q) => $q->whereNull('customer_ids')->orWhereJsonContains('customer_ids', $customer));
    }

    public static function payload(object $row): array
    {
        return json_decode($row->payload, true, 512, JSON_THROW_ON_ERROR);
    }

    public static function utc(?string $value): ?string
    {
        return $value === null ? null : Carbon::parse($value, 'UTC')->utc()->format('Y-m-d\TH:i:s\Z');
    }

    public static function found(?object $row): object
    {
        if ($row === null) {
            throw new MobileApiException('not_found', 'Resource not found.', 404);
        }

        return $row;
    }

    public static function message(object $row): array
    {
        return PublishedPayload::validate(array_replace(self::payload($row), [
            'id' => (string) $row->id,
            'created_at' => self::utc($row->created_at),
            'read_at' => self::utc($row->read_at),
            'expires_at' => self::utc($row->expires_at),
        ]), 'AppInboxMessage');
    }

    public static function remaining(object $popup, string $customer): int
    {
        return max(0, (int) $popup->maximum_impressions - self::owned('mobile_popup_impressions', $customer)->where('popup_id', $popup->id)->count());
    }

    public static function popups(string $customer): Builder
    {
        return self::audience(self::active(self::table('mobile_popups')), $customer)
            ->whereNotNull('starts_at')->where('maximum_impressions', '>=', 1)
            ->whereRaw('(select count(*) from mobile_popup_impressions where mobile_popup_impressions.popup_id = mobile_popups.id and mobile_popup_impressions.customer_id = ?) < mobile_popups.maximum_impressions', [$customer]);
    }
}
