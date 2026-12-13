<?php
/**
 * AquaIOT — Módulo Financeiro
 * Cobranças, Custos, Serviços, Lucratividade e Auditoria
 */

require_admin();
$pdo  = db();
$user = session_cliente(); // ['id', 'nome', 'admin', ...]

require_once dirname(__DIR__, 2) . '/lib/Financeiro/FinEmpresa.php';
if (str_starts_with((string) $action, 'fin_custo') || $action === 'fin_lucratividade' || $action === 'fin_dashboard') {
    FinEmpresa::schema($pdo); // custos sem condomínio = custos da empresa
}

// ── fin_dashboard ─────────────────────────────────────────────────────────────
if ($action === 'fin_dashboard') {
    // Visão do mês corrente pelo DINHEIRO (data de pagamento/recebimento), não pela competência:
    // a mensalidade de novembro é paga em 10/12, então entra no "Recebido" de dezembro.
    $mesAtual = date('Y-m');
    $de = $mesAtual . '-01';
    $ate = date('Y-m-t');
    $hoje = date('Y-m-d');

    $recMens = 0.0; $recOutras = 0.0; $pagos = 0.0;
    foreach (FinEmpresa::movimentos($pdo, $de, $ate) as $m) {
        if ($m['origem'] === 'mensalidade') { $recMens += $m['valor']; }
        elseif ($m['origem'] === 'os' || $m['origem'] === 'receita') { $recOutras += $m['valor']; }
        elseif ($m['origem'] === 'custo') { $pagos += $m['valor']; }
    }

    $cob = $pdo->prepare("
        SELECT
            SUM(CASE WHEN status IN ('pendente','atrasado') THEN valor ELSE 0 END) AS a_receber,
            SUM(CASE WHEN status = 'atrasado' OR (status = 'pendente' AND vencimento < ?) THEN valor ELSE 0 END) AS atrasado,
            COUNT(CASE WHEN status = 'atrasado' OR (status = 'pendente' AND vencimento < ?) THEN 1 END) AS qt_atrasado,
            COUNT(CASE WHEN status = 'pendente' AND vencimento BETWEEN ? AND ? THEN 1 END) AS qt_vencendo,
            MIN(CASE WHEN status IN ('pendente','atrasado') THEN vencimento END) AS prox_venc
        FROM fin_cobrancas
    ");
    $semana = date('Y-m-d', strtotime('+7 days'));
    $cob->execute([$hoje, $hoje, $hoje, $semana]);
    $kc = $cob->fetch(PDO::FETCH_ASSOC);

    $rp = $pdo->query("SELECT COALESCE(SUM(valor),0) FROM fin_receitas WHERE status = 'pendente'")->fetchColumn();

    $cust = $pdo->prepare("
        SELECT COALESCE(SUM(valor),0) AS total,
               COALESCE(SUM(CASE WHEN status_pagamento = 'pendente' THEN valor ELSE 0 END),0) AS pendentes,
               COUNT(CASE WHEN status_pagamento = 'pendente' THEN 1 END) AS qt_pendentes
        FROM fin_custos WHERE data BETWEEN ? AND ?
    ");
    $cust->execute([$de, $ate]);
    $kcu = $cust->fetch(PDO::FETCH_ASSOC);

    $os = (int) $pdo->query("SELECT COUNT(*) FROM fin_servicos WHERE status IN ('agendado','em_andamento')")->fetchColumn();

    $recebido = round($recMens + $recOutras, 2);
    json_out([
        'mes_atual'          => $mesAtual,
        'recebido'           => $recebido,
        'recebido_mensal'    => round($recMens, 2),
        'recebido_outras'    => round($recOutras, 2),
        'a_receber'          => round((float) ($kc['a_receber'] ?? 0) + (float) $rp, 2),
        'a_receber_cob'      => round((float) ($kc['a_receber'] ?? 0), 2),
        'a_receber_outras'   => round((float) $rp, 2),
        'prox_vencimento'    => $kc['prox_venc'] ?? null,
        'atrasado'           => round((float) ($kc['atrasado'] ?? 0), 2),
        'qt_atrasado'        => (int) ($kc['qt_atrasado'] ?? 0),
        'qt_pendente'        => (int) ($kc['qt_vencendo'] ?? 0), // badge: vencendo em até 7 dias
        'total_custos'       => round((float) $kcu['total'], 2),
        'custos_pendentes'   => round((float) $kcu['pendentes'], 2),
        'qt_custos_pend'     => (int) $kcu['qt_pendentes'],
        'custos_pagos'       => round($pagos, 2),
        'saldo_mes'          => round($recebido - $pagos, 2),
        'servicos_abertos'   => $os,
    ]);
}

// ─────────────────────────────────────────────────────────────────────────────
// COBRANÇAS
// ─────────────────────────────────────────────────────────────────────────────

if ($action === 'fin_cobrancas_listar') {
    $competencia = $input['competencia'] ?? date('Y-m');
    if (!preg_match('/^\d{4}-\d{2}$/', $competencia)) json_out(['error' => 'Competência inválida'], 422);

    $rows = $pdo->prepare("
        SELECT fc.id, fc.condominio_id, c.nome AS condominio_nome,
               c.mensalidade AS valor_contrato, c.reajuste_indice,
               fc.competencia, fc.valor, fc.vencimento, fc.status,
               fc.pago_em, fc.valor_pago, fc.forma_pagamento, fc.observacao, fc.atualizado_em
        FROM fin_cobrancas fc
        JOIN aq_condominios c ON c.id = fc.condominio_id
        WHERE fc.competencia = ?
        ORDER BY c.nome ASC
    ");
    $rows->execute([$competencia]);
    json_out(['cobrancas' => $rows->fetchAll(), 'competencia' => $competencia]);
}

if ($action === 'fin_gerar_mes') {
    $competencia = $input['competencia'] ?? date('Y-m');
    if (!preg_match('/^\d{4}-\d{2}$/', $competencia)) json_out(['error' => 'Competência inválida'], 422);

    $diasVenc = max(1, min(28, (int)($input['dias_vencimento'] ?? 10)));
    // Condomínio com contrato cancelado não é cobrado depois do último mês do contrato.
    json_out(FinEmpresa::gerarCobrancas($pdo, $competencia, $diasVenc));
}

if ($action === 'fin_registrar_pagamento') {
    $id      = (int)($input['id'] ?? 0);
    $pago_em = $input['pago_em'] ?? date('Y-m-d');
    $valor   = isset($input['valor_pago']) && $input['valor_pago'] !== '' ? (float)$input['valor_pago'] : null;
    $forma   = trim($input['forma_pagamento'] ?? '');
    $obs     = trim($input['observacao'] ?? '');
    if (!$id) json_out(['error' => 'ID inválido'], 422);
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $pago_em)) json_out(['error' => 'Data inválida'], 422);

    // Busca dados para auditoria antes de atualizar
    $cob = $pdo->prepare("SELECT fc.competencia, fc.valor, c.nome FROM fin_cobrancas fc JOIN aq_condominios c ON c.id=fc.condominio_id WHERE fc.id=?");
    $cob->execute([$id]);
    $cobRow = $cob->fetch();

    $upd = $pdo->prepare("UPDATE fin_cobrancas SET status='pago', pago_em=?, valor_pago=?, forma_pagamento=?, observacao=? WHERE id=?");
    $upd->execute([$pago_em, $valor, $forma ?: null, $obs ?: null, $id]);
    if (!$upd->rowCount()) json_out(['error' => 'Registro não encontrado'], 404);

    audit_log($user, 'fin_pagamento_registrado', 'cobranca', (string)$id,
        ($cobRow['nome'] ?? '') . ' — ' . ($cobRow['competencia'] ?? ''),
        ['valor_original' => $cobRow['valor'] ?? null, 'valor_pago' => $valor, 'forma' => $forma, 'pago_em' => $pago_em]
    );
    json_out(['ok' => true]);
}

if ($action === 'fin_atualizar_vencimento') {
    $id   = (int)($input['id'] ?? 0);
    $venc = $input['vencimento'] ?? '';
    if (!$id || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $venc)) json_out(['error' => 'Dados inválidos'], 422);
    $pdo->prepare("UPDATE fin_cobrancas SET vencimento=? WHERE id=?")->execute([$venc, $id]);
    json_out(['ok' => true]);
}

