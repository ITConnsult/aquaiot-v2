<?php
/**
 * AquaIOT — Condomínios / Contratos
 * Endpoints: admin_cond_listar, admin_cond_get, admin_cond_salvar,
 *            admin_cond_excluir, admin_cond_sistemas_salvar,
 *            admin_cond_contrato_download, admin_cond_igpm,
 *            admin_resp_listar, admin_resp_salvar, admin_resp_excluir,
 *            admin_bomba_listar, admin_bomba_salvar, admin_bomba_excluir,
 *            admin_bomba_foto_download, admin_cond_relatorio
 */

// ── LISTAR ────────────────────────────────────────────────────────────────────
if ($action === 'admin_cond_listar') {
    require_admin();
    require_once dirname(__DIR__, 2) . '/lib/Financeiro/FinEmpresa.php';
    FinEmpresa::schemaContratos(db());

    $stmt = db()->query(
        'SELECT c.*,
                COUNT(s.id) AS total_sistemas,
                p.nome AS plano_nome, p.cor AS plano_cor, p.slug AS plano_slug
         FROM aq_condominios c
         LEFT JOIN aq_condominio_sistemas s ON s.condominio_id = c.id
         LEFT JOIN aq_planos p ON p.id = c.plano_id
         GROUP BY c.id
         ORDER BY c.nome ASC'
    );
    json_out(['condominios' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
}

// ── GET (um condomínio + seus sistemas) ───────────────────────────────────────
if ($action === 'admin_cond_get') {
    require_admin();
    $id = intval($_GET['id'] ?? 0);
    if (!$id) json_out(['error' => 'Parâmetro inválido'], 400);

    $stmt = db()->prepare('SELECT * FROM aq_condominios WHERE id = ?');
    $stmt->execute([$id]);
    $cond = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$cond) json_out(['error' => 'Condomínio não encontrado'], 404);

    $stmt = db()->prepare('SELECT sistema_codigo FROM aq_condominio_sistemas WHERE condominio_id = ?');
    $stmt->execute([$id]);

    json_out(['condominio' => $cond, 'sistemas' => $stmt->fetchAll(PDO::FETCH_COLUMN)]);
}

// ── SALVAR (criar / atualizar) — multipart/form-data ─────────────────────────
if ($action === 'admin_cond_salvar') {
    $user = session_cliente();
    if (!$user['admin']) json_out(['error' => 'Acesso negado'], 403);

    $id              = intval($_POST['id'] ?? 0);
    $nome            = substr(trim($_POST['nome'] ?? ''), 0, 200);
    $localizacao     = substr(trim($_POST['localizacao'] ?? ''), 0, 255);
    $tipo            = in_array($_POST['tipo'] ?? '', ['comodato', 'compra']) ? $_POST['tipo'] : 'comodato';
    $tempo_anos      = $tipo === 'comodato' ? max(1, intval($_POST['tempo_anos'] ?? 2)) : null;
    $data_inst       = !empty($_POST['data_instalacao'])
                       ? date('Y-m-d', strtotime($_POST['data_instalacao'])) : null;
    $mensalidade     = isset($_POST['mensalidade']) && $_POST['mensalidade'] !== ''
                       ? floatval(str_replace(',', '.', preg_replace('/[^\d,.]/', '', $_POST['mensalidade']))) : null;
    $allowed_indices = ['igpm', 'ipca', 'inpc', 'nenhum'];
    $reajuste_indice = in_array($_POST['reajuste_indice'] ?? '', $allowed_indices)
                       ? $_POST['reajuste_indice'] : null;
    $plano_id        = !empty($_POST['plano_id']) ? intval($_POST['plano_id']) : null;
    $num_unidades    = max(0, intval($_POST['num_unidades'] ?? 0));

    if (!$nome) json_out(['error' => 'Nome obrigatório'], 400);

    // Busca dados atuais se for edição
    $existing = null;
    if ($id) {
        $stmt = db()->prepare('SELECT contrato_path, contrato_mime, contrato_nome FROM aq_condominios WHERE id = ?');
        $stmt->execute([$id]);
        $existing = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$existing) json_out(['error' => 'Condomínio não encontrado'], 404);
    }

    $contrato_path = $existing['contrato_path'] ?? null;
    $contrato_mime = $existing['contrato_mime'] ?? null;
    $contrato_nome = $existing['contrato_nome'] ?? null;

    // Upload de contrato (disponível para ambos os tipos)
    if (!empty($_FILES['contrato']['tmp_name']) && $_FILES['contrato']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['contrato'];

        if ($file['size'] > 10 * 1024 * 1024) {
            json_out(['error' => 'Arquivo muito grande (máximo 10 MB)'], 422);
        }

        $finfo   = new finfo(FILEINFO_MIME_TYPE);
        $mime    = $finfo->file($file['tmp_name']);
        $ext_map = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg',
                    'image/png' => 'png', 'image/webp' => 'webp'];

        if (!isset($ext_map[$mime])) {
            json_out(['error' => 'Formato não permitido. Use PDF, JPG ou PNG.'], 422);
        }

        if ($contrato_path && file_exists(STORAGE_PATH . '/' . $contrato_path)) {
            unlink(STORAGE_PATH . '/' . $contrato_path);
        }

        $suffix   = $id ?: 'new_' . time();
        $filename = 'contrato_cond_' . $suffix . '_' . time() . '.' . $ext_map[$mime];
        $path     = STORAGE_PATH . '/contratos/' . $filename;

        if (!move_uploaded_file($file['tmp_name'], $path)) {
            json_out(['error' => 'Falha ao salvar arquivo'], 500);
        }

        $contrato_path = 'contratos/' . $filename;
        $contrato_mime = $mime;
        $contrato_nome = basename($file['name']);
    }

    // Antes/depois para a auditoria.
    $condAuditCols = 'nome, localizacao, tipo, tempo_anos, data_instalacao, mensalidade, reajuste_indice, plano_id, num_unidades, contrato_nome';
    $condAntes = [];
    if ($id) {
        $stCa = db()->prepare("SELECT {$condAuditCols} FROM aq_condominios WHERE id = ?");
        $stCa->execute([$id]);
        $condAntes = $stCa->fetch(PDO::FETCH_ASSOC) ?: [];
    }

    if ($id) {
        $stmt = db()->prepare(
            'UPDATE aq_condominios SET nome=?, localizacao=?, tipo=?, tempo_anos=?,
             data_instalacao=?, mensalidade=?, reajuste_indice=?, plano_id=?,
             num_unidades=?,
             contrato_path=?, contrato_mime=?, contrato_nome=?
             WHERE id=?'
        );
        $stmt->execute([$nome, $localizacao, $tipo, $tempo_anos,
                        $data_inst, $mensalidade, $reajuste_indice, $plano_id,
                        $num_unidades,
                        $contrato_path, $contrato_mime, $contrato_nome, $id]);
        $acao = 'admin_cond_atualizar';
    } else {
        $stmt = db()->prepare(
            'INSERT INTO aq_condominios (nome, localizacao, tipo, tempo_anos,
             data_instalacao, mensalidade, reajuste_indice, plano_id,
             num_unidades,
             contrato_path, contrato_mime, contrato_nome)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?)'
        );
        $stmt->execute([$nome, $localizacao, $tipo, $tempo_anos,
                        $data_inst, $mensalidade, $reajuste_indice, $plano_id,
                        $num_unidades,
                        $contrato_path, $contrato_mime, $contrato_nome]);
        $id   = (int)db()->lastInsertId();
        $acao = 'admin_cond_criar';
    }

    $stCd = db()->prepare("SELECT {$condAuditCols} FROM aq_condominios WHERE id = ?");
    $stCd->execute([$id]);
    $condDepois = $stCd->fetch(PDO::FETCH_ASSOC) ?: [];
    $condMud = $condAntes
        ? aquaiot_audit_diff($condAntes, $condDepois)
        : array_map(fn ($v) => [null, $v], array_filter($condDepois, fn ($v) => $v !== null && $v !== ''));
    audit_log($user, $acao, 'condominio', (string)$id, $nome, ['tipo' => $tipo], $condMud);
    json_out(['ok' => true, 'id' => $id]);
}

