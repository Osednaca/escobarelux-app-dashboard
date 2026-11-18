<?php

namespace App\Services\Push;

use App\Domain\Admin\Read\CoreReadValues;
use App\Mobile\MobileUser;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/**
 * Resolves an audience spec to registered devices whose mobile session is still active.
 * token_hash is unique per device row, so each FCM token is targeted at most once.
 */
final class PushAudience
{
    public const TYPES = ['all', 'upcoming_trip', 'inactive', 'specific'];

    public const MAX_DEVICES = 5000;

    public const MAX_CUSTOMERS = 500;

    public static function ready(): bool
    {
        $schema = DB::connection(CoreReadValues::connection())->getSchemaBuilder();
        foreach (['customers', 'trips', 'mobile_devices', 'mobile_access_tokens', 'mobile_push_campaigns'] as $table) {
            if (! $schema->hasTable($table)) {
                return false;
            }
        }

        return true;
    }

    /** Devices bound to a session that was neither revoked (row deleted on logout) nor expired. */
    public static function activeDevices(): Builder
    {
        $now = now('UTC');
        $query = DB::connection(CoreReadValues::connection())->table('mobile_devices as d')
            ->join('customers as c', 'c.id', '=', 'd.customer_id')
            ->join('mobile_access_tokens as s', function ($join) {
                $join->on('s.id', '=', 'd.session_id')->on('s.tokenable_id', '=', 'd.user_id')
                    ->where('s.tokenable_type', (new MobileUser)->getMorphClass());
            })
            ->where(fn (Builder $q) => $q->whereNull('s.expires_at')->orWhere('s.expires_at', '>', $now->format('Y-m-d H:i:s')));
        $minutes = config('sanctum.expiration');
        if (is_numeric($minutes) && (int) $minutes > 0) {
            $query->where('s.created_at', '>', $now->copy()->subMinutes((int) $minutes)->format('Y-m-d H:i:s'));
        }

        return $query;
    }

    /** @param array{type: string, days?: int|null, customer_ids?: list<string>|null, language?: string|null, platform?: string|null} $spec */
    public function query(array $spec): Builder
    {
        $query = self::activeDevices();
        $now = now('UTC');
        $trips = fn (Builder $q) => $q->selectRaw('1')->from('trips as t')->whereColumn('t.customer_id', 'd.customer_id');
        match ($spec['type']) {
            // Same "upcoming" meaning as the customer trips API: in progress, or not terminal and still ahead.
            'upcoming_trip' => $query->whereExists(fn (Builder $q) => $trips($q)->where(fn (Builder $q) => $q
                ->whereIn('t.current_status', ['on_my_way', 'on_location', 'passenger_on_board'])
                ->orWhere(fn (Builder $q) => $q->whereNotIn('t.current_status', ['trip_complete', 'document_uploaded', 'cancelled'])
                    ->where('t.scheduled_at', '>=', $now->format('Y-m-d H:i:s'))))),
            // No non-cancelled trip since the cutoff (future trips included), and none recorded on the customer.
            'inactive' => $this->inactive($query, $trips, $now->copy()->subDays((int) $spec['days'])),
            'specific' => $query->whereIn('d.customer_id', $spec['customer_ids'] ?? []),
            default => $query,
        };
        if (($spec['language'] ?? null) !== null) {
            $query->whereRaw("LOWER(COALESCE(NULLIF(d.preferred_language, ''), c.preferred_language)) = ?", [$spec['language']]);
        }
        if (($spec['platform'] ?? null) !== null) {
            $query->where('d.platform', $spec['platform']);
        }

        return $query;
    }

    /** @return array{devices: int, customers: int} */
    public function count(array $spec): array
    {
        $query = $this->query($spec);

        return ['devices' => (clone $query)->count(), 'customers' => (clone $query)->distinct()->count('d.customer_id')];
    }

    /** @return array<string, string> device id => decrypted token; unreadable tokens are skipped. */
    public function tokens(array $spec): array
    {
        $tokens = [];
        foreach ($this->query($spec)->orderBy('d.id')->limit(self::MAX_DEVICES)->get(['d.id', 'd.encrypted_token']) as $device) {
            try {
                $tokens[(string) $device->id] = Crypt::decryptString($device->encrypted_token);
            } catch (DecryptException) {
                // Encrypted with another application key; the app re-registers on next launch.
            }
        }

        return $tokens;
    }

    private function inactive(Builder $query, \Closure $trips, \DateTimeInterface $cutoff): void
    {
        $instant = $cutoff->format('Y-m-d H:i:s');
        $query->whereNotExists(fn (Builder $q) => $trips($q)->where('t.current_status', '!=', 'cancelled')
            ->where(fn (Builder $q) => $q->where('t.scheduled_at', '>=', $instant)
                ->orWhere(fn (Builder $q) => $q->whereNull('t.scheduled_at')->where('t.date', '>=', $cutoff->format('Y-m-d')))))
            ->where(fn (Builder $q) => $q->whereNull('c.last_trip_at')->orWhere('c.last_trip_at', '<', $instant));
    }
}