if ($action === 'fin_cancelar') {
    $id  = (int)($input['id'] ?? 0);
    $obs = trim($input['observacao'] ?? '');
    if (!$id) json_out(['error' => 'ID inválido'], 422);

    $cob = $pdo->prepare("SELECT fc.competencia, c.nome FROM fin_cobrancas fc JOIN aq_condominios c ON c.id=fc.condominio_id WHERE fc.id=?");
    $cob->execute([$id]);
    $cobRow = $cob->fetch();

    $pdo->prepare("UPDATE fin_cobrancas SET status='cancelado', observacao=COALESCE(NULLIF(?,''),observacao) WHERE id=?")->execute([$obs, $id]);

    audit_log($user, 'fin_cobranca_cancelada', 'cobranca', (string)$id,
        ($cobRow['nome'] ?? '') . ' — ' . ($cobRow['competencia'] ?? ''),
        ['motivo' => $obs ?: null]
    );
    json_out(['ok' => true]);
}

if ($action === 'fin_reabrir') {
    $id = (int)($input['id'] ?? 0);
    if (!$id) json_out(['error' => 'ID inválido'], 422);

    $cob = $pdo->prepare("SELECT fc.competencia, c.nome FROM fin_cobrancas fc JOIN aq_condominios c ON c.id=fc.condominio_id WHERE fc.id=?");
    $cob->execute([$id]);
    $cobRow = $cob->fetch();

    $pdo->prepare("UPDATE fin_cobrancas SET status='pendente', pago_em=NULL, valor_pago=NULL, forma_pagamento=NULL WHERE id=? AND status IN ('pago','cancelado')")->execute([$id]);

    audit_log($user, 'fin_cobranca_reaberta', 'cobranca', (string)$id,
        ($cobRow['nome'] ?? '') . ' — ' . ($cobRow['competencia'] ?? ''), []
    );
    json_out(['ok' => true]);
}

