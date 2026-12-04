#!/usr/bin/env php
<?php
/**
 * AquaIOT — Cron: Verificação de Alertas
 * Executa a cada 5 minutos via crontab:
 *   * /5 * * * * php /home/itconn13/web/aquaiot.com.br/public_html/aquaiot-v2/cron_alertas.php >> /var/log/aquaiot_alertas.log 2>&1
 *
 * Verifica níveis de todos os sistemas e dispara push notifications
 * quando um threshold é cruzado. Cooldown de 30 minutos por alerta
 * para evitar spam.
 *
 * Heartbeat operacional: `hb_cron_alertas` em `aq_config` (ver `api/health.php`).
 *
 * Lock de ficheiro (`flock`) evita sobreposição se o cron estiver duplicado ou
 * uma execução demorar mais de 5 minutos (ver plano B2.1). Libertação em `finally`.
 *
 * Token Monitron: `monitron_token_cli()` (aq_config, sem die no CLI). Plano de evolução:
 * `includes/docs_internos/ALERTAS-MELHORIAS-PLANO.md.php` (via doc_interno.php).
 *
 * Debug Web Push (log): definir no `.env` ou na linha do cron, p.ex.
 *   AQ_DEBUG_PUSH_SISTEMAS=431
 * Isto regista, para cada sistema listado, níveis/cooldown no fim do ciclo e,
 * sempre que `enviarParaSistema` correr, contagem de subscrições e OK/FALHA por host.
 *
 * Trace de tempo no ciclo (sem push): `AQ_CRON_TRACE_SISTEMAS=431` — marcas após
 * query MCX, telemetria, WAN (útil se o log parar em "→ sistema 431").
 */

// Garante que só rode via CLI
if (php_sapi_name() !== 'cli') { http_response_code(403); exit; }

define('CRON_START', microtime(true));
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/lib/OpsHeartbeat.php';
require_once __DIR__ . '/lib/PushNotification.php';
require_once __DIR__ . '/lib/WhatsApp/CronWhatsAppHelper.php';
require_once __DIR__ . '/lib/WanOfflineHelper.php';
require_once __DIR__ . '/lib/AlertasPolitica.php';
require_once __DIR__ . '/lib/MonitronCronHelpers.php';

// ── File lock: evita execuções sobrepostas ───────────────────────────────────
$lockFile = sys_get_temp_dir() . '/aquaiot_cron_alertas.lock';
$lockFp   = fopen($lockFile, 'c');
if (!$lockFp || !flock($lockFp, LOCK_EX | LOCK_NB)) {
    echo '[' . date('Y-m-d H:i:s') . '] cron_alertas já em execução. Abortando.' . PHP_EOL;
    exit(0);
}

$log = function(string $msg): void {
    echo '[' . date('Y-m-d H:i:s') . '] ' . $msg . PHP_EOL;
    // Com saída redirecionada para ficheiro, o PHP pode bufferizar blocos grandes — sem isto o tail -f parece “parado” no último echo antes de um bloqueio longo.
    if (\defined('STDOUT') && \is_resource(\STDOUT)) {
        @fflush(\STDOUT);
    }
};

register_shutdown_function(static function () use ($log): void {
    $err = error_get_last();
    if ($err === null) {
        return;
    }
    $fatal = [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR];
    if (!\in_array($err['type'], $fatal, true)) {
        return;
    }
    $line = 'CRASH PHP: ' . $err['message'] . ' @' . $err['file'] . ':' . $err['line'];
    @fwrite(\STDERR, '[' . date('Y-m-d H:i:s') . '] ' . $line . PHP_EOL);
    try {
        $log($line);
    } catch (\Throwable $e) {
    }
});

// Debug push: `AQ_DEBUG_PUSH_SISTEMAS=431` no .env ou `VAR=... php cron_alertas.php`
$_rawPushDbg = trim((string)($_ENV['AQ_DEBUG_PUSH_SISTEMAS'] ?? getenv('AQ_DEBUG_PUSH_SISTEMAS') ?: ''));
$cronPushDebugCodes = [];
if ($_rawPushDbg !== '') {
    $cronPushDebugCodes = array_values(array_unique(array_filter(array_map(
        static fn ($s) => (int) trim((string) $s),
        explode(',', $_rawPushDbg)
    ))));
    if (!empty($cronPushDebugCodes)) {
        PushNotification::enableCronPushDebug($log, $cronPushDebugCodes);
        $log('[push-debug] AQ_DEBUG_PUSH_SISTEMAS=' . implode(',', $cronPushDebugCodes));
    }
}
unset($_rawPushDbg);

$pushDebugLogSistema = function (int $c, string $msg) use ($log, $cronPushDebugCodes): void {
    if (!empty($cronPushDebugCodes) && in_array($c, $cronPushDebugCodes, true)) {
        $log("  [push-debug] sistema {$c}: {$msg}");
    }
};

$_rawTrace = trim((string)($_ENV['AQ_CRON_TRACE_SISTEMAS'] ?? getenv('AQ_CRON_TRACE_SISTEMAS') ?: ''));
$cronTraceCodes = [];
if ($_rawTrace !== '') {
    $cronTraceCodes = array_values(array_unique(array_filter(array_map(
        static fn ($s) => (int) trim((string) $s),
        explode(',', $_rawTrace)
    ))));
    if (!empty($cronTraceCodes)) {
        $log('[cron-trace] AQ_CRON_TRACE_SISTEMAS=' . implode(',', $cronTraceCodes));
    }
}
unset($_rawTrace);

$cronTraceMark = function (int $c, string $label) use ($log, $cronTraceCodes): void {
    if (!empty($cronTraceCodes) && in_array($c, $cronTraceCodes, true)) {
        $ms = (int) round((microtime(true) - CRON_START) * 1000);
        $log("  [cron-trace] sistema {$c}: {$label} (+{$ms} ms)");
    }
};

// ── Constantes ───────────────────────────────────────────────────────────────
// Cooldown por tipo: aq_alertas_politica + legado no cron; .env CRON_ALERTAS_COOLDOWN_MIN só como fallback em defaults.
const NIVEL_SUP_WARN   = 25.0;     // % default warning reservatório superior
const NIVEL_SUP_CRIT   = 15.0;     // % default crítico reservatório superior
const NIVEL_INF_WARN   = 25.0;     // % default warning reservatório inferior
const NIVEL_INF_CRIT   = 15.0;     // % default crítico reservatório inferior

$pdo = db();