// ── EXCLUIR ───────────────────────────────────────────────────────────────────
if ($action === 'admin_cond_excluir') {
    $user = session_cliente();
    if (!$user['admin']) json_out(['error' => 'Acesso negado'], 403);
    rl_check('admin_cond_excluir_' . (int)($user['id'] ?? 0), 25, 3600, get_real_ip());

    $id = intval($input['id'] ?? 0);
    if (!$id) json_out(['error' => 'Parâmetro inválido'], 400);

    $stmt = db()->prepare('SELECT nome, contrato_path FROM aq_condominios WHERE id = ?');
    $stmt->execute([$id]);
    $cond = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$cond) json_out(['error' => 'Condomínio não encontrado'], 404);

    if ($cond['contrato_path'] && file_exists(STORAGE_PATH . '/' . $cond['contrato_path'])) {
        unlink(STORAGE_PATH . '/' . $cond['contrato_path']);
    }

    db()->prepare('DELETE FROM aq_condominios WHERE id = ?')->execute([$id]);

    audit_log($user, 'admin_cond_excluir', 'condominio', (string)$id, $cond['nome'], []);
    json_out(['ok' => true]);
}

// ── CANCELAR / REATIVAR CONTRATO ──────────────────────────────────────────────
// O cadastro e o histórico continuam; só param as cobranças depois do último mês do contrato.
if ($action === 'admin_cond_cancelar' || $action === 'admin_cond_reativar') {
    require_admin_painel_full();
    require_not_demo();
    require_once dirname(__DIR__, 2) . '/lib/Financeiro/FinEmpresa.php';
    $user = session_cliente();
    $pdo = db();
    FinEmpresa::schemaContratos($pdo);

    $id = intval($input['id'] ?? 0);
    $st = $pdo->prepare('SELECT nome FROM aq_condominios WHERE id = ?');
    $st->execute([$id]);
    $nome = $st->fetchColumn();
    if ($nome === false) json_out(['error' => 'Condomínio não encontrado'], 404);

    if ($action === 'admin_cond_reativar') {
        $pdo->prepare('UPDATE aq_condominios SET contrato_cancelado_em = NULL, contrato_ultima_competencia = NULL, contrato_cancel_motivo = NULL WHERE id = ?')
            ->execute([$id]);
        audit_log($user, 'admin_cond_reativar', 'condominio', (string)$id, (string)$nome, []);
        json_out(['ok' => true]);
    }

    $data = (string)($input['data'] ?? '');
    $ultima = (string)($input['ultima_competencia'] ?? '');
    $motivo = mb_substr(trim((string)($input['motivo'] ?? '')), 0, 500);
    if (!FinEmpresa::dataValida($data)) json_out(['error' => 'Informe a data do cancelamento.'], 422);
    if (!FinEmpresa::competenciaValida($ultima)) json_out(['error' => 'Informe o último mês cobrado.'], 422);

    $pdo->beginTransaction();
    $pdo->prepare('UPDATE aq_condominios SET contrato_cancelado_em = ?, contrato_ultima_competencia = ?, contrato_cancel_motivo = ? WHERE id = ?')
        ->execute([$data, $ultima, $motivo ?: null, $id]);
    // Cobranças em aberto de meses depois do contrato deixam de valer (as pagas ficam como estão).
    $up = $pdo->prepare("UPDATE fin_cobrancas SET status = 'cancelado', observacao = CONCAT(COALESCE(observacao, ''), IF(observacao IS NULL OR observacao = '', '', ' | '), 'Contrato cancelado')
        WHERE condominio_id = ? AND competencia > ? AND status IN ('pendente', 'atrasado')");
    $up->execute([$id, $ultima]);
    $canceladas = $up->rowCount();
    $pdo->commit();

    audit_log($user, 'admin_cond_cancelar', 'condominio', (string)$id, (string)$nome,
        ['data' => $data, 'ultima_competencia' => $ultima, 'motivo' => $motivo, 'cobrancas_canceladas' => $canceladas]);
    json_out(['ok' => true, 'cobrancas_canceladas' => $canceladas]);
}

// ── SALVAR SISTEMAS DO CONDOMÍNIO ─────────────────────────────────────────────
if ($action === 'admin_cond_sistemas_salvar') {
    $user = session_cliente();
    if (!$user['admin']) json_out(['error' => 'Acesso negado'], 403);

    $cond_id  = intval($input['condominio_id'] ?? 0);
    $sistemas = array_map('intval', (array)($input['sistemas'] ?? []));

    if (!$cond_id) json_out(['error' => 'Condomínio inválido'], 400);

    $stmt = db()->prepare('SELECT id FROM aq_condominios WHERE id = ?');
    $stmt->execute([$cond_id]);
    if (!$stmt->fetch()) json_out(['error' => 'Condomínio não encontrado'], 404);

    db()->prepare('DELETE FROM aq_condominio_sistemas WHERE condominio_id = ?')->execute([$cond_id]);

    if ($sistemas) {
        $placeholders = implode(',', array_fill(0, count($sistemas), '(?,?)'));
        $vals = [];
        foreach ($sistemas as $cod) { $vals[] = $cond_id; $vals[] = $cod; }
        db()->prepare(
            "INSERT INTO aq_condominio_sistemas (condominio_id, sistema_codigo) VALUES $placeholders
             ON DUPLICATE KEY UPDATE condominio_id = VALUES(condominio_id)"
        )->execute($vals);

        // ── Auto-detectar tipo de hardware via Monitron API ────────────────
        // MCX-030/003 = tiposistemaCodigo 62 → mcx30
        // MDR         = tiposistemaCodigo 11 → mdr
        try {
            $mqttTypes = [11 => 'mdr', 62 => 'mcx30'];
            $cache     = db()->query("SELECT token FROM aq_config WHERE chave = 'cache_sistemas_monitron' AND expira_em > NOW() LIMIT 1")->fetchColumn();
            $monitronSistemas = $cache ? (json_decode($cache, true)['sistemas'] ?? []) : [];

            if (empty($monitronSistemas)) {
                $mr = monitron('GET', '/sistema/lista', [], monitron_token());
                $monitronSistemas = $mr['data']['sistemas'] ?? [];
            }

            // Indexar por codigo para lookup O(1)
            $monitronIdx = array_column($monitronSistemas, null, 'codigo');

            $upsertMcx = db()->prepare("
                INSERT INTO mcx_dispositivos (device_id, sistema_codigo, label_ai01)
                VALUES (?, ?, 'Nível Reservatório Superior')
                ON DUPLICATE KEY UPDATE sistema_codigo = VALUES(sistema_codigo)
            ");

            foreach ($sistemas as $cod) {
                $info = $monitronIdx[$cod] ?? null;
                if (!$info) continue;

                $tipoCodigo = (int)($info['tiposistemaCodigo'] ?? 0);
                if (!isset($mqttTypes[$tipoCodigo])) continue;

                $hw   = $mqttTypes[$tipoCodigo];
                $imei = strtoupper(trim($info['imei'] ?? ''));
                if (!$imei) continue;

                db()->prepare("UPDATE aq_condominio_sistemas SET tipo_hardware = ? WHERE sistema_codigo = ?")
                     ->execute([$hw, $cod]);

                $upsertMcx->execute([$imei, $cod]);
            }
        } catch (Throwable $e) {
            // Não bloquear o save — logar silenciosamente
            error_log('[admin_cond_sistemas_salvar] hw-detect error: ' . $e->getMessage());
        }
        // ──────────────────────────────────────────────────────────────────
    }

    audit_log($user, 'admin_cond_sistemas_salvar', 'condominio', (string)$cond_id,
              'Condomínio #' . $cond_id, ['sistemas' => $sistemas]);
    json_out(['ok' => true]);
}

// ── DOWNLOAD CONTRATO ─────────────────────────────────────────────────────────
if ($action === 'admin_cond_contrato_download') {
    require_admin();
    $id = intval($_GET['id'] ?? 0);
    if (!$id) json_out(['error' => 'Parâmetro inválido'], 400);

    $stmt = db()->prepare('SELECT contrato_path, contrato_mime, contrato_nome FROM aq_condominios WHERE id = ?');
    $stmt->execute([$id]);
    $cond = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$cond || !$cond['contrato_path']) json_out(['error' => 'Contrato não encontrado'], 404);

    $path = STORAGE_PATH . '/' . $cond['contrato_path'];
    if (!file_exists($path)) json_out(['error' => 'Arquivo não encontrado no servidor'], 404);

    while (ob_get_level()) ob_end_clean();
    header('Content-Type: ' . ($cond['contrato_mime'] ?: 'application/octet-stream'));
    header('Content-Disposition: inline; filename="' . addslashes($cond['contrato_nome'] ?: 'contrato') . '"');
    header('Content-Length: ' . filesize($path));
    header('Cache-Control: private, no-store');
    readfile($path);
    exit;
}

// ── STATS PARA VISÃO GERAL ────────────────────────────────────────────────────
if ($action === 'admin_cond_stats') {
    require_admin();

    $hoje    = date('Y-m-d');
    $em30    = date('Y-m-d', strtotime('+30 days'));

    // Totais por status (somente comodato tem vencimento)
    $stmt = db()->query(
        "SELECT
            COUNT(*) AS total,
            SUM(tipo = 'compra') AS compra,
            SUM(tipo = 'comodato') AS comodato,
            SUM(tipo = 'compra'
                OR (tipo = 'comodato' AND (data_instalacao IS NULL
                    OR DATE_ADD(data_instalacao, INTERVAL tempo_anos YEAR) > '$hoje'))) AS ativos,
            SUM(tipo = 'comodato' AND data_instalacao IS NOT NULL
                AND DATE_ADD(data_instalacao, INTERVAL tempo_anos YEAR) <= '$hoje') AS vencidos,
            SUM(tipo = 'comodato' AND data_instalacao IS NOT NULL
                AND DATE_ADD(data_instalacao, INTERVAL tempo_anos YEAR) BETWEEN '$hoje' AND '$em30') AS a_vencer
         FROM aq_condominios"
    );
    $stats = $stmt->fetch(PDO::FETCH_ASSOC);

    // Lista dos que vencem em 30 dias ou já venceram (para o painel de alertas)
    $stmt = db()->query(
        "SELECT id, nome, localizacao, data_instalacao, tempo_anos, mensalidade,
                DATE_ADD(data_instalacao, INTERVAL tempo_anos YEAR) AS data_vencimento
         FROM aq_condominios
         WHERE tipo = 'comodato' AND data_instalacao IS NOT NULL
           AND DATE_ADD(data_instalacao, INTERVAL tempo_anos YEAR) <= '$em30'
         ORDER BY data_vencimento ASC
         LIMIT 10"
    );
    $alertas = $stmt->fetchAll(PDO::FETCH_ASSOC);

    json_out([
        'stats'   => array_map('intval', $stats),
        'alertas' => $alertas,
    ]);
}

// ── ÍNDICES DE REAJUSTE — IGP-M, IPCA, INPC via API Banco Central ────────────
if ($action === 'admin_cond_igpm') {
    require_admin();

    // Séries BCB: 189=IGP-M, 433=IPCA, 188=INPC
    $indices = [
        'igpm' => ['serie' => 189, 'label' => 'IGP-M / FGV'],
        'ipca' => ['serie' => 433, 'label' => 'IPCA / IBGE'],
        'inpc' => ['serie' => 188, 'label' => 'INPC / IBGE'],
    ];

    // Dispara as 3 requisições em paralelo com curl_multi
    $mh   = curl_multi_init();
    $chs  = [];
    $opts = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 12,
        CURLOPT_USERAGENT      => 'AquaIOT/1.0',
        CURLOPT_SSL_VERIFYPEER => true,
    ];
    foreach ($indices as $key => $idx) {
        $ch = curl_init("https://api.bcb.gov.br/dados/serie/bcdata.sgs.{$idx['serie']}/dados/ultimos/13?formato=json");
        curl_setopt_array($ch, $opts);
        curl_multi_add_handle($mh, $ch);
        $chs[$key] = $ch;
    }

    // Executa
    do { curl_multi_exec($mh, $still); curl_multi_select($mh); } while ($still > 0);

    $resultado = [];
    foreach ($chs as $key => $ch) {
        $body  = curl_multi_getcontent($ch);
        $dados = $body ? (json_decode($body, true) ?: []) : [];
        curl_multi_remove_handle($mh, $ch);
        curl_close($ch);

        $ultimos12 = array_slice($dados, -12);
        $acum = 1.0;
        foreach ($ultimos12 as $m) {
            $acum *= (1 + floatval(str_replace(',', '.', $m['valor'] ?? '0')) / 100);
        }
        $ultimo = end($dados) ?: [];

        $resultado[$key] = [
            'label'         => $indices[$key]['label'],
            'acumulado_12m' => round(($acum - 1) * 100, 4),
            'ultimo_mes'    => [
                'referencia' => $ultimo['data'] ?? '—',
                'variacao'   => floatval(str_replace(',', '.', $ultimo['valor'] ?? '0')),
            ],
            'serie'         => array_map(fn($m) => [
                'data'  => $m['data'],
                'valor' => floatval(str_replace(',', '.', $m['valor'] ?? '0')),
            ], $ultimos12),
        ];
    }
    curl_multi_close($mh);

    json_out(['indices' => $resultado]);
}