if ($action === 'fin_atualizar_atraso') {
    $pdo->query("UPDATE fin_cobrancas SET status='atrasado' WHERE status='pendente' AND vencimento IS NOT NULL AND vencimento < CURDATE()");
    json_out(['ok' => true]);
}

if ($action === 'fin_historico_condominio') {
    $cond_id = (int)($input['condominio_id'] ?? 0);
    if (!$cond_id) json_out(['error' => 'Condomínio inválido'], 422);
    $st = $pdo->prepare("SELECT fc.*, c.nome AS condominio_nome FROM fin_cobrancas fc JOIN aq_condominios c ON c.id=fc.condominio_id WHERE fc.condominio_id=? ORDER BY fc.competencia DESC LIMIT 24");
    $st->execute([$cond_id]);
    json_out(['historico' => $st->fetchAll()]);
}

// ─────────────────────────────────────────────────────────────────────────────
// CUSTOS
// ─────────────────────────────────────────────────────────────────────────────

if ($action === 'fin_custos_listar') {
    $condFiltro = (string)($input['condominio_id'] ?? '');
    $somenteEmpresa = $condFiltro === 'empresa';
    $condId    = $somenteEmpresa ? null : ((int)$condFiltro ?: null);
    $servicoId = isset($input['servico_id'])    ? (int)$input['servico_id']    : null;
    $periodo   = $input['periodo'] ?? date('Y-m');

    $params = [];
    if ($servicoId) {
        // Busca custos vinculados a uma OS específica (ignora período)
        $sql = "SELECT fc.*, c.nome AS condominio_nome, NULL AS servico_desc
                FROM fin_custos fc
                LEFT JOIN aq_condominios c ON c.id = fc.condominio_id
                WHERE fc.servico_id = ?";
        $params[] = $servicoId;
    } else {
        if (!preg_match('/^\d{4}-\d{2}$/', $periodo)) json_out(['error' => 'Período inválido'], 422);
        $sql = "SELECT fc.*, c.nome AS condominio_nome,
                       fs.descricao AS servico_desc
                FROM fin_custos fc
                LEFT JOIN aq_condominios c ON c.id = fc.condominio_id
                LEFT JOIN fin_servicos fs ON fs.id = fc.servico_id
                WHERE DATE_FORMAT(fc.data,'%Y-%m') = ?";
        $params[] = $periodo;
        if ($condId) { $sql .= ' AND fc.condominio_id = ?'; $params[] = $condId; }
        if ($somenteEmpresa) { $sql .= ' AND fc.condominio_id IS NULL'; }
    }
    $sql .= ' ORDER BY fc.data DESC, c.nome ASC';

    $st = $pdo->prepare($sql);
    $st->execute($params);
    json_out(['custos' => $st->fetchAll(), 'periodo' => $periodo]);
}

