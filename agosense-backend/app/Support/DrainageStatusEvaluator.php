<?php

namespace App\Support;

final class DrainageStatusEvaluator
{
    /**
     * Classify drainage readings using the station warning threshold and flow.
     */
    public static function evaluate(mixed $waterLevelCm, mixed $flowRateLpm, mixed $warningThresholdCm = 5, bool $isOnline = true): array
    {
        if (!$isOnline) {
            return [
                'code' => 'awaiting_data',
                'label' => 'Awaiting data',
                'status_code' => 'awaiting_data',
                'status_label' => 'Awaiting data',
                'blockage_status' => 'Awaiting data',
                'blockage_detected' => false,
                'severity' => 'offline',
                'badge' => 'OFFLINE',
                'flow_rate_lpm' => null,
                'description' => 'Awaiting live sensor data.',
            ];
        }

        if ($waterLevelCm === null || $waterLevelCm === '' || !is_numeric($waterLevelCm)) {
            return [
                'code' => 'sensor_error',
                'label' => 'SENSOR ERROR / CHECK PROBE',
                'status_code' => 'sensor_error',
                'status_label' => 'SENSOR ERROR / CHECK PROBE',
                'blockage_status' => 'SENSOR ERROR / CHECK PROBE',
                'blockage_detected' => false,
                'severity' => 'offline',
                'badge' => 'SENSOR ERROR',
                'flow_rate_lpm' => null,
                'description' => 'Sensor error — water level reading is invalid or in the ultrasonic blind zone.',
            ];
        }

        $waterLevelCm = (float) $waterLevelCm;
        if (!is_finite($waterLevelCm)) {
            return [
                'code' => 'sensor_error',
                'label' => 'SENSOR ERROR / CHECK PROBE',
                'status_code' => 'sensor_error',
                'status_label' => 'SENSOR ERROR / CHECK PROBE',
                'blockage_status' => 'SENSOR ERROR / CHECK PROBE',
                'blockage_detected' => false,
                'severity' => 'offline',
                'badge' => 'SENSOR ERROR',
                'flow_rate_lpm' => null,
                'description' => 'Sensor error — water level reading is invalid or in the ultrasonic blind zone.',
            ];
        }

        $flowRateLpm = $flowRateLpm === null || $flowRateLpm === '' || !is_numeric($flowRateLpm)
            ? null
            : (float) $flowRateLpm;
        if ($flowRateLpm !== null && !is_finite($flowRateLpm)) {
            $flowRateLpm = null;
        }

        $warningThresholdCm = $warningThresholdCm === null || !is_numeric($warningThresholdCm)
            ? 5.0
            : (float) $warningThresholdCm;
        if (!is_finite($warningThresholdCm)) {
            $warningThresholdCm = 5.0;
        }

        $lowFlow = ($flowRateLpm ?? 0) < 1.0;
        $highWater = $waterLevelCm >= $warningThresholdCm;

        if (!$highWater) {
            $activeFlow = ($flowRateLpm ?? 0) >= 1.0;
            return [
                'code' => $activeFlow ? 'normal_active' : 'normal_resting',
                'label' => 'NORMAL / CLEAR',
                'status_code' => $activeFlow ? 'normal_active' : 'normal_resting',
                'status_label' => 'NORMAL / CLEAR',
                'blockage_status' => 'NORMAL / CLEAR',
                'blockage_detected' => false,
                'severity' => 'safe',
                'badge' => 'CLEAR',
                'flow_rate_lpm' => $flowRateLpm,
                'description' => $activeFlow
                    ? 'Normal runoff — low water level with active flow.'
                    : 'Dry / resting state — no significant water or flow detected.',
            ];
        }

        if (!$lowFlow) {
            return [
                'code' => 'high_flow',
                'label' => 'HIGH FLOW',
                'status_code' => 'high_flow',
                'status_label' => 'HIGH FLOW',
                'blockage_status' => 'HIGH FLOW',
                'blockage_detected' => false,
                'severity' => 'safe',
                'badge' => 'HIGH FLOW',
                'flow_rate_lpm' => $flowRateLpm,
                'description' => 'High water with active flow (≥ 1.0 L/min) — heavy rain runoff, no blockage detected.',
            ];
        }

        return [
            'code' => 'blockage_detected',
            'label' => 'WARNING / BLOCKED',
            'status_code' => 'blockage_detected',
            'status_label' => 'WARNING / BLOCKED',
            'blockage_status' => 'WARNING / BLOCKED',
            'blockage_detected' => true,
            'severity' => 'critical',
            'badge' => 'CRITICAL',
            'flow_rate_lpm' => $flowRateLpm,
            'description' => 'Blockage detected — high water level with stagnant/low flow (< 1.0 L/min).',
        ];
    }
}