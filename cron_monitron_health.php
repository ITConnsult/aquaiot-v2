#!/usr/bin/env php
<?php
/**
 * AquaIOT — Cron: monitorização da API Monitron + alertas por e-mail aos admins
 *
 * Executar a cada 1–5 minutos (exemplo a cada 2 min — ajuste o primeiro campo do crontab):
 *   php /caminho/para/aquaiot-v2/cron_monitron_health.php >> /var/log/aquaiot_monitron_health.log 2>&1
 *
 * - Sempre executa probe real (sem cache de 15s do painel).
 * - E-mail a todos os admins (admin=1, ativo=1) apenas na transição OK→falha ou falha→OK.
 * - Heartbeat: `hb_cron_monitron_health` em aq_config (OpsHeartbeat).
 */
declare(strict_types=1);

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    exit;
}

define('CRON_START', microtime(true));
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/lib/MonitronApiHealth.php';
require_once __DIR__ . '/lib/OpsHeartbeat.php';

/** Prefixo de linha de log em horário de Brasília (UTC−3). */
$cronLogPrefix = static function (): string {
    $ts = (new DateTimeImmutable('now', new DateTimeZone('America/Sao_Paulo')))->format('Y-m-d H:i:s');

    return '[' . $ts . ' BRT (UTC-3)] ';
};

$lockFile = sys_get_temp_dir() . '/aquaiot_cron_monitron_health.lock';
$lockFp   = fopen($lockFile, 'c');
if (!$lockFp || !flock($lockFp, LOCK_EX | LOCK_NB)) {
    echo $cronLogPrefix() . "cron_monitron_health já em execução. Abortando.\n";
    exit(0);
}

$log = static function (string $msg) use ($cronLogPrefix): void {
    echo $cronLogPrefix() . $msg . PHP_EOL;
};

try {
    $pdo    = db();
    $result = aquaiot_monitron_api_health_run($pdo, [
        'force'         => true,
        'min_cache_sec' => 0,
        'notify'        => true,
    ]);

    $resp = $result['response'];
    $st   = ($resp['status'] ?? '') === 'online' ? 'online' : 'down';
    $log('status=' . $st . ' cached=' . (($resp['cached'] ?? false) ? '1' : '0')
        . ' http=' . ($resp['http_code'] ?? '—') . ' ms=' . ($resp['latency_ms'] ?? '—'));

    if ($result['transitioned_to_down']) {
        $log('Transição para FALHA — e-mails enviados: ' . (int) $result['emails_sent']);
    }
    if ($result['transitioned_to_up']) {
        $log('Transição para OK — e-mails enviados: ' . (int) $result['emails_sent']);
    }

    aquaiot_ops_heartbeat('cron_monitron_health', [
        'status'  => $st,
        'elapsed' => round(microtime(true) - CRON_START, 3),
    ]);
} catch (Throwable $e) {
    $log('ERRO: ' . $e->getMessage());
    aquaiot_ops_heartbeat('cron_monitron_health', ['error' => $e->getMessage()]);
    flock($lockFp, LOCK_UN);
    fclose($lockFp);
    exit(1);
}

flock($lockFp, LOCK_UN);
fclose($lockFp);
exit(0);