// ── PLANOS — Catálogo de features ────────────────────────────────────────────
const FEATURES_CATALOGO = [
    ['slug' => 'status',        'label' => 'Status em tempo real',      'categoria' => 'Básico'],
    ['slug' => 'nivel',         'label' => 'Nível dos reservatórios',   'categoria' => 'Básico'],
    ['slug' => 'alertas',       'label' => 'Alertas de nível',          'categoria' => 'Básico'],
    ['slug' => 'consumo',       'label' => 'Gráficos de consumo',       'categoria' => 'Monitoramento'],
    ['slug' => 'eventos',       'label' => 'Timeline de eventos',       'categoria' => 'Monitoramento'],
    ['slug' => 'historico',     'label' => 'Histórico (até 3 meses)',   'categoria' => 'Monitoramento'],
    ['slug' => 'autonomia',     'label' => 'Autonomia hídrica',         'categoria' => 'Monitoramento'],
    ['slug' => 'push',          'label' => 'Notificações push',         'categoria' => 'Monitoramento'],
    ['slug' => 'configuracao',  'label' => 'Configuração do sistema',   'categoria' => 'Configuração'],
    ['slug' => 'io_config',     'label' => 'Labels de bombas/sensores', 'categoria' => 'Configuração'],
    ['slug' => 'faturas',       'label' => 'Gestão de faturas',         'categoria' => 'Financeiro'],
    ['slug' => 'resumo_mensal', 'label' => 'Resumos mensais',           'categoria' => 'Financeiro'],
    ['slug' => 'ia_analise',    'label' => 'Análise de IA (faturas + consumo)', 'categoria' => 'Inteligência'],
];

