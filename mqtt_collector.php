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
 * Uso manual: php8.3 mqtt_collector.php
 */
if (php_sapi_name() !== 'cli') exit(1);

// Carrega config (inclui .env, db(), defines)
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/vendor/autoload.php';

use PhpMqtt\Client\MqttClient;
use PhpMqtt\Client\ConnectionSettings;
use PhpMqtt\Client\Exceptions\MqttClientException;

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

// ── Banco ─────────────────────────────────────────────────────────────────────
$pdo = db();

// Cache device_id → sistema_codigo (recarregado a cada 5 min)
$deviceCache = [];
$cacheTs     = 0;

$loadDeviceCache = function() use ($pdo, &$deviceCache, &$cacheTs, $log): void {
    $rows = $pdo->query("SELECT device_id, sistema_codigo FROM mcx_dispositivos WHERE ativo = 1")
                ->fetchAll(PDO::FETCH_ASSOC);
    $deviceCache = array_column($rows, 'sistema_codigo', 'device_id');
    $cacheTs     = time();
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

// INSERT preparado (reutilizado a cada mensagem)
$insertStmt = $pdo->prepare("
    INSERT INTO mcx_leituras (device_id, sistema_codigo, coletado_em, ai01, di01, di02, di03)
    VALUES (?, ?, ?, ?, ?, ?, ?)
");

$clientId = 'aquaiot-collector-' . gethostname() . '-' . getmypid();

// Callback de mensagem — definido uma vez, reutilizado a cada reconexão
$onMessage = function(string $topic, string $payload) use (
    $pdo, $insertStmt, &$deviceCache, &$cacheTs, $loadDeviceCache, $log, $topicSufixo
) {
    if (time() - $cacheTs > 300) $loadDeviceCache();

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

    $sistemaCodigo = (int)$deviceCache[$deviceId];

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

    $ai01 = isset($ch['ai01']) ? (float)$ch['ai01'] : null;
    $di01 = isset($ch['di01']) ? (int)$ch['di01']   : null;
    $di02 = isset($ch['di02']) ? (int)$ch['di02']   : null;
    $di03 = isset($ch['di03']) ? (int)$ch['di03']   : null;

    try {
        $insertStmt->execute([$deviceId, $sistemaCodigo, $coletadoEm, $ai01, $di01, $di02, $di03]);
        $log("OK [{$deviceId}] sistema={$sistemaCodigo} coletado={$coletadoEm} ai01={$ai01} di={$di01}/{$di02}/{$di03}");
    } catch (PDOException $e) {
        $log("DB error [{$deviceId}]: " . $e->getMessage(), 'ERROR');
    }
};

// ── Loop de reconexão manual ───────────────────────────────────────────────────
$retryDelay = 5; // segundos entre tentativas
while (true) {
    try {
        $client = new MqttClient($mqttHost, $mqttPort, $clientId);
        $client->connect($settings, true); // clean session = true (reconexão limpa)
        $log("Conectado ao broker. ClientId: {$clientId}");
        $log("Assinando tópico: {$topicSubscribe}");

        $client->subscribe($topicSubscribe, $onMessage, MqttClient::QOS_AT_LEAST_ONCE);

        $log('Aguardando mensagens... (Ctrl+C para parar)');
        $client->loop(true); // bloqueante — sai quando a conexão cai

        // Se loop() retornou sem exceção, a conexão foi encerrada normalmente
        $log('Conexão encerrada. Reconectando em ' . $retryDelay . 's...', 'WARN');

    } catch (MqttClientException $e) {
        $log('MQTT erro: ' . $e->getMessage() . '. Reconectando em ' . $retryDelay . 's...', 'ERROR');
    } catch (Throwable $e) {
        $log('Erro inesperado: ' . $e->getMessage() . '. Reconectando em ' . $retryDelay . 's...', 'ERROR');
    }

    sleep($retryDelay);
}
