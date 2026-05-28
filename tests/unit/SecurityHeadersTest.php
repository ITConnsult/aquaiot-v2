<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../lib/SecurityHeaders.php';

final class SecurityHeadersTest extends TestCase
{
    public function testCspReportOnlyIsEnabledByEnvFlag(): void
    {
        $_ENV['CSP_REPORT_ONLY'] = '1';
        $this->assertTrue(aquaiot_csp_report_only_enabled());
    }

    public function testCspSkipsApiScriptPath(): void
    {
        $_SERVER['SCRIPT_FILENAME'] = '/var/www/public_html/aquaiot-v2/api/index.php';
        $this->assertTrue(aquaiot_csp_skip_for_current_script());
    }

    public function testCspHeaderContainsExpectedOrigins(): void
    {
        $value = aquaiot_csp_report_only_value();
        $this->assertStringContainsString("default-src 'self'", $value);
        $this->assertStringContainsString('https://cdn.jsdelivr.net', $value);
        $this->assertStringContainsString('https://fonts.googleapis.com', $value);
    }
}
