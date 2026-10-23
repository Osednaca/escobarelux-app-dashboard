<?php

namespace App\Mobile\Trips;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

final class TripWriteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = 'string|min:1|max:128';

        return match ($this->operation()) {
            'quotes' => [
                'service_type' => 'required|in:point_to_point,hourly,airport',
                'scheduled_at' => ['required', 'date', 'after:now', 'regex:/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d+)?Z$/D'],
                'timezone' => 'required|in:America/Los_Angeles',
                'pickup' => 'required|array:address,latitude,longitude,place_id',
                'dropoff' => 'present|nullable|required_unless:service_type,hourly|array:address,latitude,longitude,place_id',
                'stops' => 'sometimes|array',
                'stops.*' => 'array:address,latitude,longitude,place_id',
                'vehicle_option_id' => 'required|'.$id,
                'passenger_count' => 'required|integer|min:1|max:100',
                'carry_on_luggage' => 'required|integer|min:0|max:100',
                'checked_luggage' => 'required|integer|min:0|max:100',
                'service_hours' => 'required_if:service_type,hourly|integer|min:1|max:24',
                'flight_number' => 'sometimes|nullable|string|max:32',
                'coupon_code' => 'sometimes|string|max:64',
                'points_to_redeem' => 'sometimes|integer|min:0',
                'membership_id' => 'sometimes|'.$id,
                'package_id' => 'sometimes|'.$id,
            ],
            'coupons/validate' => ['code' => 'required|string|max:64', 'quote_id' => 'required|'.$id],
            'payments/preparations' => [
                'purpose' => 'required|in:trip,product_purchase',
                'quote_id' => 'required_if:purpose,trip|prohibited_unless:purpose,trip|'.$id,
                'product_price_id' => 'required_if:purpose,product_purchase|prohibited_unless:purpose,product_purchase|'.$id,
            ],
            'trips' => ['quote_id' => 'required|'.$id, 'payment_preparation_id' => 'sometimes|'.$id,
                'notes' => 'sometimes|nullable|string|max:2000'],
            'product-purchases' => ['product_price_id' => 'required|'.$id, 'payment_preparation_id' => 'required|'.$id],
            default => ['reason' => 'present|nullable|string|max:500'],
        };
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            foreach (array_diff(array_keys($this->all()), array_keys($this->rules())) as $field) {
                $validator->errors()->add($field, 'This field is not accepted.');
            }
            if (! in_array($this->operation(), ['quotes', 'coupons/validate'], true)) {
                $key = $this->header('Idempotency-Key');
                if (! is_string($key) || strlen($key) < 16 || strlen($key) > 128) {
                    $validator->errors()->add('Idempotency-Key', 'Supply a valid idempotency key.');
                }
            }
            if ($this->operation() === 'quotes') {
                foreach (['passenger_count', 'carry_on_luggage', 'checked_luggage', 'service_hours', 'points_to_redeem'] as $field) {
                    if ($this->exists($field) && ! is_int($this->input($field))) {
                        $validator->errors()->add($field, 'Supply an integer.');
                    }
                }
                $locations = ['pickup' => $this->input('pickup'), 'dropoff' => $this->input('dropoff')];
                foreach (is_array($this->input('stops')) ? $this->input('stops') : [] as $index => $stop) {
                    $locations['stops.'.$index] = $stop;
                }
                foreach ($locations as $field => $location) {
                    if ($location === null && $field === 'dropoff') {
                        continue;
                    }
                    $valid = is_array($location) && isset($location['address']) && is_string($location['address'])
                        && array_key_exists('latitude', $location) && array_key_exists('longitude', $location)
                        && array_key_exists('place_id', $location);
                    if ($valid) {
                        $lat = $location['latitude'];
                        $lng = $location['longitude'];
                        $valid = ($lat === null && $lng === null) ||
                            (is_numeric($lat) && is_numeric($lng) && ! is_string($lat) && ! is_string($lng)
                                && $lat >= -90 && $lat <= 90 && $lng >= -180 && $lng <= 180);
                        $valid = $valid && ($location['place_id'] === null || is_string($location['place_id']));
                    }
                    if (! $valid) {
                        $validator->errors()->add($field, 'Supply a valid location with paired coordinates.');
                    }
                }
            }
        });
    }

    private function operation(): string
    {
        return preg_replace('#^api/v1/#', '', $this->route()->uri());
    }
}
