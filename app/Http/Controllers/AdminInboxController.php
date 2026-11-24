<?php

namespace App\Http\Controllers;

use App\Domain\Admin\Read\CoreReadValues;
use App\Http\Requests\InboxMessageRequest;
use App\Services\Inbox\InboxAudience;
use App\Services\Inbox\InboxPublisher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class AdminInboxController
{
    public function __construct(private readonly InboxAudience $audience, private readonly InboxPublisher $publisher) {}

    public function publish(InboxMessageRequest $request): RedirectResponse
    {
        try {
            $count = $this->publisher->publish((int) $request->user('dashboard')->getAuthIdentifier(),
                $request->validated('idempotency_key'), $request->audience(), $request->content());
        } catch (\PDOException) {
            // Query exceptions contain message content and customer identifiers.
            throw ValidationException::withMessages(['inbox' => 'No se pudo publicar el mensaje. Reintenta con el mismo contenido.']);
        }

        return redirect()->route('dashboard.home', ['section' => 'campaigns-inbox'])
            ->with('success', "Mensaje publicado en {$count} bandejas de clientes.");
    }

    public function preview(InboxMessageRequest $request): JsonResponse
    {
        if (! InboxAudience::ready()) {
            throw ValidationException::withMessages(['audience' => 'Las tablas de App Inbox aún no están disponibles en Core.']);
        }

        return $this->json($this->audience->count($request->audience()));
    }

    public function customers(Request $request): JsonResponse
    {
        $term = trim((string) ($request->validate(['q' => ['nullable', 'string', 'max:120']])['q'] ?? ''));
        $rows = DB::connection(CoreReadValues::connection())->table('customers')
            ->select(['id', 'name', 'email', 'phone', 'preferred_language', 'user_id'])
            ->when($term !== '', fn ($q) => $q->where(fn ($q) => $q->where('name', 'like', "%{$term}%")
                ->orWhere('email', 'like', "%{$term}%")->orWhere('phone', 'like', "%{$term}%")))
            ->orderBy('name')->orderBy('id')->limit(20)->get();

        return $this->json(['data' => $rows->map(fn ($row) => ['id' => (string) $row->id, 'name' => $row->name,
            'email' => $row->email, 'phone' => $row->phone, 'preferredLanguage' => $row->preferred_language,
            'hasAccount' => $row->user_id !== null])->all()]);
    }

    private function json(array $data): JsonResponse
    {
        return response()->json($data)->header('Cache-Control', 'no-store, private');
    }
}
