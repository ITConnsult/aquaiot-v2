<?php
/**
 * AquaIOT — API: Métricas de Rede
 * Actions: rede_status, rede_sistemas_listar, rede_dispositivos_listar,
 *          rede_dispositivo_salvar, rede_dispositivo_excluir
 */

$user = session_cliente();

// ── rede_sistemas_listar — lista sistemas disponíveis excluindo "Teste" ───────
if ($action === 'rede_sistemas_listar') {
    require_admin();
    $pdo = db();

    // Dispositivo sendo editado (se vier) — seus sistemas próprios continuam visíveis
    $dispositivoId = intval($_GET['dispositivo_id'] ?? 0);

    // Sistemas já vinculados a OUTRO dispositivo (não devem aparecer na lista)
    $vinculadosStmt = $pdo->prepare(
        'SELECT rds.sistema_codigo
         FROM rede_dispositivos_sistemas rds
         WHERE rds.dispositivo_id != ?'
    );
    $vinculadosStmt->execute([$dispositivoId]);
    $jaVinculados = array_column($vinculadosStmt->fetchAll(PDO::FETCH_ASSOC), 'sistema_codigo');

    // Fonte principal: cache do Monitron (contém todos os sistemas reais)
    $cacheRow = $pdo->query("SELECT token FROM aq_config WHERE chave = 'cache_sistemas_monitron' LIMIT 1")->fetch();
    $sistemas = [];

    if ($cacheRow) {
        $data = json_decode($cacheRow['token'], true) ?? [];
        foreach ($data['sistemas'] ?? [] as $s) {
            $nome = $s['local_nome'] ?? $s['local'] ?? '';
            // Exclui sistemas de Teste e já vinculados a outro dispositivo
            if (stripos($nome, 'Teste') !== false || empty($nome)) continue;
            if (in_array((int)$s['codigo'], $jaVinculados)) continue;
            $sistemas[] = ['sistema_codigo' => (string)$s['codigo'], 'local_nome' => $nome];
        }
        // Ordena por nome
        usort($sistemas, fn($a, $b) => strcmp($a['local_nome'], $b['local_nome']));
    }

    // Fallback: aq_permissoes (caso cache não exista)
    if (empty($sistemas)) {
        $ph  = $jaVinculados ? implode(',', array_fill(0, count($jaVinculados), '?')) : '0';
        $sql = "SELECT p.sistema_codigo, MIN(p.local_nome) AS local_nome
                FROM aq_permissoes p
                WHERE p.local_nome NOT LIKE '%Teste%'
                  AND p.local_nome NOT LIKE '%teste%'
                  AND p.local_nome IS NOT NULL
                  AND p.local_nome != ''
                  AND p.sistema_codigo NOT IN ($ph)
                GROUP BY p.sistema_codigo
                ORDER BY local_nome";
        $st = $pdo->prepare($sql);
        $st->execute($jaVinculados ?: [0]);
        $sistemas = $st->fetchAll(PDO::FETCH_ASSOC);
    }

    json_out(['sistemas' => $sistemas]);
}

