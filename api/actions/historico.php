<?php
require_once __DIR__ . '/../../lib/CircuitBreaker.php';
// Histórico de status (nível) — portal cliente + admin
if ($action === 'nivel_historico') {
    $user   = session_cliente();
    $body   = json_decode(file_get_contents('php://input'), true) ?? [];
    $codigo = intval($body['codigo'] ?? 0);
    $dtini  = $body['dtini'] ?? '';
    $dtfim  = $body['dtfim'] ?? '';
    if (!$codigo || !$dtini || !$dtfim) json_out(['error' => 'Dados inválidos'], 400);

    // Limite máximo de 3 meses (~92 dias)
    $diffDias = (strtotime($dtfim) - strtotime($dtini)) / 86400;
    if ($diffDias > 92) json_out(['error' => 'Período máximo permitido é 3 meses (92 dias).'], 400);

    require_perm($user, $codigo, 'nivel');
    require_plano($codigo, 'historico');

    $resMin = max(1, intval($body['resolucao'] ?? 5));
    $pdo    = db();

    // Limpa caches expirados probabilisticamente (2% das requisições) — evita scan em toda chamada
    if (mt_rand(1, 50) === 1) {
        $pdo->exec("DELETE FROM aq_historico_cache WHERE expira_em < NOW()");
    }

    // ── Helpers ────────────────────────────────────────────────────────────
    $cacheGet = function(string $chave) use ($pdo): ?array {
        $st = $pdo->prepare('SELECT dados, registros, criado_em FROM aq_historico_cache WHERE chave = ? AND registros > 0 LIMIT 1');
        $st->execute([$chave]);
        return $st->fetch(PDO::FETCH_ASSOC) ?: null;
    };

    $cacheSet = function(string $chave, int $codigo, string $ini, string $fim, int $res, int $rawCount, array $data, string $dtfimStr) use ($pdo): void {
        if ($rawCount === 0) return; // nunca persiste resultado vazio
        $isRecent  = strtotime($dtfimStr) > (time() - 3600);
        $expira    = date('Y-m-d H:i:s', strtotime($isRecent ? '+1 hour' : '+30 days'));
        try {
            $pdo->prepare('INSERT INTO aq_historico_cache (chave,codigo,dtini,dtfim,resolucao,registros,dados,expira_em)
                VALUES (?,?,?,?,?,?,?,?)
                ON DUPLICATE KEY UPDATE dados=VALUES(dados),registros=VALUES(registros),expira_em=VALUES(expira_em),criado_em=NOW()')
                ->execute([$chave, $codigo, $ini, $fim, $res, $rawCount, json_encode($data), $expira]);
        } catch (Exception $e) {}
    };

    $applyRes = function(array $rows, int $resMin): array {
        if ($resMin <= 1 || count($rows) <= 200) return $rows;
        $resSec = $resMin * 60; $buckets = [];
        foreach ($rows as $row) {
            $ts = strtotime($row['data_update'] ?? ''); if (!$ts) continue;
            $b  = (int)($ts / $resSec) * $resSec;
            if (!isset($buckets[$b])) $buckets[$b] = $row;
        }
        ksort($buckets);
        return array_values($buckets);
    };

    // ── Divide período em chunks de 1 dia (meia-noite a meia-noite) ────────
    $tsIni  = strtotime($dtini);
    $tsFim  = strtotime($dtfim);
    $chunks = [];
    $cur    = $tsIni;
    while ($cur < $tsFim) {
        $midnight = mktime(0, 0, 0, (int)date('n',$cur), (int)date('j',$cur)+1, (int)date('Y',$cur));
        $end      = min($midnight - 1, $tsFim);
        $chunks[] = ['ini' => date('Y-m-d\TH:i:00', $cur), 'fim' => date('Y-m-d\TH:i:59', $end)];
        $cur      = $end + 1;
    }

    // ── Chave do resultado combinado com resolução ─────────────────────────
    $dtiniN     = date('Y-m-d\TH:i:00', $tsIni);
    $dtfimN     = date('Y-m-d\TH:i:59', $tsFim);
    $chaveFinal = hash('sha256', "{$codigo}|{$dtiniN}|{$dtfimN}|{$resMin}");

    if ($cached = $cacheGet($chaveFinal)) {
        $out = json_decode($cached['dados'], true);
        $out['_cache'] = ['hit' => true, 'criado_em' => $cached['criado_em'], 'registros' => (int)$cached['registros']];
        json_out($out);
    }

    // ── Concorrência (B1.3): um pedido longo Monitron por utilizador por máquina PHP ──
    $nhLockPath = sys_get_temp_dir() . '/aquaiot_nivel_hist_uid_' . (int) $user['id'] . '.lock';
    $nhLockFp   = fopen($nhLockPath, 'c');
    if (!$nhLockFp || !flock($nhLockFp, LOCK_EX | LOCK_NB)) {
        json_out([
            'error' => 'Já existe um carregamento de histórico em curso para esta conta. Aguarde ou evite abrir vários gráficos ao mesmo tempo.',
            'code'  => 'nivel_historico_busy',
        ], 429);
    }
    register_shutdown_function(static function () use ($nhLockFp): void {
        flock($nhLockFp, LOCK_UN);
        fclose($nhLockFp);
    });

    // ── Identifica chunks com/sem cache ───────────────────────────────────
    set_time_limit(180);
    $token   = monitron_token();
    $headers = ['Content-Type: application/json', 'Accept: application/json', 'Authorization: Bearer ' . $token];

    $chunkData = []; // chave => rows
    $toFetch   = []; // chunkChave => chunk

    foreach ($chunks as $chunk) {
        $ck = hash('sha256', "{$codigo}|{$chunk['ini']}|{$chunk['fim']}|raw");
        if ($row = $cacheGet($ck)) {
            $chunkData[$ck] = json_decode($row['dados'], true)['data'] ?? [];
        } else {
            $toFetch[$ck] = $chunk;
        }
    }

    // ── Busca chunks faltantes em paralelo (curl_multi) ────────────────────
    if ($toFetch) {
        $cbHist = new CircuitBreaker($pdo, 'monitron_nivel_hist');
        if (!$cbHist->allow()) {
            json_out([
                'status'  => 'DEGRADED',
                'data'    => [],
                'message' => 'Serviço de histórico temporariamente indisponível. Tente novamente em alguns minutos.',
                '_cache'  => ['hit' => false, 'circuit' => 'open'],
            ]);
        }

        $makeHandle = function(array $chunk) use ($codigo, $headers): CurlHandle {
            $pl = json_encode(['codigo' => $codigo, 'dtini' => $chunk['ini'], 'dtfim' => $chunk['fim']]);
            $ch = curl_init(MONITRON_BASE . '/nivel/historico-status');
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER  => true, CURLOPT_POST => true,
                CURLOPT_POSTFIELDS      => $pl, CURLOPT_HTTPHEADER => $headers,
                CURLOPT_TIMEOUT         => 75,   // sem CONNECTTIMEOUT — aguarda conexão lenta
                CURLOPT_SSL_VERIFYPEER  => true, CURLOPT_BUFFERSIZE => 131072,
                CURLOPT_HTTP_VERSION    => CURL_HTTP_VERSION_1_1, // evita HTTP/2 multiplex
            ]);
            return $ch;
        };

        $runMulti = function(array $keyedChunks) use ($makeHandle): array {
            $mh = curl_multi_init();
            $hs = [];
            foreach ($keyedChunks as $ck => $chunk) {
                $ch = $makeHandle($chunk); curl_multi_add_handle($mh, $ch); $hs[$ck] = $ch;
            }
            $run = null;
            do { curl_multi_exec($mh, $run); curl_multi_select($mh, 1.0); } while ($run > 0);
            $results = [];
            foreach ($hs as $ck => $ch) {
                $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                $resp = curl_multi_getcontent($ch);
                curl_multi_remove_handle($mh, $ch); curl_close($ch);
                $results[$ck] = ['code' => $code, 'resp' => $resp];
            }
            curl_multi_close($mh);
            return $results;
        };

        $ckHttpOk = array_fill_keys(array_keys($toFetch), false);

        $results  = $runMulti($toFetch);
        $retry    = [];
        foreach ($results as $ck => $res) {
            if ($res['code'] === 200 && $res['resp']) {
                $rows = json_decode($res['resp'], true)['data'] ?? [];
                $chunkData[$ck] = $rows;
                $ckHttpOk[$ck]  = true;
                $cacheSet($ck, $codigo, $toFetch[$ck]['ini'], $toFetch[$ck]['fim'], 1, count($rows), ['data' => $rows], $toFetch[$ck]['fim']);
            } else {
                $retry[$ck] = $toFetch[$ck];
            }
        }

        // Retry chunks com falha (problema da 1ª conexão Monitron)
        if ($retry) {
            $results2 = $runMulti($retry);
            foreach ($results2 as $ck => $res) {
                $rows = ($res['code'] === 200 && $res['resp']) ? (json_decode($res['resp'], true)['data'] ?? []) : [];
                $chunkData[$ck] = $rows;
                if ($res['code'] === 200 && $res['resp']) {
                    $ckHttpOk[$ck] = true;
                }
                if ($rows) {
                    $cacheSet($ck, $codigo, $retry[$ck]['ini'], $retry[$ck]['fim'], 1, count($rows), ['data' => $rows], $retry[$ck]['fim']);
                }
            }
        }

        $anyChunkFail = false;
        foreach (array_keys($toFetch) as $ck) {
            if (empty($ckHttpOk[$ck])) {
                $anyChunkFail = true;
                break;
            }
        }
        if ($anyChunkFail) {
            $cbHist->recordFailure();
        } else {
            $cbHist->recordSuccess();
        }
    }

    // ── Combina, ordena e filtra ───────────────────────────────────────────
    $allRows = [];
    foreach ($chunks as $chunk) {
        $ck      = hash('sha256', "{$codigo}|{$chunk['ini']}|{$chunk['fim']}|raw");
        $allRows = array_merge($allRows, $chunkData[$ck] ?? []);
    }
    usort($allRows, fn($a, $b) => strcmp($a['data_update'] ?? '', $b['data_update'] ?? ''));

    $rawCount = count($allRows);
    $filtered = $applyRes($allRows, $resMin);
    $result   = ['status' => 'OK', 'data' => $filtered];

    $cacheSet($chaveFinal, $codigo, $dtiniN, $dtfimN, $resMin, $rawCount, $result, $dtfim);

    $result['_cache'] = ['hit' => false, 'registros' => $rawCount, 'filtrados' => count($filtered), 'chunks' => count($chunks), 'chunks_api' => count($toFetch ?? [])];
    json_out($result);
}

