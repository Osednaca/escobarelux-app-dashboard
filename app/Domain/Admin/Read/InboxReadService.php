<?php

namespace App\Domain\Admin\Read;

use App\Mobile\Engagement\EngagementStore;
use App\Mobile\MobileApiException;
use App\Services\Inbox\InboxAudience;
use App\Services\Push\FcmSender;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

final class InboxReadService
{
    private const LABELS = ['home' => 'Inicio', 'booking' => 'Reservar', 'loyalty' => 'Fidelidad', 'referrals' => 'Referidos',
        'promotions' => 'Promociones', 'inbox' => 'App inbox', 'support' => 'Soporte', 'trip_details' => 'Detalle de viaje',
        'membership_details' => 'Detalle de membresía', 'package_details' => 'Detalle de paquete', 'inbox_message' => 'Mensaje del inbox'];

    public function read(array $query = []): array
    {
        $values = Validator::make($query, ['page' => ['sometimes', 'required', 'integer', 'between:1,100000'],
            'per_page' => ['sometimes', 'required', Rule::in([25, 50, 100])]])->validate();
        $ready = InboxAudience::ready();
        $pagination = ['page' => (int) ($values['page'] ?? 1), 'perPage' => (int) ($values['per_page'] ?? 25), 'total' => 0, 'lastPage' => 1];
        $items = [];
        if ($ready) {
            $page = DB::connection(CoreReadValues::connection())->table('app_inbox_messages as m')
                ->join('customers as c', 'c.id', '=', 'm.customer_id')->select(['m.*', 'c.name as customer_name', 'c.user_id as customer_user'])
                ->orderByDesc('m.created_at')->orderByDesc('m.id')->paginate($pagination['perPage'], ['*'], 'page', $pagination['page']);
            $pagination = CoreReadValues::pagination($page);
            $items = $page->getCollection()->map(function ($row) {
                try {
                    $message = EngagementStore::message($row);
                } catch (MobileApiException|\JsonException) {
                    throw new \UnexpectedValueException('Stored App Inbox content is unavailable.');
                }

                return ['id' => $message['id'], 'title' => $message['title'], 'body' => $message['body'],
                    'imageUrl' => $message['image_url'], 'ctaLabel' => $message['cta_label'],
                    'destination' => $message['deep_link'] === null ? null : ['screen' => $message['deep_link']['screen'], 'resourceId' => $message['deep_link']['resource_id']],
                    'customer' => ['id' => (string) $row->customer_id, 'name' => $row->customer_name, 'hasAccount' => $row->customer_user !== null],
                    'createdAt' => $message['created_at'], 'readAt' => $message['read_at'], 'expiresAt' => $message['expires_at'],
                    'status' => $row->expires_at !== null && strtotime($row->expires_at.' UTC') <= now('UTC')->timestamp ? 'expired' : ($row->read_at === null ? 'unread' : 'read')];
            })->all();
        }

        return ['kind' => 'inbox_messages', 'ready' => $ready, 'items' => $items, 'pagination' => $pagination,
            'destinations' => array_map(fn ($screen) => ['value' => $screen, 'label' => self::LABELS[$screen],
                'requiresResource' => in_array($screen, FcmSender::DETAIL_SCREENS, true)], [...FcmSender::SCREENS, ...FcmSender::DETAIL_SCREENS]),
            'languages' => [['value' => 'es', 'label' => 'Español'], ['value' => 'en', 'label' => 'Inglés']],
            'limits' => ['title' => 120, 'body' => 4000, 'ctaLabel' => 60, 'recipients' => InboxAudience::MAX_RECIPIENTS, 'customers' => InboxAudience::MAX_SELECTED]];
    }
}
