<?php
// ═══════════════════════════════════════════════════════════════════════════
// S3/A5 — Histórico de Manutenções
// S5    — Leituras manuais do hidrômetro
// A8    — Gestão de Fornecedores e Técnicos
// ═══════════════════════════════════════════════════════════════════════════

// ── S3/A5: CRUD Manutenções ───────────────────────────────────────────────

if ($action === 'admin_manutencoes_listar') {
    require_admin();
    $codigo  = (int)($input['sistema_codigo'] ?? $_GET['sistema_codigo'] ?? 0);
    $where   = $codigo ? 'WHERE m.sistema_codigo = ?' : '';
    $params  = $codigo ? [$codigo] : [];
    $st = db()->prepare("
        SELECT m.*, f.nome AS fornecedor_nome,
               p.local_nome AS sistema_nome
        FROM aq_manutencoes m
        LEFT JOIN aq_fornecedores f ON f.id = m.fornecedor_id
        LEFT JOIN aq_permissoes p  ON p.sistema_codigo = m.sistema_codigo
        $where
        GROUP BY m.id
        ORDER BY m.data_inicio DESC LIMIT 300
    ");
    $st->execute($params);
    json_out(['manutencoes' => $st->fetchAll(PDO::FETCH_ASSOC)]);
}

if ($action === 'admin_manutencao_salvar') {
    require_admin();
    // Suporta tanto JSON quanto multipart/form-data (para upload de foto)
    $src          = !empty($_FILES['foto']['tmp_name']) ? $_POST : $input;
    $id           = (int)($src['id'] ?? 0);
    $codigo       = (int)($src['sistema_codigo'] ?? 0);
    $tipo         = in_array($src['tipo'] ?? '', ['preventiva','corretiva','inspecao','outro']) ? $src['tipo'] : 'corretiva';
    $equipamento  = trim($src['equipamento'] ?? '');
    $descricao    = trim($src['descricao'] ?? '');
    $tecnico      = trim($src['tecnico'] ?? '') ?: null;
    $fornecedorId = (int)($src['fornecedor_id'] ?? 0) ?: null;
    $custo        = max(0, (float)($src['custo'] ?? 0));
    $dataInicio   = $src['data_inicio'] ?? date('Y-m-d');
    $dataFim      = !empty($src['data_fim']) ? $src['data_fim'] : null;
    $proxima      = !empty($src['proxima_prevista']) ? $src['proxima_prevista'] : null;

    if (!$codigo || !$equipamento) json_out(['error' => 'Sistema e equipamento são obrigatórios'], 400);
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dataInicio)) json_out(['error' => 'Data inválida'], 400);

    $criadoPor = $_SESSION['aq_nome'] ?? 'Admin';
    $pdo = db();

    // Upload de foto
    $foto_path = null;
    if ($id) {
        $cur = $pdo->prepare('SELECT foto_path FROM aq_manutencoes WHERE id = ?');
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
        $fname     = 'manut_' . ($id ?: 'new_' . time()) . '_' . time() . '.' . $exts[$mime];
        $full_path = STORAGE_PATH . '/fotos_manutencao/' . $fname;
        if (!move_uploaded_file($file['tmp_name'], $full_path)) json_out(['error' => 'Falha ao salvar foto'], 500);
        $foto_path = 'fotos_manutencao/' . $fname;
    }

    if ($id) {
        $sql    = "UPDATE aq_manutencoes SET tipo=?,equipamento=?,descricao=?,tecnico=?,fornecedor_id=?,custo=?,data_inicio=?,data_fim=?,proxima_prevista=?";
        $params = [$tipo,$equipamento,$descricao?:null,$tecnico,$fornecedorId,$custo,$dataInicio,$dataFim,$proxima];
        if ($foto_path !== null) { $sql .= ',foto_path=?'; $params[] = $foto_path; }
        $sql .= ' WHERE id=?'; $params[] = $id;
        $pdo->prepare($sql)->execute($params);
    } else {
        $pdo->prepare("INSERT INTO aq_manutencoes (sistema_codigo,tipo,equipamento,descricao,tecnico,fornecedor_id,custo,data_inicio,data_fim,proxima_prevista,foto_path,criado_por) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)")
            ->execute([$codigo,$tipo,$equipamento,$descricao?:null,$tecnico,$fornecedorId,$custo,$dataInicio,$dataFim,$proxima,$foto_path,$criadoPor]);
        $id = (int)$pdo->lastInsertId();
    }
    audit_log(['id'=>$_SESSION['aq_id']??0,'nome'=>$criadoPor], 'manutencao_salvar', 'sistema', (string)$codigo, $equipamento);
    json_out(['ok' => true, 'id' => $id, 'foto_path' => $foto_path]);
}

