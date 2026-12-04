<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

/**
 * @return never
 */
function health_out(array $payload, int $httpCode = 200): void
{
    http_response_code($httpCode);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function health_bool_query(string $key): bool
{
    if (!isset($_GET[$key])) {
        return false;
    }
    $raw = strtolower(trim((string)$_GET[$key]));
    return in_array($raw, ['1', 'true', 'yes', 'on'], true);
}

function health_age_seconds(?string $datetime): ?int
{
    if ($datetime === null || $datetime === '') {
        return null;
    }
    $ts = strtotime($datetime);
    if ($ts === false) {
        return null;
    }
    return max(0, time() - $ts);
}

function health_hb_age_seconds(PDO $pdo, string $key): ?int
{
    $st = $pdo->prepare('SELECT token FROM aq_config WHERE chave = ? LIMIT 1');
    $st->execute([$key]);
    $raw = $st->fetchColumn();
    if (!is_string($raw) || $raw === '') {
        return null;
    }
    $json = json_decode($raw, true);
    if (!is_array($json) || empty($json['at'])) {
        return null;
    }
    return health_age_seconds((string)$json['at']);
}

$strictMode = health_bool_query('strict');
$providedSecret = trim((string)($_GET['secret'] ?? ''));
$expectedSecret = trim((string)($_ENV['HEALTHCHECK_SECRET'] ?? ''));
$secretOk = $expectedSecret !== '' && $providedSecret !== '' && hash_equals($expectedSecret, $providedSecret);
$detailed = $secretOk;

$maxCronAlertasSec   = max(60, (int)($_ENV['HEALTHCHECK_MAX_CRON_ALERTAS_SEC'] ?? 900));
$maxColetorRedeSec   = max(60, (int)($_ENV['HEALTHCHECK_MAX_COLETOR_REDE_SEC'] ?? 300));
$maxMqttCollectorSec = max(60, (int)($_ENV['HEALTHCHECK_MAX_MQTT_COLLECTOR_SEC'] ?? 600));

$status = 'ok';
$checks = [];
$issues = [];

try {
    $pdo = db();
    $pdo->query('SELECT 1');
    $checks['db'] = ['status' => 'ok'];
} catch (Throwable $e) {
    $checks['db'] = ['status' => 'fail'];
    $issues[] = 'db_unavailable';
    $status = 'degraded';
}

if ($detailed && isset($pdo) && $pdo instanceof PDO) {
    $cronAlertasAge = health_hb_age_seconds($pdo, 'hb_cron_alertas');
    $cronAlertasStatus = ($cronAlertasAge !== null && $cronAlertasAge <= $maxCronAlertasSec) ? 'ok' : 'stale';
    $checks['cron_alertas'] = [
        'status' => $cronAlertasStatus,
        'age_sec' => $cronAlertasAge,
        'max_age_sec' => $maxCronAlertasSec,
    ];
    if ($cronAlertasStatus !== 'ok') {
        $issues[] = 'cron_alertas_stale';
        $status = 'degraded';
    }

    $lastRede = $pdo->query('SELECT MAX(coletado_em) FROM rede_metricas')->fetchColumn();
    $coletorRedeAge = is_string($lastRede) ? health_age_seconds($lastRede) : null;
    $coletorRedeStatus = ($coletorRedeAge !== null && $coletorRedeAge <= $maxColetorRedeSec) ? 'ok' : 'stale';
    $checks['coletor_rede'] = [
        'status' => $coletorRedeStatus,
        'age_sec' => $coletorRedeAge,
        'max_age_sec' => $maxColetorRedeSec,
    ];
    if ($coletorRedeStatus !== 'ok') {
        $issues[] = 'coletor_rede_stale';
        $status = 'degraded';
    }

    // Sem dispositivo MCX/MDR ativo a ingestão MQTT não é esperada (mesma regra do card da Visão Geral).
    $mqttDevices = (int) $pdo->query('SELECT COUNT(*) FROM mcx_dispositivos WHERE ativo = 1')->fetchColumn();
    $mqttHbAge = health_hb_age_seconds($pdo, 'hb_mqtt_collector');
    $mqttStatus = $mqttDevices < 1
        ? 'disabled'
        : (($mqttHbAge !== null && $mqttHbAge <= $maxMqttCollectorSec) ? 'ok' : 'stale');
    $checks['mqtt_collector'] = [
        'status' => $mqttStatus,
        'devices' => $mqttDevices,
        'age_sec' => $mqttHbAge,
        'max_age_sec' => $maxMqttCollectorSec,
    ];
    if ($mqttStatus === 'stale') {
        $issues[] = 'mqtt_collector_stale';
        $status = 'degraded';
    }
}

$payload = [
    'ok' => true,
    'status' => $status,
    'timestamp' => gmdate('c'),
];

if ($detailed) {
    $payload['checks'] = $checks;
    $payload['issues'] = array_values(array_unique($issues));
} else {
    $payload['note'] = $expectedSecret !== '' ? 'For details, provide ?secret=***' : 'Health details available without secret in this environment';
}

$httpCode = ($strictMode && $status !== 'ok') ? 503 : 200;
health_out($payload, $httpCode);
