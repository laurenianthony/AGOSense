<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreSensorReadingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'station_code' => ['required', 'exists:stations,station_code'],
            'water_level_cm' => ['nullable', 'numeric', 'min:0'],
            'flow_rate_lpm' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'flow_rate' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'battery_voltage' => ['nullable', 'numeric', 'min:0'],
        ];
    }
}
