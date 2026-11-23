<?php

namespace App\Http\Requests;

use App\Pricing\Catalog\CatalogValidation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

final class AdminPricingRequest extends FormRequest
{
    public const RESOURCES = ['service-types' => 'service_types', 'vehicle-rates' => 'rates',
        'distance-pricing' => 'tiers', 'zones' => 'zones', 'zone-pricing' => 'zone_rates'];

    public function authorize(): bool
    {
        return $this->user('dashboard')?->role === 'admin';
    }

    public function rules(): array
    {
        $rules = array_fill_keys(CatalogValidation::FIELDS[$this->resource()], ['sometimes']);
        foreach (['name' => 120, 'category' => 255, 'slug' => 32, 'calculation_type' => 16, 'currency' => 3] as $field => $max) {
            if (array_key_exists($field, $rules)) {
                $rules[$field] = ['sometimes', 'string', 'max:'.$max];
            }
        }
        if (array_key_exists('description', $rules)) {
            $rules['description'] = ['sometimes', 'nullable', 'string', 'max:2000'];
        }

        return $rules;
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            foreach (array_diff(array_keys($this->except('_token')), array_keys($this->rules())) as $field) {
                $validator->errors()->add($field, 'This field is not editable.');
            }
            // Numeric/decimal/range validation belongs to the same catalog boundary
            // used by every writer, including non-HTTP administrative callers.
        });
    }

    public function resource(): string
    {
        return self::RESOURCES[$this->route('resource')];
    }
}
