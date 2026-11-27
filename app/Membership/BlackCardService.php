<?php

namespace App\Membership;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class BlackCardService
{
    public function savePlan(?int $planId, string $name, int $tripsTotal): int
    {
        $name = trim($name);
        if ($name === '' || mb_strlen($name) > 100) {
            throw ValidationException::withMessages(['name' => 'Escribe un nombre de hasta 100 caracteres.']);
        }
        if ($tripsTotal < 1 || $tripsTotal > 65535) {
            throw ValidationException::withMessages(['trips_total' => 'El cupo debe ser entre 1 y 65535 viajes.']);
        }
        $db = $this->connection();

        return $db->transaction(function () use ($db, $planId, $name, $tripsTotal) {
            $values = ['name' => $name, 'trips_total' => $tripsTotal, 'updated_at' => now()];
            if ($planId === null) {
                return $db->table('black_card_plans')->insertGetId($values + ['created_at' => now()]);
            }
            $this->lockedPlan($db, $planId);
            $db->table('black_card_plans')->where('id', $planId)->update($values);

            return $planId;
        });
    }

    public function assign(int $customerId, int $planId, int $adminId, ?string $expectedPreviousNumber = null): int
    {
        $db = $this->connection();

        return $db->transaction(function () use ($db, $customerId, $planId, $adminId, $expectedPreviousNumber) {
            $this->assertAdmin($db, $adminId);
            if (! $db->table('customers')->where('id', $customerId)->lockForUpdate()->first(['id'])) {
                throw ValidationException::withMessages(['customer_id' => 'Selecciona un cliente existente.']);
            }
            $plan = $this->lockedPlan($db, $planId);
            $previous = $db->table('black_card_assignments')->where('customer_id', $customerId)
                ->orderByDesc('id')->lockForUpdate()->first();
            if ($previous?->status === 'active') {
                throw ValidationException::withMessages(['customer_id' => 'El cliente ya tiene una Black Card activa.']);
            }
            if ($previous?->member_number !== $expectedPreviousNumber) {
                throw ValidationException::withMessages(['customer_id' => 'La tarjeta cambió. Revisa el saldo antes de asignar el plan.']);
            }

            return $db->table('black_card_assignments')->insertGetId([
                'customer_id' => $customerId, 'plan_id' => $planId, 'plan_name' => $plan->name,
                'trips_total' => $plan->trips_total, 'member_number' => 'EL-'.Str::upper(Str::random(12)),
                'member_since' => $previous?->member_since ?? now(config('core.service_timezone', 'America/Los_Angeles'))->toDateString(),
                'active_customer_id' => $customerId, 'status' => 'active', 'assigned_by' => $adminId,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }, 3);
    }

    public function consume(int $assignmentId, int $tripId, int $adminId): void
    {
        $db = $this->connection();
        $db->transaction(function () use ($db, $assignmentId, $tripId, $adminId) {
            $card = $this->lockedAssignment($db, $assignmentId);
            $this->assertAdmin($db, $adminId);
            $trip = $db->table('trips')->where('id', $tripId)->lockForUpdate()->first(['customer_id', 'current_status']);
            $used = $db->table('black_card_trip_usages')->where('trip_id', $tripId)->lockForUpdate()->first();
            if ($used && (int) $used->assignment_id === $assignmentId) {
                return;
            }
            if (! $trip || (int) $trip->customer_id !== (int) $card->customer_id) {
                throw ValidationException::withMessages(['trip_id' => 'Selecciona un viaje del titular de la tarjeta.']);
            }
            if ($used || ! in_array($trip->current_status, ['trip_complete', 'document_uploaded'], true)) {
                throw ValidationException::withMessages(['trip_id' => 'El viaje debe estar finalizado y disponible para contabilizar.']);
            }
            $usedCount = $db->table('black_card_trip_usages')->where('assignment_id', $assignmentId)->lockForUpdate()->count();
            if ($card->status !== 'active' || $usedCount >= $card->trips_total) {
                throw ValidationException::withMessages(['assignment_id' => 'Esta tarjeta no tiene cupo disponible.']);
            }
            $db->table('black_card_trip_usages')->insert([
                'assignment_id' => $assignmentId, 'trip_id' => $tripId,
                'recorded_by' => $adminId, 'created_at' => now(),
            ]);
            if ($usedCount + 1 === (int) $card->trips_total) {
                $db->table('black_card_assignments')->where('id', $assignmentId)->update([
                    'status' => 'exhausted', 'active_customer_id' => null, 'updated_at' => now(),
                ]);
            }
        }, 3);
    }

    public function cancel(int $assignmentId, int $adminId): void
    {
        $db = $this->connection();
        $db->transaction(function () use ($db, $assignmentId, $adminId) {
            $card = $this->lockedAssignment($db, $assignmentId);
            $this->assertAdmin($db, $adminId);
            if ($card->status === 'cancelled') {
                return;
            }
            if ($card->status !== 'active') {
                throw ValidationException::withMessages(['assignment_id' => 'Solo se puede cancelar una tarjeta activa.']);
            }
            $db->table('black_card_assignments')->where('id', $assignmentId)->update([
                'status' => 'cancelled', 'active_customer_id' => null, 'cancelled_by' => $adminId,
                'cancelled_at' => now(), 'updated_at' => now(),
            ]);
        });
    }

    public function forCustomer(int $customerId): ?array
    {
        $card = $this->connection()->table('black_card_assignments as card')->select('card.*')
            ->selectSub(fn (Builder $query) => $query->from('black_card_trip_usages as usage')
                ->selectRaw('count(*)')->whereColumn('usage.assignment_id', 'card.id'), 'trips_used')
            ->where('card.customer_id', $customerId)->orderByDesc('card.id')->first();
        if (! $card) {
            return null;
        }

        return [
            'member_number' => $card->member_number, 'member_since' => $card->member_since,
            'status' => $card->status, 'plan_name' => $card->plan_name,
            'trips_total' => (int) $card->trips_total, 'trips_used' => (int) $card->trips_used,
            'trips_remaining' => $card->status === 'active' ? $card->trips_total - $card->trips_used : 0,
        ];
    }

    private function lockedAssignment(Connection $db, int $id): object
    {
        return $db->table('black_card_assignments')->where('id', $id)->lockForUpdate()->first()
            ?? throw ValidationException::withMessages(['assignment_id' => 'Selecciona una tarjeta existente.']);
    }

    private function lockedPlan(Connection $db, int $id): object
    {
        return $db->table('black_card_plans')->where('id', $id)->lockForUpdate()->first()
            ?? throw ValidationException::withMessages(['plan_id' => 'Selecciona un plan existente.']);
    }

    private function assertAdmin(Connection $db, int $adminId): void
    {
        if (! $db->table('users')->where('id', $adminId)->where('role', 'admin')->exists()) {
            throw ValidationException::withMessages(['administrator' => 'Esta operación requiere un administrador.']);
        }
    }

    private function connection(): Connection
    {
        return DB::connection(config('core.connection'));
    }
}
