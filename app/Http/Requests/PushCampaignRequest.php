<?php

namespace App\Http\Requests;

use App\Services\Push\FcmSender;
use App\Services\Push\PushAudience;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class PushCampaignRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('dashboard')?->role === 'admin';
    }

    public function rules(): array
    {
        $audience = [
            'audience' => ['required', 'array'],
            'audience.type' => ['required', 'string', Rule::in(PushAudience::TYPES)],
            'audience.days' => ['nullable', 'required_if:audience.type,inactive', 'integer', 'between:1,730'],
            'audience.customer_ids' => ['nullable', 'required_if:audience.type,specific', 'array', 'min:1', 'max:'.PushAudience::MAX_CUSTOMERS],
            'audience.customer_ids.*' => ['string', 'regex:/^[1-9][0-9]{0,19}$/D'],
            'audience.language' => ['nullable', 'string', 'in:en,es'],
            'audience.platform' => ['nullable', 'string', 'in:ios,android'],
        ];
        if ($this->routeIs('dashboard.push.audience')) {
            return $audience;
        }

        return $audience + [
            'title' => ['required', 'string', 'max:65'],
            'body' => ['required', 'string', 'max:240'],
            'destination_screen' => ['required', 'string', Rule::in([...FcmSender::SCREENS, ...FcmSender::DETAIL_SCREENS])],
            'destination_resource_id' => ['nullable', Rule::requiredIf(in_array($this->input('destination_screen'), FcmSender::DETAIL_SCREENS, true)),
                'string', 'max:128', 'regex:/^[^\r\n]+$/D'],
            'confirmed' => ['accepted'],
        ];
    }

    public function attributes(): array
    {
        return ['title' => 'título', 'body' => 'mensaje', 'destination_screen' => 'destino',
            'destination_resource_id' => 'identificador del destino', 'audience.days' => 'días sin viaje',
            'audience.customer_ids' => 'clientes seleccionados', 'audience.type' => 'audiencia',
            'audience.language' => 'idioma', 'audience.platform' => 'plataforma', 'confirmed' => 'confirmación'];
    }

    public function messages(): array
    {
        return [
            'required' => 'Completa :attribute.', 'required_if' => 'Completa :attribute.', 'in' => 'Elige un valor válido para :attribute.',
            'title.max' => 'El título admite hasta :max caracteres.', 'body.max' => 'El mensaje admite hasta :max caracteres.',
            'audience.days.between' => 'Indica entre :min y :max días.', 'audience.customer_ids.min' => 'Selecciona al menos un cliente.',
            'audience.customer_ids.max' => 'Selecciona hasta :max clientes.', 'confirmed.accepted' => 'Confirma el envío antes de continuar.',
        ];
    }

    /** @return array{type: string, days: int|null, customer_ids: list<string>|null, language: string|null, platform: string|null} */
    public function audience(): array
    {
        $audience = $this->validated('audience');

        return [
            'type' => $audience['type'],
            'days' => $audience['type'] === 'inactive' ? (int) $audience['days'] : null,
            'customer_ids' => $audience['type'] === 'specific' ? array_values(array_unique($audience['customer_ids'])) : null,
            'language' => $audience['language'] ?? null,
            'platform' => $audience['platform'] ?? null,
        ];
    }

    public function resourceId(): ?string
    {
        return in_array($this->validated('destination_screen'), FcmSender::DETAIL_SCREENS, true)
            ? $this->validated('destination_resource_id') : null;
    }
}
