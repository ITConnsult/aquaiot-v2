<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../lib/ApiObservability.php';

final class ApiObservabilityTest extends TestCase
{
    public function testLogsHttp5xxRegardlessOfLatency(): void
    {
        $r = aquaiot_api_obs_evaluate(503, 5, 5000, 2000, 20, 20);
        $this->assertTrue($r['should_log']);
        $this->assertSame('http_5xx', $r['reason']);
        $this->assertSame('error', $r['level']);
    }

    public function testLogsWhenLatencyExceedsTotalSlowThreshold(): void
    {
        $r = aquaiot_api_obs_evaluate(200, 8000, 5000, 2000, 20, 1);
        $this->assertTrue($r['should_log']);
        $this->assertSame('latency_ge_total_ms', $r['reason']);
        $this->assertSame('warning', $r['level']);
    }

    public function testSampledActionLatencyWhenRollIsOne(): void
    {
        $r = aquaiot_api_obs_evaluate(200, 3000, 5000, 2000, 20, 1);
        $this->assertTrue($r['should_log']);
        $this->assertSame('latency_action_sampled', $r['reason']);
        $this->assertSame('info', $r['level']);
    }

    public function testSampledActionLatencySkippedWhenRollNotOne(): void
    {
        $r = aquaiot_api_obs_evaluate(200, 3000, 5000, 2000, 20, 5);
        $this->assertFalse($r['should_log']);
    }

    public function testActionSamplingDisabledWhenActionSlowMsZero(): void
    {
        $r = aquaiot_api_obs_evaluate(200, 9000, 15000, 0, 20, 1);
        $this->assertFalse($r['should_log']);
    }

    public function testFastRequestNotLogged(): void
    {
        $r = aquaiot_api_obs_evaluate(200, 50, 5000, 2000, 20, 1);
        $this->assertFalse($r['should_log']);
    }
}
