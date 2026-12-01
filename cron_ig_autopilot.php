#!/usr/bin/env php
<?php
/**
 * AquaIOT — Cron: piloto automático do Instagram.
 * Prepara os posts dos próximos horários (24h antes), conclui os Reels gerados pelo Google
 * e envia o relatório de assuntos (dia 1). A publicação em si é do cron_ig_publish.
 * Crontab: a cada 10 minutos, com flock (ver crontab do usuário itconn13).
 */
declare(strict_types=1);

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    exit;
}

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/lib/Instagram/IgAutopilot.php';

$log = static function (string $msg): void {
    echo '[' . date('Y-m-d H:i:s') . '] ' . $msg . PHP_EOL;
};

try {
    IgAutopilot::tick($log);
} catch (Throwable $e) {
    $log('ERRO: ' . $e->getMessage());
    exit(1);
}
