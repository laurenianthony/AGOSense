<?php

namespace Tests\Feature;

use App\Models\Station;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SensorTelemetryTest extends TestCase
{
    use RefreshDatabase;

    private function station(): Station
    {
        return Station::create([
            'station_code' => 'CAL-DRN-01',
            'location_name' => 'Test Drainage Station',
            'latitude' => 14.1,
            'longitude' => 121.1,
            'status' => 'active',
            'warning_threshold_cm' => 5,
        ]);
    }

    public function test_valid_telemetry_upload_returns_created(): void
    {
        $station = $this->station();

        $this->postJson('/api/v1/sensor-readings', [
            'station_code' => 'CAL-DRN-01',
            'water_level_cm' => 4.9,
            'flow_rate_lpm' => 1.0,
            'battery_voltage' => 12.5,
        ])->assertCreated()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('sensor_readings', [
            'station_id' => $station->id,
            'water_level_cm' => 4.9,
            'flow_rate' => 1.0,
            'battery_voltage' => 12.5,
        ]);
    }

    public function test_null_blind_zone_water_level_is_accepted(): void
    {
        $station = $this->station();

        $this->postJson('/api/v1/sensor-readings', [
            'station_code' => 'CAL-DRN-01',
            'water_level_cm' => null,
            'flow_rate_lpm' => 0.0,
        ])->assertCreated();

        $this->assertDatabaseHas('sensor_readings', [
            'station_id' => $station->id,
            'water_level_cm' => null,
            'flow_rate' => 0.0,
        ]);
    }

    public function test_invalid_station_code_is_rejected(): void
    {
        $this->postJson('/api/v1/sensor-readings', [
            'station_code' => 'UNKNOWN',
            'water_level_cm' => 0.0,
        ])->assertUnprocessable();
    }

    public function test_flow_rate_and_flow_rate_lpm_aliases_are_accepted(): void
    {
        $this->station();

        $this->postJson('/api/v1/sensor-readings', [
            'station_code' => 'CAL-DRN-01',
            'water_level_cm' => 0.0,
            'flow_rate' => 0.2,
        ])->assertCreated();

        $this->postJson('/api/v1/sensor-readings', [
            'station_code' => 'CAL-DRN-01',
            'water_level_cm' => 0.0,
            'flow_rate_lpm' => 1.2,
        ])->assertCreated();

        $this->assertDatabaseHas('sensor_readings', ['flow_rate' => 0.2]);
        $this->assertDatabaseHas('sensor_readings', ['flow_rate' => 1.2]);
    }

    public function test_negative_telemetry_values_are_rejected(): void
    {
        $this->station();

        $this->postJson('/api/v1/sensor-readings', [
            'station_code' => 'CAL-DRN-01',
            'water_level_cm' => -1,
        ])->assertUnprocessable();

        $this->postJson('/api/v1/sensor-readings', [
            'station_code' => 'CAL-DRN-01',
            'water_level_cm' => 0,
            'flow_rate_lpm' => -1,
        ])->assertUnprocessable();
    }
}