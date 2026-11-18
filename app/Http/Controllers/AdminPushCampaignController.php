<?php

namespace App\Http\Controllers;

use App\Domain\Admin\Read\CoreReadValues;
use App\Http\Requests\PushCampaignRequest;
use App\Services\Push\FcmSender;
use App\Services\Push\PushAudience;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class AdminPushCampaignController
{
    public function __construct(private readonly PushAudience $audience, private readonly FcmSender $fcm) {}

    public function send(PushCampaignRequest $request): RedirectResponse
    {
        $this->available();
        $spec = $request->audience();
        $this->sendable($this->audience->count($spec)['devices']);
        $db = DB::connection(CoreReadValues::connection());
        $tokens = $this->audience->tokens($spec);
        $campaign = $db->table('mobile_push_campaigns')->insertGetId([
            'title' => $request->validated('title'), 'body' => $request->validated('body'),
            'destination_screen' => $request->validated('destination_screen'), 'destination_resource_id' => $request->resourceId(),
            'audience' => json_encode($spec, JSON_THROW_ON_ERROR), 'status' => 'sending', 'target_devices' => count($tokens),
            'created_by_user_id' => (int) $request->user('dashboard')->getAuthIdentifier(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        $message = FcmSender::message($request->validated('title'), $request->validated('body'),
            $request->validated('destination_screen'), $request->resourceId(), 'push_'.$campaign);
        try {
            $result = $this->fcm->send($tokens, $message);
        } catch (\Throwable) {
            $result = ['sent' => 0, 'failed' => count($tokens), 'invalid' => []];
        }
        foreach (array_chunk($result['invalid'], 500) as $ids) {
            $db->table('mobile_devices')->whereIn('id', $ids)->delete();
        }
        $pruned = count($result['invalid']);
        $status = $result['sent'] === 0 ? 'failed' : ($result['failed'] === 0 ? 'sent' : 'partial');
        $db->table('mobile_push_campaigns')->where('id', $campaign)->update([
            'status' => $status, 'sent_count' => $result['sent'], 'failed_count' => $result['failed'],
            'pruned_count' => $pruned, 'sent_at' => now(), 'updated_at' => now(),
        ]);
        $cleanup = $pruned > 0 ? " Se eliminaron {$pruned} dispositivos con tokens inválidos." : '';
        [$level, $text] = match ($status) {
            'sent' => ['success', "Notificación enviada a {$result['sent']} dispositivos.{$cleanup}"],
            'partial' => ['warning', "Notificación enviada a {$result['sent']} de ".count($tokens)." dispositivos; {$result['failed']} envíos fallaron.{$cleanup}"],
            default => ['warning', 'No se pudo enviar la notificación. Revisa la configuración de Firebase e inténtalo de nuevo.'.$cleanup],
        };

        return redirect()->route('dashboard.home', ['section' => 'campaigns-push'])->with($level, $text);
    }

    public function preview(PushCampaignRequest $request): JsonResponse
    {
        if (! PushAudience::ready()) {
            throw ValidationException::withMessages(['audience' => 'Las tablas de campañas push aún no están disponibles en Core.']);
        }

        return $this->json($this->audience->count($request->audience()) + ['limit' => PushAudience::MAX_DEVICES]);
    }

    public function customers(Request $request): JsonResponse
    {
        $q = trim((string) ($request->validate(['q' => ['nullable', 'string', 'max:120']])['q'] ?? ''));
        $db = DB::connection(CoreReadValues::connection());
        $query = $db->table('customers')->select(['id', 'name', 'email', 'phone', 'preferred_language'])
            ->when($q !== '', fn ($query) => $query->where(fn ($query) => $query->where('name', 'like', "%{$q}%")
                ->orWhere('email', 'like', "%{$q}%")->orWhere('phone', 'like', "%{$q}%")))
            ->when(PushAudience::ready(), fn ($query) => $query->selectSub(
                PushAudience::activeDevices()->whereColumn('d.customer_id', 'customers.id')->selectRaw('COUNT(*)'), 'devices'))
            ->orderBy('name')->orderBy('id')->limit(20);

        return $this->json(['data' => $query->get()->map(fn ($row) => [
            'id' => (string) $row->id, 'name' => $row->name, 'email' => $row->email, 'phone' => $row->phone,
            'preferredLanguage' => $row->preferred_language, 'devices' => (int) ($row->devices ?? 0),
        ])->all()]);
    }

    private function available(): void
    {
        if (! $this->fcm->configured()) {
            throw ValidationException::withMessages(['push' => 'Firebase Cloud Messaging no está configurado; no se envió ninguna notificación.']);
        }
        if (! PushAudience::ready()) {
            throw ValidationException::withMessages(['push' => 'Las tablas de campañas push aún no están disponibles en Core.']);
        }
    }

    private function sendable(int $devices): void
    {
        if ($devices === 0) {
            throw ValidationException::withMessages(['audience' => 'La audiencia seleccionada no tiene dispositivos con sesión activa.']);
        }
        if ($devices > PushAudience::MAX_DEVICES) {
            throw ValidationException::withMessages(['audience' => 'La audiencia supera el máximo de '.number_format(PushAudience::MAX_DEVICES).' dispositivos por envío. Añade filtros para reducirla.']);
        }
    }

    private function json(array $data): JsonResponse
    {
        return response()->json($data)->header('Cache-Control', 'no-store, private');
    }
}