// ── rede_wan — retorna apenas status WAN + latência para o dashboard ─────────
if ($action === 'rede_wan') {
    $sistemaCodigo = (int)($_GET['codigo'] ?? $input['codigo'] ?? 0);
    if (!$sistemaCodigo) json_out(['sem_dispositivo' => true]);

    $pdo = db();

    // Verifica acesso: permissão OU dono do MikroTik vinculado ao sistema
    if (!$user['admin'] && !cliente_tem_acesso_sistema_rede((int) $user['id'], $sistemaCodigo)) {
        json_out(['sem_dispositivo' => true]);
    }

    // Busca dispositivo vinculado ao sistema
    $st = $pdo->prepare('
        SELECT d.id FROM rede_dispositivos d
        JOIN rede_dispositivos_sistemas ds ON ds.dispositivo_id = d.id
        WHERE ds.sistema_codigo = ? AND d.ativo = 1
        LIMIT 1
    ');
    $st->execute([$sistemaCodigo]);
    $dev = $st->fetch(PDO::FETCH_ASSOC);

    if (!$dev) { json_out(['sem_dispositivo' => true]); }

    // Última métrica
    $m = $pdo->prepare('
        SELECT wan_status, latencia_ms, coletado_em
        FROM rede_metricas
        WHERE dispositivo_id = ?
        ORDER BY coletado_em DESC
        LIMIT 1
    ');
    $m->execute([$dev['id']]);
    $metrica = $m->fetch(PDO::FETCH_ASSOC);

    if (!$metrica) { json_out(['sem_dispositivo' => false, 'sem_dados' => true]); }

    // Conta quedas hoje (transições 1→0 desde meia-noite)
    $qh = $pdo->prepare('
        SELECT COUNT(*) AS cnt FROM (
            SELECT wan_status,
                   LAG(COALESCE(wan_status,0)) OVER (ORDER BY coletado_em) AS prev
            FROM rede_metricas
            WHERE dispositivo_id = ? AND coletado_em >= CURDATE()
        ) t WHERE wan_status = 0 AND prev = 1
    ');
    $qh->execute([$dev['id']]);
    $quedas_hoje = (int)($qh->fetchColumn() ?: 0);

    json_out([
        'sem_dispositivo' => false,
        'sem_dados'       => false,
        'wan_status'      => $metrica['wan_status'] !== null ? (int)$metrica['wan_status'] : null,
        'latencia_ms'     => $metrica['latencia_ms'] !== null ? (float)$metrica['latencia_ms'] : null,
        'coletado_em'     => $metrica['coletado_em'],
        'quedas_hoje'     => $quedas_hoje,
    ]);
}

// ── rede_status — retorna métricas mais recentes + histórico ─────────────────
if ($action === 'rede_status') {
    $dispositivoId = (int)($input['dispositivo_id'] ?? $_GET['dispositivo_id'] ?? 0);
    $sistemaCodigo = (int)($input['sistema_codigo'] ?? $_GET['sistema_codigo'] ?? 0);

    $pdo = db();

    // Localiza dispositivo pelo sistema_codigo (via junction) ou por id direto
    if ($dispositivoId > 0) {
        if (!$user['admin']) {
            $ck = $pdo->prepare('
                SELECT 1 FROM rede_dispositivos d
                JOIN rede_dispositivos_sistemas ds ON ds.dispositivo_id = d.id
                WHERE d.id = ? AND d.ativo = 1 AND (
                    d.cliente_id = ?
                    OR EXISTS (
                        SELECT 1 FROM aq_permissoes p
                        WHERE p.cliente_id = ? AND p.sistema_codigo = ds.sistema_codigo
                    )
                )
                LIMIT 1
            ');
            $ck->execute([$dispositivoId, $user['id'], $user['id']]);
            if (!$ck->fetch()) {
                json_out(['error' => 'Acesso negado'], 403);
            }
        }
        $devSt = $pdo->prepare('SELECT * FROM rede_dispositivos WHERE id = ? AND ativo = 1');
        $devSt->execute([$dispositivoId]);
    } elseif ($sistemaCodigo > 0) {
        if (!$user['admin'] && !cliente_tem_acesso_sistema_rede((int) $user['id'], $sistemaCodigo)) {
            json_out(['error' => 'Acesso negado'], 403);
        }
        $devSt = $pdo->prepare("
            SELECT d.* FROM rede_dispositivos d
            JOIN rede_dispositivos_sistemas ds ON ds.dispositivo_id = d.id
            WHERE ds.sistema_codigo = ? AND d.ativo = 1
            LIMIT 1
        ");
        $devSt->execute([$sistemaCodigo]);
    } else {
        json_out(['error' => 'dispositivo_id ou sistema_codigo obrigatório'], 400);
    }

    $dispositivo = $devSt->fetch(PDO::FETCH_ASSOC);
    if (!$dispositivo) {
        json_out(['error' => 'Nenhum dispositivo de rede configurado.'], 404);
    }

    $devId = (int)$dispositivo['id'];

    // ── Última métrica coletada ─────────────────────────────────────────────
    $ultimaSt = $pdo->prepare('
        SELECT * FROM rede_metricas
        WHERE dispositivo_id = ?
        ORDER BY coletado_em DESC
        LIMIT 1
    ');
    $ultimaSt->execute([$devId]);
    $ultima = $ultimaSt->fetch(PDO::FETCH_ASSOC);

    if (!$ultima) {
        json_out(['error' => 'Aguardando primeira coleta do coletor.', 'dispositivo' => $dispositivo['nome']], 202);
    }

    // ── Histórico 24h agrupado por hora ────────────────────────────────────
    $hist24St = $pdo->prepare('
        SELECT
            DATE_FORMAT(coletado_em, \'%Y-%m-%d %H:00:00\') AS hora,
            ROUND(AVG(banda_rx_kbps), 1)  AS rx_kbps,
            ROUND(AVG(banda_tx_kbps), 1)  AS tx_kbps,
            ROUND(AVG(cpu_pct))            AS cpu,
            ROUND(AVG(latencia_ms), 1)     AS latencia,
            MIN(COALESCE(wan_status, 0))    AS wan_min
        FROM rede_metricas
        WHERE dispositivo_id = ?
          AND coletado_em >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
        GROUP BY hora
        ORDER BY hora ASC
    ');
    $hist24St->execute([$devId]);
    $historico24h = $hist24St->fetchAll(PDO::FETCH_ASSOC);

    // ── Quedas nos últimos 7 dias ───────────────────────────────────────────
    $quedas7dSt = $pdo->prepare('
        SELECT coletado_em, COALESCE(wan_status, 0) AS wan_status,
               LAG(COALESCE(wan_status, 0)) OVER (ORDER BY coletado_em) AS prev_status
        FROM rede_metricas
        WHERE dispositivo_id = ?
          AND coletado_em >= DATE_SUB(NOW(), INTERVAL 7 DAY)
        ORDER BY coletado_em
    ');
    $quedas7dSt->execute([$devId]);
    $transicoes = $quedas7dSt->fetchAll(PDO::FETCH_ASSOC);

    $quedas = [];
    $quedaAberta = null;
    foreach ($transicoes as $t) {
        if ($t['prev_status'] === null) continue;
        if ((int)$t['wan_status'] === 0 && (int)$t['prev_status'] === 1) {
            $quedaAberta = $t['coletado_em'];
        } elseif ((int)$t['wan_status'] === 1 && (int)$t['prev_status'] === 0) {
            $inicio = $quedaAberta ?? $t['coletado_em'];
            $fim    = $t['coletado_em'];
            $durSeg = strtotime($fim) - strtotime($inicio);
            $quedas[] = ['inicio' => $inicio, 'fim' => $fim, 'duracao' => formatarDuracao($durSeg)];
            $quedaAberta = null;
        }
    }
    if ($quedaAberta !== null) {
        $durSeg = time() - strtotime($quedaAberta);
        $quedas[] = ['inicio' => $quedaAberta, 'fim' => null, 'duracao' => formatarDuracao($durSeg) . ' (em curso)'];
    }

    // ── RAM percentual ──────────────────────────────────────────────────────
    $ramPct = null;
    if (!empty($ultima['ram_total_kb']) && !empty($ultima['ram_livre_kb'])) {
        $ramPct = round((1 - $ultima['ram_livre_kb'] / $ultima['ram_total_kb']) * 100);
    }

    json_out([
        'dispositivo'        => $dispositivo['nome'],
        'wan_status'         => $ultima['wan_status'] !== null ? (int)$ultima['wan_status'] : null,
        'uptime_segundos'    => $ultima['uptime_segundos'] ? (int)$ultima['uptime_segundos'] : null,
        'uptime_formatado'   => $ultima['uptime_segundos'] ? formatarUptime((int)$ultima['uptime_segundos']) : null,
        'banda_rx_kbps'      => $ultima['banda_rx_kbps'] !== null ? (float)$ultima['banda_rx_kbps'] : null,
        'banda_tx_kbps'      => $ultima['banda_tx_kbps'] !== null ? (float)$ultima['banda_tx_kbps'] : null,
        'cpu_pct'            => $ultima['cpu_pct'] !== null ? (int)$ultima['cpu_pct'] : null,
        'ram_pct'            => $ramPct,
        'ram_livre_kb'       => $ultima['ram_livre_kb'] !== null ? (int)$ultima['ram_livre_kb'] : null,
        'temperatura'        => $ultima['temperatura'] !== null ? (float)$ultima['temperatura'] : null,
        'voltagem'           => $ultima['voltagem'] !== null ? (float)$ultima['voltagem'] : null,
        'latencia_ms'        => $ultima['latencia_ms'] !== null ? (float)$ultima['latencia_ms'] : null,
        'perda_pacotes_pct'  => $ultima['perda_pacotes_pct'] !== null ? (float)$ultima['perda_pacotes_pct'] : null,
        'historico_24h'      => $historico24h,
        'quedas_7d'          => $quedas,
        'ultima_atualizacao' => $ultima['coletado_em'],
    ]);
}

// ── rede_dispositivos_listar — admin lista todos ──────────────────────────────
if ($action === 'rede_dispositivos_listar') {
    require_admin();
    $pdo = db();

    $devs = $pdo->query('SELECT * FROM rede_dispositivos ORDER BY nome')->fetchAll(PDO::FETCH_ASSOC);

    // Para cada dispositivo, busca os sistemas vinculados
    $stSis = $pdo->prepare("
        SELECT ds.sistema_codigo, COALESCE(p.local_nome, CONCAT('#', ds.sistema_codigo)) AS local_nome
        FROM rede_dispositivos_sistemas ds
        LEFT JOIN aq_permissoes p ON p.sistema_codigo = ds.sistema_codigo
        WHERE ds.dispositivo_id = ?
        GROUP BY ds.sistema_codigo
        ORDER BY local_nome
    ");
    foreach ($devs as &$d) {
        $stSis->execute([$d['id']]);
        $d['sistemas'] = $stSis->fetchAll(PDO::FETCH_ASSOC);
        // Decodifica JSON de observacao para o frontend
        $d['observacao'] = $d['observacao'] ? json_decode($d['observacao'], true) : null;
        // Não expõe senha do RouterOS
        unset($d['routeros_pass']);
    }
    unset($d);

    json_out(['dispositivos' => $devs]);
}

// ── rede_dispositivo_salvar — somente admin ───────────────────────────────────
if ($action === 'rede_dispositivo_salvar') {
    require_admin();

    $id        = (int)($input['id'] ?? 0);
    $nome      = trim($input['nome'] ?? '');
    $ipVpn     = trim($input['ip_vpn'] ?? '');
    $community = trim($input['snmp_community'] ?? 'public');
    $version   = in_array($input['snmp_version'] ?? '', ['2c', '3'], true) ? (string)$input['snmp_version'] : '2c';
    $port      = max(1, min(65535, (int)($input['snmp_port'] ?? 161)));
    $wanIface  = trim($input['wan_interface'] ?? 'ether1');
    $ativo     = (int)!empty($input['ativo']);
    $sistemas  = array_filter(array_map('intval', (array)($input['sistemas'] ?? [])));
    $rosUser   = trim($input['routeros_user'] ?? '') ?: null;
    $rosPass   = trim($input['routeros_pass'] ?? '') ?: null;
    $rosPort   = max(1, min(65535, (int)($input['routeros_port'] ?? 80)));
    $observacao = isset($input['observacao']) ? json_encode($input['observacao'], JSON_UNESCAPED_UNICODE) : null;

    if (!$nome || !$ipVpn) {
        json_out(['error' => 'nome e ip_vpn são obrigatórios.'], 400);
    }

    // Valida IP VPN: apenas RFC1918
    if (!filter_var($ipVpn, FILTER_VALIDATE_IP) ||
        filter_var($ipVpn, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE)
    ) {
        json_out(['error' => 'ip_vpn deve ser um endereço IP privado (VPN).'], 400);
    }

    $pdo = db();

    if ($id > 0) {
        if ($rosPass !== null) {
            $pdo->prepare('
                UPDATE rede_dispositivos
                SET nome=?, ip_vpn=?, snmp_community=?, snmp_version=?, snmp_port=?, wan_interface=?,
                    routeros_user=?, routeros_pass=?, routeros_port=?, ativo=?, observacao=?
                WHERE id=?
            ')->execute([$nome, $ipVpn, $community, $version, $port, $wanIface, $rosUser, $rosPass, $rosPort, $ativo, $observacao, $id]);
        } else {
            $pdo->prepare('
                UPDATE rede_dispositivos
                SET nome=?, ip_vpn=?, snmp_community=?, snmp_version=?, snmp_port=?, wan_interface=?,
                    routeros_user=?, routeros_port=?, ativo=?, observacao=?
                WHERE id=?
            ')->execute([$nome, $ipVpn, $community, $version, $port, $wanIface, $rosUser, $rosPort, $ativo, $observacao, $id]);
        }
    } else {
        $pdo->prepare('
            INSERT INTO rede_dispositivos (nome, ip_vpn, snmp_community, snmp_version, snmp_port, wan_interface,
                routeros_user, routeros_pass, routeros_port, ativo, observacao)
            VALUES (?,?,?,?,?,?,?,?,?,?,?)
        ')->execute([$nome, $ipVpn, $community, $version, $port, $wanIface, $rosUser, $rosPass, $rosPort, $ativo, $observacao]);
        $id = (int)$pdo->lastInsertId();
    }

    // Atualiza vínculos com sistemas: apaga os antigos e reinsere
    $pdo->prepare('DELETE FROM rede_dispositivos_sistemas WHERE dispositivo_id = ?')->execute([$id]);
    if (!empty($sistemas)) {
        $ins = $pdo->prepare('INSERT IGNORE INTO rede_dispositivos_sistemas (dispositivo_id, sistema_codigo) VALUES (?,?)');
        foreach ($sistemas as $cod) {
            if ($cod > 0) $ins->execute([$id, $cod]);
        }
    }

    json_out(['ok' => true, 'id' => $id]);
}

// ── rede_dispositivo_testar — teste rápido de conectividade SNMP + ping ───────
if ($action === 'rede_dispositivo_testar') {
    require_admin();

    $id = (int)($input['id'] ?? $_GET['id'] ?? 0);
    if (!$id) json_out(['error' => 'id obrigatório'], 400);

    $dev = db()->prepare('SELECT * FROM rede_dispositivos WHERE id = ?');
    $dev->execute([$id]);
    $dispositivo = $dev->fetch(PDO::FETCH_ASSOC);
    if (!$dispositivo) json_out(['error' => 'Dispositivo não encontrado'], 404);

    $inicio = microtime(true);

    require_once dirname(__DIR__, 2) . '/lib/SnmpCollector.php';

    try {
        $col = new SnmpCollector($dispositivo);

        // Ping primeiro — mais rápido e indica se há conectividade básica
        $ping = $col->pingVpn($dispositivo['ip_vpn']);

        // SNMP: busca uptime e CPU apenas (rápido)
        snmp_set_quick_print(true);
        snmp_set_valueretrieval(SNMP_VALUE_PLAIN);

        $uptimeRaw = @snmp2_get($dispositivo['ip_vpn'], $dispositivo['snmp_community'],
            '1.3.6.1.2.1.1.3.0', 3_000_000, 1);
        $uptimeSeg = ($uptimeRaw !== false && $uptimeRaw !== null)
            ? (int)((int)$uptimeRaw / 100) : null;

        $cpuRaw = @snmp2_get($dispositivo['ip_vpn'], $dispositivo['snmp_community'],
            '1.3.6.1.2.1.25.3.3.1.2.1', 3_000_000, 1);
        $cpu = ($cpuRaw !== false && $cpuRaw !== null) ? (int)$cpuRaw : null;

        // Testa resolução da interface WAN
        $ifIndex   = $col->resolveIfIndex($dispositivo['wan_interface'] ?? 'ether1');
        $wanStatus = $ifIndex !== null ? $col->getWanStatus($ifIndex) : null;

        $durMs = round((microtime(true) - $inicio) * 1000);

        json_out([
            'ok'             => true,
            'dispositivo'    => $dispositivo['nome'],
            'ip_vpn'         => $dispositivo['ip_vpn'],
            'ping_ok'        => $ping['latencia_ms'] !== null,
            'latencia_ms'    => $ping['latencia_ms'],
            'perda_pct'      => $ping['perda_pct'],
            'snmp_ok'        => $uptimeSeg !== null,
            'uptime_seg'     => $uptimeSeg,
            'uptime_fmt'     => $uptimeSeg !== null ? formatarUptime($uptimeSeg) : null,
            'cpu_pct'        => $cpu,
            'wan_interface'  => $dispositivo['wan_interface'],
            'wan_if_index'   => $ifIndex,
            'wan_status'     => $wanStatus,
            'duracao_ms'     => $durMs,
        ]);
    } catch (\Throwable $e) {
        error_log('[rede_diagnostico_rede] ' . $e->getMessage());
        json_out([
            'ok'      => false,
            'error'   => 'Falha ao executar diagnóstico de rede.',
            'ip_vpn'  => $dispositivo['ip_vpn'],
            'snmp_ok' => false,
            'ping_ok' => false,
        ]);
    }
}

// ── rede_historico — histórico de rede para o historico.php ──────────────────
if ($action === 'rede_historico') {
    $codigo = (int)($input['codigo'] ?? 0);
    $dtini  = $input['dtini'] ?? '';
    $dtfim  = $input['dtfim'] ?? '';
    $resMin = max(1, (int)($input['resolucao'] ?? 5));

    if (!$codigo || !$dtini || !$dtfim) {
        json_out(['sem_dispositivo' => true]);
    }

    $pdo = db();

    if (!$user['admin'] && !cliente_tem_acesso_sistema_rede((int) $user['id'], $codigo)) {
        json_out(['sem_dispositivo' => true]);
    }

    // Busca dispositivo vinculado
    $st = $pdo->prepare('
        SELECT d.id FROM rede_dispositivos d
        JOIN rede_dispositivos_sistemas ds ON ds.dispositivo_id = d.id
        WHERE ds.sistema_codigo = ? AND d.ativo = 1 LIMIT 1
    ');
    $st->execute([$codigo]);
    $dev = $st->fetch(PDO::FETCH_ASSOC);
    if (!$dev) json_out(['sem_dispositivo' => true]);

    $devId = (int)$dev['id'];

    // Série temporal agrupada na mesma resolução dos dados de nível.
    // COALESCE(wan_status, 0): registros com NULL (coleta falhou = dispositivo inacessível)
    // são tratados como offline para não inflar artificialmente a disponibilidade.
    $seriesSt = $pdo->prepare("
        SELECT
            DATE_FORMAT(
                FROM_UNIXTIME(FLOOR(UNIX_TIMESTAMP(coletado_em) / (:res * 60)) * (:res2 * 60)),
                '%Y-%m-%d %H:%i:00'
            ) AS ts,
            ROUND(AVG(COALESCE(wan_status, 0)), 0) AS wan,
            ROUND(AVG(latencia_ms), 1) AS lat,
            MIN(COALESCE(wan_status, 0)) AS wan_min
        FROM rede_metricas
        WHERE dispositivo_id = :id
          AND coletado_em BETWEEN :dtini AND :dtfim
        GROUP BY ts
        ORDER BY ts ASC
    ");
    $seriesSt->execute([':res' => $resMin, ':res2' => $resMin, ':id' => $devId, ':dtini' => $dtini, ':dtfim' => $dtfim]);
    $series = $seriesSt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($series)) json_out(['sem_dispositivo' => false, 'sem_dados' => true]);

    // Calcula resumo e períodos de queda
    $totalPontos  = count($series);
    $pontosUp     = array_filter($series, fn($r) => (int)$r['wan'] === 1);
    $disponibilidade = $totalPontos > 0 ? round(count($pontosUp) / $totalPontos * 100, 1) : null;
    $offlineMin   = ($totalPontos - count($pontosUp)) * $resMin;

    // Conta quedas (transições 1→0)
    $quedas = 0;
    $prev   = null;
    $quedaPeriodos = [];
    $quedaInicio   = null;
    foreach ($series as $r) {
        $wan = (int)$r['wan'];
        if ($prev === 1 && $wan === 0) {
            $quedas++;
            $quedaInicio = $r['ts'];
        }
        if ($prev === 0 && $wan === 1 && $quedaInicio) {
            $quedaPeriodos[] = ['inicio' => $quedaInicio, 'fim' => $r['ts']];
            $quedaInicio = null;
        }
        $prev = $wan;
    }
    // Queda ainda aberta no fim do período
    if ($quedaInicio !== null) {
        $quedaPeriodos[] = ['inicio' => $quedaInicio, 'fim' => end($series)['ts']];
    }

    $lats = array_filter(array_column($series, 'lat'), fn($v) => $v !== null && $v > 0);
    $latMedia = count($lats) ? round(array_sum($lats) / count($lats), 1) : null;

    json_out([
        'sem_dispositivo'  => false,
        'sem_dados'        => false,
        'series'           => $series,
        'resumo'           => [
            'disponibilidade_pct' => $disponibilidade,
            'offline_min'         => $offlineMin,
            'quedas'              => $quedas,
            'latencia_media_ms'   => $latMedia,
        ],
        'quedas_periodos'  => $quedaPeriodos,
    ]);
}

// ── rede_dispositivo_excluir — somente admin ──────────────────────────────────
if ($action === 'rede_dispositivo_excluir') {
    require_admin();
    $id = (int)($input['id'] ?? 0);
    if (!$id) json_out(['error' => 'id obrigatório'], 400);
    $pdo = db();
    $pdo->prepare('DELETE FROM rede_dispositivos_sistemas WHERE dispositivo_id = ?')->execute([$id]);
    $pdo->prepare('DELETE FROM rede_backups WHERE dispositivo_id = ?')->execute([$id]);
    $pdo->prepare('DELETE FROM rede_dispositivos WHERE id = ?')->execute([$id]);
    json_out(['ok' => true]);
}

// ── rede_backup_criar — faz backup via RouterOS REST API ──────────────────────
if ($action === 'rede_backup_criar') {
    require_admin();

    $id  = (int)($input['id'] ?? 0);
    $obs = trim($input['observacao'] ?? '');
    if (!$id) json_out(['error' => 'id obrigatório'], 400);

    $pdo = db();
    $stDev = $pdo->prepare('SELECT * FROM rede_dispositivos WHERE id = ?');
    $stDev->execute([$id]);
    $dev = $stDev->fetch(PDO::FETCH_ASSOC);
    if (!$dev) json_out(['error' => 'Dispositivo não encontrado'], 404);

    if (empty($dev['routeros_user']) || empty($dev['routeros_pass'])) {
        json_out(['error' => 'Credenciais RouterOS (usuário/senha) não configuradas para este dispositivo.'], 400);
    }

    require_once dirname(__DIR__, 2) . '/lib/MikrotikRestClient.php';

    // Backup coleta 15 recursos sequencialmente (30s cada no pior caso) — aumenta limite PHP
    set_time_limit(120);

    try {
        $ros    = new MikrotikRestClient(
            $dev['ip_vpn'],
            $dev['routeros_user'],
            $dev['routeros_pass'],
            (int)($dev['routeros_port'] ?? 80)
        );
        $backup = $ros->backup();
    } catch (\Throwable $e) {
        error_log('[rede_backup_criar] ' . $e->getMessage());
        json_out(['error' => 'Falha ao comunicar com o equipamento.'], 503);
    }

    $conteudo = json_encode($backup, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    $tamanho  = strlen($conteudo);
    $versaoRos = $backup['versao_ros'] ?? null;
    $hostname  = $backup['hostname'] ?? $dev['nome'];
    $nome = date('Y-m-d_H-i') . '_' . preg_replace('/[^a-z0-9_-]/i', '_', $hostname);

    $pdo->prepare('
        INSERT INTO rede_backups (dispositivo_id, nome, conteudo, ros_version, tamanho_bytes, criado_por, observacao)
        VALUES (?,?,?,?,?,?,?)
    ')->execute([$id, $nome, $conteudo, $versaoRos, $tamanho, $user['id'], $obs ?: null]);

    $bkpId = (int)$pdo->lastInsertId();
    $erros = $backup['erros'] ?? [];

    json_out([
        'ok'         => true,
        'id'         => $bkpId,
        'nome'       => $nome,
        'versao_ros' => $versaoRos,
        'tamanho'    => $tamanho,
        'erros'      => $erros,
        'aviso'      => !empty($erros) ? count($erros) . ' recurso(s) não puderam ser coletados.' : null,
    ]);
}

// ── rede_backup_listar — lista backups de um dispositivo ──────────────────────
if ($action === 'rede_backup_listar') {
    require_admin();

    $id = (int)($input['dispositivo_id'] ?? $_GET['dispositivo_id'] ?? 0);
    if (!$id) json_out(['error' => 'dispositivo_id obrigatório'], 400);

    $rows = db()->prepare('
        SELECT b.id, b.nome, b.ros_version, b.tamanho_bytes, b.criado_em, b.observacao,
               b.criado_por,
               (SELECT nome FROM aq_clientes WHERE id = b.criado_por LIMIT 1) AS criado_por_nome
        FROM rede_backups b
        WHERE b.dispositivo_id = ?
        ORDER BY b.criado_em DESC
        LIMIT 50
    ');
    $rows->execute([$id]);
    json_out(['backups' => $rows->fetchAll(PDO::FETCH_ASSOC)]);
}

// ── rede_backup_excluir — exclui um backup ────────────────────────────────────
if ($action === 'rede_backup_excluir') {
    require_admin();

    $id = (int)($input['id'] ?? 0);
    if (!$id) json_out(['error' => 'id obrigatório'], 400);

    db()->prepare('DELETE FROM rede_backups WHERE id = ?')->execute([$id]);
    json_out(['ok' => true]);
}

// ── rede_backup_ver — retorna conteúdo de um backup ──────────────────────────
if ($action === 'rede_backup_ver') {
    require_admin();

    $id = (int)($input['id'] ?? $_GET['id'] ?? 0);
    if (!$id) json_out(['error' => 'id obrigatório'], 400);

    $st = db()->prepare('SELECT * FROM rede_backups WHERE id = ?');
    $st->execute([$id]);
    $bkp = $st->fetch(PDO::FETCH_ASSOC);
    if (!$bkp) json_out(['error' => 'Backup não encontrado'], 404);

    $conteudo = json_decode($bkp['conteudo'], true) ?? [];

    json_out([
        'id'          => (int)$bkp['id'],
        'nome'        => $bkp['nome'],
        'ros_version' => $bkp['ros_version'],
        'tamanho'     => (int)$bkp['tamanho_bytes'],
        'criado_em'   => $bkp['criado_em'],
        'observacao'  => $bkp['observacao'],
        'conteudo'    => $conteudo,
    ]);
}

// ── rede_backup_restaurar — aplica backup de volta ao dispositivo ─────────────
if ($action === 'rede_backup_restaurar') {
    require_admin();

    $bkpId   = (int)($input['backup_id'] ?? 0);
    $secoes  = (array)($input['secoes'] ?? []);   // ex: ['ip_addresses','ip_routes','ip_dns','firewall_nat']
    $dry_run = !empty($input['dry_run']);

    if (!$bkpId) json_out(['error' => 'backup_id obrigatório'], 400);
    if (empty($secoes)) json_out(['error' => 'Selecione ao menos uma seção para restaurar.'], 400);

    $pdo = db();
    $stBkp = $pdo->prepare('SELECT b.*, d.ip_vpn, d.routeros_user, d.routeros_pass, d.routeros_port FROM rede_backups b JOIN rede_dispositivos d ON d.id = b.dispositivo_id WHERE b.id = ?');
    $stBkp->execute([$bkpId]);
    $bkp = $stBkp->fetch(PDO::FETCH_ASSOC);
    if (!$bkp) json_out(['error' => 'Backup não encontrado'], 404);

    if (empty($bkp['routeros_user']) || empty($bkp['routeros_pass'])) {
        json_out(['error' => 'Credenciais RouterOS não configuradas no dispositivo.'], 400);
    }

    $dados = json_decode($bkp['conteudo'], true);
    if (!$dados) json_out(['error' => 'Conteúdo do backup inválido.'], 500);

    // Seções permitidas para restauração (excluímos recursos perigosos como firewall_filter)
    $secoesPermitidas = ['ip_dns', 'ip_routes', 'snmp', 'ntp_client', 'scheduler'];

    $invalidas = array_diff($secoes, $secoesPermitidas);
    if (!empty($invalidas)) {
        json_out(['error' => 'Seções não permitidas para restauração: ' . implode(', ', $invalidas)], 400);
    }

    if ($dry_run) {
        // Retorna apenas o resumo do que seria aplicado
        $preview = [];
        foreach ($secoes as $sec) {
            $preview[$sec] = $dados['recursos'][$sec] ?? null;
        }
        json_out(['dry_run' => true, 'preview' => $preview]);
    }

    require_once dirname(__DIR__, 2) . '/lib/MikrotikRestClient.php';

    try {
        $ros = new MikrotikRestClient(
            $bkp['ip_vpn'],
            $bkp['routeros_user'],
            $bkp['routeros_pass'],
            (int)($bkp['routeros_port'] ?? 80)
        );
    } catch (\Throwable $e) {
        error_log('[rede_backup_restaurar] ' . $e->getMessage());
        json_out(['error' => 'Falha ao conectar com o equipamento.'], 503);
    }

    // Mapeamento seção → endpoint REST para PATCH/SET
    $endpointMap = [
        'ip_dns'     => '/rest/ip/dns',
        'snmp'       => '/rest/snmp',
        'ntp_client' => '/rest/system/ntp/client',
    ];

    // Seções do tipo "lista" (arrays de recursos com .id)
    $listaMap = [
        'ip_routes'  => '/rest/ip/route',
        'scheduler'  => '/rest/system/scheduler',
    ];

    $resultado = [];

    foreach ($secoes as $sec) {
        $dadosSec = $dados['recursos'][$sec] ?? null;
        if ($dadosSec === null) {
            $resultado[$sec] = ['status' => 'skip', 'motivo' => 'Seção ausente no backup'];
            continue;
        }

        try {
            if (isset($endpointMap[$sec])) {
                // Recurso único — PATCH com os campos do backup (remove campos somente-leitura)
                $payload = array_diff_key($dadosSec, array_flip(['.id', 'dynamic', 'invalid']));
                $ros->patch($endpointMap[$sec], $payload);
                $resultado[$sec] = ['status' => 'ok', 'aplicado' => count($payload) . ' campos'];

            } elseif (isset($listaMap[$sec]) && is_array($dadosSec)) {
                // Lista de recursos: apenas insere os que não são dinâmicos
                $endpoint = $listaMap[$sec];
                $inseridos = 0;
                foreach ($dadosSec as $item) {
                    if (!empty($item['dynamic']) || !empty($item['invalid'])) continue;
                    // Remove campos gerados pelo sistema
                    $payload = array_diff_key($item, array_flip(['.id', 'dynamic', 'invalid', 'running', 'disabled']));
                    try {
                        $ros->post($endpoint, $payload);
                        $inseridos++;
                    } catch (\Throwable $ignored) {}
                }
                $resultado[$sec] = ['status' => 'ok', 'inseridos' => $inseridos];
            } else {
                $resultado[$sec] = ['status' => 'skip', 'motivo' => 'Seção sem mapeamento de restauração'];
            }
        } catch (\Throwable $e) {
            error_log('[rede_backup_restaurar_sec] ' . $sec . ' ' . $e->getMessage());
            $resultado[$sec] = ['status' => 'erro', 'motivo' => 'Falha ao aplicar esta secção no equipamento.'];
        }
    }

    json_out(['ok' => true, 'resultado' => $resultado]);
}

// ── Helpers ───────────────────────────────────────────────────────────────────

function formatarUptime(int $segundos): string
{
    $dias  = intdiv($segundos, 86400);
    $horas = intdiv($segundos % 86400, 3600);
    $mins  = intdiv($segundos % 3600, 60);
    $partes = [];
    if ($dias)  $partes[] = "{$dias}d";
    if ($horas) $partes[] = "{$horas}h";
    $partes[] = "{$mins}m";
    return implode(' ', $partes);
}

function formatarDuracao(int $segundos): string
{
    if ($segundos < 60)   return "{$segundos}s";
    if ($segundos < 3600) return intdiv($segundos, 60) . 'min';
    $h = intdiv($segundos, 3600);
    $m = intdiv($segundos % 3600, 60);
    return $m > 0 ? "{$h}h {$m}min" : "{$h}h";
}