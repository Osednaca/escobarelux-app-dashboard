<?php

namespace App\Mobile\Engagement;

use Illuminate\Foundation\Http\FormRequest;

class EngagementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // Native API strings are opaque. Web middleware must not trim tokens or
        // turn the contract's permitted empty app_version into JSON null.
        $body = json_decode($this->getContent(), true);
        if (is_array($body) && ! array_is_list($body)) {
            $this->replace($body);
        }
    }

    public function rules(): array
    {
        return match ($this->route()->getName()) {
            'mobile.registerDevice' => [
                'token' => ['required', 'string', 'min:1', 'max:4096'],
                'platform' => ['required', 'in:ios,android'],
                'installation_id' => ['required', 'string', 'min:1', 'max:128'],
                'app_version' => ['present', 'string', 'max:64'],
                'preferred_language' => ['required', 'in:en,es'],
            ],
            'mobile.recordPopupImpression' => ['installation_id' => ['required', 'string', 'min:1', 'max:128']],
            default => [],
        };
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            foreach (array_diff(array_keys($this->all()), array_keys($this->rules())) as $key) {
                $validator->errors()->add($key, 'Unknown field.');
            }
        });
    }
}
