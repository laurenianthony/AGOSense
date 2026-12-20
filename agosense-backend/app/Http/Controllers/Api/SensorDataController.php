<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Station;
use App\Models\SensorReading;
use Illuminate\Http\Request;

class SensorDataController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'station_code' => 'required|exists:stations,station_code',
            'water_level_cm' => 'nullable|numeric|min:0',
            'flow_rate_lpm' => 'sometimes|nullable|numeric|min:0',
            'flow_rate' => 'sometimes|nullable|numeric|min:0',
            'battery_voltage' => 'nullable|numeric|min:0',
        ]);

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
