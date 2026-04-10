<?php
/**
 * AquaIOT — Coletor de Métricas de Rede (CLI)
 *
 * Executa a cada 1 minuto via crontab:
 *   * * * * * php /home/itconn13/web/aquaiot.com.br/public_html/aquaiot-v2/coletor_rede.php >> /var/log/aquaiot_snmp.log 2>&1
 *
 * NÃO acessível via HTTP.
 */

// ── Segurança: apenas execução via CLI ──────────────────────────────────────
if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    die('Acesso negado. Este script é exclusivo para execução CLI.');
}

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/lib/SnmpCollector.php';

// ── File lock: evita execuções sobrepostas ───────────────────────────────────
$lockFile = sys_get_temp_dir() . '/aquaiot_coletor_rede.lock';
$fp = fopen($lockFile, 'c');
if (!$fp || !flock($fp, LOCK_EX | LOCK_NB)) {
    echo '[' . date('Y-m-d H:i:s') . '] Coletor já em execução. Abortando.' . PHP_EOL;
    exit(0);
}

$inicio = microtime(true);
echo '[' . date('Y-m-d H:i:s') . '] Iniciando coleta de métricas de rede...' . PHP_EOL;

try {
    $pdo = db();

    // ── Busca todos os dispositivos ativos ──────────────────────────────────
    $dispositivos = $pdo->query(
        'SELECT * FROM rede_dispositivos WHERE ativo = 1 ORDER BY id'
    )->fetchAll(PDO::FETCH_ASSOC);

    if (empty($dispositivos)) {
        echo '[' . date('Y-m-d H:i:s') . '] Nenhum dispositivo ativo.' . PHP_EOL;
        exit(0);
    }

    echo '[' . date('Y-m-d H:i:s') . '] Coletando ' . count($dispositivos) . ' dispositivo(s)...' . PHP_EOL;

    foreach ($dispositivos as $dev) {
        coletarDispositivo($pdo, $dev);
    }

} catch (\Throwable $e) {
    echo '[' . date('Y-m-d H:i:s') . '] ERRO FATAL: ' . $e->getMessage() . PHP_EOL;
} finally {
    flock($fp, LOCK_UN);
    fclose($fp);
}

$duracao = round(microtime(true) - $inicio, 2);
echo '[' . date('Y-m-d H:i:s') . "] Coleta concluída em {$duracao}s." . PHP_EOL;
exit(0);

// ═══════════════════════════════════════════════════════════════════════════════

/**
 * Coleta métricas de um dispositivo e persiste no banco.
 */