// ── LISTAR PLANOS ─────────────────────────────────────────────────────────────
if ($action === 'admin_planos_listar') {
    require_admin();
    $pdo = db();

    $planos = $pdo->query('SELECT * FROM aq_planos ORDER BY ordem, id')->fetchAll(PDO::FETCH_ASSOC);
    $ids = array_column($planos, 'id');
    $featuresMap = [];
    if ($ids) {
        $ph = implode(',', array_fill(0, count($ids), '?'));
        $st = $pdo->prepare("SELECT plano_id, feature_slug FROM aq_planos_features WHERE plano_id IN ($ph)");
        $st->execute($ids);
        foreach ($st->fetchAll() as $r) {
            $featuresMap[$r['plano_id']][] = $r['feature_slug'];
        }
    }
    foreach ($planos as &$p) {
        $p['features'] = $featuresMap[$p['id']] ?? [];
    }
    unset($p);

    // Conta quantos condomínios usam cada plano
    $uso = $pdo->query('SELECT plano_id, COUNT(*) AS total FROM aq_condominios WHERE plano_id IS NOT NULL GROUP BY plano_id')->fetchAll(PDO::FETCH_KEY_PAIR);
    foreach ($planos as &$p) {
        $p['em_uso'] = (int)($uso[$p['id']] ?? 0);
    }
    unset($p);

    json_out(['planos' => $planos, 'catalogo' => FEATURES_CATALOGO]);
}

