<?php

namespace App\Http\Controllers;

use App\Domain\Admin\Read\CoreReadValues;
use App\Membership\BlackCardService;
use Illuminate\Database\Connection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use PDOException;

final class AdminBlackCardController
{
    public function __construct(private readonly BlackCardService $cards) {}

    public function index(Request $request)
    {
        $filters = Validator::make($request->query(), ['q' => 'nullable|string|max:100', 'customer' => 'nullable|integer|min:1']);
        if ($filters->fails()) {
            return response()->json(['message' => 'Revisa los filtros de clientes.', 'errors' => $filters->errors()], 422);
        }
        $term = trim($filters->validated()['q'] ?? '');
        $customerId = $filters->validated()['customer'] ?? null;
        try {
            $db = DB::connection(CoreReadValues::connection());
            $schema = $db->getSchemaBuilder();
            foreach (['black_card_plans', 'black_card_assignments', 'black_card_trip_usages'] as $table) {
                if (! $schema->hasTable($table)) {
                    return $this->unavailable();
                }
            }
            $plans = $db->table('black_card_plans')->orderBy('name')->orderBy('id')->get(['id', 'name', 'trips_total']);
            $customers = $db->table('customers')->when($term !== '', function ($query) use ($term) {
                $query->where(function ($match) use ($term) {
                    $match->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%");
                    if (ctype_digit($term)) {
                        $match->orWhere('id', $term);
                    }
                });
            })->orderBy('name')->orderBy('id')->limit(25)->get(['id', 'name', 'email']);
            $customer = $customerId ? $db->table('customers')->find($customerId, ['id', 'name', 'email']) : null;
            $card = $customer ? $db->transaction(fn () => $this->cardDetails($db, (int) $customer->id)) : null;
        } catch (PDOException) {
            return $this->unavailable();
        }

        return Inertia::render('Admin/BlackCard', ['data' => [
            'kind' => 'black_card', 'plans' => $plans, 'customers' => $customers, 'q' => $term,
            'customer' => $customer, 'card' => $card, 'customerMissing' => $customerId !== null && $customer === null,
        ]]);
    }

    private function cardDetails(Connection $db, int $customerId): ?array
    {
        $card = $this->cards->forCustomer($customerId);
        if ($card === null) {
            return null;
        }
        $card['assignment_id'] = $db->table('black_card_assignments')
            ->where('member_number', $card['member_number'])->where('customer_id', $customerId)->value('id');
        $card['recent_usage'] = $db->table('black_card_trip_usages')->where('assignment_id', $card['assignment_id'])
            ->orderByDesc('id')->limit(10)->get(['trip_id', 'created_at'])
            ->map(fn ($entry) => ['trip_id' => (string) $entry->trip_id, 'recorded_at' => CoreReadValues::utc($entry->created_at)]);

        return $card;
    }

    public function savePlan(Request $request, ?int $plan = null): RedirectResponse
    {
        $input = $request->validate(['name' => 'required|string|max:100', 'trips_total' => 'required|integer|min:1|max:65535']);
        return $this->write($request, fn () => $this->cards->savePlan($plan, trim($input['name']), (int) $input['trips_total']), 'Plan guardado.');
    }

    public function assign(Request $request): RedirectResponse
    {
        $input = $request->validate([
            'customer_id' => 'required|integer|min:1', 'plan_id' => 'required|integer|min:1',
            'previous_member_number' => 'nullable|string|max:100',
        ]);
        return $this->write($request, fn (int $actor) => $this->cards->assign(
            (int) $input['customer_id'], (int) $input['plan_id'], $actor, $input['previous_member_number'] ?? null,
        ), 'Plan asignado.');
    }

    public function consume(Request $request, int $assignment): RedirectResponse
    {
        $input = $request->validate(['trip_id' => 'required|integer|min:1']);
        return $this->write($request, fn (int $actor) => $this->cards->consume($assignment, (int) $input['trip_id'], $actor), 'Uso del viaje registrado.');
    }

    public function cancel(Request $request, int $assignment): RedirectResponse
    {
        return $this->write($request, fn (int $actor) => $this->cards->cancel($assignment, $actor), 'Asignación cancelada.');
    }

    private function write(Request $request, callable $action, string $message): RedirectResponse
    {
        $actor = (int) $request->user('dashboard')->getAuthIdentifier();
        try {
            abort_unless(DB::connection(CoreReadValues::connection())->table('users')->where('id', $actor)->value('role') === 'admin', 403);
            $action($actor);
        } catch (PDOException) {
            throw ValidationException::withMessages(['black_card' => 'No se pudo guardar el cambio en Core. Actualiza la ficha para comprobar el estado.']);
        }

        return redirect()->back(fallback: route('dashboard.black-card'))->with('success', $message);
    }

    private function unavailable()
    {
        return Inertia::render('Admin/BlackCard', ['data' => ['kind' => 'unavailable']]);
    }
}
