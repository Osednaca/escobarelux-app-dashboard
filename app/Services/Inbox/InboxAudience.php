<?php

namespace App\Services\Inbox;

use App\Domain\Admin\Read\CoreReadValues;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/** Customer identities receive inbox content independently of devices or sessions. */
final class InboxAudience
{
    public const TYPES = ['all', 'upcoming_trip', 'inactive', 'specific'];

    public const MAX_RECIPIENTS = 5000;

    public const MAX_SELECTED = 500;

    public static function ready(): bool
    {
        $schema = DB::connection(CoreReadValues::connection())->getSchemaBuilder();
        foreach (['customers', 'trips', 'app_inbox_messages', 'mobile_idempotency'] as $table) {
            if (! $schema->hasTable($table)) {
                return false;
            }
        }

        return true;
    }

    public function query(array $spec): Builder
    {
        $query = DB::connection(CoreReadValues::connection())->table('customers as c');
        $now = now('UTC');
        $trips = fn (Builder $q) => $q->selectRaw('1')->from('trips as t')->whereColumn('t.customer_id', 'c.id');
        if ($spec['type'] === 'upcoming_trip') {
            $query->whereExists(fn (Builder $q) => $trips($q)->where(fn (Builder $q) => $q
                ->whereIn('t.current_status', ['on_my_way', 'on_location', 'passenger_on_board'])
                ->orWhere(fn (Builder $q) => $q->whereNotIn('t.current_status', ['trip_complete', 'document_uploaded', 'cancelled'])
                    ->where('t.scheduled_at', '>=', $now->format('Y-m-d H:i:s')))));
        } elseif ($spec['type'] === 'inactive') {
            $cutoff = $now->copy()->subDays($spec['days']);
            $query->whereNotExists(fn (Builder $q) => $trips($q)->where('t.current_status', '!=', 'cancelled')
                ->where(fn (Builder $q) => $q->where('t.scheduled_at', '>=', $cutoff->format('Y-m-d H:i:s'))
                    ->orWhere(fn (Builder $q) => $q->whereNull('t.scheduled_at')->where('t.date', '>=', $cutoff->format('Y-m-d')))))
                ->where(fn (Builder $q) => $q->whereNull('c.last_trip_at')->orWhere('c.last_trip_at', '<', $cutoff->format('Y-m-d H:i:s')));
        } elseif ($spec['type'] === 'specific') {
            $query->whereIn('c.id', $spec['customer_ids']);
        }
        if (($spec['language'] ?? null) !== null) {
            $query->whereRaw('LOWER(c.preferred_language) = ?', [$spec['language']]);
        }

        return $query;
    }

    public function count(array $spec): array
    {
        $query = $this->query($spec);

        return ['customers' => (clone $query)->count(), 'withoutAccount' => (clone $query)->whereNull('c.user_id')->count(),
            'limit' => self::MAX_RECIPIENTS];
    }
}
