#!/usr/bin/env php
<?php
/**
 * AquaIOT — Coletor MQTT (MCX30 / MDR)
 * Processo persistente: recebe payloads dos dispositivos via Mosquitto
 * e persiste em mcx_leituras.
 *
 * Manter rodando via Supervisor. Ver config em aquaiot-mqtt.md.
 * Log: /home/itconn13/web/aquaiot.com.br/logs/mqtt_collector.log
 *
 * Resiliência (ver mqtt_collector.log em falhas reais):
 * - Broker EOF + "connection refused": Mosquitto a reiniciar — reconexão MQTT já existente.
 * - "MySQL server has gone away": conexão PDO expira (wait_timeout / restart MySQL) enquanto o
 *   processo PHP continua vivo — reconecta ao MySQL e reprepara o INSERT sem precisar restart manual.
 *
 * Uso manual: php8.3 mqtt_collector.php
 */
if (php_sapi_name() !== 'cli') exit(1);

// Carrega config (defines DB_*; não usar db() aqui — conexão de longa duração é própria deste script)
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/lib/OpsHeartbeat.php';
require_once __DIR__ . '/vendor/autoload.php';

use PhpMqtt\Client\MqttClient;
use PhpMqtt\Client\ConnectionSettings;
use PhpMqtt\Client\Exceptions\MqttClientException;

// ── PDO só para este processo (não partilha static com db() do config) ───────
function mqtt_collector_create_pdo(): PDO
{
    $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', DB_HOST, DB_NAME, DB_CHARSET);

    return new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::ATTR_TIMEOUT            => 8,
    ]);
}

function mqtt_collector_pdo_is_stale(PDOException $e): bool
{
    $code = (string) $e->getCode();
    if ($code === '2006' || $code === '2013') {
        return true;
    }
    $msg = strtolower($e->getMessage());

    return str_contains($msg, 'server has gone away')
        || str_contains($msg, 'lost connection to mysql');
}

// ── Logger ────────────────────────────────────────────────────────────────────
$log = function(string $msg, string $lvl = 'INFO'): void {
    $line = '[' . date('Y-m-d H:i:s') . '] [' . $lvl . '] ' . $msg . PHP_EOL;
    echo $line;
};

// ── Configuração MQTT (via .env) ──────────────────────────────────────────────
$mqttHost    = $_ENV['MQTT_HOST']          ?? 'mqtt.aquaiot.com.br';
$mqttPort    = (int)($_ENV['MQTT_PORT']    ?? 1883);
$mqttUser    = $_ENV['MQTT_USER']          ?? '';
$mqttPass    = $_ENV['MQTT_PASS']          ?? '';
$topicPrefix = $_ENV['MQTT_TOPIC_PREFIX']  ?? 'aquaiot/mcx';
$topicSufixo = $_ENV['MQTT_TOPIC_DATA']    ?? 'raw';   // sufixo do tópico de dados
$topicCmd    = $_ENV['MQTT_TOPIC_CMD']     ?? 'cmd';   // sufixo do tópico de comandos

// Tópico que os dispositivos publicam:  aquaiot/mcx/{MAC}/raw
// Tópico para enviar comandos:          aquaiot/mcx/{MAC}/cmd
$topicSubscribe = "{$topicPrefix}/+/{$topicSufixo}";

$log("Iniciando coletor MQTT → {$mqttHost}:{$mqttPort}");

// ── Banco (conexão própria; reciclável após gone away) ────────────────────────
$pdo        = mqtt_collector_create_pdo();
$insertSql  = <<<'SQL'
    INSERT INTO mcx_leituras (device_id, sistema_codigo, coletado_em, ai01, di01, di02, di03)
    VALUES (?, ?, ?, ?, ?, ?, ?)
SQL;
$insertStmt = $pdo->prepare($insertSql);

$recycleMysql = function() use (&$pdo, &$insertStmt, $insertSql, $log): void {
    $log('MySQL: reconectando (sessão expirou ou servidor reiniciou).', 'WARN');
    $pdo        = mqtt_collector_create_pdo();
    $insertStmt = $pdo->prepare($insertSql);
};

// Cache device_id → sistema_codigo (recarregado a cada 5 min)
$deviceCache = [];
$cacheTs     = 0;

$loadDeviceCache = function() use (&$pdo, &$insertStmt, &$deviceCache, &$cacheTs, $recycleMysql, $log): void {
    try {
        $rows = $pdo->query('SELECT device_id, sistema_codigo FROM mcx_dispositivos WHERE ativo = 1')
                    ->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        if (!mqtt_collector_pdo_is_stale($e)) {
            throw $e;
        }
        $recycleMysql();
        $rows = $pdo->query('SELECT device_id, sistema_codigo FROM mcx_dispositivos WHERE ativo = 1')
                    ->fetchAll(PDO::FETCH_ASSOC);
    }
    $deviceCache = array_column($rows, 'sistema_codigo', 'device_id');
    $cacheTs      = time();
    $log('Cache de dispositivos atualizado: ' . count($deviceCache) . ' dispositivo(s)');
};

$loadDeviceCache();

// ── Configurações de conexão MQTT ─────────────────────────────────────────────
$settings = (new ConnectionSettings)
    ->setUsername($mqttUser)
    ->setPassword($mqttPass)
    ->setKeepAliveInterval(60)
    ->setConnectTimeout(10)
    ->setReconnectAutomatically(false); // reconexão manual garante re-subscribe correto

$clientId = 'aquaiot-collector-' . gethostname() . '-' . getmypid();