if ($action === 'admin_manutencao_excluir') {
    require_admin();
    $pdo = db();
    $id  = (int)($input['id'] ?? 0);
    if (!$id) json_out(['error' => 'ID inválido'], 400);
    $cur = $pdo->prepare('SELECT foto_path FROM aq_manutencoes WHERE id = ?');
    $cur->execute([$id]);
    $foto = $cur->fetchColumn();
    if ($foto && file_exists(STORAGE_PATH . '/' . $foto)) unlink(STORAGE_PATH . '/' . $foto);
    $pdo->prepare('DELETE FROM aq_manutencoes WHERE id = ?')->execute([$id]);
    json_out(['ok' => true]);
}

if ($action === 'admin_manutencao_foto_download') {
    require_admin();
    $id  = (int)($_GET['id'] ?? 0);
    if (!$id) json_out(['error' => 'ID inválido'], 400);
    $row = db()->prepare('SELECT foto_path, equipamento FROM aq_manutencoes WHERE id = ?');
    $row->execute([$id]);
    $m = $row->fetch(PDO::FETCH_ASSOC);
    if (!$m || !$m['foto_path']) json_out(['error' => 'Foto não encontrada'], 404);
    $full = STORAGE_PATH . '/' . $m['foto_path'];
    if (!file_exists($full)) json_out(['error' => 'Arquivo não encontrado'], 404);
    $mime = mime_content_type($full);
    header('Content-Type: ' . $mime);
    header('Content-Disposition: inline; filename="' . basename($full) . '"');
    header('Content-Length: ' . filesize($full));
    readfile($full);
    exit;
}

// ── A8: CRUD Fornecedores ─────────────────────────────────────────────────

if ($action === 'admin_fornecedores_listar') {
    require_admin();
    $st = db()->query("SELECT * FROM aq_fornecedores ORDER BY ativo DESC, nome ASC");
    json_out(['fornecedores' => $st->fetchAll(PDO::FETCH_ASSOC)]);
}

if ($action === 'admin_fornecedor_salvar') {
    require_admin();
    $id           = (int)($input['id'] ?? 0);
    $nome         = trim($input['nome'] ?? '');
    $tipo         = in_array($input['tipo'] ?? '', ['empresa','tecnico','autonomo']) ? $input['tipo'] : 'empresa';
    $cnpj         = trim($input['cnpj_cpf'] ?? '') ?: null;
    $espec        = trim($input['especialidade'] ?? '') ?: null;
    $tel          = trim($input['telefone'] ?? '') ?: null;
    $email        = trim($input['email'] ?? '') ?: null;
    $obs          = trim($input['obs'] ?? '') ?: null;
    $ativo        = isset($input['ativo']) ? (int)(bool)$input['ativo'] : 1;

    if (!$nome) json_out(['error' => 'Nome é obrigatório'], 400);
    $pdo = db();
    if ($id) {
        $pdo->prepare("UPDATE aq_fornecedores SET nome=?,tipo=?,cnpj_cpf=?,especialidade=?,telefone=?,email=?,obs=?,ativo=? WHERE id=?")
            ->execute([$nome,$tipo,$cnpj,$espec,$tel,$email,$obs,$ativo,$id]);
    } else {
        $pdo->prepare("INSERT INTO aq_fornecedores (nome,tipo,cnpj_cpf,especialidade,telefone,email,obs,ativo) VALUES (?,?,?,?,?,?,?,?)")
            ->execute([$nome,$tipo,$cnpj,$espec,$tel,$email,$obs,$ativo]);
        $id = (int)$pdo->lastInsertId();
    }
    json_out(['ok' => true, 'id' => $id]);
}

