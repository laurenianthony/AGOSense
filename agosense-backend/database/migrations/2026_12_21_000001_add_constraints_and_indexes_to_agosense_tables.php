<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE sensor_readings ADD CONSTRAINT sensor_readings_water_level_nonnegative_check CHECK (water_level_cm IS NULL OR water_level_cm >= 0)');
            DB::statement('ALTER TABLE sensor_readings ADD CONSTRAINT sensor_readings_flow_rate_nonnegative_check CHECK (flow_rate IS NULL OR flow_rate >= 0)');
            DB::statement('ALTER TABLE sensor_readings ADD CONSTRAINT sensor_readings_battery_voltage_nonnegative_check CHECK (battery_voltage IS NULL OR battery_voltage >= 0)');
            DB::statement('ALTER TABLE stations ADD CONSTRAINT stations_warning_threshold_min_check CHECK (warning_threshold_cm >= 1)');
            DB::statement("ALTER TABLE users ADD CONSTRAINT users_role_check CHECK (role IN ('admin', 'viewer'))");
            DB::statement("ALTER TABLE field_reports ADD CONSTRAINT field_reports_status_check CHECK (status IN ('pending', 'reviewed', 'resolved'))");
        }

        Schema::table('alerts', function (Blueprint $table): void {
            $table->index('station_id', 'alerts_station_id_idx');
        });

        Schema::table('field_reports', function (Blueprint $table): void {
            $table->index('user_id', 'field_reports_user_id_idx');
            $table->index('station_id', 'field_reports_station_id_idx');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->index(['role', 'is_approved'], 'users_role_is_approved_idx');
        });
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE sensor_readings DROP CONSTRAINT IF EXISTS sensor_readings_water_level_nonnegative_check');
            DB::statement('ALTER TABLE sensor_readings DROP CONSTRAINT IF EXISTS sensor_readings_flow_rate_nonnegative_check');
            DB::statement('ALTER TABLE sensor_readings DROP CONSTRAINT IF EXISTS sensor_readings_battery_voltage_nonnegative_check');
            DB::statement('ALTER TABLE stations DROP CONSTRAINT IF EXISTS stations_warning_threshold_min_check');
            DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_role_check');
            DB::statement('ALTER TABLE field_reports DROP CONSTRAINT IF EXISTS field_reports_status_check');
        }

        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex('users_role_is_approved_idx');
        });

        Schema::table('field_reports', function (Blueprint $table): void {
            $table->dropIndex('field_reports_user_id_idx');
            $table->dropIndex('field_reports_station_id_idx');
        });

        Schema::table('alerts', function (Blueprint $table): void {
            $table->dropIndex('alerts_station_id_idx');
        });
    }
};
