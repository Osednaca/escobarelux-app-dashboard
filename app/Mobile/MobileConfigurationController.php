<?php

namespace App\Mobile;

use App\Mobile\Trips\ManualTripController;
use App\Pricing\Quotes\PricingReadiness;
use App\Services\Push\FcmSender;
use Illuminate\Support\Facades\Schema;

final class MobileConfigurationController
{
    public function __invoke()
    {
        $ready = false;
        try {
            $schema = Schema::connection(config('core.connection'));
            $ready = $schema->hasTable('mobile_access_tokens') && $schema->hasTable('customers');
        } catch (\Throwable) {
            // Configuration is readable even before additive schema rollout.
        }
        $phone = config('mobile.support_phone');
        $phone = is_string($phone) && preg_match('/^\+[1-9][0-9]{7,14}$/', $phone) ? $phone : null;
        $flags = array_fill_keys(['email_password_auth', 'phone_auth', 'google_sign_in', 'apple_sign_in', 'quotes', 'reservations', 'payments', 'saved_payment_methods', 'apple_pay', 'google_pay', 'loyalty', 'referrals', 'promotions', 'coupons', 'memberships', 'packages', 'push_notifications', 'campaign_popups', 'support_whatsapp'], false);
        $flags['email_password_auth'] = $ready;
        $flags['manual_reservation_requests'] = $ready && ManualTripController::ready();
        $flags['quotes'] = $ready && PricingReadiness::enabled();
        if ($ready) {
            $flags['promotions'] = $schema->hasTable('mobile_promotions');
            $flags['campaign_popups'] = $schema->hasTable('mobile_popups') && $schema->hasTable('mobile_popup_impressions');
            $flags['push_notifications'] = $schema->hasTable('mobile_devices') && app(FcmSender::class)->appEnabled();
        }
        $flags['support_whatsapp'] = $phone !== null;
        $flags['ai_assistant'] = AssistantController::webhookUrl() !== null;

        return MobileResponse::data(['contract_version' => $flags['quotes'] ? '1.2.0' : ($flags['manual_reservation_requests'] ? '1.1.0' : '1.0.0'), 'timezone' => 'America/Los_Angeles', 'supported_languages' => ['en', 'es'], 'supported_currencies' => config('mobile.currencies'), 'capabilities' => $flags, 'support' => ['phone' => $phone, 'templates' => ['en' => 'Hello Escobare Lux, I need assistance. Reference: {trip_reference}', 'es' => 'Hola Escobare Lux, necesito ayuda. Referencia: {trip_reference}']], 'polling' => ['default_retry_after_seconds' => 3, 'maximum_retry_after_seconds' => 30]]);
    }
}
