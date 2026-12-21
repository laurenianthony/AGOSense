<?php

namespace App\Http\Requests;

use App\Models\Station;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $station = $this->route('station');
        $stationId = $station instanceof Station ? $station->id : $station;
        $required = $station ? 'sometimes' : 'required';

        return [
            'station_code' => [$required, 'string', 'max:32', Rule::unique('stations', 'station_code')->ignore($stationId)],
            'location_name' => [$required, 'string', 'max:255'],
            'latitude' => [$required, 'numeric', 'between:-90,90'],
            'longitude' => [$required, 'numeric', 'between:-180,180'],
            'status' => [$required, Rule::in(['active', 'maintenance', 'offline'])],
            'warning_threshold_cm' => [$required, 'numeric', 'min:1', 'max:10000'],
        ];
    }
}
