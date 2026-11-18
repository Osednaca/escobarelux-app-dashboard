<?php

namespace App\Domain\Admin\Read;

use App\Services\Push\FcmSender;
use App\Services\Push\PushAudience;
use Illuminate\Support\Facades\DB;

final class PushCampaignReadService
{
    private const LABELS = [
        'home' => 'Inicio', 'booking' => 'Reservar', 'loyalty' => 'Fidelidad', 'referrals' => 'Referidos',
        'promotions' => 'Promociones', 'inbox' => 'App inbox', 'support' => 'Soporte',
        'trip_details' => 'Detalle de viaje', 'membership_details' => 'Detalle de membresía',
        'package_details' => 'Detalle de paquete', 'inbox_message' => 'Mensaje del inbox',
    ];

    public function __construct(private readonly FcmSender $fcm) {}

    public function read(): array
    {
        $ready = PushAudience::ready();
        $campaigns = $ready ? DB::connection(CoreReadValues::connection())->table('mobile_push_campaigns')
            ->orderByDesc('created_at')->orderByDesc('id')->limit(20)->get()->map(fn ($row) => [
                'id' => (string) $row->id, 'title' => $row->title, 'body' => $row->body,
                'destination' => ['screen' => $row->destination_screen, 'resourceId' => $row->destination_resource_id],
                'audience' => json_decode($row->audience, true) ?: ['type' => 'all'], 'status' => $row->status,
                'targetDevices' => (int) $row->target_devices, 'sentCount' => (int) $row->sent_count,
                'failedCount' => (int) $row->failed_count, 'prunedCount' => (int) $row->pruned_count,
                'createdAt' => CoreReadValues::utc($row->created_at), 'sentAt' => CoreReadValues::utc($row->sent_at),
            ])->all() : [];

        return [
            'kind' => 'push_campaigns', 'configured' => $this->fcm->configured(), 'pushEnabledForApp' => $this->fcm->appEnabled(),
            'ready' => $ready, 'campaigns' => $campaigns,
            'destinations' => array_map(fn (string $screen) => ['value' => $screen, 'label' => self::LABELS[$screen],
                'requiresResource' => in_array($screen, FcmSender::DETAIL_SCREENS, true)], [...FcmSender::SCREENS, ...FcmSender::DETAIL_SCREENS]),
            'languages' => [['value' => 'es', 'label' => 'Español'], ['value' => 'en', 'label' => 'Inglés']],
            'platforms' => [['value' => 'ios', 'label' => 'iOS'], ['value' => 'android', 'label' => 'Android']],
            'limits' => ['title' => 65, 'body' => 240, 'devices' => PushAudience::MAX_DEVICES, 'customers' => PushAudience::MAX_CUSTOMERS],
        ];
    }
}
