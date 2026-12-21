<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreStationRequest;
use App\Http\Requests\UpdateStationThresholdRequest;
use App\Models\Station;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StationManagementController extends Controller
{
    public function index(): JsonResponse
    {
        $stations = Station::with(['sensorReadings' => fn ($query) => $query->latest('recorded_at')->limit(1)])
            ->orderBy('station_code')
            ->orderBy('id')
            ->get();

        return response()->json(['status' => 'success', 'stations' => $stations]);
    }

    public function destroy(Station $station): JsonResponse
    {
        $stationCode = $station->station_code;
        DB::transaction(function () use ($station) {
            $station->fieldReports()->delete();
            // Sensor readings and alerts are removed by their station foreign keys.
            $station->delete();
        });

        return response()->json(['message' => "Station {$stationCode} and its readings, alerts, and linked field reports were deleted."]);
    }

    public function store(StoreStationRequest $request): JsonResponse
    {
        $station = Station::create($request->validated());

        return response()->json([
            'message' => 'Station added successfully.',
            'station' => $station->load(['sensorReadings' => fn ($query) => $query->latest('recorded_at')->limit(1)]),
        ], 201);
    }

    public function update(StoreStationRequest $request, Station $station): JsonResponse
    {
        $station->update($request->validated());

        return response()->json([
            'message' => 'Station updated successfully.',
            'station' => $station->fresh()->load(['sensorReadings' => fn ($query) => $query->latest('recorded_at')->limit(1)]),
        ]);
    }

    public function updateThreshold(UpdateStationThresholdRequest $request, Station $station): JsonResponse
    {
        $validated = $request->validated();

        $station->update(['warning_threshold_cm' => $validated['warning_threshold_cm']]);

        return response()->json([
            'message' => "Alert threshold for {$station->station_code} was updated.",
            'station' => $station->fresh(),
        ]);
    }

}
