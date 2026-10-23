<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class QuoteManualTripRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('dashboard')?->role === 'admin';
    }

    public function rules(): array
    {
        return [
            'amount_minor' => ['required', 'integer', 'min:1', 'max:9999999999'],
            'currency' => ['required', 'in:USD'],
        ];
    }
}
