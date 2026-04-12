<?php
// ============================================================
// AquaIOT — Faturas da Concessionária + Análise IA
// ============================================================

$_ALLOWED_MIME = [
    'application/pdf' => 'pdf',
    'image/jpeg'      => 'jpg',
    'image/png'       => 'png',
    'image/webp'      => 'webp',
];
$_MAX_SIZE = 10 * 1024 * 1024; // 10 MB

// ── UPLOAD + ANÁLISE ─────────────────────────────────────────
if ($action === 'fatura_upload') {
    $user   = session_cliente();
    require_not_demo();
    $codigo = intval($_POST['sistema_codigo'] ?? 0);
    if (!$codigo) json_out(['error' => 'Sistema inválido'], 400);
    require_perm($user, $codigo, 'fatura_upload');
    require_plano($codigo, 'faturas');

    if (empty($_FILES['fatura']) || $_FILES['fatura']['error'] !== UPLOAD_ERR_OK) {
        $errMap = [
            UPLOAD_ERR_INI_SIZE   => 'Arquivo excede o tamanho máximo permitido pelo servidor',
            UPLOAD_ERR_FORM_SIZE  => 'Arquivo muito grande',
            UPLOAD_ERR_PARTIAL    => 'Upload incompleto. Tente novamente',
            UPLOAD_ERR_NO_FILE    => 'Nenhum arquivo enviado',
        ];
        $errCode = $_FILES['fatura']['error'] ?? UPLOAD_ERR_NO_FILE;
        json_out(['error' => $errMap[$errCode] ?? 'Erro no upload'], 400);
    }

    $file    = $_FILES['fatura'];
    $tmpPath = $file['tmp_name'];
    $size    = $file['size'];

    if ($size > $_MAX_SIZE) json_out(['error' => 'Arquivo deve ter no máximo 10 MB'], 400);
    if ($size === 0)         json_out(['error' => 'Arquivo vazio'], 400);

    // Valida MIME real (não confia no browser)
    $finfo    = finfo_open(FILEINFO_MIME_TYPE);
    $realMime = finfo_file($finfo, $tmpPath);
    finfo_close($finfo);

    if (!isset($_ALLOWED_MIME[$realMime])) {
        json_out(['error' => 'Formato não suportado. Envie PDF, JPG, PNG ou WebP.'], 400);
    }

    $ext     = $_ALLOWED_MIME[$realMime];
    $content = file_get_contents($tmpPath);

    // ── ANÁLISE COM CLAUDE ────────────────────────────────────
    $extracted = claude_analyze_bill($content, $realMime);

    if (isset($extracted['error'])) {
        json_out(['error' => $extracted['error']], 502);
    }

    // Valida competência obrigatória
    $competencia = preg_replace('/[^0-9\-]/', '', $extracted['competencia'] ?? '');
    if (!preg_match('/^\d{4}-\d{2}$/', $competencia)) {
        json_out(['error' => 'Não foi possível identificar a competência (mês/ano) da fatura. '
            . 'Certifique-se de que a imagem está nítida e mostra os dados da fatura.'], 422);
    }

    // ── SALVA ARQUIVO ─────────────────────────────────────────
    $dir = STORAGE_PATH . '/faturas/' . $codigo;
    if (!is_dir($dir)) mkdir($dir, 0755, true);

    $filename     = $competencia . '_' . time() . '.' . $ext;
    $relativePath = 'faturas/' . $codigo . '/' . $filename;
    file_put_contents($dir . '/' . $filename, $content);

    // ── SALVA / ATUALIZA NO BANCO ────────────────────────────
    $venc = null;
    if (!empty($extracted['vencimento']) && $extracted['vencimento'] !== 'null') {
        $vd = date_create($extracted['vencimento']);
        if ($vd) $venc = date_format($vd, 'Y-m-d');
    }

    db()->prepare("
        INSERT INTO aq_faturas
            (sistema_codigo, cliente_id, competencia, arquivo_path, arquivo_mime,
             consumo_m3, valor_total, tarifa_m3, leitura_ant, leitura_atual,
             vencimento, categoria, concessionaria, ia_resumo, processado_em)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,NOW())
        ON DUPLICATE KEY UPDATE
            arquivo_path   = VALUES(arquivo_path),
            arquivo_mime   = VALUES(arquivo_mime),
            consumo_m3     = VALUES(consumo_m3),
            valor_total    = VALUES(valor_total),
            tarifa_m3      = VALUES(tarifa_m3),
            leitura_ant    = VALUES(leitura_ant),
            leitura_atual  = VALUES(leitura_atual),
            vencimento     = VALUES(vencimento),
            categoria      = VALUES(categoria),
            concessionaria = VALUES(concessionaria),
            ia_resumo      = VALUES(ia_resumo),
            processado_em  = NOW()
    ")->execute([
        $codigo,
        $user['id'],
        $competencia,
        $relativePath,
        $realMime,
        is_numeric($extracted['consumo_m3']  ?? null) ? floatval($extracted['consumo_m3'])  : null,
        is_numeric($extracted['valor_total'] ?? null) ? floatval($extracted['valor_total']) : null,
        is_numeric($extracted['tarifa_m3']   ?? null) ? floatval($extracted['tarifa_m3'])   : null,
        is_numeric($extracted['leitura_ant'] ?? null) ? floatval($extracted['leitura_ant']) : null,
        is_numeric($extracted['leitura_atual'] ?? null) ? floatval($extracted['leitura_atual']) : null,
        $venc,
        $extracted['categoria']     ?? null,
        $extracted['concessionaria'] ?? null,
        $extracted['resumo_ia']     ?? null,
    ]);

    audit_log(['id' => $user['id'], 'nome' => $user['nome'] ?? ''], 'fatura_upload', 'sistema', (string)$codigo, $competencia,
        ['competencia' => $competencia, 'consumo_m3' => $extracted['consumo_m3'] ?? null]);
    json_out(['ok' => true, 'competencia' => $competencia, 'dados' => $extracted]);
}