// ── SALVAR PLANO (criar / atualizar) ─────────────────────────────────────────
if ($action === 'admin_plano_salvar') {
    require_admin();

    $id       = intval($input['id'] ?? 0);
    $nome     = substr(trim($input['nome'] ?? ''), 0, 80);
    $cor      = preg_match('/^#[0-9a-fA-F]{3,8}$/', $input['cor'] ?? '') ? $input['cor'] : '#00b4ff';
    $ordem    = intval($input['ordem'] ?? 99);
    $descricao = substr(trim($input['descricao'] ?? ''), 0, 500);
    $features  = array_filter(array_map('trim', (array)($input['features'] ?? [])));

    if (!$nome) json_out(['error' => 'Nome obrigatório'], 400);

    // Valida slugs de features
    $slugsValidos = array_column(FEATURES_CATALOGO, 'slug');
    $features     = array_values(array_intersect($features, $slugsValidos));

    $pdo = db();

    if ($id) {
        $row = $pdo->prepare('SELECT editavel, slug FROM aq_planos WHERE id = ?');
        $row->execute([$id]);
        $plano = $row->fetch();
        if (!$plano) json_out(['error' => 'Plano não encontrado'], 404);

        if (!$plano['editavel']) {
            // Planos do sistema: só permite alterar descricao, cor e features
            $pdo->prepare('UPDATE aq_planos SET descricao=?, cor=? WHERE id=?')
                ->execute([$descricao, $cor, $id]);
        } else {
            $pdo->prepare('UPDATE aq_planos SET nome=?, cor=?, ordem=?, descricao=? WHERE id=?')
                ->execute([$nome, $cor, $ordem, $descricao, $id]);
        }
        $acao = 'admin_plano_atualizar';
    } else {
        $slug = preg_replace('/[^a-z0-9_]/', '_', strtolower($nome));
        $slug = preg_replace('/_+/', '_', trim($slug, '_'));
        $pdo->prepare('INSERT INTO aq_planos (slug, nome, cor, ordem, descricao, editavel) VALUES (?,?,?,?,?,1)')
            ->execute([$slug, $nome, $cor, $ordem, $descricao]);
        $id   = (int)$pdo->lastInsertId();
        $acao = 'admin_plano_criar';
    }

    // Regrava features
    $pdo->prepare('DELETE FROM aq_planos_features WHERE plano_id = ?')->execute([$id]);
    if ($features) {
        $ins = $pdo->prepare('INSERT IGNORE INTO aq_planos_features (plano_id, feature_slug) VALUES (?,?)');
        foreach ($features as $f) { $ins->execute([$id, $f]); }
    }

    audit_log(session_cliente(), $acao, 'plano', (string)$id, $nome, ['features' => $features]);
    json_out(['ok' => true, 'id' => $id]);
}

// ── EXCLUIR PLANO ─────────────────────────────────────────────────────────────
if ($action === 'admin_plano_excluir') {
    require_admin();

    $id = intval($input['id'] ?? 0);
    if (!$id) json_out(['error' => 'Parâmetro inválido'], 400);

    $pdo  = db();
    $stmt = $pdo->prepare('SELECT slug, nome, editavel FROM aq_planos WHERE id = ?');
    $stmt->execute([$id]);
    $plano = $stmt->fetch();
    if (!$plano) json_out(['error' => 'Plano não encontrado'], 404);
    if (!$plano['editavel']) json_out(['error' => 'Planos padrão do sistema não podem ser excluídos'], 400);

    $uso = $pdo->prepare('SELECT COUNT(*) FROM aq_condominios WHERE plano_id = ?');
    $uso->execute([$id]);
    if ($uso->fetchColumn() > 0) json_out(['error' => 'Este plano está em uso por condomínios e não pode ser excluído'], 409);

    $pdo->prepare('DELETE FROM aq_planos WHERE id = ?')->execute([$id]);
    audit_log(session_cliente(), 'admin_plano_excluir', 'plano', (string)$id, $plano['nome'], []);
    json_out(['ok' => true]);
}