function coletarDispositivo(PDO $pdo, array $dev): void
{
    $id   = (int)$dev['id'];
    $nome = $dev['nome'];
    $agora = date('Y-m-d H:i:s');

    try {
        $col     = new SnmpCollector($dev);
        $metricas = $col->collect();
    } catch (\Throwable $e) {
        echo "[{$agora}] [{$id}] ERRO na coleta: " . $e->getMessage() . PHP_EOL;
        // Registra wan_status=0 para não criar lacuna no histórico —
        // dispositivo inacessível = internet offline do ponto de vista do monitoramento.
        try {
            $pdo->prepare('INSERT IGNORE INTO rede_metricas (dispositivo_id, coletado_em, wan_status) VALUES (?,?,0)')
                ->execute([$id, $agora]);
        } catch (\Throwable $dbErr) {
            echo "[{$agora}] [{$id}] ERRO ao registrar falha: " . $dbErr->getMessage() . PHP_EOL;
        }
        return;
    }

    // ── Busca última métrica para calcular delta de bytes e detectar mudança ──
    $ultima = $pdo->prepare(
        'SELECT bytes_rx, bytes_tx, wan_status, coletado_em
         FROM rede_metricas
         WHERE dispositivo_id = ?
         ORDER BY coletado_em DESC
         LIMIT 1'
    );
    $ultima->execute([$id]);
    $anterior = $ultima->fetch(PDO::FETCH_ASSOC);

    // ── Calcula banda se tiver leitura anterior válida ──────────────────────
    if ($anterior &&
        $metricas['bytes_rx'] !== null && $anterior['bytes_rx'] !== null &&
        $metricas['bytes_tx'] !== null && $anterior['bytes_tx'] !== null
    ) {
        $intervalo = max(1, strtotime($agora) - strtotime($anterior['coletado_em']));
        $metricas['banda_rx_kbps'] = $col->calcBandwidth(
            (int)$metricas['bytes_rx'], (int)$anterior['bytes_rx'], $intervalo
        );
        $metricas['banda_tx_kbps'] = $col->calcBandwidth(
            (int)$metricas['bytes_tx'], (int)$anterior['bytes_tx'], $intervalo
        );
    }

    // ── Persiste nova métrica ───────────────────────────────────────────────
    $ins = $pdo->prepare('
        INSERT IGNORE INTO rede_metricas
            (dispositivo_id, coletado_em,
             wan_status, uptime_segundos,
             bytes_rx, bytes_tx, banda_rx_kbps, banda_tx_kbps,
             cpu_pct, ram_livre_kb, ram_total_kb,
             temperatura, voltagem, latencia_ms, perda_pacotes_pct)
        VALUES (?,?, ?,?, ?,?,?,?, ?,?,?, ?,?,?,?)
    ');
    $ins->execute([
        $id, $agora,
        $metricas['wan_status'],       $metricas['uptime_segundos'],
        $metricas['bytes_rx'],         $metricas['bytes_tx'],
        $metricas['banda_rx_kbps'],    $metricas['banda_tx_kbps'],
        $metricas['cpu_pct'],          $metricas['ram_livre_kb'],
        $metricas['ram_total_kb'],
        $metricas['temperatura'],      $metricas['voltagem'],
        $metricas['latencia_ms'],      $metricas['perda_pacotes_pct'],
    ]);

    // ── Detecta mudança de status WAN ────────────────────────────────────────
    $statusAtual   = $metricas['wan_status'];
    $statusAnterior = $anterior ? (int)$anterior['wan_status'] : null;

    if ($statusAnterior !== null && $statusAtual !== null && $statusAtual !== $statusAnterior) {
        $evento = $statusAtual === 0 ? 'wan_down' : 'wan_up';
        registrarEventoRede($pdo, $dev, $evento, $agora);

        echo "[{$agora}] [{$id}] ⚠️  Mudança WAN: "
            . ($statusAnterior ? 'UP' : 'DOWN') . ' → '
            . ($statusAtual    ? 'UP' : 'DOWN') . PHP_EOL;
    }

    // ── Se WAN down por mais de 2 minutos: dispara alerta ───────────────────
    if ($statusAtual === 0 && $anterior && (int)$anterior['wan_status'] === 0) {
        $segsOffline = strtotime($agora) - strtotime($anterior['coletado_em']);
        if ($segsOffline >= 120) {
            dispararAlertaWanDown($pdo, $dev, $segsOffline);
        }
    }

    // ── Log estruturado ─────────────────────────────────────────────────────
    $cpu       = $metricas['cpu_pct']       !== null ? $metricas['cpu_pct'] . '%'     : 'N/A';
    $latencia  = $metricas['latencia_ms']   !== null ? $metricas['latencia_ms'] . 'ms' : 'N/A';
    $status    = $metricas['wan_status']    !== null ? ($metricas['wan_status'] ? 'UP' : 'DOWN') : 'N/A';
    $rxKbps    = $metricas['banda_rx_kbps'] !== null ? round($metricas['banda_rx_kbps']) . 'kbps' : 'N/A';

    echo "[{$agora}] [{$id}] {$nome} | wan={$status} lat={$latencia} cpu={$cpu} rx={$rxKbps}" . PHP_EOL;
}

/**
 * Registra evento de queda/retorno de WAN na tabela de eventos do AquaIOT.
 */
function registrarEventoRede(PDO $pdo, array $dev, string $tipo, string $ts): void
{
    // Verifica se tabela de eventos existe antes de inserir
    try {
        $descricao = $tipo === 'wan_down'
            ? "Conexão WAN do roteador \"{$dev['nome']}\" ficou offline."
            : "Conexão WAN do roteador \"{$dev['nome']}\" voltou online.";

        $pdo->prepare('
            INSERT INTO aq_eventos
                (cliente_id, sistema_codigo, tipo, descricao, data_evento)
            VALUES (?, NULL, ?, ?, ?)
        ')->execute([$dev['cliente_id'], $tipo, $descricao, $ts]);
    } catch (\Throwable $e) {
        // Tabela pode não existir ou ter schema diferente — log silencioso
        error_log('[AquaIOT] registrarEventoRede falhou: ' . $e->getMessage());
    }
}

/**
 * Dispara alerta de WAN down persistente (stub — adaptar ao sistema de alertas).
 * Evita spam: verifica se já foi alertado nos últimos 30 minutos.
 */
function dispararAlertaWanDown(PDO $pdo, array $dev, int $segsOffline): void
{
    $chaveAlerta = 'rede_alerta_' . $dev['id'];

    // Verifica cooldown via aq_config
    $st = $pdo->prepare('SELECT expira_em FROM aq_config WHERE chave = ? LIMIT 1');
    $st->execute([$chaveAlerta]);
    $row = $st->fetch();

    if ($row && strtotime($row['expira_em']) > time()) {
        return; // Ainda no cooldown — não dispara novamente
    }

    // Registra cooldown de 30 minutos
    $expira = date('Y-m-d H:i:s', time() + 1800);
    $pdo->prepare('
        INSERT INTO aq_config (chave, token, expira_em)
        VALUES (?, ?, ?)
        ON DUPLICATE KEY UPDATE token = VALUES(token), expira_em = VALUES(expira_em)
    ')->execute([$chaveAlerta, '1', $expira]);

    $mins = round($segsOffline / 60);
    echo '[' . date('Y-m-d H:i:s') . "] [ALERTA] WAN down há {$mins} min: {$dev['nome']} (cliente {$dev['cliente_id']})" . PHP_EOL;

    // TODO: integrar com sistema de notificações (WhatsApp/push) quando disponível
}