// ── DOWNLOAD SEGURO DE FATURA ─────────────────────────────────
if ($action === 'fatura_download') {
    $user = session_cliente();
    $id   = intval($_GET['id'] ?? 0);
    if (!$id) json_out(['error' => 'ID inválido'], 400);

    $pdo  = db();
    $stmt = $pdo->prepare('SELECT id, arquivo_path, arquivo_mime, sistema_codigo, competencia FROM aq_faturas WHERE id = ?');
    $stmt->execute([$id]);
    $fat = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$fat) json_out(['error' => 'Fatura não encontrada'], 404);

    $codFat = (int)$fat['sistema_codigo'];
    require_perm($user, $codFat, 'fatura_download');
    require_plano($codFat, 'faturas');

    if (!$fat['arquivo_path']) json_out(['error' => 'Arquivo não disponível para esta fatura'], 404);
    $path = STORAGE_PATH . '/' . $fat['arquivo_path'];
    if (!file_exists($path)) json_out(['error' => 'Arquivo não encontrado no servidor'], 404);

    $mime = $fat['arquivo_mime'] ?: 'application/octet-stream';
    $comp = str_replace('-', '_', $fat['competencia'] ?? 'fatura');
    $ext  = pathinfo($fat['arquivo_path'], PATHINFO_EXTENSION);
    $dlName = 'fatura_' . $comp . ($ext ? '.' . $ext : '');

    while (ob_get_level()) ob_end_clean();
    header('Content-Type: ' . $mime);
    header('Content-Disposition: inline; filename="' . $dlName . '"');
    header('Content-Length: ' . filesize($path));
    header('Cache-Control: private, max-age=3600');
    header('X-Content-Type-Options: nosniff');
    readfile($path);
    exit;
}