if ($action === 'fin_custo_salvar') {
    $id        = (int)($input['id'] ?? 0);
    $condId    = (int)($input['condominio_id'] ?? 0) ?: null; // sem condomínio = custo da empresa
    $servicoId = isset($input['servico_id']) && $input['servico_id'] !== '' ? (int)$input['servico_id'] : null;
    $data      = trim($input['data'] ?? '');
    $categoria = $input['categoria'] ?? 'outros';
    $descricao = trim($input['descricao'] ?? '');
    $valor     = isset($input['valor']) ? (float)$input['valor'] : 0;
    $fornec    = trim($input['fornecedor'] ?? '');
    $nf        = trim($input['nota_fiscal'] ?? '');
    $obs       = trim($input['observacao'] ?? '');
    $statusPag = $input['status_pagamento'] ?? 'pendente';
    $pagoEm    = trim($input['pago_em'] ?? '');
    $valorPago = isset($input['valor_pago']) && $input['valor_pago'] !== '' ? (float)$input['valor_pago'] : null;
    $forma     = trim($input['forma_pagamento'] ?? '');

    if (!$data || !$descricao || $valor <= 0) json_out(['error' => 'Campos obrigatórios: data, descrição e valor'], 422);
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $data)) json_out(['error' => 'Data inválida'], 422);
    $pagoEmVal = ($pagoEm && preg_match('/^\d{4}-\d{2}-\d{2}$/', $pagoEm)) ? $pagoEm : null;
    if ($statusPag === 'pago' && $pagoEmVal === null) $pagoEmVal = date('Y-m-d'); // sem data o pagamento não entra no caixa
    if (!isset(FinEmpresa::CATEGORIAS_CUSTO[$categoria])) $categoria = 'outros';
    if (!in_array($statusPag, ['pendente','pago','cancelado'], true)) $statusPag = 'pendente';

    $rateio = FinEmpresa::rateio($input['rateio'] ?? null, $condId);

    $isNovo = !$id;
    if ($id) {
        $pdo->prepare("UPDATE fin_custos SET condominio_id=?,servico_id=?,data=?,categoria=?,descricao=?,valor=?,fornecedor=?,nota_fiscal=?,status_pagamento=?,pago_em=?,valor_pago=?,forma_pagamento=?,observacao=?,rateio=? WHERE id=?")
            ->execute([$condId,$servicoId,$data,$categoria,$descricao,$valor,$fornec?:null,$nf?:null,$statusPag,$pagoEmVal,$valorPago,$forma?:null,$obs?:null,$rateio,$id]);
    } else {
        $pdo->prepare("INSERT INTO fin_custos (condominio_id,servico_id,data,categoria,descricao,valor,fornecedor,nota_fiscal,status_pagamento,pago_em,valor_pago,forma_pagamento,observacao,rateio) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)")
            ->execute([$condId,$servicoId,$data,$categoria,$descricao,$valor,$fornec?:null,$nf?:null,$statusPag,$pagoEmVal,$valorPago,$forma?:null,$obs?:null,$rateio]);
        $id = (int)$pdo->lastInsertId();
    }

    $condNome = $pdo->prepare("SELECT nome FROM aq_condominios WHERE id=?");
    $condNome->execute([$condId]);
    $nomeC = $condId ? ($condNome->fetchColumn() ?: '#' . $condId) : 'AquaIoT (empresa)';

    audit_log($user, $isNovo ? 'fin_custo_criado' : 'fin_custo_atualizado', 'custo', (string)$id,
        $nomeC . ' — ' . $descricao,
        ['valor' => $valor, 'categoria' => $categoria, 'status_pagamento' => $statusPag, 'servico_id' => $servicoId]
    );
    json_out(['ok' => true, 'id' => $id]);
}

if ($action === 'fin_custo_pagar') {
    $id      = (int)($input['id'] ?? 0);
    $pagoEm  = $input['pago_em'] ?? date('Y-m-d');
    $valor   = isset($input['valor_pago']) && $input['valor_pago'] !== '' ? (float)$input['valor_pago'] : null;
    $forma   = trim($input['forma_pagamento'] ?? '');
    $obs     = trim($input['observacao'] ?? '');
    if (!$id) json_out(['error' => 'ID inválido'], 422);
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $pagoEm)) json_out(['error' => 'Data inválida'], 422);
    $pdo->prepare("UPDATE fin_custos SET status_pagamento='pago',pago_em=?,valor_pago=?,forma_pagamento=?,observacao=? WHERE id=?")
        ->execute([$pagoEm, $valor, $forma?:null, $obs?:null, $id]);
    audit_log($user, 'fin_custo_pago', 'custo', (string)$id, '', ['valor_pago' => $valor, 'forma' => $forma, 'pago_em' => $pagoEm]);
    json_out(['ok' => true]);
}

if ($action === 'fin_custo_excluir') {
    $id = (int)($input['id'] ?? 0);
    if (!$id) json_out(['error' => 'ID inválido'], 422);
    $row = $pdo->prepare("SELECT fc.descricao, COALESCE(c.nome, 'AquaIoT (empresa)') AS nome FROM fin_custos fc LEFT JOIN aq_condominios c ON c.id=fc.condominio_id WHERE fc.id=?");
    $row->execute([$id]);
    $r = $row->fetch();
    $pdo->prepare("DELETE FROM fin_custos WHERE id=?")->execute([$id]);
    audit_log($user, 'fin_custo_excluido', 'custo', (string)$id,
        ($r['nome'] ?? '') . ' — ' . ($r['descricao'] ?? ''), []
    );
    json_out(['ok' => true]);
}

