<?php

namespace App\Mobile\Pricing;

use App\Pricing\Quotes\PricingReadiness;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

final class QuoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $timestamp = ['required', 'date', 'after:now', 'regex:/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d+)?Z$/D'];
        $rules = [
            'service_type' => 'required|in:point_to_point,hourly,airport,round_trip',
            'scheduled_at' => $timestamp, 'timezone' => 'required|in:America/Los_Angeles',
            'vehicle_option_id' => 'required|string|min:1|max:128',
            'passenger_count' => 'required|integer|min:1|max:100',
            'carry_on_luggage' => 'required|integer|min:0|max:100',
            'checked_luggage' => 'required|integer|min:0|max:100',
            'service_hours' => 'required_if:service_type,hourly|prohibited_unless:service_type,hourly|integer|min:1|max:24',
            'pickup' => 'required|array:address,latitude,longitude,place_id',
            'dropoff' => 'present|nullable|required_unless:service_type,hourly|array:address,latitude,longitude,place_id',
            'return_leg' => 'required_if:service_type,round_trip|prohibited_unless:service_type,round_trip|array:pickup,dropoff,scheduled_at',
            'stops' => 'sometimes|array|max:20', 'flight_number' => 'sometimes|nullable|string|max:32',
            'coupon_code' => 'sometimes|string|max:64', 'points_to_redeem' => 'sometimes|integer|min:0',
            'membership_id' => 'sometimes|string|max:128', 'package_id' => 'sometimes|string|max:128',
        ];
        $locations = ['pickup', 'dropoff'];
        if ($this->input('service_type') === 'round_trip') {
            $rules['return_leg.scheduled_at'] = [...$timestamp, 'after:scheduled_at'];
            foreach (['pickup', 'dropoff'] as $field) {
                $rules['return_leg.'.$field] = 'required|array:address,latitude,longitude,place_id';
                $locations[] = 'return_leg.'.$field;
            }
        }
        foreach ($locations as $field) {
            if ($field === 'dropoff' && $this->input('dropoff') === null) {
                continue;
            }
            $rules[$field.'.address'] = 'required|string|min:1|max:500';
            $rules[$field.'.latitude'] = 'present|nullable|numeric|between:-90,90';
            $rules[$field.'.longitude'] = 'present|nullable|numeric|between:-180,180';
            $rules[$field.'.place_id'] = 'present|nullable|string|min:1|max:255';
        }

        return $rules;
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $allowed = array_filter(array_keys($this->rules()), fn ($field) => ! str_contains($field, '.'));
            foreach (array_diff(array_keys($this->all()), $allowed) as $field) {
                $validator->errors()->add($field, 'This field is not accepted.');
            }
            foreach (['passenger_count', 'carry_on_luggage', 'checked_luggage', 'service_hours', 'points_to_redeem'] as $field) {
                if ($this->exists($field) && ! is_int($this->input($field))) {
                    $validator->errors()->add($field, 'Supply an integer.');
                }
            }
            $locations = [$this->input('pickup'), $this->input('dropoff')];
            if (is_array($this->input('return_leg'))) {
                $locations[] = $this->input('return_leg.pickup');
                $locations[] = $this->input('return_leg.dropoff');
            }
            foreach ($locations as $location) {
                if (! is_array($location)) {
                    continue;
                }
                $lat = $location['latitude'] ?? null;
                $lng = $location['longitude'] ?? null;
                if (($lat === null) !== ($lng === null) || is_string($lat) || is_string($lng)) {
                    $validator->errors()->add('pickup', 'Supply paired numeric coordinates or null.');
                }
                if (is_string($location['address'] ?? null) && trim($location['address']) === '') {
                    $validator->errors()->add('pickup', 'Supply a location address.');
                }
            }
            if (PricingReadiness::installed()) {
                foreach (['coupon_code', 'membership_id', 'package_id'] as $field) {
                    if ($this->exists($field)) {
                        $validator->errors()->add($field, 'This pricing adjustment is not supported.');
                    }
                }
                if ($this->input('points_to_redeem', 0) !== 0 || $this->input('stops', []) !== []) {
                    $validator->errors()->add('stops', 'Stops and points redemption are not supported by this quote.');
                }
                foreach ($locations as $location) {
                    if (is_array($location) && (! is_string($location['place_id'] ?? null) || trim($location['place_id']) === '')) {
                        $validator->errors()->add('pickup', 'Select a place from the address suggestions.');
                    }
                }
            }
            if ($this->hasHeader('Idempotency-Key')) {
                $key = $this->header('Idempotency-Key');
                if (! is_string($key) || strlen($key) < 16 || strlen($key) > 128) {
                    $validator->errors()->add('Idempotency-Key', 'Supply a valid idempotency key.');
                }
            }
        });
    }
}