// ── LISTAR FATURAS ────────────────────────────────────────────
if ($action === 'fatura_listar') {
    $user   = session_cliente();
    $codigo = intval($_GET['sistema'] ?? 0);
    if (!$codigo) json_out(['error' => 'Sistema inválido'], 400);
    require_perm($user, $codigo, 'fatura_listar');
    require_plano($codigo, 'faturas');

    $stmt = db()->prepare('
        SELECT id, arquivo_path, arquivo_mime,
               competencia, consumo_m3, valor_total, tarifa_m3,
               vencimento, categoria, concessionaria, ia_resumo,
               consumo_sensor, divergencia_pct,
               ia_analise_json, ia_analise_em,
               DATE_FORMAT(processado_em, "%d/%m/%Y %H:%i") AS processado_em
        FROM aq_faturas
        WHERE sistema_codigo = ?
        ORDER BY competencia DESC
        LIMIT 24
    ');
    $stmt->execute([$codigo]);
    $rows = $stmt->fetchAll();
    foreach ($rows as &$row) {
        if ($row['ia_analise_json']) {
            $row['ia_analise_json'] = json_decode($row['ia_analise_json'], true);
        }
    }
    unset($row);
    json_out(['ok' => true, 'faturas' => $rows]);
}

// ── COMPUTAR RESUMO MENSAL ────────────────────────────────────
if ($action === 'resumo_mensal_computar') {
    $user        = session_cliente();
    $input       = json_decode(file_get_contents('php://input'), true) ?? [];
    $codigo      = intval($input['sistema_codigo'] ?? 0);
    $competencia = preg_replace('/[^0-9\-]/', '', $input['competencia'] ?? '');

    if (!$codigo) json_out(['error' => 'Sistema inválido'], 400);
    if (!preg_match('/^\d{4}-\d{2}$/', $competencia)) json_out(['error' => 'Competência inválida'], 400);
    require_perm($user, $codigo, 'resumo_mensal_computar');
    require_plano($codigo, 'resumo_mensal');

    $hwStmt = db()->prepare('SELECT tipo_hardware FROM aq_condominio_sistemas WHERE sistema_codigo = ? LIMIT 1');
    $hwStmt->execute([$codigo]);
    $hw = $hwStmt->fetchColumn() ?: 'monitron';

    set_time_limit(120);
    $result = ($hw === 'mcx30' || $hw === 'mdr')
        ? compute_resumo_mensal_mcx(db(), $codigo, $competencia)
        : compute_resumo_mensal(db(), $codigo, $competencia);
    if (isset($result['error'])) json_out(['error' => $result['error']], 422);
    json_out(['ok' => true] + $result);
}

// ── ANÁLISE IA PROFUNDA ───────────────────────────────────────
if ($action === 'fatura_analisar') {
    $user        = session_cliente();
    require_not_demo();
    $input       = json_decode(file_get_contents('php://input'), true) ?? [];
    $codigo      = intval($input['sistema_codigo'] ?? 0);
    $competencia = preg_replace('/[^0-9\-]/', '', $input['competencia'] ?? '');

    if (!$codigo) json_out(['error' => 'Sistema inválido'], 400);
    if (!preg_match('/^\d{4}-\d{2}$/', $competencia)) json_out(['error' => 'Competência inválida'], 400);
    require_perm($user, $codigo, 'fatura_analisar');
    require_plano($codigo, 'ia_analise');

    $pdo = db();

    // Busca fatura
    $stmt = $pdo->prepare('SELECT * FROM aq_faturas WHERE sistema_codigo = ? AND competencia = ? LIMIT 1');
    $stmt->execute([$codigo, $competencia]);
    $fatura = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$fatura) json_out(['error' => 'Fatura não encontrada para esta competência. Faça upload da fatura primeiro.'], 404);

    // Busca ou computa resumo mensal (detecta hardware para escolher fonte)
    $hwStmt2 = $pdo->prepare('SELECT tipo_hardware FROM aq_condominio_sistemas WHERE sistema_codigo = ? LIMIT 1');
    $hwStmt2->execute([$codigo]);
    $hw2 = $hwStmt2->fetchColumn() ?: 'monitron';

    $stmt = $pdo->prepare('SELECT * FROM aq_resumo_mensal WHERE sistema_codigo = ? AND competencia = ? LIMIT 1');
    $stmt->execute([$codigo, $competencia]);
    $resumo = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$resumo) {
        set_time_limit(120);
        $cr = ($hw2 === 'mcx30' || $hw2 === 'mdr')
            ? compute_resumo_mensal_mcx($pdo, $codigo, $competencia)
            : compute_resumo_mensal($pdo, $codigo, $competencia);
        if (isset($cr['error'])) json_out(['error' => 'Sem dados operacionais para esta competência. O histórico precisa ter sido consultado para este mês.'], 422);
        $stmt->execute([$codigo, $competencia]);
        $resumo = $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Configuração do sistema via Monitron
    $config = [];
    try {
        $tok = monitron_token();
        $cfgR = monitron('GET', '/config/' . $codigo, [], $tok);
        $config = $cfgR['data']['dataconfig'] ?? [];
    } catch (Exception $e) { /* segue sem config */ }

    // Últimas 6 faturas (tendência)
    $stmt = $pdo->prepare('SELECT competencia, consumo_m3, valor_total, tarifa_m3
                           FROM aq_faturas WHERE sistema_codigo = ?
                           ORDER BY competencia DESC LIMIT 6');
    $stmt->execute([$codigo]);
    $histFaturas = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Últimos 6 resumos operacionais
    $stmt = $pdo->prepare('SELECT competencia, nivel_sup_medio, tempo_bomba_1_min,
                                  n_acionamentos_1, consumo_hidrometro_m3
                           FROM aq_resumo_mensal WHERE sistema_codigo = ?
                           ORDER BY competencia DESC LIMIT 6');
    $stmt->execute([$codigo]);
    $histResumos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    set_time_limit(120);
    $analysis = claude_analyze_deep($fatura, $resumo, $config, $histFaturas, $histResumos);

    if (isset($analysis['error'])) json_out(['error' => $analysis['error']], 502);

    // Persiste resultado
    $pdo->prepare('UPDATE aq_faturas SET ia_analise_json = ?, ia_analise_em = NOW()
                   WHERE sistema_codigo = ? AND competencia = ?')
        ->execute([json_encode($analysis, JSON_UNESCAPED_UNICODE), $codigo, $competencia]);

    audit_log(['id' => $user['id'], 'nome' => $user['nome'] ?? ''], 'fatura_analisar', 'sistema', (string)$codigo, $competencia,
        ['risco' => $analysis['risco_vazamento'] ?? null, 'economia_pct' => $analysis['economia_estimada_pct'] ?? null]);
    json_out(['ok' => true, 'analise' => $analysis]);
}

// ── ANÁLISE IA: PADRÕES DE CONSUMO (sem fatura) ──────────────────────────────
if ($action === 'ia_consumo_analisar') {
    $user   = session_cliente();
    require_not_demo();
    $codigo = (int)($input['sistema_codigo'] ?? 0);
    $meses  = min(12, max(3, (int)($input['meses'] ?? 12)));
    $forcar = !empty($input['forcar']);

    if (!$codigo) json_out(['error' => 'Sistema inválido'], 400);
    require_perm($user, $codigo, 'ia_consumo_analisar');
    require_plano($codigo, 'ia_analise');

    $pdo    = db();
    $ckChave = 'ia_consumo_' . $codigo;

    // Cache de 12h na aq_config — evita chamar Claude repetidamente
    if (!$forcar) {
        $cached = $pdo->prepare('SELECT token, expira_em FROM aq_config WHERE chave = ? LIMIT 1');
        $cached->execute([$ckChave]);
        $row = $cached->fetch(PDO::FETCH_ASSOC);
        if ($row && strtotime($row['expira_em']) > time()) {
            $analise = json_decode($row['token'], true);
            if ($analise && !isset($analise['error'])) {
                json_out(['ok' => true, 'analise' => $analise, 'cache' => true]);
            }
        }
    }

    // Busca últimos N resumos mensais
    $stRes = $pdo->prepare('
        SELECT * FROM aq_resumo_mensal
        WHERE sistema_codigo = ?
        ORDER BY competencia DESC LIMIT ?
    ');
    $stRes->execute([$codigo, $meses]);
    $resumos = array_reverse($stRes->fetchAll(PDO::FETCH_ASSOC)); // ordem crescente

    if (empty($resumos)) {
        json_out(['error' => 'Sem dados operacionais suficientes. Acesse o Histórico para que os resumos mensais sejam gerados.'], 422);
    }

    // Busca faturas correspondentes
    $competencias = array_column($resumos, 'competencia');
    $placeholders = implode(',', array_fill(0, count($competencias), '?'));
    $stFat = $pdo->prepare("
        SELECT competencia, consumo_m3, valor_total, tarifa_m3, concessionaria
        FROM aq_faturas
        WHERE sistema_codigo = ? AND competencia IN ($placeholders)
        ORDER BY competencia ASC
    ");
    $stFat->execute(array_merge([$codigo], $competencias));
    $faturas = $stFat->fetchAll(PDO::FETCH_ASSOC);

    // Dados parciais do mês atual
    $mesAtual = date('Y-m');
    $diaAtual = (int)date('j');
    $diasMes  = (int)date('t');
    $pctMes   = round($diaAtual / $diasMes * 100, 1);

    // Resumo do mês atual se já existe (calculado hoje ou essa semana)
    $stMesAtual = $pdo->prepare('SELECT * FROM aq_resumo_mensal WHERE sistema_codigo = ? AND competencia = ? LIMIT 1');
    $stMesAtual->execute([$codigo, $mesAtual]);
    $resumoMesAtual = $stMesAtual->fetch(PDO::FETCH_ASSOC);

    $mesAtualParcial = [
        'competencia'    => $mesAtual,
        'dia_atual'      => $diaAtual,
        'dias_no_mes'    => $diasMes,
        'pct_mes_decorrido' => $pctMes,
        'consumo_parcial_m3' => $resumoMesAtual ? round((float)($resumoMesAtual['consumo_hidrometro_m3'] ?? 0), 2) : null,
        'bomba1_min_parcial' => $resumoMesAtual ? (int)($resumoMesAtual['tempo_bomba_1_min'] ?? 0) : null,
    ];

    // Config do sistema via Monitron
    $config = [];
    try {
        $tok = monitron_token();
        $cfgR = monitron('GET', '/config/' . $codigo, [], $tok);
        $config = $cfgR['data']['dataconfig'] ?? [];
    } catch (Exception $e) { /* sem config */ }

    set_time_limit(120);
    $analise = claude_analyze_consumo($resumos, $faturas, $config, $mesAtualParcial);

    if (isset($analise['error'])) {
        json_out(['error' => $analise['error']], 502);
    }

    // Persiste no cache por 12h
    $expira  = date('Y-m-d H:i:s', time() + 43200);
    $payload = json_encode($analise, JSON_UNESCAPED_UNICODE);
    $pdo->prepare('INSERT INTO aq_config (chave, token, expira_em) VALUES (?,?,?) ON DUPLICATE KEY UPDATE token=VALUES(token), expira_em=VALUES(expira_em)')
        ->execute([$ckChave, $payload, $expira]);

    json_out(['ok' => true, 'analise' => $analise, 'cache' => false, 'meses_analisados' => count($resumos)]);
}

// ── LISTAR RESUMOS MENSAIS ────────────────────────────────────
if ($action === 'resumo_mensal_listar') {
    $user   = session_cliente();
    $codigo = intval($_GET['sistema'] ?? 0);
    if (!$codigo) json_out(['error' => 'Sistema inválido'], 400);
    require_perm($user, $codigo, 'resumo_mensal_listar');
    require_plano($codigo, 'resumo_mensal');

    $stmt = db()->prepare('
        SELECT r.competencia,
               r.nivel_sup_medio, r.nivel_sup_min, r.nivel_sup_max,
               r.nivel_inf_medio, r.nivel_inf_min, r.nivel_inf_max,
               r.tempo_bomba_1_min, r.tempo_bomba_2_min, r.tempo_bomba_3_min,
               r.n_acionamentos_1, r.n_acionamentos_2, r.n_acionamentos_3,
               r.consumo_hidrometro_m3, r.pontos_dados,
               DATE_FORMAT(r.computed_em, "%d/%m/%Y %H:%i") AS computed_em,
               f.ia_analise_json, f.ia_analise_em
        FROM aq_resumo_mensal r
        LEFT JOIN aq_faturas f ON f.sistema_codigo = r.sistema_codigo
                              AND f.competencia    = r.competencia
        WHERE r.sistema_codigo = ?
        ORDER BY r.competencia DESC
        LIMIT 24
    ');
    $stmt->execute([$codigo]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as &$row) {
        if ($row['ia_analise_json']) {
            $row['ia_analise_json'] = json_decode($row['ia_analise_json'], true);
        }
    }
    unset($row);
    json_out(['ok' => true, 'resumos' => $rows]);
}