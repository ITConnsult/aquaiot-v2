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
 * uma execução demorar mais de 5 minutos (ver plano B2.1).
 */

// Garante que só rode via CLI
if (php_sapi_name() !== 'cli') { http_response_code(403); exit; }

define('CRON_START', microtime(true));
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/lib/OpsHeartbeat.php';
require_once __DIR__ . '/lib/PushNotification.php';

// ── File lock: evita execuções sobrepostas ───────────────────────────────────
$lockFile = sys_get_temp_dir() . '/aquaiot_cron_alertas.lock';
$lockFp   = fopen($lockFile, 'c');
if (!$lockFp || !flock($lockFp, LOCK_EX | LOCK_NB)) {
    echo '[' . date('Y-m-d H:i:s') . '] cron_alertas já em execução. Abortando.' . PHP_EOL;
    exit(0);
}

$log = function(string $msg): void {
    echo '[' . date('Y-m-d H:i:s') . '] ' . $msg . PHP_EOL;
};

// ── Constantes ───────────────────────────────────────────────────────────────
const COOLDOWN_MINUTOS = 30;       // Não repete o mesmo alerta por X minutos
const NIVEL_SUP_WARN   = 25.0;     // % default warning reservatório superior
const NIVEL_SUP_CRIT   = 15.0;     // % default crítico reservatório superior
const NIVEL_INF_WARN   = 25.0;     // % default warning reservatório inferior
const NIVEL_INF_CRIT   = 15.0;     // % default crítico reservatório inferior

$pdo = db();

// ── Busca todos os sistemas ativos (independente de ter push subscription) ─────
// Usa aq_permissoes para ter o local_nome; fallback para aq_condominio_sistemas sem nome
$sistemas = $pdo->query("
    SELECT cs.sistema_codigo,
           cs.tipo_hardware,
           COALESCE(
               (SELECT local_nome FROM aq_permissoes WHERE sistema_codigo = cs.sistema_codigo AND local_nome IS NOT NULL LIMIT 1),
               CONCAT('Sistema ', cs.sistema_codigo)
           ) AS local_nome
    FROM aq_condominio_sistemas cs
    WHERE cs.sistema_codigo IS NOT NULL
    GROUP BY cs.sistema_codigo
    ORDER BY cs.sistema_codigo
")->fetchAll(PDO::FETCH_ASSOC);

if (empty($sistemas)) {
    $log('Nenhum sistema cadastrado. Encerrando.');
    aquaiot_ops_heartbeat('cron_alertas', ['note' => 'empty_sistemas']);
    exit(0);
}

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

// ── Token Monitron ─────────────────────────────────────────────────────────
function getMonitronToken(): ?string {
    $tokenFile = __DIR__ . '/data/monitron_token.json';
    if (is_readable($tokenFile)) {
        $data = json_decode(file_get_contents($tokenFile), true);
        if (!empty($data['token']) && (!isset($data['expira']) || time() < $data['expira'])) {
            return $data['token'];
        }
    }

    $ch = curl_init(MONITRON_BASE . '/auth/login');
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode(['email' => MONITRON_EMAIL, 'senha' => MONITRON_SENHA]),
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 10,
        CURLOPT_SSL_VERIFYPEER => true,
    ]);
    $resp = curl_exec($ch);
    curl_close($ch);
    $data = json_decode($resp ?? '', true);
    $token = $data['token'] ?? $data['access_token'] ?? null;
    if ($token) {
        @file_put_contents($tokenFile, json_encode(['token' => $token, 'expira' => time() + 3600]));
    }
    return $token;
}

// ── Busca status de um sistema via Monitron API ───────────────────────────────
function getStatus(int $codigo, string $token): ?array {
    $ch = curl_init(MONITRON_BASE . '/sistemas/' . $codigo . '/status');
    curl_setopt_array($ch, [
        CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . $token, 'Accept: application/json'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 8,
        CURLOPT_SSL_VERIFYPEER => true,
    ]);
    $resp = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return ($code === 200 && $resp) ? json_decode($resp, true) : null;
}

// ── Busca calibração de um sistema via Monitron API (/config/{codigo}) ──────
// Retorna ['ea_max_sup' => float|null, 'ea_max_inf' => float|null]
function getCalibracaoEA(int $codigo, string $token): array {
    $ch = curl_init(MONITRON_BASE . '/config/' . $codigo);
    curl_setopt_array($ch, [
        CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . $token, 'Accept: application/json'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 8,
        CURLOPT_SSL_VERIFYPEER => true,
    ]);
    $resp = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($code !== 200 || !$resp) return ['ea_max_sup' => null, 'ea_max_inf' => null];

    $data = json_decode($resp, true);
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
    return ['ea_max_sup' => $eaMaxSup, 'ea_max_inf' => $eaMaxInf];
}

