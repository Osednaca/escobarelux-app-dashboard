<?php

namespace EscobareLux\Core\Trips;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use RuntimeException;

final class DeleteAccountRetainingTrips
{
    public function __construct(private DriverRetentionSchema $schema, private DriverPercentageResolver $percentages) {}

    /** The host must authenticate/authorize the actor and supply its actual User model. */
    public function delete(Model&Authenticatable $account): void
    {
        if (! $account->exists || $account->getTable() !== 'users' || $account->getKeyName() !== 'id'
            || in_array(SoftDeletes::class, class_uses_recursive($account), true)) {
            throw new RuntimeException('A persisted host User with hard-delete semantics is required.');
        }
        $connection = $account->getConnection();
        $connection->transaction(function () use ($account, $connection) {
            $latest = $account->newQuery()->useWritePdo()->whereKey($account->getKey())->lockForUpdate()->firstOrFail();
            $this->schema->assertReady($connection);
            $percentage = $this->percentages->captureValue($latest->getAttribute('profit_percentage') ?? 0);
            if ($percentage === null) {
                throw new RuntimeException('Current driver percentage cannot be captured safely.');
            }
            $connection->table('trips')->where('user_id', $latest->getKey())->lockForUpdate()->get(['id']);
            $connection->table('trips')->where('user_id', $latest->getKey())->update([
                'driver_profit_percentage_at_deletion' => $percentage,
                'driver_deleted_at' => CarbonImmutable::now('UTC')->format('Y-m-d H:i:s'),
            ]);
            if ($latest->delete() !== true || $connection->table('users')->where('id', $latest->getKey())->exists()) {
                throw new RuntimeException('Host User deletion did not complete; retention capture rolled back.');
            }
        });
    }
}
