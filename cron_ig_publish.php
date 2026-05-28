#!/usr/bin/env php
<?php
/**
 * AquaIOT — Cron: publicar posts Instagram aprovados/agendados
 * Exemplo crontab (a cada 2 minutos):
 *   0,2,4,6,8,10,12,14,16,18,20,22,24,26,28,30,32,34,36,38,40,42,44,46,48,50,52,54,56,58 * * * *
 *   php .../cron_ig_publish.php >> /var/log/aquaiot_ig_publish.log 2>&1
 */
declare(strict_types=1);

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    exit;
}

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/lib/Instagram/IgPostService.php';

$lockFile = sys_get_temp_dir() . '/aquaiot_cron_ig_publish.lock';
$lockFp   = fopen($lockFile, 'c');
if (! $lockFp || ! flock($lockFp, LOCK_EX | LOCK_NB)) {
    echo '[' . date('Y-m-d H:i:s') . '] cron_ig_publish já em execução.' . PHP_EOL;
    exit(0);
}

$log = static function (string $msg): void {
    echo '[' . date('Y-m-d H:i:s') . '] ' . $msg . PHP_EOL;
};

try {
    $ids = IgPostService::listarParaPublicar(5);
    if ($ids === []) {
        $log('Nenhum post na fila.');
        exit(0);
    }
    foreach ($ids as $id) {
        $log("Publicando post #{$id}…");
        $res = IgPostService::publicar($id);
        if ($res['ok']) {
            $log("Post #{$id} publicado.");
        } else {
            $log("Post #{$id} falhou: " . ($res['error'] ?? 'erro'));
        }
    }
} finally {
    flock($lockFp, LOCK_UN);
    fclose($lockFp);
}
