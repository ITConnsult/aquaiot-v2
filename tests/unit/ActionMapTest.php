<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class ActionMapTest extends TestCase
{
    /** @var array<string,string>|null */
    private static ?array $map = null;

    /** @return array<string,string> */
    private static function map(): array
    {
        if (self::$map === null) {
            $m = require __DIR__ . '/../../api/action_map.php';
            self::$map = is_array($m) ? $m : [];
        }

        return self::$map;
    }

    public function testActionMapHasExpectedSize(): void
    {
        $this->assertCount(204, self::map());
    }

    public function testCriticalRoutesResolveExpectedModule(): void
    {
        $map = self::map();
        $this->assertSame('auth', $map['login'] ?? null);
        $this->assertSame('admin_sistemas', $map['admin_mqtt_ingest_health'] ?? null);
        $this->assertSame('orcamento', $map['orc_orcamento_salvar'] ?? null);
        $this->assertSame('financeiro', $map['fin_dashboard'] ?? null);
        $this->assertSame('rede', $map['rede_wan'] ?? null);
    }
}
