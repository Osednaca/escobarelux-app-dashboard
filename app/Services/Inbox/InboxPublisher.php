<?php

namespace App\Services\Inbox;

use App\Domain\Admin\Read\CoreReadValues;
use App\Mobile\Engagement\PublishedPayload;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class InboxPublisher
{
    public function __construct(private readonly InboxAudience $audience) {}

    public function publish(int $actor, string $intent, array $spec, array $content): int
    {
        if (! InboxAudience::ready()) {
            throw ValidationException::withMessages(['inbox' => 'Las tablas de App Inbox aún no están disponibles en Core.']);
        }
        $db = DB::connection(CoreReadValues::connection());
        $scope = ['user_id' => $actor, 'operation' => 'dashboard.inbox.publish', 'intent_key' => hash('sha256', $intent)];
        $hash = hash('sha256', json_encode([$spec, $content], JSON_THROW_ON_ERROR));

        return $db->transaction(function () use ($db, $scope, $hash, $spec, $content) {
            $now = now('UTC');
            $db->table('mobile_idempotency')->insertOrIgnore($scope + ['request_hash' => $hash, 'created_at' => $now, 'updated_at' => $now]);
            $receipt = $db->table('mobile_idempotency')->where($scope)->lockForUpdate()->first();
            if (! hash_equals($receipt->request_hash, $hash)) {
                throw ValidationException::withMessages(['idempotency_key' => 'Esta publicación ya se utilizó con otro contenido. Inicia un mensaje nuevo.']);
            }
            if ($receipt->response_status !== null) {
                return (int) json_decode($receipt->response_body, true, 512, JSON_THROW_ON_ERROR)['published'];
            }
            $customers = $this->audience->query($spec)->orderBy('c.id')->limit(InboxAudience::MAX_RECIPIENTS + 1)->pluck('c.id');
            if ($customers->isEmpty() || $customers->count() > InboxAudience::MAX_RECIPIENTS) {
                throw ValidationException::withMessages(['audience' => 'Elige entre 1 y '.InboxAudience::MAX_RECIPIENTS.' clientes. Añade filtros si la audiencia es mayor.']);
            }
            $expires = $content['expires_at'] === null ? null : CarbonImmutable::parse($content['expires_at'])->format('Y-m-d H:i:s');
            $rows = $customers->map(function ($customer) use ($content, $now, $expires) {
                $id = (string) Str::uuid();
                $payload = PublishedPayload::validate(['id' => $id, 'title' => $content['title'], 'body' => $content['body'],
                    'image_url' => $content['image_url'], 'cta_label' => $content['cta_label'], 'deep_link' => $content['deep_link'],
                    'read_at' => null, 'created_at' => $now->format('Y-m-d\TH:i:s\Z'), 'expires_at' => $content['expires_at']], 'AppInboxMessage');

                return ['id' => $id, 'customer_id' => $customer, 'payload' => json_encode($payload, JSON_THROW_ON_ERROR),
                    'read_at' => null, 'expires_at' => $expires, 'created_at' => $now, 'updated_at' => $now];
            });
            foreach ($rows->chunk(100) as $chunk) {
                $db->table('app_inbox_messages')->insert($chunk->all());
            }
            $db->table('mobile_idempotency')->where('id', $receipt->id)->update(['response_status' => 201,
                'response_body' => json_encode(['published' => $customers->count()], JSON_THROW_ON_ERROR), 'updated_at' => $now]);

            return $customers->count();
        });
    }
}
