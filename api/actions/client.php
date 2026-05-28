<?php
require_once __DIR__ . '/../../lib/CircuitBreaker.php';
require_once __DIR__ . '/../../lib/AlertasPolitica.php';
// Thresholds de alerta por sistema (com fallback para defaults globais)
if ($action === 'alertas_get') {
    $user   = session_cliente();
    $codigo = intval($_GET['sistema'] ?? 0);
    if (!$codigo) json_out(['error' => 'Sistema inválido'], 400);
    require_perm($user, $codigo, 'alertas_get');
    require_plano($codigo, 'alertas');
    $stmt = db()->prepare('SELECT nivel_sup_warn, nivel_sup_crit, nivel_inf_warn, nivel_inf_crit FROM aq_alertas WHERE sistema_codigo = ?');
    $stmt->execute([$codigo]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    $row = aquaiot_alertas_mescla_niveis_com_defaults(db(), $row);
    json_out(['ok' => true] + $row);
}

if ($action === 'status') {
    $user   = session_cliente();
    $codigo = intval($_GET['codigo'] ?? 0);
    if (!$codigo) json_out(['error' => 'Código inválido'], 400);
    require_perm($user, $codigo, 'status');
    require_plano($codigo, 'status');

    // ── Verificar tipo de hardware ────────────────────────────────────────────
    $hwStmt = db()->prepare('SELECT tipo_hardware FROM aq_condominio_sistemas WHERE sistema_codigo = ? LIMIT 1');
    $hwStmt->execute([$codigo]);
    $hw = $hwStmt->fetchColumn() ?: 'monitron';

    if ($hw === 'mcx30' || $hw === 'mdr') {
        $stmt = db()->prepare("
            SELECT l.*, d.label_ai01, d.label_di01, d.label_di02, d.label_di03,
                   d.modo_di01, d.modo_di02, d.modo_di03, d.device_id,
                   d.ai01_reservatorio,
                   d.cal_altura1, d.cal_valor1, d.cal_altura2, d.cal_valor2, d.reservatorio_altura
            FROM mcx_leituras l
            JOIN mcx_dispositivos d ON d.device_id = l.device_id
            WHERE l.sistema_codigo = ?
            ORDER BY l.id DESC LIMIT 1
        ");
        $stmt->execute([$codigo]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) json_out(['error' => 'Sem leituras disponíveis'], 404);

        // Calibração de dois pontos: ai01 (raw) → altura em cm → porcentagem
        $pct = null;
        if ($row['cal_valor1'] !== null && $row['cal_valor2'] !== null
            && $row['cal_altura1'] !== null && $row['cal_altura2'] !== null
            && $row['reservatorio_altura'] !== null
            && (float)$row['cal_valor2'] != (float)$row['cal_valor1']
            && (float)$row['reservatorio_altura'] > 0) {
            $altura = (float)$row['cal_altura1']
                + ((float)$row['ai01'] - (float)$row['cal_valor1'])
                * ((float)$row['cal_altura2'] - (float)$row['cal_altura1'])
                / ((float)$row['cal_valor2'] - (float)$row['cal_valor1']);
            $pct = round($altura / (float)$row['reservatorio_altura'] * 100, 1);
            $pct = max(0, min(100, $pct));
        }

        $isSup = ($row['ai01_reservatorio'] !== 'inferior');
        $staleMin = (int)((time() - strtotime($row['coletado_em'])) / 60);

        // Calcula volume atual em litros — query separada para não quebrar o status se colunas não existirem
        $volAtualLitros = null;
        try {
            $dimStmt = db()->prepare("
                SELECT reservatorio_forma, reservatorio_lado_a, reservatorio_lado_b, reservatorio_raio
                FROM mcx_dispositivos WHERE device_id = ? LIMIT 1
            ");
            $dimStmt->execute([$row['device_id']]);
            $dim = $dimStmt->fetch(PDO::FETCH_ASSOC);
            if ($dim && $pct !== null && (float)$row['reservatorio_altura'] > 0) {
                $forma = $dim['reservatorio_forma'] ?? 'retangular';
                $altM  = (float)$row['reservatorio_altura'] / 100;
                $capLitros = null;
                if ($forma === 'cilindrico') {
                    $raioM = (float)($dim['reservatorio_raio'] ?? 0) / 100;
                    if ($raioM > 0) $capLitros = M_PI * $raioM * $raioM * $altM * 1000;
                } else {
                    $laA = (float)($dim['reservatorio_lado_a'] ?? 0) / 100;
                    $laB = (float)($dim['reservatorio_lado_b'] ?? 0) / 100;
                    if ($laA > 0 && $laB > 0) $capLitros = $laA * $laB * $altM * 1000;
                }
                if ($capLitros !== null) $volAtualLitros = round($pct / 100 * $capLitros);
            }
        } catch (\Throwable $e) { /* dimensões opcionais */ }

        // ── Detecção de tendência: comparar leitura atual com ~1h atrás ──────
        $trend = null;
        $trendStmt = db()->prepare("
            SELECT ai01 FROM mcx_leituras
            WHERE sistema_codigo = ? AND coletado_em <= DATE_SUB(NOW(), INTERVAL 50 MINUTE)
              AND coletado_em <= NOW() + INTERVAL 10 MINUTE
            ORDER BY id DESC LIMIT 1
        ");
        $trendStmt->execute([$codigo]);
        $trendRow = $trendStmt->fetch(PDO::FETCH_ASSOC);
        if ($trendRow && $row['cal_valor1'] !== null && $row['cal_valor2'] !== null
            && (float)$row['cal_valor2'] != (float)$row['cal_valor1']) {
            $calcPct = function($raw) use ($row) {
                $altura = (float)$row['cal_altura1']
                    + ((float)$raw - (float)$row['cal_valor1'])
                    * ((float)$row['cal_altura2'] - (float)$row['cal_altura1'])
                    / ((float)$row['cal_valor2'] - (float)$row['cal_valor1']);
                return round($altura / (float)$row['reservatorio_altura'] * 100, 1);
            };
            $pctNow  = $pct ?? $calcPct($row['ai01']);
            $pctPast = $calcPct($trendRow['ai01']);
            $diff    = $pctNow - $pctPast;
            if ($diff > 1)       $trend = 'rising';
            elseif ($diff < -1)  $trend = 'falling';
            else                 $trend = 'stable';
        }

        json_out([
            'status'      => 'OK',
            'data_update' => date('d/m/Y H:i:s', strtotime($row['coletado_em'])),
            '_stale_min'  => $staleMin,
            '_hardware'   => $hw,
            '_device_id'  => $row['device_id'],
            '_trend'      => $trend,
            'status_sistema' => [
                'ip_local'                   => null,
                'nivelPrcTanqueSuperior'      => $isSup  ? $pct : null,
                'nivelPrcTanqueInferior'      => !$isSup ? $pct : null,
                'volumeNivelTanqueSuperior'   => $isSup  ? $volAtualLitros : null,
                'volumeNivelTanqueInferior'   => !$isSup ? $volAtualLitros : null,
                'EntradaAnalogica1'           => $row['ai01'],
                'entradasDigitais'            => '[' . (int)$row['di01'] . ',' . (int)$row['di02'] . ',' . (int)$row['di03'] . ']',
                'saidasDigitais'              => '[]',
                'hidrometro1'                 => null,
                '_labels' => [
                    'ai01' => $row['label_ai01'],
                    'di01' => $row['label_di01'],
                    'di02' => $row['label_di02'],
                    'di03' => $row['label_di03'],
                ],
                '_modos' => [
                    'di01' => $row['modo_di01'],
                    'di02' => $row['modo_di02'],
                    'di03' => $row['modo_di03'],
                ],
            ],
        ]);
    }
    // ── Caminho Monitron (padrão) ─────────────────────────────────────────────

    $r = monitron('GET', "/status/{$codigo}", [], monitron_token());
    json_out($r['ok'] ? $r['data'] : ['error' => 'Erro ao buscar status'], $r['ok'] ? 200 : 502);
}

if ($action === 'dashboard') {
    $user   = session_cliente();
    $codigo = intval($_GET['codigo'] ?? 0);
    if (!$codigo) json_out(['error' => 'Código inválido'], 400);
    require_perm($user, $codigo, 'dashboard');
    require_plano($codigo, 'status');

    $hwStmt = db()->prepare('SELECT tipo_hardware FROM aq_condominio_sistemas WHERE sistema_codigo = ? LIMIT 1');
    $hwStmt->execute([$codigo]);
    $hw = $hwStmt->fetchColumn() ?: 'monitron';

    if ($hw === 'mcx30' || $hw === 'mdr') {
        // MCX/MDR: verifica alarmes a partir da última leitura vs thresholds
        $lStmt = db()->prepare("
            SELECT l.ai01, l.di01, l.di02, l.di03,
                   d.cal_altura1, d.cal_valor1, d.cal_altura2, d.cal_valor2,
                   d.reservatorio_altura, d.ai01_reservatorio
            FROM mcx_leituras l
            JOIN mcx_dispositivos d ON d.device_id = l.device_id
            WHERE l.sistema_codigo = ? ORDER BY l.id DESC LIMIT 1
        ");
        $lStmt->execute([$codigo]);
        $row = $lStmt->fetch(PDO::FETCH_ASSOC);

        $alarmes = [];
        if ($row && $row['cal_valor1'] !== null && $row['cal_valor2'] !== null
            && (float)$row['cal_valor2'] != (float)$row['cal_valor1']
            && (float)$row['reservatorio_altura'] > 0) {
            $h   = (float)$row['cal_altura1']
                 + ((float)$row['ai01'] - (float)$row['cal_valor1'])
                 * ((float)$row['cal_altura2'] - (float)$row['cal_altura1'])
                 / ((float)$row['cal_valor2'] - (float)$row['cal_valor1']);
            $pct = max(0, min(100, round($h / (float)$row['reservatorio_altura'] * 100, 1)));

            $thrStmt = db()->prepare('SELECT nivel_sup_warn, nivel_sup_crit, nivel_inf_warn, nivel_inf_crit FROM aq_alertas WHERE sistema_codigo = ?');
            $thrStmt->execute([$codigo]);
            $thr  = $thrStmt->fetch(PDO::FETCH_ASSOC) ?: [];
            $thr  = aquaiot_alertas_mescla_niveis_com_defaults(db(), $thr);
            $isSup = ($row['ai01_reservatorio'] !== 'inferior');
            $warn  = $isSup ? (int)$thr['nivel_sup_warn'] : (int)$thr['nivel_inf_warn'];
            $crit  = $isSup ? (int)$thr['nivel_sup_crit'] : (int)$thr['nivel_inf_crit'];
            $tank  = $isSup ? 'Superior' : 'Inferior';

            if ($pct <= $crit)      $alarmes[] = "Nível {$tank} crítico: {$pct}%";
            elseif ($pct <= $warn)  $alarmes[] = "Nível {$tank} em atenção: {$pct}%";
        }
        json_out(['alarme' => $alarmes ?: ['Sem alarme'], '_hardware' => $hw]);
    }

    $r = monitron('GET', "/dashboard/{$codigo}", [], monitron_token());
    json_out($r['ok'] ? $r['data'] : ['error' => 'Erro'], $r['ok'] ? 200 : 502);
}

// ── Consumo MCX/MDR: calcula pelo volume do reservatório e leituras ──────────
if ($action === 'consumo_mcx') {
    $user   = session_cliente();
    $codigo = intval($_GET['codigo'] ?? 0);
    if (!$codigo) json_out(['error' => 'Código inválido'], 400);
    require_perm($user, $codigo, 'consumo');
    require_plano($codigo, 'consumo');

    // Busca configuração do dispositivo
    $devStmt = db()->prepare("
        SELECT d.cal_altura1, d.cal_valor1, d.cal_altura2, d.cal_valor2,
               d.reservatorio_altura, d.reservatorio_forma,
               d.reservatorio_lado_a, d.reservatorio_lado_b, d.reservatorio_raio
        FROM mcx_dispositivos d
        JOIN aq_condominio_sistemas cs ON cs.sistema_codigo = ?
        WHERE d.device_id = (
            SELECT device_id FROM mcx_leituras WHERE sistema_codigo = ? ORDER BY id DESC LIMIT 1
        ) LIMIT 1
    ");
    $devStmt->execute([$codigo, $codigo]);
    $dev = $devStmt->fetch(PDO::FETCH_ASSOC);
    if (!$dev || $dev['cal_valor1'] === null || $dev['cal_valor2'] === null
        || (float)$dev['cal_valor2'] == (float)$dev['cal_valor1']
        || !(float)$dev['reservatorio_altura']) {
        json_out(['ok' => false, 'error' => 'Sem calibração configurada']);
    }

    // Calcula capacidade do reservatório em litros
    $forma   = $dev['reservatorio_forma'] ?? 'retangular';
    $altM    = (float)$dev['reservatorio_altura'] / 100; // cm → m
    $volM3   = null;
    if ($forma === 'cilindrico') {
        $raioM = (float)$dev['reservatorio_raio'] / 100;
        if ($raioM > 0) $volM3 = M_PI * $raioM * $raioM * $altM;
    } else {
        $laA = (float)$dev['reservatorio_lado_a'] / 100;
        $laB = (float)$dev['reservatorio_lado_b'] / 100;
        if ($laA > 0 && $laB > 0) $volM3 = $laA * $laB * $altM;
    }
    if (!$volM3) json_out(['ok' => false, 'error' => 'Dimensões do reservatório não configuradas']);

    $capLitros = $volM3 * 1000; // m³ → litros

    // Calibração: raw → porcentagem
    $calcPct = function($raw) use ($dev) {
        $h = (float)$dev['cal_altura1']
            + ((float)$raw - (float)$dev['cal_valor1'])
            * ((float)$dev['cal_altura2'] - (float)$dev['cal_altura1'])
            / ((float)$dev['cal_valor2'] - (float)$dev['cal_valor1']);
        return max(0, min(100, round($h / (float)$dev['reservatorio_altura'] * 100, 2)));
    };

    // Leituras das últimas 24h em ordem crescente
    $rdStmt = db()->prepare("
        SELECT ai01, coletado_em FROM mcx_leituras
        WHERE sistema_codigo = ? AND coletado_em >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
        ORDER BY coletado_em ASC
    ");
    $rdStmt->execute([$codigo]);
    $readings = $rdStmt->fetchAll(PDO::FETCH_ASSOC);

    $consumoLitros = 0;
    $prev = null;
    foreach ($readings as $rd) {
        $pctNow = $calcPct($rd['ai01']);
        if ($prev !== null && $pctNow < $prev) {
            // Descida de nível = consumo
            $consumoLitros += ($prev - $pctNow) / 100 * $capLitros;
        }
        $prev = $pctNow;
    }

    // Último nível atual
    $pctAtual = $readings ? $calcPct(end($readings)['ai01']) : null;
    $volAtualLitros = $pctAtual !== null ? round($pctAtual / 100 * $capLitros, 1) : null;

    json_out([
        'ok'             => true,
        'consumo_litros' => round($consumoLitros, 1),
        'consumo_m3'     => round($consumoLitros / 1000, 3),
        'vol_atual_l'    => $volAtualLitros,
        'cap_litros'     => round($capLitros, 1),
        'leituras_24h'   => count($readings),
    ]);
}

if ($action === 'consumo') {
    $user   = session_cliente();
    $codigo = intval($_GET['codigo'] ?? 0);
    $tipo   = ($_GET['tipo'] ?? 'sup') === 'inf' ? 'inf' : 'sup';
    if (!$codigo) json_out(['error' => 'Código inválido'], 400);
    require_perm($user, $codigo, 'consumo');
    require_plano($codigo, 'consumo');
    $ep = $tipo === 'inf' ? "/consumo/lerconsumoinf/{$codigo}" : "/consumo/lerconsumosup/{$codigo}";
    $r  = monitron('GET', $ep, [], monitron_token());
    json_out($r['ok'] ? $r['data'] : ['error' => 'Erro'], $r['ok'] ? 200 : 502);
}

if ($action === 'eventos') {
    $user   = session_cliente();
    $codigo = intval($_GET['codigo'] ?? 0);
    if (!$codigo) json_out(['error' => 'Código inválido'], 400);
    require_perm($user, $codigo, 'eventos');
    require_plano($codigo, 'eventos');

    // MCX/MDR: não possui histórico de eventos na nuvem
    $hwStmt = db()->prepare('SELECT tipo_hardware FROM aq_condominio_sistemas WHERE sistema_codigo = ? LIMIT 1');
    $hwStmt->execute([$codigo]);
    $hw = $hwStmt->fetchColumn() ?: 'monitron';
    if ($hw === 'mcx30' || $hw === 'mdr') {
        json_out(['ok' => true, 'eventos' => [], '_hardware' => $hw,
                  '_info' => 'Histórico de eventos não disponível para hardware MCX/MDR']);
    }

    $token = monitron_token();
    $cbEv  = new CircuitBreaker(db(), 'monitron_eventos');
    if (!$cbEv->allow()) {
        json_out([
            'ok'        => true,
            'eventos'   => [],
            '_degraded' => true,
            '_circuit'  => 'open',
        ]);
    }

    // Busca tipo do sistema e eventos em paralelo (evita 2 chamadas sequenciais)
    $mh = curl_multi_init();
    $chs = [];
    foreach ([
        'sys' => "/sistema/codigo/{$codigo}",
        'evt' => "/evento/res/{$codigo}",
    ] as $key => $path) {
        $ch = curl_init(MONITRON_BASE . $path);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . $token, 'Accept: application/json'],
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        curl_multi_add_handle($mh, $ch);
        $chs[$key] = $ch;
    }
    $running = null;
    do { curl_multi_exec($mh, $running); curl_multi_select($mh); } while ($running > 0);

    $res = [];
    foreach ($chs as $key => $ch) {
        $body = curl_multi_getcontent($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $res[$key] = ['ok' => $code >= 200 && $code < 400, 'code' => $code, 'data' => json_decode($body, true) ?? []];
        curl_multi_remove_handle($mh, $ch);
        curl_close($ch);
    }
    curl_multi_close($mh);

    $tipo = strtolower($res['sys']['data']['sistema']['tiposistemaNome'] ?? '');

    if (strpos($tipo, 'monilogger') !== false) {
        $r = monitron('GET', "/evento/monilogger/{$codigo}", [], $token);
    } elseif ($res['evt']['ok'] && !empty($res['evt']['data']['eventos'])) {
        $r = $res['evt'];
    } else {
        $r = monitron('GET', "/evento/{$codigo}", [], $token);
    }
    if ($r['ok']) {
        $cbEv->recordSuccess();
        json_out($r['data']);
    }
    $cbEv->recordFailure();
    json_out(['error' => 'Erro'], 502);
}

// Configuração do sistema
if ($action === 'sistema_config') {
    $user   = session_cliente();
    $codigo = intval($_GET['codigo'] ?? 0);
    if (!$codigo) json_out(['error' => 'Código inválido'], 400);

    $hwStmt = db()->prepare('SELECT tipo_hardware FROM aq_condominio_sistemas WHERE sistema_codigo = ? LIMIT 1');
    $hwStmt->execute([$codigo]);
    $hw = $hwStmt->fetchColumn() ?: 'monitron';

    if ($hw === 'mcx30' || $hw === 'mdr') {
        // MCX/MDR: configuração vem de mcx_dispositivos
        require_perm($user, $codigo, 'sistema_config');
        require_plano($codigo, 'configuracao');
        $stmt = db()->prepare("
            SELECT d.*
            FROM mcx_dispositivos d
            WHERE d.device_id = (
                SELECT device_id FROM mcx_leituras
                WHERE sistema_codigo = ? ORDER BY id DESC LIMIT 1
            ) LIMIT 1
        ");
        $stmt->execute([$codigo]);
        $dev = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$dev) json_out(['error' => 'Dispositivo MCX não encontrado'], 404);
        json_out([
            'config_sistema' => [
                'configuracao' => [
                    'cal_altura1'         => (float)($dev['cal_altura1']         ?? 0),
                    'cal_valor1'          => (float)($dev['cal_valor1']          ?? 0),
                    'cal_altura2'         => (float)($dev['cal_altura2']         ?? 0),
                    'cal_valor2'          => (float)($dev['cal_valor2']          ?? 0),
                    'reservatorio_altura' => (float)($dev['reservatorio_altura'] ?? 0),
                    'reservatorio_forma'  => $dev['reservatorio_forma']  ?? 'cilindrico',
                    'reservatorio_lado_a' => (float)($dev['reservatorio_lado_a'] ?? 0),
                    'reservatorio_lado_b' => (float)($dev['reservatorio_lado_b'] ?? 0),
                    'reservatorio_raio'   => (float)($dev['reservatorio_raio']   ?? 0),
                    'label_ai01'          => $dev['label_ai01'] ?? 'Nível',
                    'label_di01'          => $dev['label_di01'] ?? 'Digital 1',
                    'label_di02'          => $dev['label_di02'] ?? 'Digital 2',
                    'label_di03'          => $dev['label_di03'] ?? 'Digital 3',
                    'modo_di01'           => $dev['modo_di01'] ?? 'binario',
                    'modo_di02'           => $dev['modo_di02'] ?? 'binario',
                    'modo_di03'           => $dev['modo_di03'] ?? 'binario',
                    'ai01_reservatorio'   => $dev['ai01_reservatorio'] ?? 'superior',
                ],
                'calibracao' => null,
                '_hardware'  => $hw,
            ]
        ]);
    }

    // Monitron
    require_perm($user, $codigo, 'sistema_config');
    require_plano($codigo, 'configuracao');
    $r = monitron('GET', "/config/{$codigo}", [], monitron_token());
    json_out($r['ok'] ? $r['data'] : ['error' => 'Configuração indisponível'], $r['ok'] ? 200 : 502);
}

if ($action === 'nivel') {
    $user   = session_cliente();
    $codigo = intval($_GET['codigo'] ?? 0);
    if (!$codigo) json_out(['error' => 'Código inválido'], 400);
    require_perm($user, $codigo, 'nivel');
    require_plano($codigo, 'nivel');
    $r = monitron('POST', '/nivel', ['codigo' => $codigo], monitron_token());
    json_out($r['ok'] ? $r['data'] : ['error' => 'Erro'], $r['ok'] ? 200 : 502);
}

// ── IO CONFIG (labels editáveis para entradas/saídas digitais) ────────────
if ($action === 'io_config_get') {
    $user   = session_cliente();
    $codigo = intval($_GET['sistema'] ?? $input['sistema'] ?? 0);
    if ($codigo) {
        require_perm($user, $codigo, 'io_config_get');
        require_plano($codigo, 'io_config');
    }
    $row = db()->query("SELECT token FROM aq_config WHERE chave = 'io_config' LIMIT 1")->fetch();
    if ($row) {
        json_out(['config' => json_decode($row['token'], true)]);
    }
    // Config padrão conforme documentação Monitron
    json_out(['config' => [
        'entradas' => [
            '0'  => ['label' => 'Sensor Fluxo / Poço',  'grupo' => 'nivel',   'inverted' => false],
            '1'  => ['label' => 'Energia / Falha Fase',  'grupo' => 'sistema', 'inverted' => false],
            '2'  => ['label' => 'Quadro Manual',         'grupo' => 'sistema', 'inverted' => false],
            '3'  => ['label' => 'Quadro Auto',           'grupo' => 'sistema', 'inverted' => false],
            '4'  => ['label' => 'Relé 1 / Ar B1',        'grupo' => 'bomba1',  'inverted' => true],
            '5'  => ['label' => 'Relé 2 / Ar B2',        'grupo' => 'bomba2',  'inverted' => true],
            '6'  => ['label' => 'Sobrecarga B1',         'grupo' => 'bomba1',  'inverted' => false],
            '7'  => ['label' => 'Sobrecarga B2',         'grupo' => 'bomba2',  'inverted' => false],
            '10' => ['label' => 'Relé 3 / Ar B3',        'grupo' => 'bomba3',  'inverted' => true],
            '11' => ['label' => 'Sobrecarga B3',         'grupo' => 'bomba3',  'inverted' => false],
        ],
        'saidas' => [
            '0' => ['label' => 'Bomba 1'],
            '1' => ['label' => 'Bomba 2'],
            '2' => ['label' => 'Bomba 3/4'],
        ],
    ]]);
}

// ── DEMO PÚBLICA (sem login) ───────────────────────────────────────────────
if ($action === 'demo') {
    $token = monitron_token();
    $r = monitron('GET', '/sistema/lista', [], $token);
    if (!$r['ok'] || empty($r['data']['sistemas'])) json_out(['error' => 'Demo indisponível'], 503);
    $s = $r['data']['sistemas'][0];
    $st = monitron('GET', '/status/' . $s['codigo'], [], $token);
    json_out(['sistema' => $s['idtexto'], 'status' => $st['data']['status_sistema'] ?? null, 'update' => $st['data']['data_update'] ?? null]);
}
// ── AUTONOMIA HÍDRICA (R3) ─────────────────────────────────────────────────
if ($action === 'autonomia_get') {
    $user   = session_cliente();
    $codigo = intval($_GET['codigo'] ?? 0);
    if (!$codigo) json_out(['error' => 'Código inválido'], 400);
    require_perm($user, $codigo, 'autonomia_get');
    require_plano($codigo, 'autonomia');

    // Capacidades e parâmetros configurados
    $stmt = db()->prepare('SELECT capacidade_m3_sup, capacidade_m3_inf, consumo_diario_m3,
        autonomia_aviso_h, autonomia_critico_h FROM aq_alertas WHERE sistema_codigo = ?');
    $stmt->execute([$codigo]);
    $cfg = $stmt->fetch() ?: [];
    $cap_sup         = isset($cfg['capacidade_m3_sup'])    ? (float)$cfg['capacidade_m3_sup']    : null;
    $cap_inf         = isset($cfg['capacidade_m3_inf'])    ? (float)$cfg['capacidade_m3_inf']    : null;
    $cons_est_dia    = isset($cfg['consumo_diario_m3'])    ? (float)$cfg['consumo_diario_m3']    : null;
    $aut_aviso_h     = isset($cfg['autonomia_aviso_h'])    ? (int)$cfg['autonomia_aviso_h']      : 12;
    $aut_critico_h   = isset($cfg['autonomia_critico_h'])  ? (int)$cfg['autonomia_critico_h']    : 6;

    // Consumo médio mensal via hidrômetro (últimos 3 meses)
    $stmt2 = db()->prepare(
        'SELECT AVG(consumo_hidrometro_m3) AS media_m3
         FROM aq_resumo_mensal
         WHERE sistema_codigo = ? AND consumo_hidrometro_m3 > 0
           AND competencia >= DATE_FORMAT(DATE_SUB(NOW(), INTERVAL 3 MONTH), \'%Y-%m\')'
    );
    $stmt2->execute([$codigo]);
    $consumo_mes = (float)($stmt2->fetchColumn() ?: 0);

    // Fallback: consumo estimado manual (convertido de dia → mês)
    $consumo = $consumo_mes > 0 ? $consumo_mes : ($cons_est_dia !== null ? $cons_est_dia * 30 : 0);

    // Nível atual — MCX via mcx_leituras, Monitron via API
    $hwStmt = db()->prepare('SELECT tipo_hardware FROM aq_condominio_sistemas WHERE sistema_codigo = ? LIMIT 1');
    $hwStmt->execute([$codigo]);
    $hw = $hwStmt->fetchColumn() ?: 'monitron';
    $nivel_sup = null; $nivel_inf = null;
    if ($hw === 'mcx30' || $hw === 'mdr') {
        $mcxStmt = db()->prepare("
            SELECT l.ai01, d.cal_altura1, d.cal_valor1, d.cal_altura2, d.cal_valor2,
                   d.reservatorio_altura, d.ai01_reservatorio
            FROM mcx_leituras l
            JOIN mcx_dispositivos d ON d.device_id = l.device_id
            WHERE l.sistema_codigo = ? ORDER BY l.id DESC LIMIT 1
        ");
        $mcxStmt->execute([$codigo]);
        $mcxRow = $mcxStmt->fetch(PDO::FETCH_ASSOC);
        if ($mcxRow && $mcxRow['cal_valor1'] !== null && $mcxRow['cal_valor2'] !== null
            && (float)$mcxRow['cal_valor2'] != (float)$mcxRow['cal_valor1']
            && (float)$mcxRow['reservatorio_altura'] > 0) {
            $h   = (float)$mcxRow['cal_altura1']
                 + ((float)$mcxRow['ai01'] - (float)$mcxRow['cal_valor1'])
                 * ((float)$mcxRow['cal_altura2'] - (float)$mcxRow['cal_altura1'])
                 / ((float)$mcxRow['cal_valor2'] - (float)$mcxRow['cal_valor1']);
            $pct = max(0, min(100, round($h / (float)$mcxRow['reservatorio_altura'] * 100, 1)));
            if ($mcxRow['ai01_reservatorio'] !== 'inferior') $nivel_sup = $pct;
            else                                              $nivel_inf = $pct;
        }
    } else {
        $r = monitron('GET', "/status/{$codigo}", [], monitron_token());
        if ($r['ok'] && isset($r['data']['status_sistema'])) {
            $s = $r['data']['status_sistema'];
            $nivel_sup = (float)($s['nivelPrcTanqueSuperior'] ?? $s['nivel_sup'] ?? $s['nivelPrc'] ?? 0) ?: null;
            $nivel_inf = (float)($s['nivelPrcTanqueInferior'] ?? $s['nivel_inf'] ?? $s['nivelPrcInf'] ?? 0) ?: null;
        }
    }

    $calcAutonomia = function(?float $nivel_pct, ?float $cap_m3, float $consumo_m3_mes): ?float {
        if ($nivel_pct === null || $cap_m3 === null || $cap_m3 <= 0) return null;
        if ($consumo_m3_mes <= 0) return null;
        $vol_atual_m3   = ($nivel_pct / 100.0) * $cap_m3;
        $consumo_m3_h   = $consumo_m3_mes / 30.0 / 24.0;
        return round($vol_atual_m3 / $consumo_m3_h, 1);
    };

    $aut_sup = $calcAutonomia($nivel_sup, $cap_sup, $consumo);
    $aut_inf = $calcAutonomia($nivel_inf, $cap_inf, $consumo);

    // Volume atual em m³ (independente de ter consumo configurado)
    $vol_sup = ($nivel_sup !== null && $cap_sup !== null) ? round(($nivel_sup / 100.0) * $cap_sup, 2) : null;
    $vol_inf = ($nivel_inf !== null && $cap_inf !== null) ? round(($nivel_inf / 100.0) * $cap_inf, 2) : null;

    json_out([
        'ok'                   => true,
        'consumo_medio_m3_mes' => round($consumo, 2),
        'consumo_fonte'        => $consumo_mes > 0 ? 'hidrometro' : ($cons_est_dia !== null ? 'estimado' : null),
        'consumo_diario_m3'    => $cons_est_dia,
        'sem_consumo'          => $consumo <= 0,
        'autonomia_aviso_h'    => $aut_aviso_h,
        'autonomia_critico_h'  => $aut_critico_h,
        'capacidade_m3_sup'    => $cap_sup,
        'capacidade_m3_inf'    => $cap_inf,
        'nivel_sup_pct'        => $nivel_sup,
        'nivel_inf_pct'        => $nivel_inf,
        'vol_atual_m3_sup'     => $vol_sup,
        'vol_atual_m3_inf'     => $vol_inf,
        'autonomia_h_sup'      => $aut_sup,
        'autonomia_h_inf'      => $aut_inf,
    ]);
}
