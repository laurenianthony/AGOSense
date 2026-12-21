<?php

namespace Tests\Unit;

use App\Support\DrainageStatusEvaluator;
use PHPUnit\Framework\TestCase;

class BlockageCorrelationTest extends TestCase
{
    public function test_dry_resting_state_is_normal_and_clear(): void
    {
        $condition = DrainageStatusEvaluator::evaluate(4.9, 0.0, 5);

        $this->assertSame('normal_resting', $condition['code']);
        $this->assertSame('NORMAL', $condition['water_level_status']);
        $this->assertSame('NORMAL / CLEAR', $condition['status_label']);
        $this->assertSame('CLEAR / SAFE', $condition['blockage_status']);
        $this->assertSame('Dry / resting state — no significant water or flow detected.', $condition['description']);
    }

    public function test_normal_runoff_is_normal_and_not_blocked(): void
    {
        $condition = DrainageStatusEvaluator::evaluate(4.9, 1.0, 5);

        $this->assertSame('normal_active', $condition['code']);
        $this->assertSame('NORMAL', $condition['water_level_status']);
        $this->assertSame('NORMAL / CLEAR', $condition['status_label']);
        $this->assertSame('NO BLOCKAGE', $condition['blockage_status']);
        $this->assertSame('Normal runoff — low water level with active flow.', $condition['description']);
    }

    public function test_overflow_with_active_flow_is_not_blocked(): void
    {
        $condition = DrainageStatusEvaluator::evaluate(5.0, 1.0, 5);

        $this->assertSame('overflow_active', $condition['code']);
        $this->assertSame('OVERFLOW', $condition['water_level_status']);
        $this->assertSame('OVERFLOW', $condition['status_label']);
        $this->assertSame('NO BLOCKAGE', $condition['blockage_status']);
        $this->assertFalse($condition['blockage_detected']);
    }

    public function test_high_water_with_low_flow_is_blockage_detected(): void
    {
        $condition = DrainageStatusEvaluator::evaluate(5.0, 0.0, 5);

        $this->assertSame('blockage_detected', $condition['code']);
        $this->assertSame('OVERFLOW', $condition['water_level_status']);
        $this->assertSame('CRITICAL / BLOCKED', $condition['status_label']);
        $this->assertSame('BLOCKAGE DETECTED', $condition['blockage_status']);
        $this->assertTrue($condition['blockage_detected']);
    }

    public function test_null_water_level_is_sensor_error(): void
    {
        $condition = DrainageStatusEvaluator::evaluate(null, 0.0, 5);

        $this->assertSame('sensor_error', $condition['code']);
        $this->assertSame('SENSOR ERROR / CHECK PROBE', $condition['label']);
        $this->assertFalse($condition['blockage_detected']);
    }
}