// ── Busca todos os sistemas ativos (independente de ter push subscription) ─────
// Inclui sistemas só vinculados ao MikroTik (rede_dispositivos_sistemas) mas ainda
// não associados a um condomínio — o dashboard/rede_wan já os vê; sem isto o WAN
// em cron_alertas nunca corria e não havia linha em aq_alertas_disparados.
$sistemas = $pdo->query("
    SELECT sistema_codigo, tipo_hardware, local_nome FROM (
        SELECT cs.sistema_codigo,
               cs.tipo_hardware,
               COALESCE(
                   (SELECT local_nome FROM aq_permissoes WHERE sistema_codigo = cs.sistema_codigo AND local_nome IS NOT NULL LIMIT 1),
                   CONCAT('Sistema ', cs.sistema_codigo)
               ) AS local_nome
        FROM aq_condominio_sistemas cs
        WHERE cs.sistema_codigo IS NOT NULL
        GROUP BY cs.sistema_codigo

        UNION

        SELECT rds.sistema_codigo AS sistema_codigo,
               COALESCE(
                   (SELECT cs3.tipo_hardware FROM aq_condominio_sistemas cs3 WHERE cs3.sistema_codigo = rds.sistema_codigo LIMIT 1),
                   'monitron'
               ) AS tipo_hardware,
               COALESCE(
                   (SELECT local_nome FROM aq_permissoes WHERE sistema_codigo = rds.sistema_codigo AND local_nome IS NOT NULL LIMIT 1),
                   CONCAT('Sistema ', rds.sistema_codigo)
               ) AS local_nome
        FROM rede_dispositivos_sistemas rds
        INNER JOIN rede_dispositivos d ON d.id = rds.dispositivo_id AND d.ativo = 1
        WHERE rds.sistema_codigo IS NOT NULL
          AND rds.sistema_codigo NOT IN (
              SELECT DISTINCT cs2.sistema_codigo FROM aq_condominio_sistemas cs2 WHERE cs2.sistema_codigo IS NOT NULL
          )
    ) u
    ORDER BY sistema_codigo
")->fetchAll(PDO::FETCH_ASSOC);

if (empty($sistemas)) {
    $log('Nenhum sistema cadastrado. Encerrando.');
    aquaiot_ops_heartbeat('cron_alertas', ['note' => 'empty_sistemas']);
    if (isset($lockFp) && is_resource($lockFp)) {
        flock($lockFp, LOCK_UN);
        fclose($lockFp);
    }
    exit(0);
}

try {

// Pré-carrega quais sistemas têm subscriptions para notificação push
$comPush = $pdo->query("
    SELECT DISTINCT sistema_codigo FROM (
        SELECT p.sistema_codigo
        FROM aq_permissoes p
        INNER JOIN aq_push_subscriptions ps ON ps.cliente_id = p.cliente_id
        WHERE p.sistema_codigo IS NOT NULL
        UNION
        SELECT sistema_codigo
        FROM aq_push_subscriptions
        WHERE sistema_codigo IS NOT NULL
    ) t
")->fetchAll(PDO::FETCH_COLUMN);
$comPush = array_flip($comPush); // lookup O(1)

$log('Verificando ' . count($sistemas) . ' sistema(s) (' . count($comPush) . ' com push ativo)...');

// ── Monitron: status e calibração (helper monitron() com retry) ──────────────
function getStatus(int $codigo, string $token): ?array {
    $r = monitron('GET', '/status/' . $codigo, [], $token);
    if (!$r['ok']) {
        return null;
    }
    $data = $r['data'] ?? null;

    return is_array($data) ? $data : null;
}

// Retorna EA máx. calibrado + % máximo (config) para transbordo alinhado ao nível % (só acima do máximo, não ao atingir).
function getCalibracaoEA(int $codigo, string $token): array {
    $empty = [
        'ea_max_sup'      => null,
        'ea_max_inf'      => null,
        'nivel_max_sup'   => null,
        'nivel_max_inf'   => null,
    ];
    $r = monitron('GET', '/config/' . $codigo, [], $token);
    if (!$r['ok']) {
        return $empty;
    }
    $data = $r['data'] ?? [];
    if (!is_array($data)) {
        return $empty;
    }
    $cs   = $data['config_sistema'] ?? [];
    // Suporta formato aninhado e plano
    $calib = $cs['calibracao'] ?? (isset($cs['configuracao']) ? null : ($cs['calibracao'] ?? null));
    if (!$calib && isset($cs['reservatorioSuperior'])) {
        // formato plano sem chave 'calibracao' — calibracao embuted no cs
        $calib = $cs;
    }
    $eaMaxSup = isset($calib['reservatorioSuperior']['ValorEntradaAnalogica'])
        ? (float)$calib['reservatorioSuperior']['ValorEntradaAnalogica'] : null;
    $eaMaxInf = isset($calib['reservatorioInferior']['ValorEntradaAnalogica'])
        ? (float)$calib['reservatorioInferior']['ValorEntradaAnalogica'] : null;

    $conf = $cs['configuracao'] ?? [];
    $nivelMaxSup = null;
    $nivelMaxInf = null;
    if (isset($conf['reservatorioSuperior']['nivelMaximo']) && is_numeric($conf['reservatorioSuperior']['nivelMaximo'])) {
        $nivelMaxSup = (float)$conf['reservatorioSuperior']['nivelMaximo'];
    }
    if (isset($conf['reservatorioInferior']['nivelMaximo']) && is_numeric($conf['reservatorioInferior']['nivelMaximo'])) {
        $nivelMaxInf = (float)$conf['reservatorioInferior']['nivelMaximo'];
    }
    // Formato plano em config_sistema (ex.: sync Monitron)
    if ($nivelMaxSup === null && isset($cs['nivelMaximo']) && is_numeric($cs['nivelMaximo'])) {
        $nivelMaxSup = (float)$cs['nivelMaximo'];
    }
    if ($nivelMaxInf === null && isset($cs['nivelMaximoInferior']) && is_numeric($cs['nivelMaximoInferior'])) {
        $nivelMaxInf = (float)$cs['nivelMaximoInferior'];
    }

    return [
        'ea_max_sup'    => $eaMaxSup,
        'ea_max_inf'    => $eaMaxInf,
        'nivel_max_sup' => $nivelMaxSup,
        'nivel_max_inf' => $nivelMaxInf,
    ];
}

// ── Verifica cooldown / política por tipo (aq_alertas_politica + modelo global) ─
function podisparar(PDO $pdo, int $sistemaCodigo, string $tipo, ?int $cooldownMin, array $polMap): bool
{
    return aquaiot_cron_podisparar($pdo, $sistemaCodigo, $tipo, $polMap, $cooldownMin);
}

// ── Registra alerta no log ────────────────────────────────────────────────────
function registrarAlerta(PDO $pdo, int $sistemaCodigo, string $tipo, float $valor, int $notificados): void {
    $pdo->prepare("
        INSERT INTO aq_alertas_disparados (sistema_codigo, tipo, valor, notificados)
        VALUES (?,?,?,?)
    ")->execute([$sistemaCodigo, $tipo, $valor, $notificados]);
    if (class_exists('PartnerWebhook', false) || is_file(__DIR__ . '/lib/Partner/PartnerWebhook.php')) {
        require_once __DIR__ . '/lib/Partner/PartnerWebhook.php';
        PartnerWebhook::onAlertaDisparado($sistemaCodigo, $tipo, $valor, $notificados);
    }
}

function cron_alertas_push_sistema(array $polMap, string $tipo, int $codigo, string $titulo, string $msg, string $url, bool $urg, ?string $webPushTag = null): array {
    if (!aquaiot_alertas_politica_push($polMap, $tipo)) {
        return ['enviados' => 0];
    }

    return PushNotification::enviarParaSistema($codigo, $titulo, $msg, $url, $urg, $webPushTag);
}

function cron_alertas_push_cliente(array $polMap, string $tipo, int $clienteId, string $titulo, string $mensagem, string $url, bool $urgente = false, ?int $excluirSistemaCodigo = null, ?string $webPushTag = null): void {
    if (!aquaiot_alertas_politica_push($polMap, $tipo)) {
        return;
    }
    PushNotification::enviarParaCliente($clienteId, $titulo, $mensagem, $url, $urgente, $excluirSistemaCodigo, $webPushTag);
}

function cron_alertas_wa_sistema(array $polMap, string $tipo, callable $log, PDO $pdo, int $codigo, array $adminIds, string $titulo, string $msg): void {
    if (!aquaiot_alertas_politica_whatsapp($polMap, $tipo)) {
        return;
    }
    aquaiot_cron_whatsapp_para_sistema($log, $pdo, $codigo, $adminIds, $titulo, $msg);
}

// ── Busca ID do dispositivo Mikrotik vinculado ao sistema ─────────────────────
function getDispositivoId(PDO $pdo, int $sistemaCodigo): ?int {
    $st = $pdo->prepare('
        SELECT d.id FROM rede_dispositivos d
        JOIN rede_dispositivos_sistemas ds ON ds.dispositivo_id = d.id
        WHERE ds.sistema_codigo = ? AND d.ativo = 1
        LIMIT 1
    ');
    $st->execute([$sistemaCodigo]);
    $row = $st->fetch();
    return $row ? (int)$row['id'] : null;
}

// ── A3: Busca IDs de todos os admins para notificações globais ────────────────
$adminIds = $pdo->query("SELECT id FROM aq_clientes WHERE admin=1 AND ativo=1")->fetchAll(PDO::FETCH_COLUMN);

// ── S10: Verifica vencimentos de contrato (roda uma vez, não por sistema) ─────
(function() use ($pdo, $log, $adminIds) {
    $hoje    = date('Y-m-d');
    $em30    = date('Y-m-d', strtotime('+30 days'));
    $stVenc  = $pdo->prepare("
        SELECT nome, DATE_FORMAT(data_instalacao + INTERVAL tempo_anos YEAR, '%Y-%m-%d') AS vence_em
        FROM aq_condominios
        WHERE tempo_anos IS NOT NULL AND tempo_anos > 0
          AND data_instalacao IS NOT NULL
          AND DATE_FORMAT(data_instalacao + INTERVAL tempo_anos YEAR, '%Y-%m-%d') BETWEEN ? AND ?
    ");
    $stVenc->execute([$hoje, $em30]);
    $vencendo = $stVenc->fetchAll(PDO::FETCH_ASSOC);
    foreach ($vencendo as $c) {
        $diasRestantes = (int)round((strtotime($c['vence_em']) - strtotime($hoje)) / 86400);
        $msg = "O contrato do condomínio \"{$c['nome']}\" vence em {$diasRestantes} dia(s) ({$c['vence_em']}).";
        require_once __DIR__ . '/lib/PushNotification.php';
        foreach ($adminIds as $adminId) {
            PushNotification::enviarParaCliente((int)$adminId, '📋 Vencimento de Contrato', $msg, '/aquaiot-v2/admin.php', true);
        }
        aquaiot_cron_whatsapp_para_admins($log, $pdo, $adminIds, '📋 Vencimento de Contrato', $msg);
        $log("S10 VENCIMENTO contrato \"{$c['nome']}\" em {$c['vence_em']} ({$diasRestantes} dias)");
    }
})();

// ── M1: Lançamento automático de manutenções agendadas ───────────────────────
(function() use ($pdo, $log, $adminIds) {
    $hoje = date('Y-m-d');
    $stVenc = $pdo->prepare("
        SELECT mc.id, mc.condominio_id, mc.auto_lancar,
               COALESCE(mc.custo_personalizado, t.custo_padrao) AS custo_efetivo,
               t.nome AS tipo_nome, t.slug AS tipo_slug, t.intervalo_meses,
               co.nome AS condominio_nome
        FROM aq_manut_contratos mc
        JOIN aq_manut_tipos t    ON t.id  = mc.tipo_id
        JOIN aq_condominios co   ON co.id = mc.condominio_id
        WHERE mc.ativo = 1
          AND mc.proxima_data IS NOT NULL
          AND mc.proxima_data <= ?
          AND mc.auto_lancar = 1
    ");
    $stVenc->execute([$hoje]);
    $vencidos = $stVenc->fetchAll(PDO::FETCH_ASSOC);

    foreach ($vencidos as $mc) {
        // Calcula próxima data
        $proxima = $mc['intervalo_meses']
            ? date('Y-m-d', strtotime($hoje . ' +' . $mc['intervalo_meses'] . ' months'))
            : null;

        // Atualiza contrato
        $pdo->prepare('UPDATE aq_manut_contratos SET ultima_realizada=?, proxima_data=?, atualizado_em=NOW() WHERE id=?')
            ->execute([$hoje, $proxima, $mc['id']]);

        // Busca sistema do condomínio
        $sisCod = $pdo->prepare('SELECT sistema_codigo FROM aq_condominio_sistemas WHERE condominio_id=? LIMIT 1');
        $sisCod->execute([$mc['condominio_id']]);
        $sis = $sisCod->fetchColumn();

        // Cria registro de manutenção
        if ($sis) {
            $pdo->prepare('INSERT INTO aq_manutencoes (sistema_codigo, tipo, data_inicio, data_fim, descricao, custo, obs, status)
                VALUES (?,?,?,?,?,?,?,\'concluido\')')
                ->execute([$sis, $mc['tipo_slug'], $hoje, $hoje,
                    $mc['tipo_nome'],
                    $mc['custo_efetivo'],
                    'Lançamento automático — cron_alertas']);
        }

        // Cria lançamento financeiro se há custo
        if ($mc['custo_efetivo'] > 0) {
            $pdo->prepare('INSERT INTO fin_servicos (condominio_id, descricao, valor, status, data_abertura)
                VALUES (?,?,?,\'aberto\',?)')
                ->execute([$mc['condominio_id'],
                    $mc['tipo_nome'] . ' — ' . $mc['condominio_nome'],
                    $mc['custo_efetivo'], $hoje]);
        }

        // Push para admins
        $msgPush = "🔧 {$mc['tipo_nome']} lançada para {$mc['condominio_nome']}.";
        if ($proxima) $msgPush .= " Próxima: {$proxima}.";
        foreach ($adminIds as $aid) {
            PushNotification::enviarParaCliente((int)$aid, '🔧 Manutenção Agendada', $msgPush, '/aquaiot-v2/admin.php', false);
        }
        aquaiot_cron_whatsapp_para_admins($log, $pdo, $adminIds, '🔧 Manutenção Agendada', $msgPush);
        $log("M1 AUTO-LANCAMENTO {$mc['tipo_nome']} — {$mc['condominio_nome']} (próxima: " . ($proxima ?: 'N/A') . ')');
    }

    // Push de aviso 7 dias antes para manutenções com auto_lancar = 0
    $em7 = date('Y-m-d', strtotime('+7 days'));
    $stAviso = $pdo->prepare("
        SELECT mc.id, t.nome AS tipo_nome, co.nome AS condominio_nome, mc.proxima_data
        FROM aq_manut_contratos mc
        JOIN aq_manut_tipos t    ON t.id  = mc.tipo_id
        JOIN aq_condominios co   ON co.id = mc.condominio_id
        WHERE mc.ativo = 1 AND mc.auto_lancar = 0
          AND mc.proxima_data = ?
    ");
    $stAviso->execute([$em7]);
    foreach ($stAviso->fetchAll(PDO::FETCH_ASSOC) as $av) {
        foreach ($adminIds as $aid) {
            PushNotification::enviarParaCliente((int)$aid, '📅 Manutenção em 7 dias',
                "{$av['tipo_nome']} — {$av['condominio_nome']} em {$av['proxima_data']}", '/aquaiot-v2/admin.php', false);
        }
        aquaiot_cron_whatsapp_para_admins($log, $pdo, $adminIds, '📅 Manutenção em 7 dias', "{$av['tipo_nome']} — {$av['condominio_nome']} em {$av['proxima_data']}");
        $log("M1 AVISO 7d {$av['tipo_nome']} — {$av['condominio_nome']} em {$av['proxima_data']}");
    }
})();

$log('Pré-checks (contratos / manutenções) concluídos.');

// ── Lógica principal ──────────────────────────────────────────────────────────
$token = monitron_token_cli();
if ($token === '') {
    $log('ERRO: falha ao obter token Monitron (monitron_token_cli vazio).');
    exit(1);
}
$log('Token Monitron obtido; a iniciar verificação por sistema...');

/** Tag Web Push estável por sistema+tipo (substitui notificação anterior no mesmo dispositivo). */
$alertPushTag = static function (int $cod, string $tipo): string {
    $t = preg_replace('/[^a-zA-Z0-9_.-]+/', '-', $tipo);
    $base = 'aqt-' . $cod . '-' . $t;

    return strlen($base) > 64 ? substr($base, 0, 64) : $base;
};

// Thresholds personalizados por sistema
$stAlerta = $pdo->prepare('SELECT * FROM aq_alertas WHERE sistema_codigo = ?');

$totalAlertas = 0;

foreach ($sistemas as $sis) {
    $codigo = (int)$sis['sistema_codigo'];
    $nome   = $sis['local_nome'] ?? "Sistema #{$codigo}";
    $hw     = $sis['tipo_hardware'] ?? 'monitron';
    $url    = '/aquaiot-v2/' . (($hw === 'mcx30' || $hw === 'mdr') ? 'dashboard_nivel.php' : 'dashboard.php') . '?sistema=' . $codigo;
    $log("  → sistema {$codigo} ({$nome}) [{$hw}]");
    try {
    $cronTraceMark($codigo, 'início iteração');

    $mcx = null;
    $polMap = aquaiot_alertas_politica_mapa($pdo, $codigo);

    // ── Branch MCX/MDR: busca última leitura do banco local ──────────────────
    if ($hw === 'mcx30' || $hw === 'mdr') {
        $mcxRow = $pdo->prepare("
            SELECT l.coletado_em, l.ai01, l.di01, l.di02, l.di03,
                   d.ai01_reservatorio,
                   d.cal_altura1, d.cal_valor1, d.cal_altura2, d.cal_valor2, d.reservatorio_altura
            FROM mcx_leituras l
            JOIN mcx_dispositivos d ON d.device_id = l.device_id
            WHERE l.sistema_codigo = ?
            ORDER BY l.id DESC LIMIT 1
        ");
        $mcxRow->execute([$codigo]);
        $mcx = $mcxRow->fetch(PDO::FETCH_ASSOC);
        $mcx = is_array($mcx) ? $mcx : null;
        $cronTraceMark($codigo, $mcx ? 'após SELECT mcx_leituras (1 linha)' : 'após SELECT mcx_leituras (0 linhas)');

        if ($mcx) {
            // Calibração de dois pontos: ai01 (raw) → altura em cm → porcentagem
            // Condições alinhadas a api/actions/client.php (nível MCX): não exigir cal_altura1/2 —
            // se estiverem NULL o cast a float equivale a 0, como no painel; antes o cron anulava % e deixava de disparar sup_aviso/sup_critico.
            $pct = null;
            if ($mcx['cal_valor1'] !== null && $mcx['cal_valor2'] !== null
                && $mcx['reservatorio_altura'] !== null
                && (float)$mcx['cal_valor2'] != (float)$mcx['cal_valor1']
                && (float)$mcx['reservatorio_altura'] > 0) {
                $a1 = (float)($mcx['cal_altura1'] ?? 0);
                $a2 = (float)($mcx['cal_altura2'] ?? 0);
                $altura = $a1
                    + ((float)$mcx['ai01'] - (float)$mcx['cal_valor1'])
                    * ($a2 - $a1)
                    / ((float)$mcx['cal_valor2'] - (float)$mcx['cal_valor1']);
                // Sem clamp 0–100: valores >100 disparam alerta de ultrapassagem (alinhado ao Monitron).
                $pct = round($altura / (float)$mcx['reservatorio_altura'] * 100, 1);
            }
            $isSup = ($mcx['ai01_reservatorio'] !== 'inferior');
            $coletadoEm = $mcx['coletado_em'] ?? null;
            $staleMin   = 0;
            if ($coletadoEm !== null && $coletadoEm !== '') {
                $tsLeitura = strtotime((string) $coletadoEm);
                if ($tsLeitura !== false) {
                    $staleMin = (int) ((time() - $tsLeitura) / 60);
                }
            }
            // Normalizar para o shape esperado pelo cron
            $status = [
                'nivel_superior'    => $isSup  ? $pct : null,
                'nivel_inferior'    => !$isSup ? $pct : null,
                'entradaAnalogica1' => $mcx['ai01'],
                'entradaAnalogica2' => null,
                '_coletado_em'      => $mcx['coletado_em'],
                '_stale_min'        => $staleMin,
            ];
        } else {
            $status = null;
        }
    } else {
        // ── Branch Monitron (padrão) ─────────────────────────────────────────
        $status = cron_alertas_normaliza_monitron_status(getStatus($codigo, $token));
    } // end branch
    $cronTraceMark($codigo, 'após telemetria (MCX/MDR ou Monitron)');

    // Busca thresholds personalizados ou usa defaults
    $stAlerta->execute([$codigo]);
    $thresh = $stAlerta->fetch(PDO::FETCH_ASSOC) ?: [];
    $thresh = aquaiot_alertas_mescla_niveis_com_defaults($pdo, $thresh);

    // ── WAN offline (Mikrotik) — antes de qualquer `continue` em !$status ──
    // Sem telemetria Monitron/MCX (ex.: internet do local caiu), o fluxo antigo
    // saltava para "Sem dados" e nunca chegava ao bloco WAN no fim do loop, logo
    // não havia linha em aq_alertas_disparados (Histórico → Alertas disparados).
    if (!aquaiot_thresh_em_manutencao($thresh)) {
        $wanAtivo     = (bool)($thresh['wan_offline_ativo']       ?? 1);
        $wanMinThresh = (int)($thresh['wan_offline_duration_min'] ?? 10);
        if ($wanAtivo) {
            $dispId = getDispositivoId($pdo, $codigo);
            if ($dispId !== null) {
                $offlineMin = aquaiot_wan_offline_minutos($pdo, $dispId);
                if ($offlineMin !== null && $offlineMin >= $wanMinThresh
                    && podisparar($pdo, $codigo, 'wan_offline', 120, $polMap)
                ) {
                    $msg = "📡 Internet offline há {$offlineMin} minutos no local.\nSistema: {$nome}";
                    $vars = ['nome' => $nome, 'codigo' => (string) $codigo, 'offline_min' => (string) $offlineMin, 'valor' => (string) $offlineMin];
                    $txt  = aquaiot_alertas_politica_texto_notificacao($polMap, 'wan_offline', '🔴 Internet Offline', '🔴 Internet Offline', $msg, $vars);
                    $res = cron_alertas_push_sistema($polMap, 'wan_offline', $codigo, $txt['titulo_push'], $txt['corpo'], $url, true, $alertPushTag($codigo, 'wan_offline'));
                    registrarAlerta($pdo, $codigo, 'wan_offline', (float)$offlineMin, $res['enviados']);
                    cron_alertas_wa_sistema($polMap, 'wan_offline', $log, $pdo, $codigo, $adminIds, $txt['titulo_wa'], $txt['corpo']);
                    $log("  [{$nome}] ALERTA wan_offline {$offlineMin}min → {$res['enviados']} notificados");
                    $totalAlertas++;
                }
            }
        }
    }
    $cronTraceMark($codigo, 'após bloco WAN');

    // ── Leitura antiga: a Monitron devolve os últimos valores mesmo com o equipamento offline há meses.
    // Com dado velho, só avisa "sem comunicação" e NÃO avalia níveis/transbordo/vazamento (seriam falsos).
    if ($status && empty($status['_stale_min'])) {
        $minDesdeLeitura = aquaiot_monitron_minutos_desde($status['data_update'] ?? null);
        $limiteOnline    = (float) ($_ENV['AQUAIOT_ONLINE_MAX_MIN'] ?? 60);
        $limiteOnline    = $limiteOnline > 0 ? $limiteOnline : 60;
        if ($minDesdeLeitura !== null && $minDesdeLeitura > $limiteOnline) {
            $ultimoDado = (string) ($status['data_update'] ?? '');
            $h = round($minDesdeLeitura / 60, 1);
            $tempoTxt = $minDesdeLeitura >= 2880 ? ((int) floor($minDesdeLeitura / 1440)) . ' dias' : $h . 'h';
            // Parado há mais de 1 dia: lembrete diário (não a cada 2 h).
            $cooldownSemCom = $minDesdeLeitura >= 1440 ? 1440 : 120;
            if ((bool) ($thresh['dados_parados_ativo'] ?? 1) && !aquaiot_thresh_em_manutencao($thresh)
                && podisparar($pdo, $codigo, 'dados_sem_retorno', $cooldownSemCom, $polMap)) {
                $msg  = "❌ Equipamento sem comunicação há {$tempoTxt} (último dado: {$ultimoDado}).\nVerifique energia e internet do gateway no local.\nSistema: {$nome}";
                $vars = ['nome' => $nome, 'codigo' => (string) $codigo, 'h' => (string) $h, 'valor' => (string) round($minDesdeLeitura)];
                $txt  = aquaiot_alertas_politica_texto_notificacao($polMap, 'dados_sem_retorno', '❌ Sem Dados', '❌ Sem Dados', $msg, $vars);
                $res  = cron_alertas_push_sistema($polMap, 'dados_sem_retorno', $codigo, $txt['titulo_push'], $txt['corpo'], $url, true, $alertPushTag($codigo, 'dados_sem_retorno'));
                registrarAlerta($pdo, $codigo, 'dados_sem_retorno', (float) round($minDesdeLeitura), $res['enviados']);
                foreach ($adminIds as $aid) {
                    cron_alertas_push_cliente($polMap, 'dados_sem_retorno', (int) $aid, $txt['titulo_cliente'], "{$nome}: " . $txt['corpo'], $url, true, null, $alertPushTag($codigo, 'dados_sem_retorno'));
                }
                cron_alertas_wa_sistema($polMap, 'dados_sem_retorno', $log, $pdo, $codigo, $adminIds, $txt['titulo_wa'], "{$nome}: {$txt['corpo']}");
                $log("  [{$nome}] ALERTA dados_sem_retorno (leitura de {$ultimoDado}, {$tempoTxt}) → {$res['enviados']} notificados");
                $totalAlertas++;
            }
            $log("  [{$nome}] Leitura antiga ({$ultimoDado}, {$tempoTxt}): níveis e limites não avaliados.");
            $pushDebugLogSistema($codigo, 'sai cedo: leitura Monitron antiga (' . $ultimoDado . ')');
            continue;
        }
    }

    // ── Alerta: API sem retorno ou dados parados por 1h ───────────────────
    $dadosParadosAtivo = (bool)($thresh['dados_parados_ativo'] ?? 1);
    if ($dadosParadosAtivo) {
        $stEst2 = $pdo->prepare('SELECT ultimo_api_ok, ultimo_sup, ultimo_inf, ultimo_sup_mudou, ultimo_inf_mudou FROM aq_vazamento_estado WHERE sistema_codigo = ?');
        $stEst2->execute([$codigo]);
        $estDados = $stEst2->fetch(PDO::FETCH_ASSOC);

        if (!$status) {
            // API não respondeu — verifica quanto tempo sem resposta
            if ($estDados && $estDados['ultimo_api_ok']) {
                $minSemApi = (time() - strtotime($estDados['ultimo_api_ok'])) / 60;
                if ($minSemApi >= 60 && podisparar($pdo, $codigo, 'dados_sem_retorno', 120, $polMap)) {
                    $h = round($minSemApi / 60, 1);
                    $msg = "❌ Sistema sem resposta da API há {$h}h.\nVerifique a conexão com o equipamento.\nSistema: {$nome}";
                    $vars = ['nome' => $nome, 'codigo' => (string) $codigo, 'h' => (string) $h, 'valor' => (string) round($minSemApi)];
                    $txt  = aquaiot_alertas_politica_texto_notificacao($polMap, 'dados_sem_retorno', '❌ Sem Dados', '❌ Sem Dados', $msg, $vars);
                    $res = cron_alertas_push_sistema($polMap, 'dados_sem_retorno', $codigo, $txt['titulo_push'], $txt['corpo'], $url, true, $alertPushTag($codigo, 'dados_sem_retorno'));
                    registrarAlerta($pdo, $codigo, 'dados_sem_retorno', (float)round($minSemApi), $res['enviados']);
                    foreach ($adminIds as $aid) {
                        cron_alertas_push_cliente($polMap, 'dados_sem_retorno', (int)$aid, $txt['titulo_cliente'], "{$nome}: " . $txt['corpo'], $url, true, null, $alertPushTag($codigo, 'dados_sem_retorno'));
                    }
                    cron_alertas_wa_sistema($polMap, 'dados_sem_retorno', $log, $pdo, $codigo, $adminIds, $txt['titulo_wa'], "{$nome}: {$txt['corpo']}");
                    $log("  [{$nome}] ALERTA dados_sem_retorno {$h}h → {$res['enviados']} notificados");
                    $totalAlertas++;
                }
            }
            $log("  [{$nome}] Sem dados do Monitron.");
            $pushDebugLogSistema($codigo, 'sai cedo: sem $status (sem telemetria Monitron/MCX neste ciclo)');
            continue;
        }

        // API respondeu — atualiza ultimo_api_ok e verifica se valores mudaram
        $supAtual = isset($status['nivel_superior']) ? (float)$status['nivel_superior'] : null;
        $infAtual = isset($status['nivel_inferior']) ? (float)$status['nivel_inferior'] : null;
        $agora2   = date('Y-m-d H:i:s');

        $supMudou = ($estDados && $estDados['ultimo_sup'] !== null && abs((float)$estDados['ultimo_sup'] - ($supAtual ?? 0)) < 0.01)
            ? ($estDados['ultimo_sup_mudou'] ?? $agora2) : $agora2;
        $infMudou = ($estDados && $estDados['ultimo_inf'] !== null && abs((float)$estDados['ultimo_inf'] - ($infAtual ?? 0)) < 0.01)
            ? ($estDados['ultimo_inf_mudou'] ?? $agora2) : $agora2;

        // Verifica dados congelados por >= 1h (dois tanques: ambos parados; um tanque: só esse)
        $dispararCongelados = false;
        $minCongelado       = 0.0;
        if ($estDados) {
            $minSupParado = ($estDados['ultimo_sup_mudou']) ? (time() - strtotime($estDados['ultimo_sup_mudou'])) / 60 : 0;
            $minInfParado = ($estDados['ultimo_inf_mudou']) ? (time() - strtotime($estDados['ultimo_inf_mudou'])) / 60 : 0;
            if ($supAtual !== null && $infAtual !== null) {
                if ($minSupParado >= 60 && $minInfParado >= 60) {
                    $dispararCongelados = true;
                    $minCongelado       = max($minSupParado, $minInfParado);
                }
            } elseif ($supAtual !== null && $infAtual === null && $minSupParado >= 60) {
                $dispararCongelados = true;
                $minCongelado       = $minSupParado;
            } elseif ($infAtual !== null && $supAtual === null && $minInfParado >= 60) {
                $dispararCongelados = true;
                $minCongelado       = $minInfParado;
            }
            if ($dispararCongelados && podisparar($pdo, $codigo, 'dados_congelados', 120, $polMap)) {
                $h = round($minCongelado / 60, 1);
                $txtSup = $supAtual !== null ? (string) $supAtual : '—';
                $txtInf = $infAtual !== null ? (string) $infAtual : '—';
                $msg = "🔄 Nenhuma variação nos sensores há {$h}h (sup:{$txtSup}% inf:{$txtInf}%).\nEquipamento pode estar offline ou com falha de leitura.\nSistema: {$nome}";
                $vars = [
                    'nome' => $nome, 'codigo' => (string) $codigo, 'h' => (string) $h,
                    'sup' => $supAtual !== null ? (string) $supAtual : '', 'inf' => $infAtual !== null ? (string) $infAtual : '',
                    'txt_sup' => $txtSup, 'txt_inf' => $txtInf, 'valor' => (string) round($minCongelado),
                ];
                $txt = aquaiot_alertas_politica_texto_notificacao($polMap, 'dados_congelados', '⚠️ Dados Congelados', '⚠️ Dados Congelados', $msg, $vars);
                $res = cron_alertas_push_sistema($polMap, 'dados_congelados', $codigo, $txt['titulo_push'], $txt['corpo'], $url, true, $alertPushTag($codigo, 'dados_congelados'));
                registrarAlerta($pdo, $codigo, 'dados_congelados', (float)round($minCongelado), $res['enviados']);
                foreach ($adminIds as $aid) {
                    cron_alertas_push_cliente($polMap, 'dados_congelados', (int)$aid, $txt['titulo_cliente'], "{$nome}: " . $txt['corpo'], $url, true, null, $alertPushTag($codigo, 'dados_congelados'));
                }
                cron_alertas_wa_sistema($polMap, 'dados_congelados', $log, $pdo, $codigo, $adminIds, $txt['titulo_wa'], "{$nome}: {$txt['corpo']}");
                $log("  [{$nome}] ALERTA dados_congelados {$h}h → {$res['enviados']} notificados");
                $totalAlertas++;
            }
        }

        // Persiste estado API
        $pdo->prepare('
            INSERT INTO aq_vazamento_estado (sistema_codigo, ultimo_api_ok, ultimo_sup, ultimo_inf, ultimo_sup_mudou, ultimo_inf_mudou)
            VALUES (?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                ultimo_api_ok    = VALUES(ultimo_api_ok),
                ultimo_sup       = VALUES(ultimo_sup),
                ultimo_inf       = VALUES(ultimo_inf),
                ultimo_sup_mudou = VALUES(ultimo_sup_mudou),
                ultimo_inf_mudou = VALUES(ultimo_inf_mudou)
        ')->execute([$codigo, $agora2, $supAtual, $infAtual, $supMudou, $infMudou]);
    } elseif (!$status) {
        $log("  [{$nome}] Sem dados do Monitron.");
        $pushDebugLogSistema($codigo, 'sai cedo: sem $status (dados_parados_ativo=0 neste ramo)');
        continue;
    }

    $cronTraceMark($codigo, 'após bloco dados parados / aq_vazamento_estado');

    // ── S2: Modo Manutenção — suspende todos os alertas do sistema ────────────
    if (!empty($thresh['manutencao_ativo'])) {
        $agora       = date('Y-m-d H:i:s');
        $manInicio   = $thresh['manutencao_inicio'];
        $manFim      = $thresh['manutencao_fim'];
        $emManutencao = (!$manInicio && !$manFim)          // ativo sem janela = sempre
            || ($manInicio && $manFim && $agora >= $manInicio && $agora <= $manFim)
            || ($manInicio && !$manFim && $agora >= $manInicio)
            || (!$manInicio && $manFim && $agora <= $manFim);
        if ($emManutencao) {
            $log("  [{$nome}] Modo manutenção ativo — alertas suspensos.");
            $pushDebugLogSistema($codigo, 'sai cedo: modo manutenção (sem alertas nem push de nível)');
            continue;
        }
    }

    $supWarn = (float)($thresh['nivel_sup_warn'] ?? NIVEL_SUP_WARN);
    $supCrit = (float)($thresh['nivel_sup_crit'] ?? NIVEL_SUP_CRIT);
    $infWarn = (float)($thresh['nivel_inf_warn'] ?? NIVEL_INF_WARN);
    $infCrit = (float)($thresh['nivel_inf_crit'] ?? NIVEL_INF_CRIT);

    // Nível superior
    $sup = isset($status['nivel_superior']) ? (float)$status['nivel_superior'] : null;
    // Nível inferior
    $inf = isset($status['nivel_inferior']) ? (float)$status['nivel_inferior'] : null;
    // Leituras brutas do sensor (entradaAnalogica1/2)
    $ea1 = isset($status['entradaAnalogica1']) ? (float)$status['entradaAnalogica1'] : null;
    $ea2 = isset($status['entradaAnalogica2']) ? (float)$status['entradaAnalogica2'] : null;

    // ── Transbordo — Monitron: EA vs /config. MCX/MDR: ai01 vs leitura de referência no topo (reservatorio_altura / calibração).
    $transbordoSupOk = false;
    $transbordoInfOk = false;
    if ($hw === 'mcx30' || $hw === 'mdr') {
        $aiTopo = ($mcx !== null) ? cron_alertas_mcx_ai01_leitura_no_topo_reservatorio($mcx) : null;
        $eaM    = $ea1;
        if ($aiTopo !== null && $eaM !== null && $mcx !== null) {
            $monSup = (($mcx['ai01_reservatorio'] ?? 'superior') !== 'inferior');
            // Paralelo ao Monitron com nivel_max_* = null: só leitura analógica acima do “full scale” calibrado.
            if ($monSup) {
                $transbordoSupOk = $eaM > $aiTopo;
            } else {
                $transbordoInfOk = $eaM > $aiTopo;
            }
        }
        if ($transbordoSupOk && podisparar($pdo, $codigo, 'sup_transbordo', 60, $polMap)) {
            $supPctTxt = $sup !== null ? (string) $sup : '—';
            $msg = "🌊 Reservatório superior — leitura AI01 em {$eaM} (referência topo físico ≈ {$aiTopo}). Nível: {$supPctTxt}% — RISCO DE TRANSBORDO!\nSistema: {$nome}";
            $vars = [
                'nome' => $nome, 'codigo' => (string) $codigo, 'ea1' => (string) $eaM, 'ea_max_sup' => (string) $aiTopo,
                'sup' => $sup !== null ? (string) $sup : '', 'nivel_max_sup' => '',
                'pct_txt' => $sup !== null ? " — nível {$sup}%" : '', 'valor' => (string) $eaM,
            ];
            $txt = aquaiot_alertas_politica_texto_notificacao($polMap, 'sup_transbordo', '🌊 Risco de Transbordo', '🌊 Transbordo', $msg, $vars);
            $res = cron_alertas_push_sistema($polMap, 'sup_transbordo', $codigo, $txt['titulo_push'], $txt['corpo'], $url, true, $alertPushTag($codigo, 'sup_transbordo'));
            registrarAlerta($pdo, $codigo, 'sup_transbordo', $eaM, $res['enviados']);
            foreach ($adminIds as $aid) {
                cron_alertas_push_cliente($polMap, 'sup_transbordo', (int)$aid, $txt['titulo_cliente'], "{$nome}: {$txt['corpo']}", $url, true, null, $alertPushTag($codigo, 'sup_transbordo'));
            }
            cron_alertas_wa_sistema($polMap, 'sup_transbordo', $log, $pdo, $codigo, $adminIds, $txt['titulo_wa'], "{$nome}: {$txt['corpo']}");
            $log("  [{$nome}] ALERTA sup_transbordo (MCX) AI01={$eaM} > ref_topo={$aiTopo} sup%={$supPctTxt} → {$res['enviados']} notificados");
            $totalAlertas++;
        }
        if ($transbordoInfOk && podisparar($pdo, $codigo, 'inf_transbordo', 60, $polMap)) {
            $infPctTxt = $inf !== null ? (string) $inf : '—';
            $msg = "🌊 Reservatório inferior — leitura AI01 em {$eaM} (referência topo físico ≈ {$aiTopo}). Nível: {$infPctTxt}% — RISCO DE TRANSBORDO!\nSistema: {$nome}";
            $vars = [
                'nome' => $nome, 'codigo' => (string) $codigo, 'ea2' => (string) $eaM, 'ea_max_inf' => (string) $aiTopo,
                'inf' => $inf !== null ? (string) $inf : '', 'nivel_max_inf' => '',
                'pct_txt' => $inf !== null ? " — nível {$inf}%" : '', 'valor' => (string) $eaM,
            ];
            $txt = aquaiot_alertas_politica_texto_notificacao($polMap, 'inf_transbordo', '🌊 Risco de Transbordo', '🌊 Transbordo', $msg, $vars);
            $res = cron_alertas_push_sistema($polMap, 'inf_transbordo', $codigo, $txt['titulo_push'], $txt['corpo'], $url, true, $alertPushTag($codigo, 'inf_transbordo'));
            registrarAlerta($pdo, $codigo, 'inf_transbordo', $eaM, $res['enviados']);
            foreach ($adminIds as $aid) {
                cron_alertas_push_cliente($polMap, 'inf_transbordo', (int)$aid, $txt['titulo_cliente'], "{$nome}: {$txt['corpo']}", $url, true, null, $alertPushTag($codigo, 'inf_transbordo'));
            }
            cron_alertas_wa_sistema($polMap, 'inf_transbordo', $log, $pdo, $codigo, $adminIds, $txt['titulo_wa'], "{$nome}: {$txt['corpo']}");
            $log("  [{$nome}] ALERTA inf_transbordo (MCX) AI01={$eaM} > ref_topo={$aiTopo} inf%={$infPctTxt} → {$res['enviados']} notificados");
            $totalAlertas++;
        }
    } elseif ($ea1 !== null || $ea2 !== null) {
        $calib = getCalibracaoEA($codigo, $token);
        $eaMaxSup    = $calib['ea_max_sup'];
        $eaMaxInf    = $calib['ea_max_inf'];
        $nivelMaxSup = $calib['nivel_max_sup'];
        $nivelMaxInf = $calib['nivel_max_inf'];
        // Transbordo: EA acima do calibrado e nível % estritamente acima do máximo (como aviso/crítico usam bandas sem disparar “no limite”).
        $transbordoSupOk = $ea1 !== null && $eaMaxSup !== null && $ea1 > $eaMaxSup
            && ($nivelMaxSup === null || ($sup !== null && $sup > $nivelMaxSup));
        $transbordoInfOk = $ea2 !== null && $eaMaxInf !== null && $ea2 > $eaMaxInf
            && ($nivelMaxInf === null || ($inf !== null && $inf > $nivelMaxInf));

        if ($transbordoSupOk && podisparar($pdo, $codigo, 'sup_transbordo', 60, $polMap)) {
            $pctTxt = ($sup !== null && $nivelMaxSup !== null) ? " — nível {$sup}% (máx. {$nivelMaxSup}%)" : '';
            $msg = "🌊 Reservatório superior — sensor EA1 em {$ea1} (máx. calibrado: {$eaMaxSup}){$pctTxt} — RISCO DE TRANSBORDO!\nSistema: {$nome}";
            $vars = [
                'nome' => $nome, 'codigo' => (string) $codigo, 'ea1' => (string) $ea1, 'ea_max_sup' => (string) $eaMaxSup,
                'sup' => $sup !== null ? (string) $sup : '', 'nivel_max_sup' => $nivelMaxSup !== null ? (string) $nivelMaxSup : '',
                'pct_txt' => $pctTxt, 'valor' => (string) $ea1,
            ];
            $txt = aquaiot_alertas_politica_texto_notificacao($polMap, 'sup_transbordo', '🌊 Risco de Transbordo', '🌊 Transbordo', $msg, $vars);
            $res = cron_alertas_push_sistema($polMap, 'sup_transbordo', $codigo, $txt['titulo_push'], $txt['corpo'], $url, true, $alertPushTag($codigo, 'sup_transbordo'));
            registrarAlerta($pdo, $codigo, 'sup_transbordo', $ea1, $res['enviados']);
            foreach ($adminIds as $aid) {
                cron_alertas_push_cliente($polMap, 'sup_transbordo', (int)$aid, $txt['titulo_cliente'], "{$nome}: {$txt['corpo']}", $url, true, null, $alertPushTag($codigo, 'sup_transbordo'));
            }
            cron_alertas_wa_sistema($polMap, 'sup_transbordo', $log, $pdo, $codigo, $adminIds, $txt['titulo_wa'], "{$nome}: {$txt['corpo']}");
            $log("  [{$nome}] ALERTA sup_transbordo EA1={$ea1} > {$eaMaxSup}" . ($nivelMaxSup !== null ? " e sup%={$sup} > {$nivelMaxSup}" : '') . " → {$res['enviados']} notificados");
            $totalAlertas++;
        }

        if ($transbordoInfOk && podisparar($pdo, $codigo, 'inf_transbordo', 60, $polMap)) {
            $pctTxt = ($inf !== null && $nivelMaxInf !== null) ? " — nível {$inf}% (máx. {$nivelMaxInf}%)" : '';
            $msg = "🌊 Reservatório inferior — sensor EA2 em {$ea2} (máx. calibrado: {$eaMaxInf}){$pctTxt} — RISCO DE TRANSBORDO!\nSistema: {$nome}";
            $vars = [
                'nome' => $nome, 'codigo' => (string) $codigo, 'ea2' => (string) $ea2, 'ea_max_inf' => (string) $eaMaxInf,
                'inf' => $inf !== null ? (string) $inf : '', 'nivel_max_inf' => $nivelMaxInf !== null ? (string) $nivelMaxInf : '',
                'pct_txt' => $pctTxt, 'valor' => (string) $ea2,
            ];
            $txt = aquaiot_alertas_politica_texto_notificacao($polMap, 'inf_transbordo', '🌊 Risco de Transbordo', '🌊 Transbordo', $msg, $vars);
            $res = cron_alertas_push_sistema($polMap, 'inf_transbordo', $codigo, $txt['titulo_push'], $txt['corpo'], $url, true, $alertPushTag($codigo, 'inf_transbordo'));
            registrarAlerta($pdo, $codigo, 'inf_transbordo', $ea2, $res['enviados']);
            foreach ($adminIds as $aid) {
                cron_alertas_push_cliente($polMap, 'inf_transbordo', (int)$aid, $txt['titulo_cliente'], "{$nome}: {$txt['corpo']}", $url, true, null, $alertPushTag($codigo, 'inf_transbordo'));
            }
            cron_alertas_wa_sistema($polMap, 'inf_transbordo', $log, $pdo, $codigo, $adminIds, $txt['titulo_wa'], "{$nome}: {$txt['corpo']}");
            $log("  [{$nome}] ALERTA inf_transbordo EA2={$ea2} > {$eaMaxInf}" . ($nivelMaxInf !== null ? " e inf%={$inf} > {$nivelMaxInf}" : '') . " → {$res['enviados']} notificados");
            $totalAlertas++;
        }
    }

    // ── Reservatório superior — ultrapassagem (>100%) > crítico (≤crit) > abaixo do “mínimo” (≤warn e >crit) ──
    if ($sup !== null) {
        if ($sup > 100.0 && podisparar($pdo, $codigo, 'sup_ultrapassagem', 60, $polMap)) {
            $msg = "🌊 Reservatório superior em {$sup}% — acima de 100% (ultrapassagem ou calibração).\nSistema: {$nome}";
            $vars = ['nome' => $nome, 'codigo' => (string) $codigo, 'sup' => (string) $sup, 'valor' => (string) $sup];
            $txt  = aquaiot_alertas_politica_texto_notificacao($polMap, 'sup_ultrapassagem', '🌊 Ultrapassagem (sup)', '🌊 Ultrapassagem (sup)', $msg, $vars, '🌊 Ultrapassagem reservatório superior');
            $res = cron_alertas_push_sistema($polMap, 'sup_ultrapassagem', $codigo, $txt['titulo_push'], $txt['corpo'], $url, true, $alertPushTag($codigo, 'sup_ultrapassagem'));
            registrarAlerta($pdo, $codigo, 'sup_ultrapassagem', $sup, $res['enviados']);
            foreach ($adminIds as $aid) {
                cron_alertas_push_cliente($polMap, 'sup_ultrapassagem', (int)$aid, $txt['titulo_cliente'], "{$nome}: " . $txt['corpo'], $url, true, null, $alertPushTag($codigo, 'sup_ultrapassagem'));
            }
            cron_alertas_wa_sistema($polMap, 'sup_ultrapassagem', $log, $pdo, $codigo, $adminIds, $txt['titulo_wa'], "{$nome}: {$txt['corpo']}");
            $log("  [{$nome}] ALERTA sup_ultrapassagem {$sup}% → {$res['enviados']} notificados");
            $totalAlertas++;
        } elseif ($sup <= $supCrit && podisparar($pdo, $codigo, 'sup_critico', null, $polMap)) {
            $msg = "🚨 Reservatório superior em {$sup}% — nível CRÍTICO (≤ {$supCrit}%).\nSistema: {$nome}";
            $vars = ['nome' => $nome, 'codigo' => (string) $codigo, 'sup' => (string) $sup, 'sup_crit' => (string) $supCrit, 'valor' => (string) $sup];
            $txt  = aquaiot_alertas_politica_texto_notificacao($polMap, 'sup_critico', '⚠️ Nível Crítico', '⚠️ Nível Crítico', $msg, $vars, '⚠️ Nível crítico (sup)');
            $res = cron_alertas_push_sistema($polMap, 'sup_critico', $codigo, $txt['titulo_push'], $txt['corpo'], $url, true, $alertPushTag($codigo, 'sup_critico'));
            registrarAlerta($pdo, $codigo, 'sup_critico', $sup, $res['enviados']);
            foreach ($adminIds as $aid) {
                cron_alertas_push_cliente($polMap, 'sup_critico', (int)$aid, $txt['titulo_cliente'], "{$nome}: " . $txt['corpo'], $url, true, null, $alertPushTag($codigo, 'sup_critico'));
            }
            cron_alertas_wa_sistema($polMap, 'sup_critico', $log, $pdo, $codigo, $adminIds, $txt['titulo_wa'], "{$nome}: {$txt['corpo']}");
            $log("  [{$nome}] ALERTA sup_critico {$sup}% → {$res['enviados']} notificados");
            $totalAlertas++;
        } elseif ($sup <= $supWarn && $sup > $supCrit && podisparar($pdo, $codigo, 'sup_aviso', null, $polMap)) {
            $msg = "⚠️ Reservatório superior em {$sup}% — abaixo do mínimo configurado ({$supWarn}%).\nSistema: {$nome}";
            $vars = ['nome' => $nome, 'codigo' => (string) $codigo, 'sup' => (string) $sup, 'sup_warn' => (string) $supWarn, 'valor' => (string) $sup];
            $txt  = aquaiot_alertas_politica_texto_notificacao($polMap, 'sup_aviso', '⚠️ Abaixo do mínimo (sup)', '⚠️ Abaixo do mínimo (sup)', $msg, $vars);
            $res = cron_alertas_push_sistema($polMap, 'sup_aviso', $codigo, $txt['titulo_push'], $txt['corpo'], $url, true, $alertPushTag($codigo, 'sup_aviso'));
            registrarAlerta($pdo, $codigo, 'sup_aviso', $sup, $res['enviados']);
            foreach ($adminIds as $aid) {
                cron_alertas_push_cliente($polMap, 'sup_aviso', (int)$aid, $txt['titulo_cliente'], "{$nome}: " . $txt['corpo'], $url, true, null, $alertPushTag($codigo, 'sup_aviso'));
            }
            cron_alertas_wa_sistema($polMap, 'sup_aviso', $log, $pdo, $codigo, $adminIds, $txt['titulo_wa'], "{$nome}: {$txt['corpo']}");
            $log("  [{$nome}] ALERTA sup_aviso {$sup}% → {$res['enviados']} notificados");
            $totalAlertas++;
        }
    }

    // ── Reservatório inferior — mesma prioridade: >100% > crítico > abaixo do mínimo ──
    if ($inf !== null) {
        if ($inf > 100.0 && podisparar($pdo, $codigo, 'inf_ultrapassagem', 60, $polMap)) {
            $msg = "🌊 Reservatório inferior em {$inf}% — acima de 100% (ultrapassagem ou calibração).\nSistema: {$nome}";
            $vars = ['nome' => $nome, 'codigo' => (string) $codigo, 'inf' => (string) $inf, 'valor' => (string) $inf];
            $txt  = aquaiot_alertas_politica_texto_notificacao($polMap, 'inf_ultrapassagem', '🌊 Ultrapassagem (inf)', '🌊 Ultrapassagem (inf)', $msg, $vars, '🌊 Ultrapassagem reservatório inferior');
            $res = cron_alertas_push_sistema($polMap, 'inf_ultrapassagem', $codigo, $txt['titulo_push'], $txt['corpo'], $url, true, $alertPushTag($codigo, 'inf_ultrapassagem'));
            registrarAlerta($pdo, $codigo, 'inf_ultrapassagem', $inf, $res['enviados']);
            foreach ($adminIds as $aid) {
                cron_alertas_push_cliente($polMap, 'inf_ultrapassagem', (int)$aid, $txt['titulo_cliente'], "{$nome}: " . $txt['corpo'], $url, true, null, $alertPushTag($codigo, 'inf_ultrapassagem'));
            }
            cron_alertas_wa_sistema($polMap, 'inf_ultrapassagem', $log, $pdo, $codigo, $adminIds, $txt['titulo_wa'], "{$nome}: {$txt['corpo']}");
            $log("  [{$nome}] ALERTA inf_ultrapassagem {$inf}% → {$res['enviados']} notificados");
            $totalAlertas++;
        } elseif ($inf <= $infCrit && podisparar($pdo, $codigo, 'inf_critico', null, $polMap)) {
            $msg = "🚨 Reservatório inferior em {$inf}% — nível CRÍTICO (≤ {$infCrit}%).\nSistema: {$nome}";
            $vars = ['nome' => $nome, 'codigo' => (string) $codigo, 'inf' => (string) $inf, 'inf_crit' => (string) $infCrit, 'valor' => (string) $inf];
            $txt  = aquaiot_alertas_politica_texto_notificacao($polMap, 'inf_critico', '⚠️ Nível Crítico', '⚠️ Nível Crítico', $msg, $vars, '⚠️ Nível crítico (inf)');
            $res = cron_alertas_push_sistema($polMap, 'inf_critico', $codigo, $txt['titulo_push'], $txt['corpo'], $url, true, $alertPushTag($codigo, 'inf_critico'));
            registrarAlerta($pdo, $codigo, 'inf_critico', $inf, $res['enviados']);
            foreach ($adminIds as $aid) {
                cron_alertas_push_cliente($polMap, 'inf_critico', (int)$aid, $txt['titulo_cliente'], "{$nome}: " . $txt['corpo'], $url, true, null, $alertPushTag($codigo, 'inf_critico'));
            }
            cron_alertas_wa_sistema($polMap, 'inf_critico', $log, $pdo, $codigo, $adminIds, $txt['titulo_wa'], "{$nome}: {$txt['corpo']}");
            $log("  [{$nome}] ALERTA inf_critico {$inf}% → {$res['enviados']} notificados");
            $totalAlertas++;
        } elseif ($inf <= $infWarn && $inf > $infCrit && podisparar($pdo, $codigo, 'inf_aviso', null, $polMap)) {
            $msg = "⚠️ Reservatório inferior em {$inf}% — abaixo do mínimo configurado ({$infWarn}%).\nSistema: {$nome}";
            $vars = ['nome' => $nome, 'codigo' => (string) $codigo, 'inf' => (string) $inf, 'inf_warn' => (string) $infWarn, 'valor' => (string) $inf];
            $txt  = aquaiot_alertas_politica_texto_notificacao($polMap, 'inf_aviso', '⚠️ Abaixo do mínimo (inf)', '⚠️ Abaixo do mínimo (inf)', $msg, $vars);
            $res = cron_alertas_push_sistema($polMap, 'inf_aviso', $codigo, $txt['titulo_push'], $txt['corpo'], $url, true, $alertPushTag($codigo, 'inf_aviso'));
            registrarAlerta($pdo, $codigo, 'inf_aviso', $inf, $res['enviados']);
            foreach ($adminIds as $aid) {
                cron_alertas_push_cliente($polMap, 'inf_aviso', (int)$aid, $txt['titulo_cliente'], "{$nome}: " . $txt['corpo'], $url, true, null, $alertPushTag($codigo, 'inf_aviso'));
            }
            cron_alertas_wa_sistema($polMap, 'inf_aviso', $log, $pdo, $codigo, $adminIds, $txt['titulo_wa'], "{$nome}: {$txt['corpo']}");
            $log("  [{$nome}] ALERTA inf_aviso {$inf}% → {$res['enviados']} notificados");
            $totalAlertas++;
        }
    }

    // ── Detecção de vazamento ─────────────────────────────────────────────
    $hidroAtual = isset($status['hidrometro1']) ? (float)$status['hidrometro1'] : null;
    $agora      = time();

    if ($hidroAtual !== null && $hidroAtual > 0) {
        $noturnoAtivo  = (bool)($thresh['vazamento_noturno_ativo'] ?? 1);
        $noturnoLh     = (float)($thresh['vazamento_noturno_lh']   ?? 20);
        $diarioAtivo   = (bool)($thresh['vazamento_diario_ativo']  ?? 1);
        $diarioFator   = (float)($thresh['vazamento_diario_fator'] ?? 2.0);

        // Busca estado persistido entre execuções do cron
        $stEst = $pdo->prepare('SELECT * FROM aq_vazamento_estado WHERE sistema_codigo = ?');
        $stEst->execute([$codigo]);
        $estado = $stEst->fetch(PDO::FETCH_ASSOC);

        $hoje          = date('Y-m-d');
        $novaDiaInicio = null;
        $novaDiaData   = null;

        // ── Regra 1: Consumo noturno (00h–05h) ────────────────────────────
        if ($noturnoAtivo) {
            $hora = (int)date('G');
            if ($hora >= 0 && $hora < 5 && $estado
                && $estado['hidro_ultimo'] !== null
                && $estado['hidro_ultimo_ts'] !== null
            ) {
                $deltaM3   = $hidroAtual - (float)$estado['hidro_ultimo'];
                $deltaHora = ($agora - strtotime($estado['hidro_ultimo_ts'])) / 3600;
                // Só calcula se delta de tempo for válido (< 30 min = no máx 6 crons perdidos)
                if ($deltaM3 > 0 && $deltaHora > 0 && $deltaHora < 0.5) {
                    $vazaoLh = round($deltaM3 / $deltaHora * 1000, 1);
                    if ($vazaoLh >= $noturnoLh && podisparar($pdo, $codigo, 'vazamento_noturno', 240, $polMap)) {
                        $msg = "Consumo noturno: {$vazaoLh} L/h (limite: {$noturnoLh} L/h)\nSistema: {$nome}";
                        $vars = ['nome' => $nome, 'codigo' => (string) $codigo, 'vazao_lh' => (string) $vazaoLh, 'limite_lh' => (string) $noturnoLh, 'valor' => (string) $vazaoLh];
                        $txt  = aquaiot_alertas_politica_texto_notificacao($polMap, 'vazamento_noturno', '💧 Possível Vazamento', '💧 Possível Vazamento', $msg, $vars);
                        $res = cron_alertas_push_sistema($polMap, 'vazamento_noturno', $codigo, $txt['titulo_push'], $txt['corpo'], $url, true, $alertPushTag($codigo, 'vazamento_noturno'));
                        registrarAlerta($pdo, $codigo, 'vazamento_noturno', $vazaoLh, $res['enviados']);
                        cron_alertas_wa_sistema($polMap, 'vazamento_noturno', $log, $pdo, $codigo, $adminIds, $txt['titulo_wa'], $txt['corpo']);
                        $log("  [{$nome}] ALERTA vazamento_noturno {$vazaoLh} L/h → {$res['enviados']} notificados");
                        $totalAlertas++;
                    }
                }
            }
        }

        // ── Regra 2: Consumo diário anômalo ───────────────────────────────
        if ($diarioAtivo) {
            if (!$estado || !$estado['hidro_dia_data'] || $estado['hidro_dia_data'] !== $hoje) {
                // Primeiro registro do dia — define ponto de partida
                $novaDiaInicio = $hidroAtual;
                $novaDiaData   = $hoje;
            } else {
                $consumoHoje = $hidroAtual - (float)$estado['hidro_dia_inicio'];
                if ($consumoHoje > 0) {
                    $stMedia = $pdo->prepare("
                        SELECT AVG(consumo_hidrometro_m3) / 30.0 AS media_diaria
                        FROM (
                            SELECT consumo_hidrometro_m3 FROM aq_resumo_mensal
                            WHERE sistema_codigo = ? AND consumo_hidrometro_m3 > 0
                              AND competencia < DATE_FORMAT(NOW(), '%Y-%m')
                            ORDER BY competencia DESC LIMIT 3
                        ) AS sub
                    ");
                    $stMedia->execute([$codigo]);
                    $mediaDiaria = (float)($stMedia->fetchColumn() ?? 0);

                    if ($mediaDiaria > 0 && $consumoHoje >= $mediaDiaria * $diarioFator) {
                        if (podisparar($pdo, $codigo, 'consumo_anomalo_diario', 1440, $polMap)) {
                            $cHF = round($consumoHoje, 2);
                            $mDF = round($mediaDiaria, 2);
                            $msg = "Consumo hoje: {$cHF} m³ ({$diarioFator}x acima da média de {$mDF} m³/dia)\nSistema: {$nome}";
                            $vars = [
                                'nome' => $nome, 'codigo' => (string) $codigo, 'consumo_hoje' => (string) $cHF, 'media_diaria' => (string) $mDF,
                                'fator' => (string) $diarioFator, 'valor' => (string) $consumoHoje,
                            ];
                            $txt  = aquaiot_alertas_politica_texto_notificacao($polMap, 'consumo_anomalo_diario', '📊 Consumo Anômalo', '📊 Consumo Anômalo', $msg, $vars);
                            $res = cron_alertas_push_sistema($polMap, 'consumo_anomalo_diario', $codigo, $txt['titulo_push'], $txt['corpo'], $url, true, $alertPushTag($codigo, 'consumo_anomalo_diario'));
                            registrarAlerta($pdo, $codigo, 'consumo_anomalo_diario', $consumoHoje, $res['enviados']);
                            cron_alertas_wa_sistema($polMap, 'consumo_anomalo_diario', $log, $pdo, $codigo, $adminIds, $txt['titulo_wa'], $txt['corpo']);
                            $log("  [{$nome}] ALERTA consumo_anomalo_diario {$cHF}m³ (média {$mDF}m³/dia) → {$res['enviados']} notificados");
                            $totalAlertas++;
                        }
                    }
                }
            }
        }

        // Persiste estado para próxima execução do cron
        $diaInicioSalvar = $novaDiaInicio ?? ($estado['hidro_dia_inicio'] ?? $hidroAtual);
        $diaDataSalvar   = $novaDiaData   ?? ($estado['hidro_dia_data']   ?? $hoje);
        $pdo->prepare('
            INSERT INTO aq_vazamento_estado
                (sistema_codigo, hidro_ultimo, hidro_ultimo_ts, hidro_dia_inicio, hidro_dia_data)
            VALUES (?, ?, FROM_UNIXTIME(?), ?, ?)
            ON DUPLICATE KEY UPDATE
                hidro_ultimo     = VALUES(hidro_ultimo),
                hidro_ultimo_ts  = VALUES(hidro_ultimo_ts),
                hidro_dia_inicio = VALUES(hidro_dia_inicio),
                hidro_dia_data   = VALUES(hidro_dia_data)
        ')->execute([$codigo, $hidroAtual, $agora, $diaInicioSalvar, $diaDataSalvar]);
    }

    // ── Falha de bomba ─────────────────────────────────────────────────────
    $bombaFalhaAtivo = (bool)($thresh['bomba_falha_ativo'] ?? 1);
    if ($bombaFalhaAtivo) {
        $saidas = [];
        try {
            $raw = $status['saidasDigitais'] ?? '[]';
            $saidas = is_array($raw) ? $raw : json_decode($raw, true) ?? [];
        } catch (\Throwable $e) {}
        $nomesB = ['Bomba 1', 'Bomba 2', 'Bomba 3'];
        foreach ($saidas as $i => $val) {
            $estado = (int)$val;
            if ($estado === 3) {
                // S8: Surto elétrico (estado=3 distinção hardware)
                if (podisparar($pdo, $codigo, "bomba{$i}_surto", 60, $polMap)) {
                    $msg = "⚡ {$nomesB[$i]} detectou SURTO ELÉTRICO.\nDesligue e verifique a proteção elétrica.\nSistema: {$nome}";
                    $tipoSurto = "bomba{$i}_surto";
                    $vars = ['nome' => $nome, 'codigo' => (string) $codigo, 'bomba_nome' => $nomesB[$i], 'indice' => (string) $i, 'valor' => (string) $i];
                    $txt  = aquaiot_alertas_politica_texto_notificacao($polMap, $tipoSurto, '⚡ Surto Elétrico', '⚡ Surto Elétrico', $msg, $vars);
                    $res = cron_alertas_push_sistema($polMap, $tipoSurto, $codigo, $txt['titulo_push'], $txt['corpo'], $url, true, $alertPushTag($codigo, $tipoSurto));
                    registrarAlerta($pdo, $codigo, $tipoSurto, (float)$i, $res['enviados']);
                    foreach ($adminIds as $aid) {
                        cron_alertas_push_cliente($polMap, $tipoSurto, (int)$aid, $txt['titulo_cliente'], "{$nome}: " . $txt['corpo'], $url, true, null, $alertPushTag($codigo, $tipoSurto));
                    }
                    cron_alertas_wa_sistema($polMap, $tipoSurto, $log, $pdo, $codigo, $adminIds, $txt['titulo_wa'], "{$nome}: {$txt['corpo']}");
                    $log("  [{$nome}] ALERTA bomba{$i}_surto → {$res['enviados']} notificados");
                    $totalAlertas++;
                }
            } elseif ($estado === 2) {
                // Falha elétrica genérica
                if (podisparar($pdo, $codigo, "bomba{$i}_falha", 60, $polMap)) {
                    $msg = "🔧 {$nomesB[$i]} reportou falha elétrica.\nVerifique o painel.\nSistema: {$nome}";
                    $tipoFalha = "bomba{$i}_falha";
                    $vars = ['nome' => $nome, 'codigo' => (string) $codigo, 'bomba_nome' => $nomesB[$i], 'indice' => (string) $i, 'valor' => (string) $i];
                    $txt  = aquaiot_alertas_politica_texto_notificacao($polMap, $tipoFalha, '⚠️ Falha de Bomba', '⚠️ Falha de Bomba', $msg, $vars);
                    $res = cron_alertas_push_sistema($polMap, $tipoFalha, $codigo, $txt['titulo_push'], $txt['corpo'], $url, true, $alertPushTag($codigo, $tipoFalha));
                    registrarAlerta($pdo, $codigo, $tipoFalha, (float)$i, $res['enviados']);
                    foreach ($adminIds as $aid) {
                        cron_alertas_push_cliente($polMap, $tipoFalha, (int)$aid, $txt['titulo_cliente'], "{$nome}: " . $txt['corpo'], $url, true, null, $alertPushTag($codigo, $tipoFalha));
                    }
                    cron_alertas_wa_sistema($polMap, $tipoFalha, $log, $pdo, $codigo, $adminIds, $txt['titulo_wa'], "{$nome}: {$txt['corpo']}");
                    $log("  [{$nome}] ALERTA bomba{$i}_falha → {$res['enviados']} notificados");
                    $totalAlertas++;
                }
            }
        }
    }

    if (!empty($cronPushDebugCodes) && in_array($codigo, $cronPushDebugCodes, true)
        && isset($status) && is_array($status)
    ) {
        $emPushMap = isset($comPush[$codigo]) ? 'sim' : 'não';
        $stale     = isset($status['_stale_min']) ? (string) (int) $status['_stale_min'] : '—';
        $supS      = isset($sup) && $sup !== null ? (string) $sup : 'null';
        $infS      = isset($inf) && $inf !== null ? (string) $inf : 'null';
        $podSupAviso  = podisparar($pdo, $codigo, 'sup_aviso', null, $polMap);
        $podSupCrit   = podisparar($pdo, $codigo, 'sup_critico', null, $polMap);
        $podSupUltra  = podisparar($pdo, $codigo, 'sup_ultrapassagem', 60, $polMap);
        $podInfAviso  = podisparar($pdo, $codigo, 'inf_aviso', null, $polMap);
        $podInfCrit   = podisparar($pdo, $codigo, 'inf_critico', null, $polMap);
        $podInfUltra  = podisparar($pdo, $codigo, 'inf_ultrapassagem', 60, $polMap);
        $yn          = static fn (bool $b): string => $b ? 'sim' : 'não';
        $log("  [push-debug] sistema {$codigo}: com_push={$emPushMap} stale_min={$stale} sup%={$supS} inf%={$infS} "
            . "limiares sup_warn={$supWarn} sup_crit={$supCrit} inf_warn={$infWarn} inf_crit={$infCrit} "
            . "podisparar sup_ultra={$yn($podSupUltra)} sup_crit={$yn($podSupCrit)} sup_aviso={$yn($podSupAviso)} "
            . "inf_ultra={$yn($podInfUltra)} inf_crit={$yn($podInfCrit)} inf_aviso={$yn($podInfAviso)}");
    }

    $log("  ← fim sistema {$codigo}");
    } catch (\Throwable $e) {
        $log('  ✗ exceção sistema ' . $codigo . ': ' . $e->getMessage() . ' @' . $e->getFile() . ':' . $e->getLine());
    }
}

$elapsed = round((microtime(true) - CRON_START) * 1000);
$log("Concluído. {$totalAlertas} alerta(s) disparado(s). ({$elapsed}ms)");
if (is_file(__DIR__ . '/lib/Partner/PartnerWebhook.php')) {
    require_once __DIR__ . '/lib/Partner/PartnerWebhook.php';
    $retries = PartnerWebhook::processRetries(40);
    if ($retries > 0) {
        $log("Partner webhooks: {$retries} retry(s) processado(s).");
    }
}
aquaiot_ops_heartbeat('cron_alertas', ['alertas' => $totalAlertas, 'ms' => (int) $elapsed]);

} finally {
    if (isset($lockFp) && is_resource($lockFp)) {
        flock($lockFp, LOCK_UN);
        fclose($lockFp);
    }
}

exit(0);