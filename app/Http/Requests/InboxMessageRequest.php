<?php

namespace App\Http\Requests;

use App\Services\Inbox\InboxAudience;
use App\Services\Push\FcmSender;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class InboxMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('dashboard')?->role === 'admin';
    }

    public function rules(): array
    {
        $audience = [
            'audience' => ['required', 'array:type,days,customer_ids,language'],
            'audience.type' => ['required', Rule::in(InboxAudience::TYPES)],
            'audience.days' => ['nullable', 'required_if:audience.type,inactive', 'integer', 'between:1,730'],
            'audience.customer_ids' => ['nullable', 'required_if:audience.type,specific', 'array', 'min:1', 'max:'.InboxAudience::MAX_SELECTED],
            'audience.customer_ids.*' => ['string', 'regex:/^[1-9][0-9]{0,19}$/D'],
            'audience.language' => ['nullable', 'in:en,es'],
        ];
        if ($this->routeIs('dashboard.inbox.audience')) {
            return $audience;
        }

        return $audience + [
            'idempotency_key' => ['required', 'uuid'],
            'title' => ['required', 'string', 'max:120'],
            'body' => ['required', 'string', 'max:4000'],
            'image_url' => ['nullable', 'url:https', 'max:2048'],
            'cta_label' => ['nullable', 'required_with:destination_screen', 'string', 'max:60'],
            'destination_screen' => ['nullable', 'required_with:cta_label', Rule::in([...FcmSender::SCREENS, ...FcmSender::DETAIL_SCREENS])],
            'destination_resource_id' => ['nullable', Rule::requiredIf(in_array($this->input('destination_screen'), FcmSender::DETAIL_SCREENS, true)),
                'string', 'max:128', 'regex:/^[^\r\n]+$/D'],
            'expires_at' => ['nullable', 'date', 'regex:/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d+)?Z$/D', 'after:now', 'before:2038-01-19T03:14:07Z'],
            'confirmed' => ['accepted'],
        ];
    }

    public function audience(): array
    {
        $values = $this->validated('audience');
        $ids = array_values(array_unique($values['customer_ids'] ?? []));
        sort($ids, SORT_STRING);

        return ['type' => $values['type'], 'days' => $values['type'] === 'inactive' ? (int) $values['days'] : null,
            'customer_ids' => $values['type'] === 'specific' ? $ids : null, 'language' => $values['language'] ?? null];
    }

    /** Canonical content from validated form fields, not Request::json(). */
    public function content(): array
    {
        $screen = $this->validated('destination_screen');

        return ['title' => $this->validated('title'), 'body' => $this->validated('body'),
            'image_url' => $this->validated('image_url'), 'cta_label' => $this->validated('cta_label'),
            'deep_link' => $screen === null ? null : ['version' => 1, 'screen' => $screen,
                'resource_id' => in_array($screen, FcmSender::DETAIL_SCREENS, true) ? $this->validated('destination_resource_id') : null],
            'expires_at' => $this->validated('expires_at') === null ? null : CarbonImmutable::parse($this->validated('expires_at'))->utc()->format('Y-m-d\TH:i:s\Z')];
    }

    public function messages(): array
    {
        return ['required' => 'Completa :attribute.', 'required_with' => 'Completa :attribute.',
            'required_if' => 'Completa :attribute.', 'in' => 'Elige un valor válido para :attribute.',
            'max.string' => ':Attribute admite hasta :max caracteres.',
            'confirmed.accepted' => 'Confirma la publicación antes de continuar.',
            'expires_at.after' => 'La caducidad debe ser una fecha futura.',
            'image_url.url' => 'La imagen debe usar una URL HTTPS válida.'];
    }

    public function attributes(): array
    {
        return ['title' => 'título', 'body' => 'mensaje', 'cta_label' => 'texto del botón', 'image_url' => 'imagen',
            'destination_screen' => 'destino', 'destination_resource_id' => 'identificador del destino',
            'audience.days' => 'días sin viaje', 'audience.customer_ids' => 'clientes seleccionados',
            'audience.type' => 'audiencia', 'audience.language' => 'idioma', 'expires_at' => 'caducidad'];
    }
}