// ── Verifica cooldown — retorna true se pode disparar o alerta ────────────────
function podisparar(PDO $pdo, int $sistemaCodigo, string $tipo, int $cooldownMin = COOLDOWN_MINUTOS): bool {
    $st = $pdo->prepare("
        SELECT criado_em FROM aq_alertas_disparados
        WHERE sistema_codigo = ? AND tipo = ?
        ORDER BY criado_em DESC LIMIT 1
    ");
    $st->execute([$sistemaCodigo, $tipo]);
    $row = $st->fetch();
    if (!$row) return true;
    $diff = (time() - strtotime($row['criado_em'])) / 60;
    return $diff >= $cooldownMin;
}

// ── Registra alerta no log ────────────────────────────────────────────────────
function registrarAlerta(PDO $pdo, int $sistemaCodigo, string $tipo, float $valor, int $notificados): void {
    $pdo->prepare("
        INSERT INTO aq_alertas_disparados (sistema_codigo, tipo, valor, notificados)
        VALUES (?,?,?,?)
    ")->execute([$sistemaCodigo, $tipo, $valor, $notificados]);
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

// ── Retorna minutos de queda WAN contínua (ou null se online/sem dados) ────────
function getWanOfflineMinutos(PDO $pdo, int $dispositivoId): ?int {
    // Último registro online (dentro de 4h)
    $stOn = $pdo->prepare('
        SELECT MAX(coletado_em) AS ultimo_online
        FROM rede_metricas
        WHERE dispositivo_id = ? AND wan_status = 1
          AND coletado_em >= DATE_SUB(NOW(), INTERVAL 4 HOUR)
    ');
    $stOn->execute([$dispositivoId]);
    $ultimoOnline = $stOn->fetchColumn();

    // Início do período offline atual (após último online)
    $where = $ultimoOnline
        ? 'AND coletado_em > ?'
        : 'AND coletado_em >= DATE_SUB(NOW(), INTERVAL 4 HOUR)';
    $sql = "
        SELECT TIMESTAMPDIFF(MINUTE, MIN(coletado_em), NOW()) AS offline_min,
               MAX(coletado_em) AS ultima_leitura
        FROM rede_metricas
        WHERE dispositivo_id = ? AND wan_status = 0
          AND coletado_em >= DATE_SUB(NOW(), INTERVAL 4 HOUR)
          {$where}
    ";
    $stOff = $pdo->prepare($sql);
    $params = $ultimoOnline ? [$dispositivoId, $ultimoOnline] : [$dispositivoId];
    $stOff->execute($params);
    $row = $stOff->fetch(PDO::FETCH_ASSOC);
    if (!$row || $row['offline_min'] === null) return null;

    // Verifica se a última leitura é recente (< 15 min) para evitar alarme falso de sensor inativo
    $ultimaLeitura = $row['ultima_leitura'];
    if (!$ultimaLeitura) return null;
    $minutosDesdeUltima = (time() - strtotime($ultimaLeitura)) / 60;
    if ($minutosDesdeUltima > 15) return null; // sensor parou de reportar

    return (int)$row['offline_min'];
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
        $log("M1 AVISO 7d {$av['tipo_nome']} — {$av['condominio_nome']} em {$av['proxima_data']}");
    }
})();

// ── Lógica principal ──────────────────────────────────────────────────────────
$token = getMonitronToken();
if (!$token) { $log('ERRO: falha ao obter token Monitron.'); exit(1); }

// Thresholds personalizados por sistema
$stAlerta = $pdo->prepare('SELECT * FROM aq_alertas WHERE sistema_codigo = ?');

$totalAlertas = 0;

foreach ($sistemas as $sis) {
    $codigo = (int)$sis['sistema_codigo'];
    $nome   = $sis['local_nome'] ?? "Sistema #{$codigo}";

    // ── Branch MCX/MDR: busca última leitura do banco local ──────────────────
    $hw = $sis['tipo_hardware'] ?? 'monitron';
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

        if ($mcx) {
            // Calibração de dois pontos: ai01 (raw) → altura em cm → porcentagem
            $pct = null;
            if ($mcx['cal_valor1'] !== null && $mcx['cal_valor2'] !== null
                && $mcx['cal_altura1'] !== null && $mcx['cal_altura2'] !== null
                && $mcx['reservatorio_altura'] !== null
                && (float)$mcx['cal_valor2'] != (float)$mcx['cal_valor1']
                && (float)$mcx['reservatorio_altura'] > 0) {
                $altura = (float)$mcx['cal_altura1']
                    + ((float)$mcx['ai01'] - (float)$mcx['cal_valor1'])
                    * ((float)$mcx['cal_altura2'] - (float)$mcx['cal_altura1'])
                    / ((float)$mcx['cal_valor2'] - (float)$mcx['cal_valor1']);
                $pct = round($altura / (float)$mcx['reservatorio_altura'] * 100, 1);
                $pct = max(0, min(100, $pct));
            }
            $isSup = ($mcx['ai01_reservatorio'] !== 'inferior');
            // Normalizar para o shape esperado pelo cron
            $status = [
                'nivel_superior'    => $isSup  ? $pct : null,
                'nivel_inferior'    => !$isSup ? $pct : null,
                'entradaAnalogica1' => $mcx['ai01'],
                'entradaAnalogica2' => null,
                '_coletado_em'      => $mcx['coletado_em'],
                '_stale_min'        => (int)((time() - strtotime($mcx['coletado_em'])) / 60),
            ];
        } else {
            $status = null;
        }
    } else {
    // ── Branch Monitron (padrão) ─────────────────────────────────────────────
    $status = getStatus($codigo, $token);
    } // end branch

    // Busca thresholds personalizados ou usa defaults
    $stAlerta->execute([$codigo]);
    $thresh = $stAlerta->fetch(PDO::FETCH_ASSOC);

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
                if ($minSemApi >= 60 && podisparar($pdo, $codigo, 'dados_sem_retorno', 120)) {
                    $h = round($minSemApi / 60, 1);
                    $msg = "❌ Sistema sem resposta da API há {$h}h.\nVerifique a conexão com o equipamento.\nSistema: {$nome}";
                    $res = PushNotification::enviarParaSistema($codigo, '❌ Sem Dados', $msg, $url, true);
                    registrarAlerta($pdo, $codigo, 'dados_sem_retorno', (float)round($minSemApi), $res['enviados']);
                    foreach ($adminIds as $aid) { PushNotification::enviarParaCliente((int)$aid, '❌ Sem Dados', "{$nome}: " . $msg, $url, true); }
                    $log("  [{$nome}] ALERTA dados_sem_retorno {$h}h → {$res['enviados']} notificados");
                    $totalAlertas++;
                }
            }
            $log("  [{$nome}] Sem dados do Monitron.");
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

        // Verifica dados congelados por >= 1h (só quando ambos os sensores têm valores e estão iguais)
        if ($supAtual !== null && $infAtual !== null && $estDados) {
            $minSupParado = ($estDados['ultimo_sup_mudou']) ? (time() - strtotime($estDados['ultimo_sup_mudou'])) / 60 : 0;
            $minInfParado = ($estDados['ultimo_inf_mudou']) ? (time() - strtotime($estDados['ultimo_inf_mudou'])) / 60 : 0;
            if ($minSupParado >= 60 && $minInfParado >= 60 && podisparar($pdo, $codigo, 'dados_congelados', 120)) {
                $h = round(max($minSupParado, $minInfParado) / 60, 1);
                $msg = "🔄 Nenhuma variação nos sensores há {$h}h (sup:{$supAtual}% inf:{$infAtual}%).\nEquipamento pode estar offline ou com falha de leitura.\nSistema: {$nome}";
                $res = PushNotification::enviarParaSistema($codigo, '⚠️ Dados Congelados', $msg, $url, true);
                registrarAlerta($pdo, $codigo, 'dados_congelados', (float)round(max($minSupParado, $minInfParado)), $res['enviados']);
                foreach ($adminIds as $aid) { PushNotification::enviarParaCliente((int)$aid, '⚠️ Dados Congelados', "{$nome}: " . $msg, $url, true); }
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
        continue;
    }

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

    $urlBase = ($hw === 'mcx30' || $hw === 'mdr') ? 'dashboard_nivel.php' : 'dashboard.php';
    $url = '/aquaiot-v2/' . $urlBase . '?sistema=' . $codigo;

    // ── Transbordo — compara EA com valor de calibração "tanque cheio" ────
    // Só dispara se os valores brutos do sensor existirem e superarem o limite calibrado
    if ($ea1 !== null || $ea2 !== null) {
        $calib = getCalibracaoEA($codigo, $token);
        $eaMaxSup = $calib['ea_max_sup'];
        $eaMaxInf = $calib['ea_max_inf'];

        if ($ea1 !== null && $eaMaxSup !== null && $ea1 > $eaMaxSup && podisparar($pdo, $codigo, 'sup_transbordo', 60)) {
            $msg = "🌊 Reservatório superior — sensor EA1 em {$ea1} (máx. calibrado: {$eaMaxSup}) — RISCO DE TRANSBORDO!\nSistema: {$nome}";
            $res = PushNotification::enviarParaSistema($codigo, '🌊 Risco de Transbordo', $msg, $url, true);
            registrarAlerta($pdo, $codigo, 'sup_transbordo', $ea1, $res['enviados']);
            foreach ($adminIds as $aid) { PushNotification::enviarParaCliente((int)$aid, '🌊 Transbordo', "{$nome}: {$msg}", $url, true); }
            $log("  [{$nome}] ALERTA sup_transbordo EA1={$ea1} > {$eaMaxSup} → {$res['enviados']} notificados");
            $totalAlertas++;
        }

        if ($ea2 !== null && $eaMaxInf !== null && $ea2 > $eaMaxInf && podisparar($pdo, $codigo, 'inf_transbordo', 60)) {
            $msg = "🌊 Reservatório inferior — sensor EA2 em {$ea2} (máx. calibrado: {$eaMaxInf}) — RISCO DE TRANSBORDO!\nSistema: {$nome}";
            $res = PushNotification::enviarParaSistema($codigo, '🌊 Risco de Transbordo', $msg, $url, true);
            registrarAlerta($pdo, $codigo, 'inf_transbordo', $ea2, $res['enviados']);
            foreach ($adminIds as $aid) { PushNotification::enviarParaCliente((int)$aid, '🌊 Transbordo', "{$nome}: {$msg}", $url, true); }
            $log("  [{$nome}] ALERTA inf_transbordo EA2={$ea2} > {$eaMaxInf} → {$res['enviados']} notificados");
            $totalAlertas++;
        }
    }

    // ── Reservatório superior ──────────────────────────────────────────────
    if ($sup !== null) {
        if ($sup <= $supCrit && podisparar($pdo, $codigo, 'sup_critico')) {
            $msg = "🚨 Reservatório superior em {$sup}% — nível CRÍTICO!\nSistema: {$nome}";
            $res = PushNotification::enviarParaSistema($codigo, '⚠️ Nível Crítico', $msg, $url, true);
            registrarAlerta($pdo, $codigo, 'sup_critico', $sup, $res['enviados']);
            // A3: notificar todos os admins (admin recebe alertas de todos os sistemas)
            foreach ($adminIds as $aid) { PushNotification::enviarParaCliente((int)$aid, '⚠️ Nível Crítico', "{$nome}: " . $msg, $url, true); }
            $log("  [{$nome}] ALERTA sup_critico {$sup}% → {$res['enviados']} notificados");
            $totalAlertas++;
        } elseif ($sup <= $supWarn && $sup > $supCrit && podisparar($pdo, $codigo, 'sup_aviso')) {
            $msg = "⚠️ Reservatório superior em {$sup}% — nível baixo.\nSistema: {$nome}";
            $res = PushNotification::enviarParaSistema($codigo, '⚠️ Nível Baixo', $msg, $url, true);
            registrarAlerta($pdo, $codigo, 'sup_aviso', $sup, $res['enviados']);
            foreach ($adminIds as $aid) { PushNotification::enviarParaCliente((int)$aid, '⚠️ Nível Baixo', "{$nome}: " . $msg, $url, true); }
            $log("  [{$nome}] ALERTA sup_aviso {$sup}% → {$res['enviados']} notificados");
            $totalAlertas++;
        }
    }

    // ── Reservatório inferior ──────────────────────────────────────────────
    if ($inf !== null) {
        if ($inf <= $infCrit && podisparar($pdo, $codigo, 'inf_critico')) {
            $msg = "🚨 Reservatório inferior em {$inf}% — nível CRÍTICO!\nSistema: {$nome}";
            $res = PushNotification::enviarParaSistema($codigo, '⚠️ Nível Crítico', $msg, $url, true);
            registrarAlerta($pdo, $codigo, 'inf_critico', $inf, $res['enviados']);
            foreach ($adminIds as $aid) { PushNotification::enviarParaCliente((int)$aid, '⚠️ Nível Crítico', "{$nome}: " . $msg, $url, true); }
            $log("  [{$nome}] ALERTA inf_critico {$inf}% → {$res['enviados']} notificados");
            $totalAlertas++;
        } elseif ($inf <= $infWarn && $inf > $infCrit && podisparar($pdo, $codigo, 'inf_aviso')) {
            $msg = "⚠️ Reservatório inferior em {$inf}% — nível baixo.\nSistema: {$nome}";
            $res = PushNotification::enviarParaSistema($codigo, '⚠️ Nível Baixo', $msg, $url, true);
            registrarAlerta($pdo, $codigo, 'inf_aviso', $inf, $res['enviados']);
            foreach ($adminIds as $aid) { PushNotification::enviarParaCliente((int)$aid, '⚠️ Nível Baixo', "{$nome}: " . $msg, $url, true); }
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
                    if ($vazaoLh >= $noturnoLh && podisparar($pdo, $codigo, 'vazamento_noturno', 240)) {
                        $msg = "Consumo noturno: {$vazaoLh} L/h (limite: {$noturnoLh} L/h)\nSistema: {$nome}";
                        $res = PushNotification::enviarParaSistema($codigo, '💧 Possível Vazamento', $msg, $url, true);
                        registrarAlerta($pdo, $codigo, 'vazamento_noturno', $vazaoLh, $res['enviados']);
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
                        if (podisparar($pdo, $codigo, 'consumo_anomalo_diario', 1440)) {
                            $cHF = round($consumoHoje, 2);
                            $mDF = round($mediaDiaria, 2);
                            $msg = "Consumo hoje: {$cHF} m³ ({$diarioFator}x acima da média de {$mDF} m³/dia)\nSistema: {$nome}";
                            $res = PushNotification::enviarParaSistema($codigo, '📊 Consumo Anômalo', $msg, $url, true);
                            registrarAlerta($pdo, $codigo, 'consumo_anomalo_diario', $consumoHoje, $res['enviados']);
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
                if (podisparar($pdo, $codigo, "bomba{$i}_surto", 60)) {
                    $msg = "⚡ {$nomesB[$i]} detectou SURTO ELÉTRICO.\nDesligue e verifique a proteção elétrica.\nSistema: {$nome}";
                    $res = PushNotification::enviarParaSistema($codigo, '⚡ Surto Elétrico', $msg, $url, true);
                    registrarAlerta($pdo, $codigo, "bomba{$i}_surto", (float)$i, $res['enviados']);
                    foreach ($adminIds as $aid) { PushNotification::enviarParaCliente((int)$aid, '⚡ Surto Elétrico', "{$nome}: " . $msg, $url, true); }
                    $log("  [{$nome}] ALERTA bomba{$i}_surto → {$res['enviados']} notificados");
                    $totalAlertas++;
                }
            } elseif ($estado === 2) {
                // Falha elétrica genérica
                if (podisparar($pdo, $codigo, "bomba{$i}_falha", 60)) {
                    $msg = "🔧 {$nomesB[$i]} reportou falha elétrica.\nVerifique o painel.\nSistema: {$nome}";
                    $res = PushNotification::enviarParaSistema($codigo, '⚠️ Falha de Bomba', $msg, $url, true);
                    registrarAlerta($pdo, $codigo, "bomba{$i}_falha", (float)$i, $res['enviados']);
                    foreach ($adminIds as $aid) { PushNotification::enviarParaCliente((int)$aid, '⚠️ Falha de Bomba', "{$nome}: " . $msg, $url, true); }
                    $log("  [{$nome}] ALERTA bomba{$i}_falha → {$res['enviados']} notificados");
                    $totalAlertas++;
                }
            }
        }
    }

    // ── WAN offline (Mikrotik) ─────────────────────────────────────────────
    $wanAtivo      = (bool)($thresh['wan_offline_ativo']        ?? 1);
    $wanMinThresh  = (int)($thresh['wan_offline_duration_min']   ?? 10);
    if ($wanAtivo) {
        $dispId = getDispositivoId($pdo, $codigo);
        if ($dispId !== null) {
            $offlineMin = getWanOfflineMinutos($pdo, $dispId);
            if ($offlineMin !== null && $offlineMin >= $wanMinThresh
                && podisparar($pdo, $codigo, 'wan_offline', 120)
            ) {
                $msg = "📡 Internet offline há {$offlineMin} minutos no local.\nSistema: {$nome}";
                $res = PushNotification::enviarParaSistema($codigo, '🔴 Internet Offline', $msg, $url, true);
                registrarAlerta($pdo, $codigo, 'wan_offline', (float)$offlineMin, $res['enviados']);
                $log("  [{$nome}] ALERTA wan_offline {$offlineMin}min → {$res['enviados']} notificados");
                $totalAlertas++;
            }
        }
    }
}

$elapsed = round((microtime(true) - CRON_START) * 1000);
$log("Concluído. {$totalAlertas} alerta(s) disparado(s). ({$elapsed}ms)");
aquaiot_ops_heartbeat('cron_alertas', ['alertas' => $totalAlertas, 'ms' => (int) $elapsed]);
exit(0);