// ─────────────────────────────────────────────────────────────────────────────
// SERVIÇOS
// ─────────────────────────────────────────────────────────────────────────────

if ($action === 'fin_servicos_listar') {
    $condId  = isset($input['condominio_id']) ? (int)$input['condominio_id'] : null;
    $periodo = $input['periodo'] ?? date('Y-m');
    $status  = $input['status'] ?? '';

    $sql = "SELECT fs.*,
                   c.nome AS condominio_nome,
                   (SELECT COUNT(*) FROM fin_custos fc WHERE fc.servico_id = fs.id) AS qt_custos,
                   (SELECT COALESCE(SUM(fc.valor),0) FROM fin_custos fc WHERE fc.servico_id = fs.id) AS total_custos_vinculados
            FROM fin_servicos fs
            JOIN aq_condominios c ON c.id = fs.condominio_id
            WHERE DATE_FORMAT(fs.data_abertura,'%Y-%m') = ?";
    $params = [$periodo];
    if ($condId) { $sql .= ' AND fs.condominio_id = ?'; $params[] = $condId; }
    if ($status) { $sql .= ' AND fs.status = ?'; $params[] = $status; }
    $sql .= ' ORDER BY fs.data_abertura DESC, c.nome ASC';

    $st = $pdo->prepare($sql);
    $st->execute($params);
    json_out(['servicos' => $st->fetchAll(), 'periodo' => $periodo]);
}

if ($action === 'fin_servico_salvar') {
    $id        = (int)($input['id'] ?? 0);
    $condId    = (int)($input['condominio_id'] ?? 0);
    $sisCode   = isset($input['sistema_codigo']) && $input['sistema_codigo'] !== '' ? (int)$input['sistema_codigo'] : null;
    $tipo      = $input['tipo'] ?? 'outros';
    $status    = $input['status'] ?? 'agendado';
    $dataAb    = trim($input['data_abertura'] ?? '');
    $dataEx    = trim($input['data_execucao'] ?? '');
    $tecnico   = trim($input['tecnico'] ?? '');
    $descricao = trim($input['descricao'] ?? '');
    $solucao   = trim($input['solucao'] ?? '');
    $valor     = isset($input['valor']) && $input['valor'] !== '' ? (float)$input['valor'] : null;
    $statusPag = $input['status_pagamento'] ?? 'pendente';
    $pagoEm    = trim($input['pago_em'] ?? '');
    $valorPago = isset($input['valor_pago']) && $input['valor_pago'] !== '' ? (float)$input['valor_pago'] : null;
    $forma     = trim($input['forma_pagamento'] ?? '');
    $obs       = trim($input['observacao'] ?? '');

    if (!$condId || !$dataAb || !$descricao) json_out(['error' => 'Campos obrigatórios: condomínio, data abertura e descrição'], 422);
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dataAb)) json_out(['error' => 'Data de abertura inválida'], 422);
    $dataExVal = ($dataEx && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dataEx)) ? $dataEx : null;
    $pagoEmVal = ($pagoEm && preg_match('/^\d{4}-\d{2}-\d{2}$/', $pagoEm)) ? $pagoEm : null;

    if (!in_array($tipo,      ['preventiva','corretiva','instalacao','calibracao','vistoria','outros'], true)) $tipo = 'outros';
    if (!in_array($status,    ['agendado','em_andamento','concluido','cancelado'], true)) $status = 'agendado';
    if (!in_array($statusPag, ['pendente','pago','isento','cancelado'], true)) $statusPag = 'pendente';

    $isNovo = !$id;
    if ($id) {
        $pdo->prepare("UPDATE fin_servicos SET condominio_id=?,sistema_codigo=?,tipo=?,status=?,data_abertura=?,data_execucao=?,tecnico=?,descricao=?,solucao=?,valor=?,status_pagamento=?,pago_em=?,valor_pago=?,forma_pagamento=?,observacao=? WHERE id=?")
            ->execute([$condId,$sisCode,$tipo,$status,$dataAb,$dataExVal,$tecnico?:null,$descricao,$solucao?:null,$valor,$statusPag,$pagoEmVal,$valorPago,$forma?:null,$obs?:null,$id]);
    } else {
        $pdo->prepare("INSERT INTO fin_servicos (condominio_id,sistema_codigo,tipo,status,data_abertura,data_execucao,tecnico,descricao,solucao,valor,status_pagamento,pago_em,valor_pago,forma_pagamento,observacao) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)")
            ->execute([$condId,$sisCode,$tipo,$status,$dataAb,$dataExVal,$tecnico?:null,$descricao,$solucao?:null,$valor,$statusPag,$pagoEmVal,$valorPago,$forma?:null,$obs?:null]);
        $id = (int)$pdo->lastInsertId();
    }

    $condNome = $pdo->prepare("SELECT nome FROM aq_condominios WHERE id=?");
    $condNome->execute([$condId]);
    $nomeC = $condNome->fetchColumn() ?: '#' . $condId;

    audit_log($user, $isNovo ? 'fin_servico_criado' : 'fin_servico_atualizado', 'servico', (string)$id,
        $nomeC . ' — ' . $descricao,
        ['tipo' => $tipo, 'status' => $status, 'valor' => $valor, 'tecnico' => $tecnico ?: null]
    );
    json_out(['ok' => true, 'id' => $id]);
}

