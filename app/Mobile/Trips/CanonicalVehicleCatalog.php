<?php

namespace App\Mobile\Trips;

use Illuminate\Database\ConnectionInterface;
use RuntimeException;

final class CanonicalVehicleCatalog
{
    /** Publish known metadata only; existing editorial decisions remain untouched. */
    public function sync(ConnectionInterface $connection, bool $publish = false): array
    {
        return $connection->transaction(function () use ($connection, $publish): array {
            $source = $connection->table('suvs')->select(['id', 'name'])->orderBy('id');
            if ($publish) {
                $source->lockForUpdate();
            }
            $missing = [];
            $existing = 0;
            foreach ($source->get() as $vehicle) {
                if (! preg_match('/^[1-9][0-9]*$/', (string) $vehicle->id)
                    || ! is_string($vehicle->name) || trim($vehicle->name) === '') {
                    throw new RuntimeException('Canonical vehicle metadata requires manual review.');
                }
                $id = 'suv_'.$vehicle->id;
                $query = $connection->table('mobile_vehicle_options')->where('id', $id);
                $row = ($publish ? $query->lockForUpdate() : $query)->first();
                if ($row !== null) {
                    if ($row->name !== $vehicle->name || $row->category !== 'suv') {
                        throw new RuntimeException('Catalog identifier conflict; reconcile the source and catalog manually.');
                    }
                    $existing++;

                    continue;
                }
                $missing[] = [
                    'id' => $id, 'name' => $vehicle->name, 'category' => 'suv',
                    'description' => null, 'image_url' => null,
                    'passenger_capacity' => null, 'carry_on_capacity' => null,
                    'checked_luggage_capacity' => null, 'available' => false,
                    'published' => true, 'created_at' => now(), 'updated_at' => now(),
                ];
            }
            if ($publish && $missing !== []) {
                $connection->table('mobile_vehicle_options')->insert($missing);
            }

            return ['source' => count($missing) + $existing, 'existing' => $existing,
                'pending' => $publish ? 0 : count($missing), 'created' => $publish ? count($missing) : 0];
        });
    }
}