// ═══════════════════════════════════════════════════════════════════════════════
// RESPONSÁVEIS DO CONDOMÍNIO
// ═══════════════════════════════════════════════════════════════════════════════

if ($action === 'admin_resp_listar') {
    require_admin();
    $condId = (int)($_GET['condominio_id'] ?? $input['condominio_id'] ?? 0);
    if (!$condId) json_out(['error' => 'Parâmetro inválido'], 400);
    $st = db()->prepare('SELECT * FROM aq_cond_responsaveis WHERE condominio_id = ? ORDER BY FIELD(cargo,"sindico","vice_sindico","administradora","zelador","conselheiro","outro"), nome ASC');
    $st->execute([$condId]);
    json_out(['responsaveis' => $st->fetchAll(PDO::FETCH_ASSOC)]);
}

if ($action === 'admin_resp_salvar') {
    require_admin();
    $pdo    = db();
    $id     = (int)($input['id'] ?? 0);
    $condId = (int)($input['condominio_id'] ?? 0);
    $cargo  = $input['cargo'] ?? 'outro';
    $nome   = trim($input['nome'] ?? '');
    $tel    = trim($input['telefone'] ?? '');
    $email  = trim($input['email'] ?? '');
    $cpf    = trim($input['cpf'] ?? '');
    $mIni   = $input['mandato_inicio'] ?? null;
    $mFim   = $input['mandato_fim']    ?? null;
    $obs    = trim($input['obs'] ?? '');
    $ativo  = isset($input['ativo']) ? (int)(bool)$input['ativo'] : 1;

    $cargos_validos = ['sindico','vice_sindico','conselheiro','zelador','administradora','outro'];
    if (!$condId || !$nome) json_out(['error' => 'Campos obrigatórios: condomínio e nome'], 422);
    if (!in_array($cargo, $cargos_validos, true)) $cargo = 'outro';

    if ($id) {
        $pdo->prepare('UPDATE aq_cond_responsaveis SET cargo=?,nome=?,telefone=?,email=?,cpf=?,mandato_inicio=?,mandato_fim=?,obs=?,ativo=? WHERE id=? AND condominio_id=?')
            ->execute([$cargo,$nome,$tel?:null,$email?:null,$cpf?:null,$mIni?:null,$mFim?:null,$obs?:null,$ativo,$id,$condId]);
    } else {
        $pdo->prepare('INSERT INTO aq_cond_responsaveis (condominio_id,cargo,nome,telefone,email,cpf,mandato_inicio,mandato_fim,obs,ativo) VALUES (?,?,?,?,?,?,?,?,?,?)')
            ->execute([$condId,$cargo,$nome,$tel?:null,$email?:null,$cpf?:null,$mIni?:null,$mFim?:null,$obs?:null,$ativo]);
        $id = (int)$pdo->lastInsertId();
    }
    json_out(['ok' => true, 'id' => $id]);
}

if ($action === 'admin_resp_excluir') {
    require_admin();
    $id = (int)($input['id'] ?? 0);
    if (!$id) json_out(['error' => 'ID inválido'], 400);
    db()->prepare('DELETE FROM aq_cond_responsaveis WHERE id = ?')->execute([$id]);
    json_out(['ok' => true]);
}

// ═══════════════════════════════════════════════════════════════════════════════
// BOMBAS DO CONDOMÍNIO
// ═══════════════════════════════════════════════════════════════════════════════

if ($action === 'admin_bomba_listar') {
    require_admin();
    $condId = (int)($_GET['condominio_id'] ?? $input['condominio_id'] ?? 0);
    if (!$condId) json_out(['error' => 'Parâmetro inválido'], 400);
    $st = db()->prepare('SELECT * FROM aq_cond_bombas WHERE condominio_id = ? ORDER BY posicao ASC');
    $st->execute([$condId]);
    json_out(['bombas' => $st->fetchAll(PDO::FETCH_ASSOC)]);
}