/** Heartbeat em aq_config (hb_mqtt_collector) — no máx. ~1/min para o card da Visão Geral. */
$lastHbTs = 0;
$emitMqttHb = static function (string $reason = '') use (&$lastHbTs, &$pdo): void {
    if (time() - $lastHbTs < 45) {
        return;
    }
    $lastHbTs = time();
    aquaiot_ops_heartbeat_pdo($pdo, 'mqtt_collector', [
        'hostname' => gethostname(),
        'pid'      => getmypid(),
        'reason'   => $reason,
    ]);
};

// Callback de mensagem — definido uma vez, reutilizado a cada reconexão
$onMessage = function(string $topic, string $payload) use (
    &$pdo, &$insertStmt, &$deviceCache, &$cacheTs, $loadDeviceCache, $recycleMysql, $log, $topicSufixo, $emitMqttHb
) {
    if (time() - $cacheTs > 300) {
        $loadDeviceCache();
    }

    $data = json_decode($payload, true);
    if (!$data || empty($data['channels'])) {
        $log("Payload inválido no tópico [{$topic}]: " . substr($payload, 0, 120), 'WARN');
        return;
    }

    $topicParts   = explode('/', $topic);
    $macFromTopic = count($topicParts) >= 3
        ? strtoupper($topicParts[count($topicParts) - 2])
        : null;
    $deviceId = $macFromTopic ?: strtoupper(trim($data['deviceId'] ?? ''));
    if (!$deviceId) {
        $log("Não foi possível determinar device_id no tópico [{$topic}]", 'WARN');
        return;
    }

    if (!isset($deviceCache[$deviceId])) {
        $log("Dispositivo desconhecido: {$deviceId} (tópico: {$topic}) — cadastrar em mcx_dispositivos", 'WARN');
        return;
    }

    $sistemaCodigo = (int) $deviceCache[$deviceId];

    $coletadoEmTs = strtotime($data['collectedDateTime'] ?? '');
    if (!$coletadoEmTs || $coletadoEmTs > time() + 300) {
        $coletadoEm = date('Y-m-d H:i:s');
    } else {
        $coletadoEm = date('Y-m-d H:i:s', $coletadoEmTs);
    }

    $ch = [];
    foreach ($data['channels'] as $c) {
        $ch[$c['channelId']] = $c['channelValue'];
    }

    $ai01 = isset($ch['ai01']) ? (float) $ch['ai01'] : null;
    $di01 = isset($ch['di01']) ? (int) $ch['di01']   : null;
    $di02 = isset($ch['di02']) ? (int) $ch['di02']   : null;
    $di03 = isset($ch['di03']) ? (int) $ch['di03']   : null;

    $params = [$deviceId, $sistemaCodigo, $coletadoEm, $ai01, $di01, $di02, $di03];

    try {
        $insertStmt->execute($params);
        $emitMqttHb('insert');
        $log("OK [{$deviceId}] sistema={$sistemaCodigo} coletado={$coletadoEm} ai01={$ai01} di={$di01}/{$di02}/{$di03}");
    } catch (PDOException $e) {
        if (!mqtt_collector_pdo_is_stale($e)) {
            $log("DB error [{$deviceId}]: " . $e->getMessage(), 'ERROR');
            return;
        }
        try {
            $recycleMysql();
            $insertStmt->execute($params);
            $emitMqttHb('insert_after_recycle');
            $log("OK [{$deviceId}] sistema={$sistemaCodigo} coletado={$coletadoEm} ai01={$ai01} di={$di01}/{$di02}/{$di03} (após reconexão MySQL)", 'INFO');
        } catch (PDOException $e2) {
            $log("DB error [{$deviceId}] após reconexão: " . $e2->getMessage(), 'ERROR');
        }
    }
};

// ── Loop de reconexão manual ───────────────────────────────────────────────────
$retryBase   = 5;
$refusedBump = 0;
while (true) {
    $retryDelay = min(45, $retryBase + min(25, $refusedBump * 3));
    try {
        try {
            $pdo->query('SELECT 1');
        } catch (PDOException $pingEx) {
            if (mqtt_collector_pdo_is_stale($pingEx)) {
                $recycleMysql();
            } else {
                throw $pingEx;
            }
        }

        $client = new MqttClient($mqttHost, $mqttPort, $clientId);
        $client->connect($settings, true); // clean session = true (reconexão limpa)
        $refusedBump = 0;
        $log("Conectado ao broker. ClientId: {$clientId}");
        $log("Assinando tópico: {$topicSubscribe}");

        $client->subscribe($topicSubscribe, $onMessage, MqttClient::QOS_AT_LEAST_ONCE);
        $emitMqttHb('mqtt_subscribed');

        $log('Aguardando mensagens... (Ctrl+C para parar)');
        $client->loop(true); // bloqueante — sai quando a conexão cai

        // Se loop() retornou sem exceção, a conexão foi encerrada normalmente
        $log('Conexão encerrada. Reconectando em ' . $retryDelay . 's...', 'WARN');

    } catch (MqttClientException $e) {
        $msg = $e->getMessage();
        if (str_contains($msg, '111') && str_contains(strtolower($msg), 'connection refused')) {
            $refusedBump++;
        } else {
            $refusedBump = 0;
        }
        $log('MQTT erro: ' . $msg . '. Reconectando em ' . $retryDelay . 's...', 'ERROR');
    } catch (Throwable $e) {
        $refusedBump = 0;
        $log('Erro inesperado: ' . $e->getMessage() . '. Reconectando em ' . $retryDelay . 's...', 'ERROR');
    }

    sleep($retryDelay);
}