if ($action === 'admin_fornecedor_excluir') {
    require_admin();
    $id = (int)($input['id'] ?? 0);
    if (!$id) json_out(['error' => 'ID inválido'], 400);
    db()->prepare('DELETE FROM aq_fornecedores WHERE id = ?')->execute([$id]);
    json_out(['ok' => true]);
}

// ── S5: Leituras manuais do hidrômetro ───────────────────────────────────

if ($action === 'admin_hidro_manual_listar') {
    require_admin();
    $codigo = (int)($_GET['sistema_codigo'] ?? $input['sistema_codigo'] ?? 0);
    if (!$codigo) json_out(['error' => 'Código inválido'], 400);
    $st = db()->prepare("SELECT * FROM aq_hidro_manual WHERE sistema_codigo = ? ORDER BY leitura_em DESC LIMIT 100");
    $st->execute([$codigo]);
    json_out(['leituras' => $st->fetchAll(PDO::FETCH_ASSOC)]);
}

if ($action === 'admin_hidro_manual_salvar') {
    require_admin();
    $codigo    = (int)($input['sistema_codigo'] ?? 0);
    $leituraM3 = (float)($input['leitura_m3'] ?? 0);
    $leituraEm = trim($input['leitura_em'] ?? '');
    $obs       = trim($input['obs'] ?? '') ?: null;
    if (!$codigo || $leituraM3 <= 0 || !$leituraEm) json_out(['error' => 'Dados inválidos'], 400);
    if (!preg_match('/^\d{4}-\d{2}-\d{2}([ T]\d{2}:\d{2})?/', $leituraEm)) json_out(['error' => 'Data inválida'], 400);
    $criadoPor = $_SESSION['aq_nome'] ?? 'Admin';
    db()->prepare("INSERT INTO aq_hidro_manual (sistema_codigo,leitura_m3,leitura_em,obs,criado_por) VALUES (?,?,?,?,?)")
        ->execute([$codigo, $leituraM3, $leituraEm, $obs, $criadoPor]);
    audit_log(['id'=>$_SESSION['aq_id']??0,'nome'=>$criadoPor], 'hidro_manual_salvar', 'sistema', (string)$codigo, "{$leituraM3}m³ em {$leituraEm}");
    json_out(['ok' => true]);
}

if ($action === 'admin_hidro_manual_excluir') {
    require_admin();
    $id = (int)($input['id'] ?? 0);
    if (!$id) json_out(['error' => 'ID inválido'], 400);
    db()->prepare('DELETE FROM aq_hidro_manual WHERE id = ?')->execute([$id]);
    json_out(['ok' => true]);
}

// ── S9: Export CSV do histórico mensal ────────────────────────────────────