// ── HISTÓRICO MCX/MDR — leituras locais com calibração ────────────────────
if ($action === 'nivel_historico_mcx') {
    $user   = session_cliente();
    $codigo = intval($_GET['sistema'] ?? 0);
    $dias   = max(1, min(30, intval($_GET['dias'] ?? 7)));
    if (!$codigo) json_out(['error' => 'Sistema inválido'], 400);
    require_perm($user, $codigo, 'nivel');
    require_plano($codigo, 'historico');

    $pdo   = db();
    $dtini = date('Y-m-d H:i:s', strtotime("-{$dias} days"));
    $dtfim = date('Y-m-d H:i:s');

    // Agrupa em buckets de 30 min para não sobrecarregar o chart
    $stmt = $pdo->prepare("
        SELECT
            FROM_UNIXTIME(FLOOR(UNIX_TIMESTAMP(l.coletado_em) / 1800) * 1800) AS data_update,
            AVG(l.ai01)              AS ai01_avg,
            d.cal_altura1, d.cal_valor1,
            d.cal_altura2, d.cal_valor2,
            d.reservatorio_altura,
            d.ai01_reservatorio
        FROM mcx_leituras l
        JOIN mcx_dispositivos d ON d.device_id = l.device_id
        WHERE l.sistema_codigo = ?
          AND l.coletado_em >= ? AND l.coletado_em <= ?
          AND l.ai01 IS NOT NULL
        GROUP BY FLOOR(UNIX_TIMESTAMP(l.coletado_em) / 1800), d.device_id
        ORDER BY data_update ASC
    ");
    $stmt->execute([$codigo, $dtini, $dtfim]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $data = [];
    foreach ($rows as $row) {
        $pct = null;
        if ($row['cal_valor1'] !== null && $row['cal_valor2'] !== null
            && $row['cal_altura1'] !== null && $row['cal_altura2'] !== null
            && (float)$row['reservatorio_altura'] > 0
            && (float)$row['cal_valor2'] != (float)$row['cal_valor1']) {
            $altura = (float)$row['cal_altura1']
                + ((float)$row['ai01_avg'] - (float)$row['cal_valor1'])
                * ((float)$row['cal_altura2'] - (float)$row['cal_altura1'])
                / ((float)$row['cal_valor2'] - (float)$row['cal_valor1']);
            $pct = round($altura / (float)$row['reservatorio_altura'] * 100, 1);
            $pct = max(0.0, min(100.0, $pct));
        }
        $isSup = ($row['ai01_reservatorio'] !== 'inferior');
        $entry = ['data_update' => $row['data_update']];
        if ($isSup) $entry['nivelPrcTanqueSuperior'] = $pct;
        else        $entry['nivelPrcTanqueInferior']  = $pct;
        $data[] = $entry;
    }

    json_out(['status' => 'OK', 'data' => $data, '_source' => 'mcx']);
}


// ── CONSUMO DIÁRIO POR RESERVATÓRIO (VOLUME) + HIDRÔMETRO HOJE ─────────────
if ($action === 'consumo_volume') {
    $user   = session_cliente();
    $codigo = intval($_GET['codigo'] ?? 0);
    $tipo   = ($_GET['tipo'] ?? 'sup') === 'inf' ? 'inf' : 'sup';
    if (!$codigo) json_out(['error' => 'Código inválido'], 400);

    require_perm($user, $codigo, 'consumo');
    require_plano($codigo, 'consumo');

    $volField  = $tipo === 'inf' ? 'volumeNivelTanqueInferior' : 'volumeNivelTanqueSuperior';
    $pdo       = db();
    $cbHist    = new CircuitBreaker($pdo, 'monitron_nivel_hist');
    $dias      = 30;
    $consumos  = [];
    $hidroHoje = null;
    $hoje      = date('Y-m-d');

    // Intervalo de calendário (permite índice em codigo+dtini em vez de DATE(dtini))
    $stDay = $pdo->prepare(
        'SELECT dados FROM aq_historico_cache
         WHERE codigo = ?
           AND dtini >= ? AND dtini < ?
           AND dtfim >= ? AND dtfim < ?
           AND registros > 0
         ORDER BY resolucao ASC, registros DESC LIMIT 1'
    );

    // Coleta dias sem cache para buscar em lote na API
    $diasSemCache = [];
    $dayRecords   = [];

    for ($i = $dias - 1; $i >= 0; $i--) {
        $dayStart = mktime(0, 0, 0, (int)date('n'), (int)date('j') - $i, (int)date('Y'));
        $dayStr   = date('Y-m-d', $dayStart);
        $dayLo    = $dayStr . ' 00:00:00';
        $dayHi    = date('Y-m-d H:i:s', strtotime($dayStr . ' +1 day'));
        $stDay->execute([$codigo, $dayLo, $dayHi, $dayLo, $dayHi]);
        $cached = $stDay->fetch(PDO::FETCH_ASSOC);
        if ($cached) {
            $dayRecords[$dayStr] = ['start' => $dayStart, 'records' => json_decode($cached['dados'], true)['data'] ?? []];
        } elseif ($dayStr !== $hoje) {
            // Dia passado sem cache — buscar na API
            $diasSemCache[$dayStr] = $dayStart;
        }
    }

    $touchedMon = false;
    $allMonOk   = true;

    // Busca em paralelo os dias sem cache (máx 29 chamadas, mas na prática poucos dias)
    if ($diasSemCache && $cbHist->allow()) {
        $touchedMon = true;
        $token  = monitron_token();
        $mhBulk = curl_multi_init();
        $chsBulk = [];
        foreach ($diasSemCache as $dayStr => $dayStart) {
            $dtIni = $dayStr . 'T00:00:00';
            $dtFim = $dayStr . 'T23:59:59';
            $pl    = json_encode(['codigo' => $codigo, 'dtini' => $dtIni, 'dtfim' => $dtFim]);
            $ch    = curl_init(MONITRON_BASE . '/nivel/historico-status');
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => $pl,
                CURLOPT_HTTPHEADER     => ['Content-Type: application/json','Accept: application/json','Authorization: Bearer '.$token],
                CURLOPT_TIMEOUT        => 15,
                CURLOPT_SSL_VERIFYPEER => true,
            ]);
            curl_multi_add_handle($mhBulk, $ch);
            $chsBulk[$dayStr] = ['ch' => $ch, 'start' => $dayStart, 'ini' => $dtIni, 'fim' => $dtFim];
        }
        $running = null;
        do { curl_multi_exec($mhBulk, $running); curl_multi_select($mhBulk); } while ($running > 0);

        $stIns = $pdo->prepare(
            'INSERT INTO aq_historico_cache (chave, codigo, dtini, dtfim, resolucao, registros, dados, expira_em)
             VALUES (?,?,?,?,1,?,?, DATE_ADD(NOW(), INTERVAL 30 DAY))
             ON DUPLICATE KEY UPDATE dados=VALUES(dados), registros=VALUES(registros), expira_em=VALUES(expira_em)'
        );
        foreach ($chsBulk as $dayStr => $info) {
            $raw  = curl_multi_getcontent($info['ch']);
            $code = curl_getinfo($info['ch'], CURLINFO_HTTP_CODE);
            curl_multi_remove_handle($mhBulk, $info['ch']);
            curl_close($info['ch']);
            if (!$raw || $code !== 200) {
                $allMonOk = false;
                continue;
            }
            $rows = json_decode($raw, true)['data'] ?? [];
            if (!$rows) continue;
            $payload = json_encode(['data' => $rows]);
            $chave   = hash('sha256', "{$codigo}|{$info['ini']}|{$info['fim']}|raw");
            $stIns->execute([$chave, $codigo, $info['ini'], $info['fim'], count($rows), $payload]);
            $dayRecords[$dayStr] = ['start' => $info['start'], 'records' => $rows];
        }
        curl_multi_close($mhBulk);
    }

    // Processa os registros de cada dia (cache + API) em ordem cronológica
    ksort($dayRecords);
    foreach ($dayRecords as $dayStr => $dayInfo) {
        $dayStart = $dayInfo['start'];
        $records  = $dayInfo['records'];
        if (empty($records)) continue;

        // Gráfico: soma de deltas negativos de volume do reservatório (litros → m³)
        $prevVol     = null;
        $consumption = 0.0;
        foreach ($records as $rec) {
            $vol = isset($rec['status'][$volField]) ? floatval($rec['status'][$volField]) : null;
            if ($vol === null || $vol <= 0) continue;
            if ($prevVol !== null && $vol < $prevVol) $consumption += ($prevVol - $vol);
            $prevVol = $vol;
        }

        // KPI hoje: hidrômetro1 last - first (apenas no tipo=sup, para não duplicar)
        if ($dayStr === $hoje && $tipo === 'sup') {
            $firstH = $lastH = null;
            foreach ($records as $rec) {
                $h = isset($rec['status']['hidrometro1']) ? floatval($rec['status']['hidrometro1']) : null;
                if ($h === null || $h <= 0) continue;
                if ($firstH === null) $firstH = $h;
                $lastH = $h;
            }
            if ($firstH !== null && $lastH !== null) $hidroHoje = round(max(0.0, $lastH - $firstH), 2);
        }

        $consumos[] = [
            'dataconsumo' => date('d/m', $dayStart),
            'data'        => $dayStr,
            'valor'       => round($consumption / 1000, 2), // litros → m³
        ];
    }

    // Se ainda não temos hidro_hoje (cache do dia não existe ainda),
    // buscar direto na API Monitron para o período de hoje
    if ($hidroHoje === null && $tipo === 'sup' && $cbHist->allow()) {
        $touchedMon = true;
        try {
            $token   = monitron_token();
            $dtIniH  = date('Y-m-d\T00:00:00');
            $dtFimH  = date('Y-m-d\TH:i:59');
            $pl      = json_encode(['codigo' => $codigo, 'dtini' => $dtIniH, 'dtfim' => $dtFimH]);
            $ch      = curl_init(MONITRON_BASE . '/nivel/historico-status');
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => $pl,
                CURLOPT_HTTPHEADER     => ['Content-Type: application/json','Accept: application/json','Authorization: Bearer '.$token],
                CURLOPT_TIMEOUT        => 10,
                CURLOPT_SSL_VERIFYPEER => true,
            ]);
            $raw  = curl_exec($ch);
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if (!$raw || $code !== 200) {
                $allMonOk = false;
            }
            if ($raw && $code === 200) {
                $rows = json_decode($raw, true)['data'] ?? [];
                $firstH = $lastH = null;
                foreach ($rows as $rec) {
                    $h = isset($rec['status']['hidrometro1']) ? floatval($rec['status']['hidrometro1']) : null;
                    if ($h === null || $h <= 0) continue;
                    if ($firstH === null) $firstH = $h;
                    $lastH = $h;
                }
                if ($firstH !== null && $lastH !== null) {
                    $hidroHoje = round(max(0.0, $lastH - $firstH), 2);
                }
            }
        } catch (Exception $e) { /* silently ignore */ }
    }

    if ($touchedMon) {
        if ($allMonOk) {
            $cbHist->recordSuccess();
        } else {
            $cbHist->recordFailure();
        }
    }

    json_out(['consumos' => $consumos, 'hidro_hoje' => $hidroHoje]);
}

// ── CACHE HISTÓRICO — limpar ──────────────────────────────────────────────
if ($action === 'nivel_historico_cache_clear') {
    require_admin();
    $body   = json_decode(file_get_contents('php://input'), true) ?? [];
    $codigo = intval($body['codigo'] ?? 0);
    $pdo    = db();
    if ($codigo) {
        $st = $pdo->prepare('DELETE FROM aq_historico_cache WHERE codigo = ?');
        $st->execute([$codigo]);
        $n = $st->rowCount();
        json_out(['message' => "Cache do sistema {$codigo} limpo ({$n} entradas)."]);
    } else {
        $n = $pdo->exec('DELETE FROM aq_historico_cache');
        json_out(['message' => "Cache global limpo ({$n} entradas)."]);
    }
}