if ($action === 'admin_bomba_salvar') {
    require_admin();
    $pdo         = db();
    $id          = (int)($_POST['id'] ?? 0);
    $condId      = (int)($_POST['condominio_id'] ?? 0);
    $posicao     = max(1, (int)($_POST['posicao'] ?? 1));
    $descricao   = trim($_POST['descricao'] ?? '');
    $marca       = trim($_POST['marca'] ?? '');
    $modelo      = trim($_POST['modelo'] ?? '');
    $numSerie    = trim($_POST['numero_serie'] ?? '');
    $potencia    = $_POST['potencia_cv'] !== '' ? (float)$_POST['potencia_cv'] : null;
    $corrente    = $_POST['corrente_a']  !== '' ? (float)$_POST['corrente_a']  : null;
    $tensao      = $_POST['tensao_v']    !== '' ? (int)$_POST['tensao_v']      : null;
    $anoFab      = $_POST['ano_fabricacao'] !== '' ? (int)$_POST['ano_fabricacao'] : null;
    $dataInst    = $_POST['data_instalacao'] ?? null;
    $obs         = trim($_POST['obs'] ?? '');
    $sisCode     = $_POST['sistema_codigo'] !== '' ? (int)$_POST['sistema_codigo'] : null;

    if (!$condId) json_out(['error' => 'Parâmetro inválido: condominio_id'], 422);

    // Foto
    $foto_path = null;
    if ($id) {
        $cur = $pdo->prepare('SELECT foto_path FROM aq_cond_bombas WHERE id = ?');
        $cur->execute([$id]);
        $foto_path = $cur->fetchColumn() ?: null;
    }
    if (!empty($_FILES['foto']['tmp_name']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
        $file  = $_FILES['foto'];
        if ($file['size'] > 8 * 1024 * 1024) json_out(['error' => 'Foto muito grande (máx 8 MB)'], 422);
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime  = $finfo->file($file['tmp_name']);
        $exts  = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
        if (!isset($exts[$mime])) json_out(['error' => 'Formato não permitido. Use JPG ou PNG.'], 422);
        if ($foto_path && file_exists(STORAGE_PATH . '/' . $foto_path)) unlink(STORAGE_PATH . '/' . $foto_path);
        $fname     = 'bomba_' . ($id ?: 'new_' . time()) . '_' . time() . '.' . $exts[$mime];
        $full_path = STORAGE_PATH . '/fotos_bombas/' . $fname;
        if (!move_uploaded_file($file['tmp_name'], $full_path)) json_out(['error' => 'Falha ao salvar foto'], 500);
        $foto_path = 'fotos_bombas/' . $fname;
    }

    if ($id) {
        $sql    = 'UPDATE aq_cond_bombas SET posicao=?,sistema_codigo=?,descricao=?,marca=?,modelo=?,numero_serie=?,potencia_cv=?,corrente_a=?,tensao_v=?,ano_fabricacao=?,data_instalacao=?,obs=?,atualizado_em=NOW()';
        $params = [$posicao,$sisCode,$descricao?:null,$marca?:null,$modelo?:null,$numSerie?:null,$potencia,$corrente,$tensao,$anoFab,$dataInst?:null,$obs?:null];
        if ($foto_path !== null) { $sql .= ',foto_path=?'; $params[] = $foto_path; }
        $sql .= ' WHERE id=? AND condominio_id=?'; $params[] = $id; $params[] = $condId;
        $pdo->prepare($sql)->execute($params);
    } else {
        $pdo->prepare('INSERT INTO aq_cond_bombas (condominio_id,posicao,sistema_codigo,descricao,marca,modelo,numero_serie,potencia_cv,corrente_a,tensao_v,ano_fabricacao,data_instalacao,foto_path,obs) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
            ->execute([$condId,$posicao,$sisCode,$descricao?:null,$marca?:null,$modelo?:null,$numSerie?:null,$potencia,$corrente,$tensao,$anoFab,$dataInst?:null,$foto_path,$obs?:null]);
        $id = (int)$pdo->lastInsertId();
    }
    json_out(['ok' => true, 'id' => $id, 'foto_path' => $foto_path]);
}

if ($action === 'admin_bomba_excluir') {
    require_admin();
    $pdo = db();
    $id  = (int)($input['id'] ?? 0);
    if (!$id) json_out(['error' => 'ID inválido'], 400);
    $row = $pdo->prepare('SELECT foto_path FROM aq_cond_bombas WHERE id = ?');
    $row->execute([$id]);
    $foto = $row->fetchColumn();
    if ($foto && file_exists(STORAGE_PATH . '/' . $foto)) unlink(STORAGE_PATH . '/' . $foto);
    $pdo->prepare('DELETE FROM aq_cond_bombas WHERE id = ?')->execute([$id]);
    json_out(['ok' => true]);
}

if ($action === 'admin_bomba_foto_download') {
    require_admin();
    $id  = (int)($_GET['id'] ?? 0);
    if (!$id) json_out(['error' => 'ID inválido'], 400);
    $row = db()->prepare('SELECT foto_path, marca, modelo FROM aq_cond_bombas WHERE id = ?');
    $row->execute([$id]);
    $b = $row->fetch(PDO::FETCH_ASSOC);
    if (!$b || !$b['foto_path']) json_out(['error' => 'Foto não encontrada'], 404);
    $full = STORAGE_PATH . '/' . $b['foto_path'];
    if (!file_exists($full)) json_out(['error' => 'Arquivo não encontrado'], 404);
    $mime = mime_content_type($full);
    header('Content-Type: ' . $mime);
    header('Content-Disposition: inline; filename="' . basename($full) . '"');
    header('Content-Length: ' . filesize($full));
    readfile($full);
    exit;
}

// ── RELATÓRIO COMPLETO DO CONDOMÍNIO (para relatorio_contrato.php) ─────────────
if ($action === 'admin_cond_relatorio') {
    require_admin();
    $pdo    = db();
    $condId = (int)($_GET['id'] ?? $input['id'] ?? 0);
    if (!$condId) json_out(['error' => 'ID inválido'], 400);

    // Dados base do condomínio
    $cond = $pdo->prepare('SELECT c.*, p.nome AS plano_nome, p.cor AS plano_cor FROM aq_condominios c LEFT JOIN aq_planos p ON p.id = c.plano_id WHERE c.id = ?');
    $cond->execute([$condId]);
    $condRow = $cond->fetch(PDO::FETCH_ASSOC);
    if (!$condRow) json_out(['error' => 'Condomínio não encontrado'], 404);

    // Sistemas vinculados
    $siss = $pdo->prepare('SELECT cs.sistema_codigo, m.idtexto, m.local_nome FROM aq_condominio_sistemas cs LEFT JOIN monitron_sistemas m ON m.codigo = cs.sistema_codigo WHERE cs.condominio_id = ? ORDER BY cs.sistema_codigo ASC');
    $siss->execute([$condId]);
    $condRow['sistemas'] = $siss->fetchAll(PDO::FETCH_ASSOC);

    // Responsáveis
    $resp = $pdo->prepare('SELECT * FROM aq_cond_responsaveis WHERE condominio_id = ? AND ativo = 1 ORDER BY FIELD(cargo,"sindico","vice_sindico","administradora","zelador","conselheiro","outro"), nome ASC');
    $resp->execute([$condId]);
    $condRow['responsaveis'] = $resp->fetchAll(PDO::FETCH_ASSOC);

    // Bombas
    $bomb = $pdo->prepare('SELECT * FROM aq_cond_bombas WHERE condominio_id = ? ORDER BY posicao ASC');
    $bomb->execute([$condId]);
    $condRow['bombas'] = $bomb->fetchAll(PDO::FETCH_ASSOC);

    // Histórico de manutenções (últimas 20)
    $manut = $pdo->prepare('SELECT m.*, f.nome AS fornecedor_nome FROM aq_manutencoes m LEFT JOIN aq_fornecedores f ON f.id = m.fornecedor_id WHERE m.sistema_codigo IN (SELECT sistema_codigo FROM aq_condominio_sistemas WHERE condominio_id = ?) ORDER BY m.data_inicio DESC LIMIT 20');
    $manut->execute([$condId]);
    $condRow['manutencoes'] = $manut->fetchAll(PDO::FETCH_ASSOC);

    json_out(['condominio' => $condRow]);
}
// ── QR CODE DE BOMBA (R11) ────────────────────────────────────────────────
if ($action === 'admin_bomba_qr') {
    require_admin();
    $bomba_id = intval($_GET['id'] ?? 0);
    if (!$bomba_id) json_out(['error' => 'ID inválido'], 400);

    $st = db()->prepare('SELECT b.*, c.nome AS cond_nome FROM aq_cond_bombas b
        JOIN aq_condominios c ON c.id = b.condominio_id
        WHERE b.id = ?');
    $st->execute([$bomba_id]);
    $b = $st->fetch();
    if (!$b) json_out(['error' => 'Bomba não encontrada'], 404);

    // Token HMAC — válido permanentemente, identifica unicamente a bomba
    $secret = defined('APP_KEY') ? APP_KEY : (DB_PASS . DB_NAME);
    $token  = hash_hmac('sha256', 'bomba:' . $bomba_id, $secret);
    $url    = APP_URL . '/aquaiot-v2/bomba_qr.php?t=' . $token . '&id=' . $bomba_id;

    json_out(['ok' => true, 'url' => $url, 'token' => $token, 'bomba' => $b]);
}

// ── OVERVIEW MULTI-CONDOMÍNIO (A1) ────────────────────────────────────────────
// Retorna dados estáticos do DB por condomínio: sistemas vinculados, alertas
// ativos (sem visualizado_em, últimas 72h), última manutenção.
// Os níveis em tempo real vêm de admin_status_all (nivelSup/nivelInf).
if ($action === 'admin_condominios_overview') {
    require_admin();
    $pdo = db();

    // 1) Condomínios com sistemas vinculados
    $rows = $pdo->query("
        SELECT c.id, c.nome, c.localizacao,
               cs.sistema_codigo, cs.tipo_hardware
        FROM aq_condominios c
        LEFT JOIN aq_condominio_sistemas cs ON cs.condominio_id = c.id
        ORDER BY c.nome
    ")->fetchAll(PDO::FETCH_ASSOC);

    $condos = [];
    foreach ($rows as $r) {
        $id = (int)$r['id'];
        if (!isset($condos[$id])) {
            $condos[$id] = [
                'id'         => $id,
                'nome'       => $r['nome'],
                'localizacao'=> $r['localizacao'],
                'sistemas'   => [],
                'alertas'    => 0,
                'ultima_manut' => null,
            ];
        }
        if ($r['sistema_codigo']) {
            $condos[$id]['sistemas'][] = [
                'codigo'        => (int)$r['sistema_codigo'],
                'tipo_hardware' => $r['tipo_hardware'] ?? 'monitron',
            ];
        }
    }

    // 2) Alertas ativos (não visualizados, últimas 72h) agrupados por sistema
    $alertas = $pdo->query("
        SELECT a.sistema_codigo, COUNT(*) AS cnt
        FROM aq_alertas_disparados a
        WHERE a.visualizado_em IS NULL
          AND a.criado_em >= NOW() - INTERVAL 72 HOUR
        GROUP BY a.sistema_codigo
    ")->fetchAll(PDO::FETCH_KEY_PAIR);

    // 3) Última manutenção por condomínio
    $manuts = $pdo->query("
        SELECT cs.condominio_id, MAX(m.data_inicio) AS ultima
        FROM aq_manutencoes m
        JOIN aq_condominio_sistemas cs ON cs.sistema_codigo = m.sistema_codigo
        GROUP BY cs.condominio_id
    ")->fetchAll(PDO::FETCH_KEY_PAIR);

    foreach ($condos as &$c) {
        foreach ($c['sistemas'] as $s) {
            $c['alertas'] += (int)($alertas[$s['codigo']] ?? 0);
        }
        $c['ultima_manut'] = $manuts[$c['id']] ?? null;
        $c['total_sistemas'] = count($c['sistemas']);
    }
    unset($c);

    json_out(['ok' => true, 'condominios' => array_values($condos)]);
}

// ── FICHA DO SISTEMA (dados do condomínio vinculado) ──────────────────────────
if ($action === 'admin_ficha_get') {
    require_admin();
    $sistema = intval($_GET['sistema'] ?? 0);
    if (!$sistema) json_out(['error' => 'Sistema inválido'], 400);
    $pdo = db();

    $row = $pdo->prepare("
        SELECT c.tipo, c.localizacao, c.tempo_anos, c.data_instalacao,
               c.mensalidade, c.contrato_nome
        FROM aq_condominio_sistemas cs
        JOIN aq_condominios c ON c.id = cs.condominio_id
        WHERE cs.sistema_codigo = ?
        LIMIT 1
    ");
    $row->execute([$sistema]);
    $ficha = $row->fetch(PDO::FETCH_ASSOC);

    json_out(['ficha' => $ficha ?: null]);
}
