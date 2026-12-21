<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSensorReadingRequest;
use App\Models\Station;

class SensorDataController extends Controller
{
    public function store(StoreSensorReadingRequest $request)
    {
        $validated = $request->validated();

        $station = Station::where('station_code', $validated['station_code'])->firstOrFail();
        $waterLevelCm = $validated['water_level_cm'];
        $now = now();

        $reading = $station->sensorReadings()->create([
            'water_level_cm' => $waterLevelCm,
            'flow_rate' => $validated['flow_rate_lpm'] ?? $validated['flow_rate'] ?? null,
            'battery_voltage' => $validated['battery_voltage'] ?? null,
            'recorded_at' => $now->utc(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Telemetry logged successfully',
            'data' => $reading
        ], 201);
    }
}
