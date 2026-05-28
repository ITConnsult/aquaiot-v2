#!/usr/bin/env php
<?php
/**
 * AquaIOT — Cron: sincronizar insights (alcance, views, saves) dos posts publicados
 * Exemplo crontab (a cada hora):
 *   15 * * * * php .../cron_ig_insights.php >> .../logs/aquaiot_ig_insights.log 2>&1
 */
declare(strict_types=1);

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    exit;
}

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/lib/Instagram/IgInsightsService.php';

$lockFile = sys_get_temp_dir() . '/aquaiot_cron_ig_insights.lock';
$lockFp   = fopen($lockFile, 'c');
if (! $lockFp || ! flock($lockFp, LOCK_EX | LOCK_NB)) {
    echo '[' . date('Y-m-d H:i:s') . '] cron_ig_insights já em execução.' . PHP_EOL;
    exit(0);
}

$log = static function (string $msg): void {
    echo '[' . date('Y-m-d H:i:s') . '] ' . $msg . PHP_EOL;
};

try {
    $r = IgInsightsService::syncRecent(15, 90, false);
    $log("Sync: {$r['synced']} ok, {$r['failed']} falha.");
    foreach ($r['errors'] as $e) {
        $log('  ' . $e);
    }
} finally {
    flock($lockFp, LOCK_UN);
    fclose($lockFp);
}
