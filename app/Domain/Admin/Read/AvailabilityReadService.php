<?php

namespace App\Domain\Admin\Read;

use App\Services\Calendar\TripCalendarScheduler;
use App\Services\Push\FcmSender;
use Illuminate\Support\Facades\DB;

final class AvailabilityReadService
{
    private const SUPPORT_KEYS = [
        'customer_app.support_phone',
        'customer_app.support_template_en',
        'customer_app.support_template_es',
    ];

    public function __construct(private readonly TripCalendarScheduler $calendar, private readonly FcmSender $fcm) {}

    public function integrations(): array
    {
        $calendar = $this->calendar->configured();
        $fcm = $this->fcm->configured();

        return ['kind' => 'integrations', 'items' => [
            [
                'id' => 'moovs', 'name' => 'Moovs', 'label' => 'Documentación pendiente',
                'status' => 'documentation_pending',
                'description' => 'La cuenta aún debe recibir la documentación real de la API. No se crean ni sincronizan reservas.',
                'requirements' => ['Documentación de la cuenta', 'Autenticación y capacidades confirmadas', 'Entorno de pruebas y límites confirmados'],
            ],
            [
                'id' => 'stripe', 'name' => 'Stripe', 'label' => 'Implementación pendiente',
                'status' => 'not_implemented',
                'description' => 'Los importes de Trips son registros históricos. Este dashboard aún no procesa ni reconcilia pagos.',
                'requirements' => ['Dominio de pagos', 'Autorizaciones y captura', 'Webhooks verificados e idempotentes'],
            ],
            [
                'id' => 'firebase', 'name' => 'Firebase Cloud Messaging',
                'label' => $fcm ? 'Configurado' : 'Configuración pendiente',
                'status' => $fcm ? 'configured' : 'not_configured',
                'description' => match (true) {
                    ! $fcm => 'Falta el ID del proyecto de Firebase o el archivo de credenciales de la cuenta de servicio. Las campañas push no se pueden enviar.',
                    $this->fcm->appEnabled() => 'Las campañas push se envían mediante FCM HTTP v1 y la app móvil tiene habilitado el registro de notificaciones.',
                    default => 'FCM está configurado, pero la app móvil aún no recibe la capacidad de notificaciones (MOBILE_PUSH_ENABLED desactivado).',
                },
                'requirements' => ['Proyecto de Firebase con apps Android e iOS', 'Cuenta de servicio con permiso de Firebase Cloud Messaging', 'FIREBASE_PROJECT_ID, archivo de credenciales y MOBILE_PUSH_ENABLED'],
            ],
            [
                'id' => 'social', 'name' => 'Google / Apple', 'label' => 'Implementación pendiente',
                'status' => 'not_implemented',
                'description' => 'El inicio de sesión social de clientes aún no está conectado. El acceso administrativo usa la identidad Core existente.',
                'requirements' => ['Verificación de identidad del proveedor', 'Vinculación segura con Customer', 'Configuración de las aplicaciones móviles'],
            ],
            [
                'id' => 'google_calendar', 'name' => 'Google Calendar',
                'label' => $calendar ? 'Configurado' : 'Configuración pendiente',
                'status' => $calendar ? 'configured' : 'not_configured',
                'description' => $calendar
                    ? 'Las reservas confirmadas se agendan en el calendario del negocio mediante una cuenta de servicio, sin invitar a clientes.'
                    : 'Falta el ID del calendario o el archivo de credenciales de la cuenta de servicio. Las confirmaciones no crean eventos.',
                'requirements' => ['Cuenta de servicio con la API de Calendar habilitada', 'Calendario compartido con permiso para modificar eventos', 'GOOGLE_CALENDAR_ID y archivo de credenciales'],
            ],
        ]];
    }

    public function settings(): array
    {
        $values = DB::connection(CoreReadValues::connection())->table('settings')
            ->whereIn('key', self::SUPPORT_KEYS)->pluck('value', 'key');
        $support = [
            'phone' => $this->text($values->get(self::SUPPORT_KEYS[0])),
            'templateEn' => $this->text($values->get(self::SUPPORT_KEYS[1])),
            'templateEs' => $this->text($values->get(self::SUPPORT_KEYS[2])),
        ];

        return ['kind' => 'settings', 'support' => $support,
            'configured' => $support['phone'] !== null
                && preg_match('/^\+[1-9][0-9]{7,14}$/D', $support['phone']) === 1
                && $support['templateEn'] !== null && $support['templateEs'] !== null];
    }

    public function unavailable(string $section): array
    {
        [$title, $reason] = match ($section) {
            'loyalty-rules' => ['Reglas de fidelidad', 'El dominio de reglas configurables todavía no está conectado a Core.'],
            'loyalty-ledger' => ['Ledger de puntos', 'Todavía no existe un ledger de puntos conectado; los Trips históricos no generan un saldo estimado.'],
            'loyalty-tiers' => ['Niveles de fidelidad', 'Los niveles y sus criterios aún no están configurados en el dominio Core.'],
            'referrals' => ['Referidos', 'El registro de referidos y sus recompensas todavía no está conectado.'],
            'promotions' => ['Promociones', 'El catálogo y la elegibilidad de promociones todavía no están conectados.'],
            'coupons' => ['Cupones', 'La validación y el registro de canjes todavía no están conectados.'],
            'products' => ['Membresías y paquetes', 'Los productos, derechos y consumos todavía no están conectados a Core.'],
            'campaigns-popups' => ['Popups', 'Las campañas y el límite de impresiones todavía no están conectados.'],
            'campaigns-inbox' => ['App inbox', 'Los mensajes de la aplicación y su entrega todavía no están conectados.'],
            'audit-logs' => ['Auditoría', 'Este dashboard aún no dispone de un registro de auditoría conectado.'],
            default => ['Módulo no disponible', 'Esta sección todavía no tiene una fuente de datos conectada.'],
        };

        return ['kind' => 'unavailable', 'title' => $title, 'reason' => $reason];
    }

    private function text(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }
}