if ($action === 'admin_historico_csv') {
    require_admin();
    $codigo = (int)($_GET['sistema_codigo'] ?? $input['sistema_codigo'] ?? 0);
    $de     = preg_match('/^\d{4}-\d{2}$/', $_GET['de'] ?? '') ? $_GET['de'] : date('Y-m', strtotime('-11 months'));
    $ate    = preg_match('/^\d{4}-\d{2}$/', $_GET['ate'] ?? '') ? $_GET['ate'] : date('Y-m');
    if (!$codigo) json_out(['error' => 'Código inválido'], 400);

    $nome = db()->prepare("SELECT COALESCE(MAX(local_nome),'Sistema '||?) FROM aq_permissoes WHERE sistema_codigo=?");
    $nome->execute([$codigo, $codigo]);
    $nomeStr = preg_replace('/[^a-zA-Z0-9_-]/', '_', (string)($nome->fetchColumn() ?: "sistema_{$codigo}"));

    $st = db()->prepare("SELECT competencia,
        nivel_sup_med, nivel_sup_min, nivel_sup_max,
        nivel_inf_med, nivel_inf_min, nivel_inf_max,
        tempo_bomba_1_min, tempo_bomba_2_min, tempo_bomba_3_min,
        n_acionamentos_1, n_acionamentos_2, n_acionamentos_3,
        consumo_hidrometro_m3, pontos_dados
        FROM aq_resumo_mensal
        WHERE sistema_codigo = ? AND competencia BETWEEN ? AND ?
        ORDER BY competencia ASC");
    $st->execute([$codigo, $de.'-01', $ate.'-31']);
    $rows = $st->fetchAll(PDO::FETCH_ASSOC);

    ob_end_clean();
    header('Content-Type: text/csv; charset=UTF-8');
    header("Content-Disposition: attachment; filename=\"historico-{$nomeStr}-{$de}-{$ate}.csv\"");
    echo "\xEF\xBB\xBF";
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Competência','Nível Sup Méd (%)','Nível Sup Mín (%)','Nível Sup Máx (%)','Nível Inf Méd (%)','Nível Inf Mín (%)','Nível Inf Máx (%)','Bomba 1 (min)','Bomba 2 (min)','Bomba 3 (min)','Acion. B1','Acion. B2','Acion. B3','Consumo m³','Pontos'], ';');
    foreach ($rows as $r) {
        fputcsv($out, [
            $r['competencia'],
            number_format((float)$r['nivel_sup_med'],1,',','.'),
            number_format((float)$r['nivel_sup_min'],1,',','.'),
            number_format((float)$r['nivel_sup_max'],1,',','.'),
            number_format((float)$r['nivel_inf_med'],1,',','.'),
            number_format((float)$r['nivel_inf_min'],1,',','.'),
            number_format((float)$r['nivel_inf_max'],1,',','.'),
            (int)$r['tempo_bomba_1_min'],
            (int)$r['tempo_bomba_2_min'],
            (int)$r['tempo_bomba_3_min'],
            (int)$r['n_acionamentos_1'],
            (int)$r['n_acionamentos_2'],
            (int)$r['n_acionamentos_3'],
            number_format((float)$r['consumo_hidrometro_m3'],3,',','.'),
            (int)$r['pontos_dados'],
        ], ';');
    }
    fclose($out);
    exit;
}

// ── A9: Export CSV consolidado multi-condomínio ───────────────────────────

if ($action === 'admin_consolidado_csv') {
    require_admin();
    $de  = preg_match('/^\d{4}-\d{2}$/', $_GET['de'] ?? '') ? $_GET['de'] : date('Y-m', strtotime('-11 months'));
    $ate = preg_match('/^\d{4}-\d{2}$/', $_GET['ate'] ?? '') ? $_GET['ate'] : date('Y-m');

    $st = db()->prepare("
        SELECT r.competencia, r.sistema_codigo,
               COALESCE(p.local_nome, CONCAT('Sistema ',r.sistema_codigo)) AS sistema_nome,
               c.nome AS condominio_nome,
               r.consumo_hidrometro_m3,
               r.nivel_sup_med, r.nivel_inf_med,
               r.tempo_bomba_1_min + r.tempo_bomba_2_min + r.tempo_bomba_3_min AS tempo_total_bombas_min,
               r.n_acionamentos_1 + r.n_acionamentos_2 + r.n_acionamentos_3 AS total_acionamentos
        FROM aq_resumo_mensal r
        LEFT JOIN (SELECT sistema_codigo, MAX(local_nome) AS local_nome FROM aq_permissoes GROUP BY sistema_codigo) p ON p.sistema_codigo = r.sistema_codigo
        LEFT JOIN aq_condominio_sistemas cs ON cs.sistema_codigo = r.sistema_codigo
        LEFT JOIN aq_condominios c ON c.id = cs.condominio_id
        WHERE r.competencia BETWEEN ? AND ?
        ORDER BY r.sistema_codigo, r.competencia ASC
    ");
    $st->execute([$de.'-01', $ate.'-31']);

    ob_end_clean();
    header('Content-Type: text/csv; charset=UTF-8');
    header("Content-Disposition: attachment; filename=\"consolidado-{$de}-{$ate}.csv\"");
    echo "\xEF\xBB\xBF";
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Competência','Código','Sistema','Condomínio','Consumo m³','Nível Sup Méd (%)','Nível Inf Méd (%)','Bombas (min)','Acionamentos'], ';');
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
        fputcsv($out, [
            $r['competencia'], $r['sistema_codigo'], $r['sistema_nome'], $r['condominio_nome'] ?? '—',
            number_format((float)$r['consumo_hidrometro_m3'],3,',','.'),
            number_format((float)$r['nivel_sup_med'],1,',','.'),
            number_format((float)$r['nivel_inf_med'],1,',','.'),
            (int)$r['tempo_total_bombas_min'],
            (int)$r['total_acionamentos'],
        ], ';');
    }
    fclose($out);
    exit;
}

// ── A7: Calendário de vencimentos ─────────────────────────────────────────

if ($action === 'admin_calendario_vencimentos') {
    require_admin();
    $pdo = db();

    // Contratos vencendo em 90 dias (mesma regra do alerta S10 do cron_alertas)
    $stContr = $pdo->query("
        SELECT nome, mensalidade,
               DATE_FORMAT(data_instalacao + INTERVAL tempo_anos YEAR, '%Y-%m-%d') AS vence_em,
               DATEDIFF(data_instalacao + INTERVAL tempo_anos YEAR, CURDATE()) AS dias_restantes
        FROM aq_condominios
        WHERE tempo_anos IS NOT NULL AND tempo_anos > 0 AND data_instalacao IS NOT NULL
          AND DATEDIFF(data_instalacao + INTERVAL tempo_anos YEAR, CURDATE()) BETWEEN 0 AND 90
        ORDER BY vence_em ASC
    ");
    $contratos = $stContr->fetchAll(PDO::FETCH_ASSOC);

    // Próximas manutenções previstas (90 dias)
    $stMan = $pdo->query("
        SELECT m.proxima_prevista, m.equipamento, m.tipo,
               COALESCE(p.local_nome, CONCAT('Sistema ',m.sistema_codigo)) AS sistema_nome,
               DATEDIFF(m.proxima_prevista, CURDATE()) AS dias_restantes
        FROM aq_manutencoes m
        LEFT JOIN (SELECT sistema_codigo, MAX(local_nome) AS local_nome FROM aq_permissoes GROUP BY sistema_codigo) p ON p.sistema_codigo = m.sistema_codigo
        WHERE m.proxima_prevista IS NOT NULL
          AND DATEDIFF(m.proxima_prevista, CURDATE()) BETWEEN 0 AND 90
        ORDER BY m.proxima_prevista ASC
    ");
    $manutencoes = $stMan->fetchAll(PDO::FETCH_ASSOC);

    // Cobranças pendentes/atrasadas (vence até 30 dias, inclui atrasadas)
    $stFin = $pdo->query("
        SELECT fc.vencimento, fc.valor, fc.status,
               c.nome AS condominio_nome,
               DATEDIFF(fc.vencimento, CURDATE()) AS dias_restantes
        FROM fin_cobrancas fc
        JOIN aq_condominios c ON c.id = fc.condominio_id
        WHERE fc.status IN ('pendente','atrasado')
          AND DATEDIFF(fc.vencimento, CURDATE()) <= 30
        ORDER BY fc.vencimento ASC LIMIT 50
    ");
    $cobrancas = $stFin->fetchAll(PDO::FETCH_ASSOC);

    // Formato unificado esperado pela UI (admin-after-chart / visão geral)
    $eventos = [];
    foreach ($contratos as $c) {
        $eventos[] = [
            'tipo'       => 'contrato',
            'data'       => $c['vence_em'],
            'descricao'  => 'Contrato — ' . $c['nome'],
            'condominio' => $c['nome'],
            'dias'       => (int) $c['dias_restantes'],
        ];
    }
    foreach ($manutencoes as $m) {
        $eventos[] = [
            'tipo'       => 'manutencao',
            'data'       => $m['proxima_prevista'],
            'descricao'  => trim(($m['tipo'] ?? 'Manutenção') . ' — ' . ($m['equipamento'] ?? '')),
            'condominio' => $m['sistema_nome'] ?? null,
            'dias'       => (int) $m['dias_restantes'],
        ];
    }
    foreach ($cobrancas as $f) {
        $eventos[] = [
            'tipo'       => 'cobranca',
            'data'       => $f['vencimento'],
            'descricao'  => 'Cobrança ' . ($f['status'] ?? '') . ' — R$ ' . number_format((float) ($f['valor'] ?? 0), 2, ',', '.'),
            'condominio' => $f['condominio_nome'] ?? null,
            'dias'       => (int) $f['dias_restantes'],
        ];
    }
    usort($eventos, static function ($a, $b) {
        return strcmp((string) $a['data'], (string) $b['data']);
    });

    json_out([
        'ok'          => true,
        'eventos'     => $eventos,
        'contratos'   => $contratos,
        'manutencoes' => $manutencoes,
        'cobrancas'   => $cobrancas,
    ]);
}

// ── A11: Reajuste em lote ─────────────────────────────────────────────────

if ($action === 'admin_reajuste_preview') {
    require_admin();
    $ids    = array_map('intval', (array)($input['ids'] ?? []));
    $indice = trim($input['indice'] ?? '');  // IGPM | IPCA | INPC | manual
    $pct    = (float)($input['pct'] ?? 0);
    if (empty($ids)) json_out(['error' => 'Selecione ao menos um condomínio'], 400);

    $pdo = db();
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $st = $pdo->prepare("SELECT id, nome, mensalidade FROM aq_condominios WHERE id IN ({$placeholders})");
    $st->execute($ids);
    $conds = $st->fetchAll(PDO::FETCH_ASSOC);

    $resultado = array_map(function($c) use ($pct) {
        $novo = round((float)$c['mensalidade'] * (1 + $pct / 100), 2);
        return ['id' => $c['id'], 'nome' => $c['nome'], 'atual' => (float)$c['mensalidade'], 'novo' => $novo, 'pct' => $pct];
    }, $conds);

    json_out(['preview' => $resultado, 'pct' => $pct, 'indice' => $indice]);
}

if ($action === 'admin_reajuste_aplicar') {
    require_admin();
    $ids = array_map('intval', (array)($input['ids'] ?? []));
    $pct = (float)($input['pct'] ?? 0);
    if (empty($ids) || $pct == 0) json_out(['error' => 'Dados inválidos'], 400);
    $pdo = db();
    $fator = 1 + $pct / 100;
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $pdo->prepare("UPDATE aq_condominios SET mensalidade = ROUND(mensalidade * ?, 2) WHERE id IN ({$placeholders})")
        ->execute(array_merge([$fator], $ids));
    audit_log(['id'=>$_SESSION['aq_id']??0,'nome'=>$_SESSION['aq_nome']??'Admin'], 'reajuste_lote', 'condominio', implode(',', $ids), "{$pct}%");
    json_out(['ok' => true, 'aplicados' => count($ids)]);
}

// ── S6: Custo por unidade — incluído em admin_cond_get via num_unidades ──
// (num_unidades salvo via admin_cond_salvar já atualizado com o campo)

// ── M1: TIPOS DE MANUTENÇÃO ─────────────────────────────────────────────────

if ($action === 'admin_manut_tipos_listar') {
    require_admin();
    $st = db()->query('SELECT * FROM aq_manut_tipos ORDER BY intervalo_meses ASC, nome ASC');
    json_out(['tipos' => $st->fetchAll(PDO::FETCH_ASSOC)]);
}

if ($action === 'admin_manut_tipo_salvar') {
    require_admin();
    $pdo        = db();
    $id         = (int)($input['id'] ?? 0);
    $slug       = preg_replace('/[^a-z0-9_]/', '_', strtolower(trim($input['slug'] ?? '')));
    $nome       = trim($input['nome'] ?? '');
    $descricao  = trim($input['descricao'] ?? '') ?: null;
    $intervalo  = (int)($input['intervalo_meses'] ?? 0) ?: null;
    $custo      = (float)($input['custo_padrao'] ?? 0) ?: null;
    $ativo      = empty($input['ativo']) ? 0 : 1;
    if (!$slug || !$nome) json_out(['error' => 'Slug e nome obrigatórios'], 400);
    if ($id) {
        $pdo->prepare('UPDATE aq_manut_tipos SET slug=?,nome=?,descricao=?,intervalo_meses=?,custo_padrao=?,ativo=? WHERE id=?')
            ->execute([$slug, $nome, $descricao, $intervalo, $custo, $ativo, $id]);
    } else {
        $pdo->prepare('INSERT INTO aq_manut_tipos (slug,nome,descricao,intervalo_meses,custo_padrao,ativo) VALUES (?,?,?,?,?,?)')
            ->execute([$slug, $nome, $descricao, $intervalo, $custo, $ativo]);
        $id = (int)$pdo->lastInsertId();
    }
    json_out(['ok' => true, 'id' => $id]);
}

if ($action === 'admin_manut_tipo_excluir') {
    require_admin();
    $id = (int)($input['id'] ?? 0);
    if (!$id) json_out(['error' => 'ID inválido'], 400);
    // Impede exclusão se há contratos vinculados
    $cnt = (int)db()->prepare('SELECT COUNT(*) FROM aq_manut_contratos WHERE tipo_id=?')->execute([$id]) ? db()->prepare('SELECT COUNT(*) FROM aq_manut_contratos WHERE tipo_id=?') : null;
    $stC = db()->prepare('SELECT COUNT(*) FROM aq_manut_contratos WHERE tipo_id=?');
    $stC->execute([$id]);
    if ((int)$stC->fetchColumn() > 0) json_out(['error' => 'Tipo em uso — remova os contratos antes'], 409);
    db()->prepare('DELETE FROM aq_manut_tipos WHERE id=?')->execute([$id]);
    json_out(['ok' => true]);
}

// ── M1: CONTRATOS DE MANUTENÇÃO (agenda por condomínio) ────────────────────

if ($action === 'admin_manut_contratos_listar') {
    require_admin();
    $condId = (int)($_GET['condominio_id'] ?? $input['condominio_id'] ?? 0);
    $sql = 'SELECT mc.*, t.nome AS tipo_nome, t.slug AS tipo_slug,
                t.intervalo_meses, co.nome AS condominio_nome
            FROM aq_manut_contratos mc
            JOIN aq_manut_tipos t    ON t.id  = mc.tipo_id
            JOIN aq_condominios co   ON co.id = mc.condominio_id'
         . ($condId ? ' WHERE mc.condominio_id = ?' : ' ORDER BY co.nome, mc.proxima_data ASC');
    $st = db()->prepare($sql);
    $st->execute($condId ? [$condId] : []);
    if (!$condId) {
        $st = db()->query('SELECT mc.*, t.nome AS tipo_nome, t.slug AS tipo_slug,
            t.intervalo_meses, co.nome AS condominio_nome
            FROM aq_manut_contratos mc
            JOIN aq_manut_tipos t    ON t.id  = mc.tipo_id
            JOIN aq_condominios co   ON co.id = mc.condominio_id
            ORDER BY co.nome, mc.proxima_data ASC');
    }
    json_out(['contratos' => $st->fetchAll(PDO::FETCH_ASSOC)]);
}

if ($action === 'admin_manut_contrato_salvar') {
    require_admin();
    $pdo      = db();
    $id       = (int)($input['id'] ?? 0);
    $condId   = (int)($input['condominio_id'] ?? 0);
    $tipoId   = (int)($input['tipo_id'] ?? 0);
    $custo    = strlen(trim($input['custo_personalizado'] ?? '')) ? (float)$input['custo_personalizado'] : null;
    $proxData = !empty($input['proxima_data']) ? $input['proxima_data'] : null;
    $auto     = empty($input['auto_lancar']) ? 0 : 1;
    $ativo    = empty($input['ativo']) ? 0 : 1;
    if (!$condId || !$tipoId) json_out(['error' => 'Condomínio e tipo obrigatórios'], 400);
    if ($id) {
        $pdo->prepare('UPDATE aq_manut_contratos SET tipo_id=?,custo_personalizado=?,proxima_data=?,auto_lancar=?,ativo=? WHERE id=?')
            ->execute([$tipoId, $custo, $proxData, $auto, $ativo, $id]);
    } else {
        $pdo->prepare('INSERT INTO aq_manut_contratos (condominio_id,tipo_id,custo_personalizado,proxima_data,auto_lancar,ativo) VALUES (?,?,?,?,?,?)')
            ->execute([$condId, $tipoId, $custo, $proxData, $auto, $ativo]);
        $id = (int)$pdo->lastInsertId();
    }
    json_out(['ok' => true, 'id' => $id]);
}

if ($action === 'admin_manut_contrato_excluir') {
    require_admin();
    $id = (int)($input['id'] ?? 0);
    if (!$id) json_out(['error' => 'ID inválido'], 400);
    db()->prepare('DELETE FROM aq_manut_contratos WHERE id=?')->execute([$id]);
    json_out(['ok' => true]);
}

// ── Executar manutenção agendada (marca como realizada + cria registro) ──────
if ($action === 'admin_manut_contrato_executar') {
    require_admin();
    $pdo  = db();
    $id   = (int)($input['id'] ?? 0);
    $data = $input['data'] ?? date('Y-m-d');
    $obs  = trim($input['obs'] ?? '');
    if (!$id) json_out(['error' => 'ID inválido'], 400);

    $st = $pdo->prepare('SELECT mc.*, t.nome AS tipo_nome, t.slug AS tipo_slug,
        t.intervalo_meses, COALESCE(mc.custo_personalizado, t.custo_padrao) AS custo_efetivo,
        co.nome AS condominio_nome
        FROM aq_manut_contratos mc
        JOIN aq_manut_tipos t  ON t.id  = mc.tipo_id
        JOIN aq_condominios co ON co.id = mc.condominio_id
        WHERE mc.id = ?');
    $st->execute([$id]);
    $mc = $st->fetch(PDO::FETCH_ASSOC);
    if (!$mc) json_out(['error' => 'Contrato não encontrado'], 404);

    // Calcula próxima data
    $proxima = null;
    if ($mc['intervalo_meses']) {
        $proxima = date('Y-m-d', strtotime($data . ' +' . $mc['intervalo_meses'] . ' months'));
    }

    // Atualiza contrato
    $pdo->prepare('UPDATE aq_manut_contratos SET ultima_realizada=?, proxima_data=?, atualizado_em=NOW() WHERE id=?')
        ->execute([$data, $proxima, $id]);

    // Busca sistemas do condomínio para criar registro de manutenção
    $sis = $pdo->prepare('SELECT sistema_codigo FROM aq_condominio_sistemas WHERE condominio_id=? LIMIT 1');
    $sis->execute([$mc['condominio_id']]);
    $sisCodigo = $sis->fetchColumn() ?: null;

    // Cria entrada em aq_manutencoes
    $manutId = null;
    if ($sisCodigo) {
        $pdo->prepare('INSERT INTO aq_manutencoes (sistema_codigo, tipo, data_inicio, data_fim, descricao, custo, obs, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, \'concluido\')')
            ->execute([$sisCodigo, $mc['tipo_slug'], $data, $data,
                $mc['tipo_nome'] . ($obs ? ' — ' . $obs : ''),
                $mc['custo_efetivo'], 'Lançamento automático de manutenção agendada']);
        $manutId = (int)$pdo->lastInsertId();
    }

    // Cria lançamento financeiro (fin_servicos) se há custo
    if ($mc['custo_efetivo'] > 0) {
        $pdo->prepare('INSERT INTO fin_servicos (condominio_id, descricao, valor, status, data_abertura)
            VALUES (?, ?, ?, \'aberto\', ?)')
            ->execute([$mc['condominio_id'],
                $mc['tipo_nome'] . ' — ' . $mc['condominio_nome'],
                $mc['custo_efetivo'], $data]);
    }

    json_out(['ok' => true, 'manutencao_id' => $manutId, 'proxima_data' => $proxima]);
}