if ($action === 'fin_servico_pagar') {
    $id      = (int)($input['id'] ?? 0);
    $pagoEm  = $input['pago_em'] ?? date('Y-m-d');
    $valor   = isset($input['valor_pago']) && $input['valor_pago'] !== '' ? (float)$input['valor_pago'] : null;
    $forma   = trim($input['forma_pagamento'] ?? '');
    $obs     = trim($input['observacao'] ?? '');
    if (!$id) json_out(['error' => 'ID inválido'], 422);
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $pagoEm)) json_out(['error' => 'Data inválida'], 422);
    $pdo->prepare("UPDATE fin_servicos SET status_pagamento='pago',pago_em=?,valor_pago=?,forma_pagamento=?,observacao=? WHERE id=?")
        ->execute([$pagoEm, $valor, $forma?:null, $obs?:null, $id]);
    audit_log($user, 'fin_servico_pago', 'servico', (string)$id, '', ['valor_pago' => $valor, 'forma' => $forma, 'pago_em' => $pagoEm]);
    json_out(['ok' => true]);
}

if ($action === 'fin_servico_excluir') {
    $id = (int)($input['id'] ?? 0);
    if (!$id) json_out(['error' => 'ID inválido'], 422);
    $row = $pdo->prepare("SELECT fs.descricao, c.nome FROM fin_servicos fs JOIN aq_condominios c ON c.id=fs.condominio_id WHERE fs.id=?");
    $row->execute([$id]);
    $r = $row->fetch();
    // Desvincula custos associados antes de excluir
    $pdo->prepare("UPDATE fin_custos SET servico_id=NULL WHERE servico_id=?")->execute([$id]);
    $pdo->prepare("DELETE FROM fin_servicos WHERE id=?")->execute([$id]);
    audit_log($user, 'fin_servico_excluido', 'servico', (string)$id,
        ($r['nome'] ?? '') . ' — ' . ($r['descricao'] ?? ''), []
    );
    json_out(['ok' => true]);
}

// ─────────────────────────────────────────────────────────────────────────────
// LUCRATIVIDADE POR CONDOMÍNIO
// ─────────────────────────────────────────────────────────────────────────────

