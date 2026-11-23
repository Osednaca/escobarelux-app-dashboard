<?php

namespace App\Mobile\Trips;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

final class ManualTripRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = [
            'service_type' => 'required|in:point_to_point,hourly,airport,round_trip',
            'scheduled_at' => ['required', 'date', 'regex:/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d+)?Z$/D'],
            'timezone' => 'required|in:America/Los_Angeles',
            'vehicle_option_id' => 'required|string|min:1|max:128',
            'passenger_count' => 'required|integer|min:1|max:100',
            'carry_on_luggage' => 'required|integer|min:0|max:100',
            'checked_luggage' => 'required|integer|min:0|max:100',
            'service_hours' => 'required_if:service_type,hourly|prohibited_unless:service_type,hourly|integer|min:1|max:24',
            'flight_number' => 'sometimes|nullable|string|max:32',
            'notes' => 'sometimes|nullable|string|max:2000',
            'pickup' => 'required|array:address,latitude,longitude,place_id',
            'dropoff' => 'present|nullable|required_unless:service_type,hourly|array:address,latitude,longitude,place_id',
            'stops' => 'sometimes|array|max:20',
            'stops.*' => 'array:address,latitude,longitude,place_id',
            'quote_id' => 'required_if:service_type,round_trip|string|min:1|max:128',
            'return_leg' => 'required_if:service_type,round_trip|prohibited_unless:service_type,round_trip|array:pickup,dropoff,scheduled_at',
        ];
        $locations = ['pickup', 'dropoff', 'stops.*'];
        if ($this->input('service_type') === 'round_trip') {
            $rules['return_leg.scheduled_at'] = ['required', 'date', 'after:scheduled_at', 'regex:/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d+)?Z$/D'];
            foreach (['pickup', 'dropoff'] as $field) {
                $path = 'return_leg.'.$field;
                $rules[$path] = 'required|array:address,latitude,longitude,place_id';
                $locations[] = $path;
            }
        }
        foreach ($locations as $path) {
            if ($path === 'dropoff' && $this->input('dropoff') === null) {
                continue;
            }
            $rules[$path.'.address'] = 'required|string|min:1|max:500';
            $rules[$path.'.latitude'] = 'present|nullable|numeric|between:-90,90';
            $rules[$path.'.longitude'] = 'present|nullable|numeric|between:-180,180';
            $rules[$path.'.place_id'] = 'present|nullable|string|max:255';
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
            foreach (['passenger_count', 'carry_on_luggage', 'checked_luggage', 'service_hours'] as $field) {
                if ($this->exists($field) && ! is_int($this->input($field))) {
                    $validator->errors()->add($field, 'Supply an integer.');
                }
            }
            $locations = [$this->input('pickup'), $this->input('dropoff')];
            if (is_array($this->input('return_leg'))) {
                $locations[] = $this->input('return_leg.pickup');
                $locations[] = $this->input('return_leg.dropoff');
            }
            foreach (is_array($this->input('stops')) ? $this->input('stops') : [] as $stop) {
                $locations[] = $stop;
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
        });
    }
}
