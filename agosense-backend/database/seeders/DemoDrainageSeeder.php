<?php

namespace Database\Seeders;

use App\Models\DailySensorSummary;
use App\Models\FieldReport;
use App\Models\SensorReading;
use App\Models\Station;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;

class DemoDrainageSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed sample drainage station, telemetry history, and field reports.
     */
    public function run(): void
    {
        $this->call(DatabaseSeeder::class);

        $admin = User::where('email', 'admin@agosense.com')->first();
        $viewer = User::where('email', 'viewer@agosense.com')->first();

        $station = Station::firstOrCreate(
            ['station_code' => 'CAL-DRN-01'],
            [
                'location_name' => 'Prinza Drainage Channel',
                'latitude' => 14.1417,
                'longitude' => 121.3167,
                'status' => 'active',
                'warning_threshold_cm' => 15.0,
            ]
        );

        $now = now();

        $samples = [
            ['water_level_cm' => 4.2,  'flow_rate' => 3.1, 'battery_voltage' => 3.95, 'hours' => 96],
            ['water_level_cm' => 9.8,  'flow_rate' => 0.6, 'battery_voltage' => 3.91, 'hours' => 72],
            ['water_level_cm' => 18.5, 'flow_rate' => 0.2, 'battery_voltage' => 3.88, 'hours' => 48],
            ['water_level_cm' => null, 'flow_rate' => 1.4, 'battery_voltage' => 3.86, 'hours' => 24],
        ];

        foreach ($samples as $sample) {
            $recordedAt = $now->copy()->subHours($sample['hours']);

            SensorReading::create([
                'station_id' => $station->id,
                'water_level_cm' => $sample['water_level_cm'],
                'flow_rate' => $sample['flow_rate'],
                'battery_voltage' => $sample['battery_voltage'],
                'recorded_at' => $recordedAt,
            ]);

            DailySensorSummary::updateOrCreate(
                [
                    'station_id' => $station->id,
                    'bucket_start' => $recordedAt->copy()->startOfDay(),
                ],
                [
                    'water_min_cm' => $sample['water_level_cm'],
                    'water_max_cm' => $sample['water_level_cm'],
                ]
            );
        }

        if ($admin && $viewer) {
            $reports = [
                [
                    'user_id' => $viewer->id,
                    'subject' => 'Debris near culvert grate',
                    'message' => 'Leaves and plastic wrappers partially covering the inlet.',
                    'status' => 'pending',
                ],
                [
                    'user_id' => $admin->id,
                    'subject' => 'Elevated water with low flow',
                    'message' => 'Standing water noticed after overnight shower.',
                    'status' => 'reviewed',
                ],
                [
                    'user_id' => $viewer->id,
                    'subject' => 'Ultrasonic echo timeout check',
                    'message' => 'Probe returned null water level while flow stayed active.',
                    'status' => 'resolved',
                ],
                [
                    'user_id' => $admin->id,
                    'subject' => 'Routine post-clearing check',
                    'message' => 'Channel cleared after manual desludging.',
                    'status' => 'resolved',
                ],
            ];

            foreach ($reports as $report) {
                FieldReport::firstOrCreate(
                    [
                        'station_id' => $station->id,
                        'subject' => $report['subject'],
                    ],
                    $report
                );
            }
        }

        Artisan::call('sensors:aggregate', ['--scope' => 'daily']);
    }
}