if ($action === 'fin_lucratividade') {
    $periodo = $input['periodo'] ?? date('Y-m');
    $tipo    = $input['tipo'] ?? 'mes'; // 'mes' = YYYY-MM | 'ano' = YYYY

    if ($tipo === 'ano') {
        if (!preg_match('/^\d{4}$/', $periodo)) json_out(['error' => 'Ano inválido'], 422);
        $filtroCob  = "LEFT(fc.competencia, 4) = ?";  // competencia é VARCHAR 'YYYY-MM'
        $filtroCust = "DATE_FORMAT(cu.data,'%Y') = ?";
        $filtroServ = "DATE_FORMAT(fs.data_abertura,'%Y') = ?";
    } else {
        if (!preg_match('/^\d{4}-\d{2}$/', $periodo)) json_out(['error' => 'Período inválido'], 422);
        $filtroCob  = "fc.competencia = ?";
        $filtroCust = "DATE_FORMAT(cu.data,'%Y-%m') = ?";
        $filtroServ = "DATE_FORMAT(fs.data_abertura,'%Y-%m') = ?";
    }

    // Cobranças por condomínio
    $stCob = $pdo->prepare("
        SELECT condominio_id,
               SUM(CASE WHEN status NOT IN ('isento','cancelado') THEN valor ELSE 0 END) AS cobrado,
               COUNT(CASE WHEN status = 'isento' THEN 1 END)                   AS qt_cortesia,
               SUM(CASE WHEN status='pago' THEN COALESCE(valor_pago,valor) ELSE 0 END) AS recebido,
               SUM(CASE WHEN status IN ('pendente','atrasado') THEN valor ELSE 0 END)   AS a_receber
        FROM fin_cobrancas fc
        WHERE $filtroCob
        GROUP BY condominio_id
    ");
    $stCob->execute([$periodo]);
    $cobMap = [];
    foreach ($stCob->fetchAll() as $r) $cobMap[$r['condominio_id']] = $r;

    // Custos por condomínio
    $stCust = $pdo->prepare("
        SELECT condominio_id,
               SUM(valor)                                                              AS total_custos,
               COUNT(*)                                                                AS qt_custos
        FROM fin_custos cu
        WHERE $filtroCust AND status_pagamento != 'cancelado' AND condominio_id IS NOT NULL
        GROUP BY condominio_id
    ");
    $stCust->execute([$periodo]);
    $custMap = [];
    foreach ($stCust->fetchAll() as $r) $custMap[$r['condominio_id']] = $r;

    // Serviços por condomínio
    $stServ = $pdo->prepare("
        SELECT condominio_id,
               COUNT(*)                                                                AS qt_servicos,
               SUM(CASE WHEN valor IS NOT NULL THEN valor ELSE 0 END)                 AS valor_servicos
        FROM fin_servicos fs
        WHERE $filtroServ AND status != 'cancelado'
        GROUP BY condominio_id
    ");
    $stServ->execute([$periodo]);
    $servMap = [];
    foreach ($stServ->fetchAll() as $r) $servMap[$r['condominio_id']] = $r;

    // Custos da empresa marcados para rateio: divididos igualmente entre os condomínios cobrados no mês do custo
    $stRat = $pdo->prepare("
        SELECT cu.valor, cu.rateio, DATE_FORMAT(cu.data,'%Y-%m') AS mes
        FROM fin_custos cu
        WHERE $filtroCust AND cu.status_pagamento != 'cancelado' AND cu.condominio_id IS NULL AND cu.rateio IS NOT NULL
    ");
    $stRat->execute([$periodo]);
    $custosRat = $stRat->fetchAll(PDO::FETCH_ASSOC);
    $condsPorMes = [];
    $stCondMes = $pdo->prepare("SELECT DISTINCT condominio_id FROM fin_cobrancas WHERE competencia = ? AND status <> 'cancelado'");
    foreach (array_unique(array_column($custosRat, 'mes')) as $mes) {
        $stCondMes->execute([$mes]);
        $condsPorMes[$mes] = array_map('intval', $stCondMes->fetchAll(PDO::FETCH_COLUMN));
    }
    $rateio = FinEmpresa::distribuirRateio($custosRat, $condsPorMes);
    $ratMap = $rateio['por_condominio'];

    // Parte da empresa: outras receitas e custos gerais (não rateados) do período
    $filtroRec = $tipo === 'ano' ? "DATE_FORMAT(r.data,'%Y') = ?" : "DATE_FORMAT(r.data,'%Y-%m') = ?";
    $stRec = $pdo->prepare("SELECT
            COALESCE(SUM(CASE WHEN status = 'recebido' THEN COALESCE(valor_recebido, valor) ELSE 0 END),0) AS recebido,
            COALESCE(SUM(CASE WHEN status = 'pendente' THEN valor ELSE 0 END),0) AS a_receber
        FROM fin_receitas r WHERE $filtroRec AND status <> 'cancelado'");
    $stRec->execute([$periodo]);
    $rec = $stRec->fetch(PDO::FETCH_ASSOC);
    $stGer = $pdo->prepare("SELECT COALESCE(SUM(valor),0) FROM fin_custos cu
        WHERE $filtroCust AND status_pagamento != 'cancelado' AND condominio_id IS NULL AND rateio IS NULL");
    $stGer->execute([$periodo]);
    $custosGerais = round((float) $stGer->fetchColumn() + $rateio['sem_destino'], 2);
    $empresa = [
        'receitas'      => round((float) $rec['recebido'], 2),
        'a_receber'     => round((float) $rec['a_receber'], 2),
        'custos_gerais' => $custosGerais,
        'resultado'     => round((float) $rec['recebido'] + (float) $rec['a_receber'] - $custosGerais, 2),
    ];

    // Todos os condomínios com atividade no período
    $ids = array_unique(array_merge(array_keys($cobMap), array_keys($custMap), array_keys($servMap), array_keys($ratMap)));

    $resultado = [];
    $totais = ['cobrado'=>0,'recebido'=>0,'a_receber'=>0,'custos'=>0,'custos_rateados'=>0,'lucro_bruto'=>0];

    if ($ids) {
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $condRows = $pdo->prepare("SELECT id, nome, mensalidade FROM aq_condominios WHERE id IN ($placeholders) ORDER BY nome ASC");
        $condRows->execute(array_values($ids));
        $condList = $condRows->fetchAll();
    } else {
        $condList = [];
    }

    foreach ($condList as $c) {
        $cid      = $c['id'];
        $cobrado  = (float)($cobMap[$cid]['cobrado']   ?? 0);
        $recebido = (float)($cobMap[$cid]['recebido']  ?? 0);
        $aReceber = (float)($cobMap[$cid]['a_receber'] ?? 0);
        $diretos  = (float)($custMap[$cid]['total_custos'] ?? 0);
        $rateados = (float)($ratMap[(int) $cid] ?? 0);
        $custos   = round($diretos + $rateados, 2);
        $qtCust   = (int)  ($custMap[$cid]['qt_custos']    ?? 0);
        $qtServ   = (int)  ($servMap[$cid]['qt_servicos']  ?? 0);
        // Regime de competência: receita faturada do mês de uso contra os custos do mesmo mês
        $lucroBruto = round($cobrado - $custos, 2);
        $margem     = $cobrado > 0 ? round($lucroBruto / $cobrado * 100, 1) : null;

        $resultado[] = [
            'condominio_id'   => $cid,
            'condominio_nome' => $c['nome'],
            'mensalidade'     => (float)($c['mensalidade'] ?? 0),
            'cobrado'         => $cobrado,
            'recebido'        => $recebido,
            'a_receber'       => $aReceber,
            'qt_cortesia'     => (int)($cobMap[$cid]['qt_cortesia'] ?? 0),
            'custos_diretos'  => $diretos,
            'custos_rateados' => $rateados,
            'total_custos'    => $custos,
            'qt_custos'       => $qtCust,
            'qt_servicos'     => $qtServ,
            'lucro_bruto'     => $lucroBruto,
            'margem'          => $margem,
        ];

        $totais['cobrado']         += $cobrado;
        $totais['recebido']        += $recebido;
        $totais['a_receber']       += $aReceber;
        $totais['custos']          += $custos;
        $totais['custos_rateados'] += $rateados;
        $totais['lucro_bruto']     += $lucroBruto;
    }
    $totais = array_map(static fn ($v) => round($v, 2), $totais);

    $totais['margem'] = $totais['cobrado'] > 0
        ? round($totais['lucro_bruto'] / $totais['cobrado'] * 100, 1)
        : null;

    $entradas = $totais['cobrado'] + $empresa['receitas'] + $empresa['a_receber'];
    $geral = round($totais['lucro_bruto'] + $empresa['resultado'], 2);
    $empresa['resultado_geral'] = $geral;
    $empresa['margem_geral'] = $entradas > 0 ? round($geral / $entradas * 100, 1) : null;

    json_out(['lucratividade' => $resultado, 'totais' => $totais, 'empresa' => $empresa, 'periodo' => $periodo, 'tipo' => $tipo]);
}

// ─────────────────────────────────────────────────────────────────────────────
// UTILITÁRIOS
// ─────────────────────────────────────────────────────────────────────────────

if ($action === 'fin_condominios_listar') {
    $rows = $pdo->query("SELECT id, nome FROM aq_condominios ORDER BY nome ASC")->fetchAll();
    json_out(['condominios' => $rows]);
}

if ($action === 'fin_sistemas_listar') {
    $condId = (int)($input['condominio_id'] ?? 0);
    if (!$condId) json_out(['sistemas' => []]);
    $st = $pdo->prepare("SELECT sistema_codigo AS id, sistema_codigo AS nome FROM aq_condominio_sistemas WHERE condominio_id=? ORDER BY sistema_codigo ASC");
    $st->execute([$condId]);
    json_out(['sistemas' => $st->fetchAll()]);
}

// Retorna lista de OS abertas de um condomínio (para vincular no form de custo)
if ($action === 'fin_servicos_abertos') {
    $condId = (int)($input['condominio_id'] ?? 0);
    if (!$condId) json_out(['servicos' => []]);
    $st = $pdo->prepare("
        SELECT id, descricao, data_abertura, tipo, status
        FROM fin_servicos
        WHERE condominio_id = ? AND status IN ('agendado','em_andamento','concluido')
        ORDER BY data_abertura DESC
        LIMIT 50
    ");
    $st->execute([$condId]);
    json_out(['servicos' => $st->fetchAll()]);
}