<?php
/**
 * AquaIOT — Módulo Orçamento
 * Catálogo (Produtos / Serviços / Kits), Orçamentos, Comissões, Metas
 * Aprovação pública via token (sem sessão)
 *
 * Acesso:
 *  - Admin       → todas as actions
 *  - Vendedor    → actions com require_vendedor(); nunca vê custo_unitario
 *  - Público     → orc_aprovacao_get, orc_aprovacao_confirmar (sem sessão)
 */

// ── Helpers de acesso ─────────────────────────────────────────────────────────

/**
 * Retorna o usuário da sessão. Aceita admin OU vendedor.
 * Encerra com 401/403 se não autorizado.
 */
function orc_session(): array {
    if (empty($_SESSION['aq_id'])) json_out(['error' => 'Não autenticado'], 401);
    $user = [
        'id'       => (int)$_SESSION['aq_id'],
        'nome'     => $_SESSION['aq_nome']     ?? '',
        'admin'    => (bool)($_SESSION['aq_admin']    ?? false),
        'vendedor' => (bool)($_SESSION['aq_vendedor'] ?? false),
        'demo'     => (bool)($_SESSION['aq_demo']     ?? false),
    ];
    session_write_close();
    return $user;
}

function require_orc_admin(): array {
    $u = orc_session();
    if (!$u['admin']) json_out(['error' => 'Acesso negado'], 403);
    return $u;
}

function require_vendedor(): array {
    $u = orc_session();
    if ($u['admin'] || $u['vendedor']) return $u;
    json_out(['error' => 'Acesso negado'], 403);
}

function is_vendedor(array $u): bool {
    return !$u['admin'] && $u['vendedor'];
}

// ── Helper: calcular totais de um orçamento ───────────────────────────────────
function orc_calcular_totais(int $orcId, PDO $pdo): array {
    $itens = $pdo->prepare('SELECT quantidade, valor_unitario, desconto_item_pct, custo_unitario FROM orc_itens WHERE orcamento_id = ?');
    $itens->execute([$orcId]);
    $subtotalVenda = 0.0;
    $subtotalCusto = 0.0;
    foreach ($itens->fetchAll(PDO::FETCH_ASSOC) as $it) {
        $venda = (float)$it['valor_unitario'] * (float)$it['quantidade'] * (1 - (float)$it['desconto_item_pct'] / 100);
        $custo = (float)$it['custo_unitario']  * (float)$it['quantidade'];
        $subtotalVenda += $venda;
        $subtotalCusto += $custo;
    }
    $orc = $pdo->prepare('SELECT despesa_deslocamento, desconto_pct, desconto_valor FROM orc_orcamentos WHERE id = ?');
    $orc->execute([$orcId]);
    $row = $orc->fetch(PDO::FETCH_ASSOC);
    if (!$row) return [];

    $deslocamento  = (float)($row['despesa_deslocamento'] ?? 0);
    $descontoPct   = (float)($row['desconto_pct']         ?? 0);
    $descontoValor = (float)($row['desconto_valor']        ?? 0);

    $subtotalVenda += $deslocamento;
    $subtotalCusto += $deslocamento;

    $desconto = max($descontoValor, round($subtotalVenda * $descontoPct / 100, 2));
    $total    = round(max(0, $subtotalVenda - $desconto), 2);
    $margem   = round($total - $subtotalCusto, 2);
    $margemPct = $total > 0 ? round($margem / $total * 100, 2) : 0;

    return [
        'subtotal_venda' => round($subtotalVenda, 2),
        'subtotal_custo' => round($subtotalCusto, 2),
        'desconto'       => round($desconto, 2),
        'total'          => $total,
        'margem_bruta'   => $margem,
        'margem_pct'     => $margemPct,
    ];
}

// ── Helper: gerar comissões ao aprovar ────────────────────────────────────────
function orc_gerar_comissoes(int $orcId, int $vendedorId, PDO $pdo): void {
    // Evita duplicatas
    $existe = $pdo->prepare('SELECT COUNT(*) FROM orc_comissoes WHERE orcamento_id = ? AND vendedor_id = ?');
    $existe->execute([$orcId, $vendedorId]);
    if ($existe->fetchColumn() > 0) return;

    // Comissão do kit
    $orc = $pdo->prepare('SELECT kit_id FROM orc_orcamentos WHERE id = ?');
    $orc->execute([$orcId]);
    $kitId = $orc->fetchColumn();

    if ($kitId) {
        $kit = $pdo->prepare('SELECT comissao_valor FROM orc_kits WHERE id = ?');
        $kit->execute([$kitId]);
        $comissaoKit = (float)($kit->fetchColumn() ?: 0);
        if ($comissaoKit > 0) {
            $pdo->prepare('INSERT INTO orc_comissoes (orcamento_id, vendedor_id, tipo, kit_id, valor, status) VALUES (?,?,\'kit\',?,?,\'pendente\')')
                ->execute([$orcId, $vendedorId, $kitId, $comissaoKit]);
        }
    }

    // Verifica meta do mês
    $mes = date('Y-m');
    $meta = $pdo->prepare('SELECT id, meta_qtd, bonus_valor, atingida FROM orc_metas_vendedor WHERE mes_referencia = ? AND (vendedor_id = ? OR vendedor_id IS NULL) ORDER BY vendedor_id DESC LIMIT 1');
    $meta->execute([$mes, $vendedorId]);
    $metaRow = $meta->fetch(PDO::FETCH_ASSOC);

    if ($metaRow && !(int)$metaRow['atingida']) {
        $count = $pdo->prepare('SELECT COUNT(*) FROM orc_orcamentos WHERE vendedor_id = ? AND status = \'aprovado\' AND DATE_FORMAT(aprovado_em,\'%Y-%m\') = ?');
        $count->execute([$vendedorId, $mes]);
        if ((int)$count->fetchColumn() >= (int)$metaRow['meta_qtd']) {
            $pdo->prepare('INSERT INTO orc_comissoes (orcamento_id, vendedor_id, tipo, meta_id, valor, status) VALUES (?,?,\'bonus_meta\',?,?,\'pendente\')')
                ->execute([$orcId, $vendedorId, $metaRow['id'], $metaRow['bonus_valor']]);
            $pdo->prepare('UPDATE orc_metas_vendedor SET atingida = 1 WHERE id = ?')->execute([$metaRow['id']]);
        }
    }
}

// ── Helper: inserir no histórico ──────────────────────────────────────────────
function orc_log(int $orcId, ?int $userId, ?string $userName, string $tipo, string $descricao, PDO $pdo): void {
    $pdo->prepare('INSERT INTO orc_historico (orcamento_id, usuario_id, usuario_nome, tipo, descricao) VALUES (?,?,?,?,?)')
        ->execute([$orcId, $userId, $userName, $tipo, $descricao]);
}

$pdo = db();
require_once dirname(__DIR__, 2) . '/lib/PropostaComercial/proposta_schema.php';
proposta_public_ensure_colunas($pdo);

// ══════════════════════════════════════════════════════════════════════════════
// CATÁLOGO — PRODUTOS
// ══════════════════════════════════════════════════════════════════════════════

if ($action === 'orc_produtos_listar') {
    $u = require_vendedor();
    $isAdmin = $u['admin'];
    $rows = $pdo->query('SELECT id, sku, nome, categoria, descricao, fornecedor, preco_venda, margem_minima_pct, ativo' . ($isAdmin ? ', custo_unitario, atualizado_em' : '') . ' FROM orc_produtos ORDER BY nome ASC')->fetchAll(PDO::FETCH_ASSOC);
    json_out(['produtos' => $rows]);
}

if ($action === 'orc_produto_salvar') {
    require_orc_admin();
    $id    = (int)($input['id'] ?? 0);
    $sku   = trim($input['sku']   ?? '');
    $nome  = trim($input['nome']  ?? '');
    $cat   = $input['categoria']  ?? 'hardware';
    $desc  = trim($input['descricao'] ?? '');
    $forn  = trim($input['fornecedor'] ?? '');
    $custo = (float)($input['custo_unitario']    ?? 0);
    $venda = (float)($input['preco_venda']        ?? 0);
    $marg  = (float)($input['margem_minima_pct']  ?? 20);
    $ativo = isset($input['ativo']) ? (int)(bool)$input['ativo'] : 1;

    if (!$nome)    json_out(['error' => 'Nome obrigatório'], 422);
    if ($custo < 0 || $venda < 0) json_out(['error' => 'Valores não podem ser negativos'], 422);
    if (!in_array($cat, ['hardware','sensor','acessorio','insumo','software'], true)) $cat = 'hardware';

    if ($id) {
        $pdo->prepare('UPDATE orc_produtos SET sku=?,nome=?,categoria=?,descricao=?,fornecedor=?,custo_unitario=?,preco_venda=?,margem_minima_pct=?,ativo=? WHERE id=?')
            ->execute([$sku?:null,$nome,$cat,$desc?:null,$forn?:null,$custo,$venda,$marg,$ativo,$id]);
    } else {
        $pdo->prepare('INSERT INTO orc_produtos (sku,nome,categoria,descricao,fornecedor,custo_unitario,preco_venda,margem_minima_pct,ativo) VALUES (?,?,?,?,?,?,?,?,?)')
            ->execute([$sku?:null,$nome,$cat,$desc?:null,$forn?:null,$custo,$venda,$marg,$ativo]);
        $id = (int)$pdo->lastInsertId();
    }
    json_out(['ok' => true, 'id' => $id]);
}

if ($action === 'orc_produto_excluir') {
    require_orc_admin();
    $id = (int)($input['id'] ?? 0);
    if (!$id) json_out(['error' => 'ID inválido'], 422);
    $pdo->prepare('UPDATE orc_produtos SET ativo = 0 WHERE id = ?')->execute([$id]);
    json_out(['ok' => true]);
}

// ══════════════════════════════════════════════════════════════════════════════
// CATÁLOGO — SERVIÇOS
// ══════════════════════════════════════════════════════════════════════════════

if ($action === 'orc_servicos_listar') {
    $u = require_vendedor();
    $isAdmin = $u['admin'];
    $rows = $pdo->query('SELECT id, nome, categoria, descricao, valor_unitario, unidade, ativo' . ($isAdmin ? ', custo_interno' : '') . ' FROM orc_servicos ORDER BY nome ASC')->fetchAll(PDO::FETCH_ASSOC);
    json_out(['servicos' => $rows]);
}

if ($action === 'orc_servico_salvar') {
    require_orc_admin();
    $id    = (int)($input['id'] ?? 0);
    $nome  = trim($input['nome'] ?? '');
    $cat   = $input['categoria'] ?? 'instalacao';
    $desc  = trim($input['descricao'] ?? '');
    $valor = (float)($input['valor_unitario'] ?? 0);
    $unid  = $input['unidade'] ?? 'visita';
    $custo = (float)($input['custo_interno']  ?? 0);
    $ativo = isset($input['ativo']) ? (int)(bool)$input['ativo'] : 1;

    if (!$nome) json_out(['error' => 'Nome obrigatório'], 422);
    if (!in_array($cat,  ['instalacao','manutencao','calibracao','treinamento','visita','outro'], true)) $cat = 'outro';
    if (!in_array($unid, ['hora','visita','dia','unidade'], true)) $unid = 'visita';

    if ($id) {
        $pdo->prepare('UPDATE orc_servicos SET nome=?,categoria=?,descricao=?,valor_unitario=?,unidade=?,custo_interno=?,ativo=? WHERE id=?')
            ->execute([$nome,$cat,$desc?:null,$valor,$unid,$custo,$ativo,$id]);
    } else {
        $pdo->prepare('INSERT INTO orc_servicos (nome,categoria,descricao,valor_unitario,unidade,custo_interno,ativo) VALUES (?,?,?,?,?,?,?)')
            ->execute([$nome,$cat,$desc?:null,$valor,$unid,$custo,$ativo]);
        $id = (int)$pdo->lastInsertId();
    }
    json_out(['ok' => true, 'id' => $id]);
}

if ($action === 'orc_servico_excluir') {
    require_orc_admin();
    $id = (int)($input['id'] ?? 0);
    if (!$id) json_out(['error' => 'ID inválido'], 422);
    $pdo->prepare('UPDATE orc_servicos SET ativo = 0 WHERE id = ?')->execute([$id]);
    json_out(['ok' => true]);
}

// ══════════════════════════════════════════════════════════════════════════════
// CATÁLOGO — KITS
// ══════════════════════════════════════════════════════════════════════════════

if ($action === 'orc_kits_listar') {
    $u = require_vendedor();
    $isAdmin = $u['admin'];
    $kits = $pdo->query('SELECT id, nome, descricao, comissao_valor, mensalidade, ativo FROM orc_kits ORDER BY nome ASC')->fetchAll(PDO::FETCH_ASSOC);

    // Carrega itens de cada kit
    foreach ($kits as &$kit) {
        $st = $pdo->prepare('
            SELECT ki.id, ki.tipo, ki.produto_id, ki.servico_id, ki.quantidade,
                   COALESCE(p.nome, s.nome) AS item_nome,
                   COALESCE(p.preco_venda, s.valor_unitario) AS valor_unitario
                   ' . ($isAdmin ? ', COALESCE(p.custo_unitario, s.custo_interno) AS custo_unitario' : '') . '
            FROM orc_kit_itens ki
            LEFT JOIN orc_produtos p ON p.id = ki.produto_id
            LEFT JOIN orc_servicos s ON s.id = ki.servico_id
            WHERE ki.kit_id = ?
        ');
        $st->execute([$kit['id']]);
        $kit['itens'] = $st->fetchAll(PDO::FETCH_ASSOC);
    }
    unset($kit);
    json_out(['kits' => $kits]);
}

if ($action === 'orc_kit_salvar') {
    require_orc_admin();
    $id       = (int)($input['id'] ?? 0);
    $nome     = trim($input['nome'] ?? '');
    $desc     = trim($input['descricao'] ?? '');
    $comiss   = (float)($input['comissao_valor'] ?? 0);
    $mensal   = isset($input['mensalidade']) && $input['mensalidade'] !== null ? (float)$input['mensalidade'] : null;
    $ativo    = isset($input['ativo']) ? (int)(bool)$input['ativo'] : 1;
    $itens    = $input['itens'] ?? [];

    if (!$nome) json_out(['error' => 'Nome obrigatório'], 422);

    $pdo->beginTransaction();
    try {
        if ($id) {
            $pdo->prepare('UPDATE orc_kits SET nome=?,descricao=?,comissao_valor=?,mensalidade=?,ativo=? WHERE id=?')
                ->execute([$nome,$desc?:null,$comiss,$mensal,$ativo,$id]);
        } else {
            $pdo->prepare('INSERT INTO orc_kits (nome,descricao,comissao_valor,mensalidade,ativo) VALUES (?,?,?,?,?)')
                ->execute([$nome,$desc?:null,$comiss,$mensal,$ativo]);
            $id = (int)$pdo->lastInsertId();
        }
        // Substitui itens
        $pdo->prepare('DELETE FROM orc_kit_itens WHERE kit_id = ?')->execute([$id]);
        foreach ($itens as $it) {
            $tipo   = ($it['tipo'] ?? '') === 'servico' ? 'servico' : 'produto';
            $prodId = ($tipo === 'produto') ? ((int)($it['produto_id'] ?? 0) ?: null) : null;
            $servId = ($tipo === 'servico') ? ((int)($it['servico_id'] ?? 0) ?: null) : null;
            $qty    = max(0.001, (float)($it['quantidade'] ?? 1));
            if (!$prodId && !$servId) continue;
            $pdo->prepare('INSERT INTO orc_kit_itens (kit_id,tipo,produto_id,servico_id,quantidade) VALUES (?,?,?,?,?)')
                ->execute([$id,$tipo,$prodId,$servId,$qty]);
        }
        $pdo->commit();
    } catch (\Throwable $e) {
        $pdo->rollBack();
        error_log('[orc_kit_salvar] ' . $e->getMessage());
        json_out(['error' => 'Erro interno ao salvar kit.'], 500);
    }
    json_out(['ok' => true, 'id' => $id]);
}

if ($action === 'orc_kit_excluir') {
    require_orc_admin();
    $id = (int)($input['id'] ?? 0);
    if (!$id) json_out(['error' => 'ID inválido'], 422);
    $pdo->prepare('UPDATE orc_kits SET ativo = 0 WHERE id = ?')->execute([$id]);
    json_out(['ok' => true]);
}

// ══════════════════════════════════════════════════════════════════════════════
// ORÇAMENTOS
// ══════════════════════════════════════════════════════════════════════════════

if ($action === 'orc_orcamentos_listar') {
    $u = require_vendedor();
    $params = [];
    $where  = [];

    if (!$u['admin']) {
        $where[]  = 'o.vendedor_id = ?';
        $params[] = $u['id'];
    } else {
        if (!empty($input['vendedor_id'])) { $where[] = 'o.vendedor_id = ?'; $params[] = (int)$input['vendedor_id']; }
    }
    if (!empty($input['status'])) { $where[] = 'o.status = ?'; $params[] = $input['status']; }
    if (!empty($input['periodo'])) {
        if (!preg_match('/^\d{4}-\d{2}$/', $input['periodo'])) json_out(['error' => 'Período inválido'], 422);
        $where[] = "DATE_FORMAT(o.criado_em,'%Y-%m') = ?"; $params[] = $input['periodo'];
    }

    $sql = "SELECT o.id, o.numero, o.cliente_nome, o.status, o.validade, o.dias_execucao,
                   o.desconto_pct, o.desconto_valor, o.despesa_deslocamento,
                   o.vendedor_id, v.nome AS vendedor_nome,
                   o.kit_id, k.nome AS kit_nome,
                   o.condominio_id, o.criado_em, o.aprovado_em, o.nome_assinante,
                   o.token_aprovacao
            FROM orc_orcamentos o
            LEFT JOIN aq_clientes v  ON v.id  = o.vendedor_id
            LEFT JOIN orc_kits    k  ON k.id  = o.kit_id
            " . ($where ? 'WHERE ' . implode(' AND ', $where) : '') . "
            ORDER BY o.criado_em DESC LIMIT 200";
    $st = $pdo->prepare($sql);
    $st->execute($params);
    $rows = $st->fetchAll(PDO::FETCH_ASSOC);

    // Calcula totais para listagem
    foreach ($rows as &$row) {
        $tot = orc_calcular_totais((int)$row['id'], $pdo);
        $row['total']       = $tot['total']       ?? 0;
        $row['margem_pct']  = $tot['margem_pct']  ?? 0;
    }
    unset($row);
    json_out(['orcamentos' => $rows]);
}

if ($action === 'orc_orcamento_get') {
    $u = require_vendedor();
    $id = (int)($input['id'] ?? 0);
    if (!$id) json_out(['error' => 'ID inválido'], 422);

    $orc = $pdo->prepare('SELECT o.*, v.nome AS vendedor_nome, k.nome AS kit_nome, c.nome AS condominio_nome
                          FROM orc_orcamentos o
                          LEFT JOIN aq_clientes v ON v.id = o.vendedor_id
                          LEFT JOIN orc_kits k    ON k.id = o.kit_id
                          LEFT JOIN aq_condominios c ON c.id = o.condominio_id
                          WHERE o.id = ?');
    $orc->execute([$id]);
    $row = $orc->fetch(PDO::FETCH_ASSOC);
    if (!$row) json_out(['error' => 'Orçamento não encontrado'], 404);
    if (!$u['admin'] && (int)$row['vendedor_id'] !== $u['id']) json_out(['error' => 'Acesso negado'], 403);

    // Itens — vendedor não vê custo_unitario
    $cols = 'i.id, i.tipo, i.produto_id, i.servico_id, i.descricao, i.quantidade, i.valor_unitario, i.desconto_item_pct';
    if ($u['admin']) $cols .= ', i.custo_unitario';
    $itSt = $pdo->prepare("SELECT $cols FROM orc_itens i WHERE i.orcamento_id = ?");
    $itSt->execute([$id]);
    $row['itens'] = $itSt->fetchAll(PDO::FETCH_ASSOC);

    // Totais (normalize subtotal alias)
    $tot = orc_calcular_totais($id, $pdo);
    $tot['subtotal'] = $tot['subtotal_venda'] ?? 0;
    $row['totais'] = $u['admin'] ? $tot : [
        'subtotal'    => $tot['subtotal_venda'] ?? 0,
        'desconto'    => $tot['desconto']       ?? 0,
        'total'       => $tot['total']          ?? 0,
        'margem_bruta'=> null,
    ];

    // Histórico
    $hist = $pdo->prepare('SELECT tipo, descricao, usuario_nome, criado_em FROM orc_historico WHERE orcamento_id = ? ORDER BY criado_em DESC');
    $hist->execute([$id]);
    $row['historico'] = $hist->fetchAll(PDO::FETCH_ASSOC);

    // Nunca expõe token ao vendedor
    if (!$u['admin']) unset($row['token_aprovacao'], $row['obs_interna']);

    json_out(['orcamento' => $row]);
}

if ($action === 'orc_orcamento_salvar') {
    $u = require_vendedor();

    $id          = (int)($input['id'] ?? 0);
    $condId      = isset($input['condominio_id']) && $input['condominio_id'] !== '' ? (int)$input['condominio_id'] : null;
    $clienteNome = trim($input['cliente_nome']    ?? '');
    $contato     = trim($input['cliente_contato'] ?? '');
    $telefone    = trim($input['cliente_telefone'] ?? '');
    $endereco    = trim($input['cliente_endereco'] ?? '');
    $vendedorId  = $u['admin'] ? ((int)($input['vendedor_id'] ?? $u['id']) ?: $u['id']) : $u['id'];
    $kitId       = !empty($input['kit_id']) ? (int)$input['kit_id'] : null;
    $kitQtd      = max(1, (int)($input['kit_quantidade'] ?? 1));
    $validade    = $input['validade'] ?? date('Y-m-d', strtotime('+30 days'));
    // Deslocamento e dias de execução: somente admin pode definir
    $diasExec    = $u['admin'] ? max(1, (int)($input['dias_execucao']        ?? 1)) : 1;
    $deslocamento= $u['admin'] ? (float)($input['despesa_deslocamento']      ?? 0) : 0;
    $diasDispEquip = null;
    if (isset($input['dias_disponibilidade_equipamentos'])
        && $input['dias_disponibilidade_equipamentos'] !== ''
        && $input['dias_disponibilidade_equipamentos'] !== null) {
        $diasDispEquip = max(1, (int)$input['dias_disponibilidade_equipamentos']);
    }
    // Desconto: vendedor limitado a 10%
    $descPctMax  = $u['admin'] ? 100 : 10;
    $descPct     = min($descPctMax, max(0, (float)($input['desconto_pct']    ?? 0)));
    $descVal     = $u['admin'] ? max(0, (float)($input['desconto_valor']     ?? 0)) : 0;
    $condPag     = trim($input['condicao_pagamento'] ?? '');
    $obsInt      = $u['admin'] ? trim($input['obs_interna'] ?? '') : null;
    $obsCli      = trim($input['obs_cliente'] ?? '');
    $mensalProp  = isset($input['mensalidade_proposta']) && $input['mensalidade_proposta'] !== null ? (float)$input['mensalidade_proposta'] : null;

    if (!$clienteNome && !$condId) json_out(['error' => 'Informe o nome do cliente ou selecione um condomínio'], 422);
    if (!$clienteNome && $condId) {
        $cn = $pdo->prepare('SELECT nome FROM aq_condominios WHERE id = ?');
        $cn->execute([$condId]);
        $clienteNome = $cn->fetchColumn() ?: '';
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $validade)) $validade = date('Y-m-d', strtotime('+30 days'));

    // Vendedor não pode alterar orçamentos aprovados
    if ($id && !$u['admin']) {
        $statusAtual = $pdo->prepare('SELECT status, vendedor_id FROM orc_orcamentos WHERE id = ?');
        $statusAtual->execute([$id]);
        $sa = $statusAtual->fetch(PDO::FETCH_ASSOC);
        if (!$sa) json_out(['error' => 'Orçamento não encontrado'], 404);
        if ((int)$sa['vendedor_id'] !== $u['id']) json_out(['error' => 'Acesso negado'], 403);
        if (!in_array($sa['status'], ['rascunho','enviado'], true)) json_out(['error' => 'Orçamento não pode ser editado neste status'], 422);
    }

    $pdo->beginTransaction();
    try {
        if ($id) {
            $sql = 'UPDATE orc_orcamentos SET condominio_id=?,cliente_nome=?,cliente_contato=?,cliente_telefone=?,cliente_endereco=?,vendedor_id=?,kit_id=?,kit_quantidade=?,validade=?,dias_execucao=?,dias_disponibilidade_equipamentos=?,despesa_deslocamento=?,desconto_pct=?,desconto_valor=?,condicao_pagamento=?,obs_cliente=?,mensalidade_proposta=?,atualizado_em=NOW()';
            $params = [$condId,$clienteNome,$contato?:null,$telefone?:null,$endereco?:null,$vendedorId,$kitId,$kitQtd,$validade,$diasExec,$diasDispEquip,$deslocamento,$descPct,$descVal,$condPag?:null,$obsCli?:null,$mensalProp];
            if ($obsInt !== null) { $sql .= ',obs_interna=?'; $params[] = $obsInt; }
            $sql .= ' WHERE id=?'; $params[] = $id;
            $pdo->prepare($sql)->execute($params);
            orc_log($id, $u['id'], $u['nome'], 'editado', 'Orçamento atualizado', $pdo);
        } else {
            $pdo->prepare('INSERT INTO orc_orcamentos (condominio_id,cliente_nome,cliente_contato,cliente_telefone,cliente_endereco,vendedor_id,kit_id,kit_quantidade,validade,dias_execucao,dias_disponibilidade_equipamentos,despesa_deslocamento,desconto_pct,desconto_valor,condicao_pagamento,obs_interna,obs_cliente,mensalidade_proposta,status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,\'rascunho\')')
                ->execute([$condId,$clienteNome,$contato?:null,$telefone?:null,$endereco?:null,$vendedorId,$kitId,$kitQtd,$validade,$diasExec,$diasDispEquip,$deslocamento,$descPct,$descVal,$condPag?:null,$obsInt?:null,$obsCli?:null,$mensalProp]);
            $id = (int)$pdo->lastInsertId();
            $numero = sprintf('ORC-%04d-%05d', (int)date('Y'), $id);
            $pdo->prepare('UPDATE orc_orcamentos SET numero=? WHERE id=?')->execute([$numero, $id]);
            orc_log($id, $u['id'], $u['nome'], 'criado', 'Orçamento criado', $pdo);
        }
        $pdo->commit();
    } catch (\Throwable $e) {
        $pdo->rollBack();
        error_log('[orc_orcamento_salvar] ' . $e->getMessage());
        json_out(['error' => 'Erro interno ao salvar orçamento.'], 500);
    }

    if (prop_tabela_existe_orc($pdo, 'prop_propostas')) {
        try {
            $pdo->prepare(
                'UPDATE prop_propostas SET validade = ?, atualizado_em = NOW() WHERE orcamento_id = ?'
            )->execute([$validade, $id]);
        } catch (Throwable $e) {
            error_log('[orc_orcamento_salvar prop sync] ' . $e->getMessage());
        }
    }

    json_out(['ok' => true, 'id' => $id]);
}

function prop_tabela_existe_orc(PDO $pdo, string $table): bool
{
    static $cache = [];
    if (isset($cache[$table])) {
        return $cache[$table];
    }
    $st = $pdo->prepare(
        'SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ? LIMIT 1'
    );
    $st->execute([$table]);
    return $cache[$table] = (bool)$st->fetchColumn();
}

if ($action === 'orc_itens_salvar') {
    $u  = require_vendedor();
    $orcId = (int)($input['orcamento_id'] ?? 0);
    if (!$orcId) json_out(['error' => 'orcamento_id obrigatório'], 422);

    // Verifica acesso
    $check = $pdo->prepare('SELECT vendedor_id, status FROM orc_orcamentos WHERE id = ?');
    $check->execute([$orcId]);
    $orc = $check->fetch(PDO::FETCH_ASSOC);
    if (!$orc) json_out(['error' => 'Orçamento não encontrado'], 404);
    if (!$u['admin'] && (int)$orc['vendedor_id'] !== $u['id']) json_out(['error' => 'Acesso negado'], 403);
    if (!in_array($orc['status'], ['rascunho','enviado'], true)) json_out(['error' => 'Não é possível editar itens neste status'], 422);

    // Modo excluir item único
    if (!empty($input['excluir_id'])) {
        $itemId = (int)$input['excluir_id'];
        $pdo->prepare('DELETE FROM orc_itens WHERE id = ? AND orcamento_id = ?')->execute([$itemId, $orcId]);
        orc_log($orcId, $u['id'], $u['nome'], 'item_removido', 'Item #'.$itemId.' removido', $pdo);
        $totais = orc_calcular_totais($orcId, $pdo);
        json_out(['ok' => true, 'totais' => $totais]);
    }

    // Modo adicionar item único (sem array itens — usa campos diretos)
    if (!isset($input['itens']) && isset($input['tipo'])) {
        $tipo   = in_array($input['tipo'] ?? '', ['produto','servico','despesa','personalizado'], true) ? $input['tipo'] : 'personalizado';
        $prodId = ($tipo === 'produto')  ? ((int)($input['produto_id'] ?? 0) ?: null) : null;
        $servId = ($tipo === 'servico')  ? ((int)($input['servico_id'] ?? 0) ?: null) : null;
        $desc   = trim($input['descricao']    ?? '');
        $qty    = max(0.001, (float)($input['quantidade']   ?? 1));
        $venda  = max(0, (float)($input['valor_unitario']   ?? 0));
        $custo  = 0;
        $dPct   = min(100, max(0, (float)($input['desconto_item_pct'] ?? 0)));
        if (!$u['admin'] && $prodId) {
            $c = $pdo->prepare('SELECT custo_unitario, preco_venda FROM orc_produtos WHERE id = ?'); $c->execute([$prodId]);
            $cat = $c->fetch(PDO::FETCH_ASSOC);
            $custo = $cat ? (float)$cat['custo_unitario'] : 0;
            if ($cat && $venda < $cat['preco_venda'] * 0.7) $venda = (float)$cat['preco_venda'];
        }
        if (!$u['admin'] && $servId) {
            $c = $pdo->prepare('SELECT custo_interno FROM orc_servicos WHERE id = ?'); $c->execute([$servId]);
            $cat = $c->fetch(PDO::FETCH_ASSOC);
            $custo = $cat ? (float)$cat['custo_interno'] : 0;
        }
        if ($u['admin'] && isset($input['custo_unitario'])) $custo = max(0, (float)$input['custo_unitario']);
        if (!$desc && $prodId) { $dn = $pdo->prepare('SELECT nome FROM orc_produtos WHERE id=?'); $dn->execute([$prodId]); $desc = $dn->fetchColumn() ?: ''; }
        if (!$desc && $servId) { $dn = $pdo->prepare('SELECT nome FROM orc_servicos WHERE id=?'); $dn->execute([$servId]); $desc = $dn->fetchColumn() ?: ''; }
        if (!$desc) json_out(['error' => 'Descrição obrigatória'], 422);
        $pdo->prepare('INSERT INTO orc_itens (orcamento_id,tipo,produto_id,servico_id,descricao,quantidade,custo_unitario,valor_unitario,desconto_item_pct) VALUES (?,?,?,?,?,?,?,?,?)')
            ->execute([$orcId,$tipo,$prodId,$servId,$desc,$qty,$custo,$venda,$dPct]);
        orc_log($orcId, $u['id'], $u['nome'], 'item_adicionado', $desc, $pdo);
        $totais = orc_calcular_totais($orcId, $pdo);
        json_out(['ok' => true, 'totais' => $totais]);
    }

    $itens = $input['itens'] ?? [];

    $pdo->beginTransaction();
    try {
        $pdo->prepare('DELETE FROM orc_itens WHERE orcamento_id = ?')->execute([$orcId]);
        foreach ($itens as $it) {
            $tipo   = in_array($it['tipo'] ?? '', ['produto','servico','despesa','personalizado'], true) ? $it['tipo'] : 'personalizado';
            $prodId = ($tipo === 'produto')  ? ((int)($it['produto_id'] ?? 0) ?: null) : null;
            $servId = ($tipo === 'servico')  ? ((int)($it['servico_id'] ?? 0) ?: null) : null;
            $desc   = trim($it['descricao']    ?? '');
            $qty    = max(0.001, (float)($it['quantidade']   ?? 1));
            $venda  = max(0, (float)($it['valor_unitario']   ?? 0));
            $custo  = max(0, (float)($it['custo_unitario']   ?? 0));
            $dPct   = min(100, max(0, (float)($it['desconto_item_pct'] ?? 0)));

            // Se vendedor, não pode definir custo — lê do catálogo
            if (!$u['admin'] && $prodId) {
                $c = $pdo->prepare('SELECT custo_unitario, preco_venda FROM orc_produtos WHERE id = ?');
                $c->execute([$prodId]);
                $cat = $c->fetch(PDO::FETCH_ASSOC);
                $custo = $cat ? (float)$cat['custo_unitario'] : 0;
                // Vendedor não pode vender abaixo da margem mínima
                if ($cat && $venda < $cat['preco_venda'] * 0.7) $venda = (float)$cat['preco_venda'];
            }
            if (!$u['admin'] && $servId) {
                $c = $pdo->prepare('SELECT custo_interno FROM orc_servicos WHERE id = ?');
                $c->execute([$servId]);
                $cat = $c->fetch(PDO::FETCH_ASSOC);
                $custo = $cat ? (float)$cat['custo_interno'] : 0;
            }
            if (!$desc && $prodId) {
                $dn = $pdo->prepare('SELECT nome FROM orc_produtos WHERE id = ?'); $dn->execute([$prodId]); $desc = $dn->fetchColumn() ?: '';
            }
            if (!$desc && $servId) {
                $dn = $pdo->prepare('SELECT nome FROM orc_servicos WHERE id = ?'); $dn->execute([$servId]); $desc = $dn->fetchColumn() ?: '';
            }

            $pdo->prepare('INSERT INTO orc_itens (orcamento_id,tipo,produto_id,servico_id,descricao,quantidade,custo_unitario,valor_unitario,desconto_item_pct) VALUES (?,?,?,?,?,?,?,?,?)')
                ->execute([$orcId,$tipo,$prodId,$servId,$desc,$qty,$custo,$venda,$dPct]);
        }
        orc_log($orcId, $u['id'], $u['nome'], 'itens_atualizados', count($itens) . ' item(ns) salvos', $pdo);
        $pdo->commit();
    } catch (\Throwable $e) {
        $pdo->rollBack();
        error_log('[orc_itens_salvar] ' . $e->getMessage());
        json_out(['error' => 'Erro interno ao salvar itens.'], 500);
    }
    $totais = orc_calcular_totais($orcId, $pdo);
    json_out(['ok' => true, 'totais' => $totais]);
}

if ($action === 'orc_orcamento_enviar') {
    $u = require_vendedor();
    $id = (int)($input['id'] ?? 0);
    if (!$id) json_out(['error' => 'ID inválido'], 422);

    $check = $pdo->prepare('SELECT vendedor_id, status, numero, cliente_nome, cliente_contato FROM orc_orcamentos WHERE id = ?');
    $check->execute([$id]);
    $orc = $check->fetch(PDO::FETCH_ASSOC);
    if (!$orc) json_out(['error' => 'Orçamento não encontrado'], 404);
    if (!$u['admin'] && (int)$orc['vendedor_id'] !== $u['id']) json_out(['error' => 'Acesso negado'], 403);
    if ($orc['status'] !== 'rascunho') json_out(['error' => 'Apenas rascunhos podem ser enviados'], 422);

    // Verifica se tem itens
    $qtItens = $pdo->prepare('SELECT COUNT(*) FROM orc_itens WHERE orcamento_id = ?');
    $qtItens->execute([$id]);
    if (!(int)$qtItens->fetchColumn()) json_out(['error' => 'Adicione pelo menos um item antes de enviar'], 422);

    $token = bin2hex(random_bytes(32));
    $pdo->prepare("UPDATE orc_orcamentos SET status='enviado', token_aprovacao=?, atualizado_em=NOW() WHERE id=?")->execute([$token, $id]);
    orc_log($id, $u['id'], $u['nome'], 'enviado', 'Orçamento enviado ao cliente', $pdo);

    $link = APP_URL . '/aquaiot-v2/orcamento.php?t=' . $token;

    // O2 — E-mail automático ao cliente se o contato for um e-mail válido
    $contato = trim($orc['cliente_contato'] ?? '');
    if (filter_var($contato, FILTER_VALIDATE_EMAIL)) {
        $html = '<!DOCTYPE html><html><body style="font-family:Inter,sans-serif;background:#07111d;color:#d0e4f7;margin:0;padding:2rem">'
            . '<div style="max-width:560px;margin:0 auto;background:#0b1927;border:1px solid #1a3a5c;border-radius:12px;padding:2rem">'
            . '<div style="font-size:1.4rem;font-weight:800;margin-bottom:.5rem"><span style="color:#00b4ff">Aqua</span>IOT</div>'
            . '<h2 style="font-size:1rem;font-weight:700;margin-bottom:1rem">Você recebeu uma proposta comercial</h2>'
            . '<p style="font-size:.9rem;color:#6b8fad;margin-bottom:1rem">Olá, <strong style="color:#d0e4f7">' . htmlspecialchars($orc['cliente_nome']) . '</strong>.<br>'
            . 'Uma proposta <strong style="color:#d0e4f7">' . htmlspecialchars($orc['numero']) . '</strong> foi preparada para você.</p>'
            . '<a href="' . $link . '" style="display:inline-block;background:linear-gradient(135deg,#005fa3,#00b4ff);color:#fff;text-decoration:none;padding:.75rem 1.5rem;border-radius:8px;font-weight:700;font-size:.9rem;margin-bottom:1.2rem">Ver Proposta e Assinar</a>'
            . '<p style="font-size:.75rem;color:#3d5f7a;margin-top:1rem">Este link é exclusivo para você. Não compartilhe com terceiros.</p>'
            . '</div></body></html>';
        sendMail($contato, 'Proposta ' . $orc['numero'] . ' — AquaIOT', $html);
    }

    json_out(['ok' => true, 'token' => $token, 'link' => $link, 'email_enviado' => filter_var($contato, FILTER_VALIDATE_EMAIL) !== false]);
}

if ($action === 'orc_orcamento_status') {
    $u = require_orc_admin();
    $id     = (int)($input['id'] ?? 0);
    $status = $input['status'] ?? '';
    $obs    = trim($input['obs'] ?? '');
    if (!$id || !in_array($status, ['aprovado','reprovado','cancelado'], true)) json_out(['error' => 'Dados inválidos'], 422);

    $orc = $pdo->prepare('SELECT status, vendedor_id, condominio_id, numero FROM orc_orcamentos WHERE id = ?');
    $orc->execute([$id]);
    $row = $orc->fetch(PDO::FETCH_ASSOC);
    if (!$row) json_out(['error' => 'Orçamento não encontrado'], 404);

    $extra = '';
    $extraParams = [];
    if ($status === 'aprovado') {
        $extra = ", aprovado_em=NOW(), aprovado_por=?";
        $extraParams[] = $u['id'];
    }

    $pdo->prepare("UPDATE orc_orcamentos SET status=?, atualizado_em=NOW()$extra WHERE id=?")
        ->execute(array_merge([$status], $extraParams, [$id]));
    orc_log($id, $u['id'], $u['nome'], $status, $obs ?: 'Status alterado para ' . $status, $pdo);

    // Aprovação admin: gerar comissão + fin_cobrancas
    if ($status === 'aprovado') {
        $vendedorId = (int)$row['vendedor_id'];
        if ($vendedorId) orc_gerar_comissoes($id, $vendedorId, $pdo);

        if ($row['condominio_id']) {
            $tot  = orc_calcular_totais($id, $pdo);
            $venc = date('Y-m-d', strtotime('+30 days'));
            $pdo->prepare("INSERT INTO fin_cobrancas (condominio_id,competencia,valor,vencimento,status,observacao) VALUES (?,?,?,?,'pendente',?)")
                ->execute([$row['condominio_id'], date('Y-m'), $tot['total'] ?? 0, $venc, 'Orçamento ' . $row['numero']]);
        }
    }

    // Cancelamento: cancela comissões pendentes
    if ($status === 'cancelado') {
        $pdo->prepare("UPDATE orc_comissoes SET status='cancelada' WHERE orcamento_id = ? AND status='pendente'")->execute([$id]);
    }

    // O3 — Push ao vendedor sobre mudança de status
    if (!empty($row['vendedor_id'])) {
        $emoji  = $status === 'aprovado' ? '✅' : ($status === 'reprovado' ? '❌' : '🚫');
        $label  = $status === 'aprovado' ? 'Aprovado' : ($status === 'reprovado' ? 'Reprovado' : 'Cancelado');
        require_once dirname(__DIR__, 2) . '/lib/PushNotification.php';
        PushNotification::enviarParaCliente(
            (int)$row['vendedor_id'],
            $emoji . ' Orçamento ' . $label,
            'O orçamento ' . $row['numero'] . ' foi ' . strtolower($label) . ' pelo administrador.',
            '/aquaiot-v2/vendedor.php',
            $status === 'aprovado'
        );
    }

    json_out(['ok' => true]);
}

if ($action === 'orc_orcamento_excluir') {
    $u = require_vendedor();
    $id = (int)($input['id'] ?? 0);
    if (!$id) json_out(['error' => 'ID inválido'], 422);

    $check = $pdo->prepare('SELECT vendedor_id, status FROM orc_orcamentos WHERE id = ?');
    $check->execute([$id]);
    $orc = $check->fetch(PDO::FETCH_ASSOC);
    if (!$orc) json_out(['error' => 'Não encontrado'], 404);
    if (!$u['admin'] && (int)$orc['vendedor_id'] !== $u['id']) json_out(['error' => 'Acesso negado'], 403);
    if (!$u['admin'] && $orc['status'] !== 'rascunho') json_out(['error' => 'Apenas rascunhos podem ser excluídos'], 422);

    $pdo->prepare('DELETE FROM orc_orcamentos WHERE id = ?')->execute([$id]);
    json_out(['ok' => true]);
}

// ── O6: Converter lead em condomínio ─────────────────────────────────────────
if ($action === 'orc_converter_lead') {
    $u  = require_orc_admin();
    $id = (int)($input['id'] ?? 0);
    if (!$id) json_out(['error' => 'ID inválido'], 422);

    $nome  = trim($input['nome'] ?? '');
    $tipo  = in_array($input['tipo'] ?? '', ['residencial','comercial','misto','industrial']) ? $input['tipo'] : 'residencial';
    if (!$nome) json_out(['error' => 'Nome do condomínio é obrigatório'], 400);

    $orc = $pdo->prepare('SELECT id, numero, status, condominio_id, cliente_nome, mensalidade_proposta FROM orc_orcamentos WHERE id = ?');
    $orc->execute([$id]);
    $row = $orc->fetch(PDO::FETCH_ASSOC);
    if (!$row) json_out(['error' => 'Orçamento não encontrado'], 404);
    if ($row['status'] !== 'aprovado') json_out(['error' => 'Apenas orçamentos aprovados podem gerar um condomínio'], 422);
    if ($row['condominio_id']) json_out(['error' => 'Este orçamento já está vinculado a um condomínio'], 409);

    // Usa mensalidade_proposta se definida, senão cai no total do orçamento
    if ($row['mensalidade_proposta'] !== null && $row['mensalidade_proposta'] > 0) {
        $mensalidade = (float)$row['mensalidade_proposta'];
    } else {
        $tot         = orc_calcular_totais($id, $pdo);
        $mensalidade = $tot['total'] ?? 0;
    }

    // Menor plano disponível como padrão
    $planoId = $pdo->query("SELECT id FROM aq_planos ORDER BY ordem ASC, id ASC LIMIT 1")->fetchColumn() ?: null;

    $pdo->prepare(
        'INSERT INTO aq_condominios (nome, tipo, mensalidade, plano_id, data_instalacao) VALUES (?,?,?,?,CURDATE())'
    )->execute([$nome, $tipo, $mensalidade, $planoId]);
    $condId = (int)$pdo->lastInsertId();

    $pdo->prepare('UPDATE orc_orcamentos SET condominio_id = ? WHERE id = ?')->execute([$condId, $id]);
    orc_log($id, $u['id'], $u['nome'], 'condominio_criado', 'Condomínio "' . $nome . '" criado a partir deste orçamento (id=' . $condId . ')', $pdo);

    audit_log($u, 'orc_converter_lead', 'condominio', (string)$condId, $nome);
    json_out(['ok' => true, 'condominio_id' => $condId, 'nome' => $nome]);
}

// ══════════════════════════════════════════════════════════════════════════════
// APROVAÇÃO PÚBLICA (sem sessão — autenticação via token)
// ══════════════════════════════════════════════════════════════════════════════

if ($action === 'orc_aprovacao_get') {
    $token = trim($input['token'] ?? '');
    if (strlen($token) !== 64) json_out(['error' => 'Token inválido'], 400);

    $orc = $pdo->prepare('SELECT id, numero, cliente_nome, cliente_contato, status, validade, dias_execucao,
                                  dias_disponibilidade_equipamentos,
                                  despesa_deslocamento, desconto_pct, desconto_valor, obs_cliente,
                                  condicao_pagamento, aprovado_em, nome_assinante
                          FROM orc_orcamentos WHERE token_aprovacao = ? LIMIT 1');
    $orc->execute([$token]);
    $row = $orc->fetch(PDO::FETCH_ASSOC);

    if (!$row) json_out(['error' => 'Orçamento não encontrado'], 404);

    $estado = 'disponivel';
    if ($row['status'] === 'aprovado')   $estado = 'ja_aprovado';
    if ($row['status'] === 'cancelado')  $estado = 'cancelado';
    if ($row['status'] === 'reprovado')  $estado = 'reprovado';
    if ($row['status'] === 'expirado')   $estado = 'expirado';
    if ($row['validade'] && $row['validade'] < date('Y-m-d') && $row['status'] === 'enviado') $estado = 'expirado';

    // Itens visíveis ao cliente (sem custo)
    $itSt = $pdo->prepare('SELECT tipo, descricao, quantidade, valor_unitario, desconto_item_pct FROM orc_itens WHERE orcamento_id = ?');
    $itSt->execute([$row['id']]);
    $row['itens'] = $itSt->fetchAll(PDO::FETCH_ASSOC);
    $row['totais'] = ['total' => orc_calcular_totais($row['id'], $pdo)['total'] ?? 0];
    $row['estado'] = $estado;

    json_out(['orcamento' => $row]);
}

if ($action === 'orc_aprovacao_confirmar') {
    $token   = trim($input['token'] ?? '');
    $nome    = trim($input['nome_assinante'] ?? '');
    $aceite  = (bool)($input['aceite'] ?? false);
    $ip      = get_real_ip();

    if (strlen($token) !== 64)  json_out(['error' => 'Token inválido'], 400);
    if (!$nome)                  json_out(['error' => 'Informe seu nome completo'], 422);
    if (!$aceite)                json_out(['error' => 'É necessário aceitar os termos'], 422);

    $orc = $pdo->prepare('SELECT id, numero, status, validade, vendedor_id, condominio_id FROM orc_orcamentos WHERE token_aprovacao = ? LIMIT 1');
    $orc->execute([$token]);
    $row = $orc->fetch(PDO::FETCH_ASSOC);

    if (!$row)                          json_out(['error' => 'Orçamento não encontrado'], 404);
    if ($row['status'] === 'aprovado')  json_out(['error' => 'Este orçamento já foi aprovado'], 409);
    if ($row['status'] !== 'enviado')   json_out(['error' => 'Orçamento não está disponível para aprovação'], 422);
    if ($row['validade'] && $row['validade'] < date('Y-m-d')) json_out(['error' => 'Orçamento expirado. Entre em contato.'], 422);

    $id = (int)$row['id'];

    $pdo->prepare("UPDATE orc_orcamentos SET status='aprovado', aprovado_em=NOW(), aprovado_por=NULL, ip_aprovacao=?, nome_assinante=?, atualizado_em=NOW() WHERE id=?")
        ->execute([$ip, $nome, $id]);

    orc_log($id, null, $nome, 'aprovado_cliente', "Aprovado online por \"$nome\" (IP: $ip)", $pdo);

    // Gerar comissão
    $vendedorId = (int)$row['vendedor_id'];
    if ($vendedorId) orc_gerar_comissoes($id, $vendedorId, $pdo);

    // Integração fin_cobrancas
    if ($row['condominio_id']) {
        $tot  = orc_calcular_totais($id, $pdo);
        $venc = date('Y-m-d', strtotime('+30 days'));
        $pdo->prepare("INSERT INTO fin_cobrancas (condominio_id,competencia,valor,vencimento,status,observacao) VALUES (?,?,?,?,'pendente',?)")
            ->execute([$row['condominio_id'], date('Y-m'), $tot['total'] ?? 0, $venc, 'Orçamento ' . $row['numero']]);
    }

    // O3 — Push ao vendedor e aos admins
    require_once dirname(__DIR__, 2) . '/lib/PushNotification.php';
    $msg = 'O orçamento ' . $row['numero'] . ' foi aprovado por ' . $nome . '.';
    if ($vendedorId) {
        PushNotification::enviarParaCliente($vendedorId, '✅ Proposta Aprovada!', $msg, '/aquaiot-v2/vendedor.php', true);
    }
    // Notifica admins
    $admins = $pdo->query("SELECT id FROM aq_clientes WHERE admin=1 AND ativo=1")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($admins as $adminId) {
        if ((int)$adminId !== $vendedorId) {
            PushNotification::enviarParaCliente((int)$adminId, '✅ Orçamento Assinado', $msg, '/aquaiot-v2/admin.php', true);
        }
    }

    json_out(['ok' => true, 'numero' => $row['numero']]);
}

// ══════════════════════════════════════════════════════════════════════════════
// COMISSÕES
// ══════════════════════════════════════════════════════════════════════════════

if ($action === 'orc_comissoes_listar') {
    $u = require_vendedor();
    $params = [];
    $where  = [];
    if (!$u['admin']) {
        $where[]  = 'c.vendedor_id = ?';
        $params[] = $u['id'];
    } else {
        if (!empty($input['vendedor_id'])) { $where[] = 'c.vendedor_id = ?'; $params[] = (int)$input['vendedor_id']; }
        if (!empty($input['status']))      { $where[] = 'c.status = ?';      $params[] = $input['status']; }
    }
    if (!empty($input['mes'])) { $where[] = "DATE_FORMAT(c.criado_em,'%Y-%m') = ?"; $params[] = $input['mes']; }

    $sql = "SELECT c.id, c.orcamento_id, o.numero AS orc_numero, c.tipo, c.valor, c.status, c.paga_em, c.criado_em,
                   v.nome AS vendedor_nome, k.nome AS kit_nome, c.obs
            FROM orc_comissoes c
            JOIN orc_orcamentos o ON o.id = c.orcamento_id
            JOIN aq_clientes    v ON v.id = c.vendedor_id
            LEFT JOIN orc_kits  k ON k.id = c.kit_id
            " . ($where ? 'WHERE ' . implode(' AND ', $where) : '') . "
            ORDER BY c.criado_em DESC LIMIT 500";
    $st = $pdo->prepare($sql);
    $st->execute($params);
    json_out(['comissoes' => $st->fetchAll(PDO::FETCH_ASSOC)]);
}

if ($action === 'orc_comissao_pagar') {
    require_orc_admin();
    $id     = (int)($input['id'] ?? 0);
    $pagoEm = $input['pago_em'] ?? date('Y-m-d');
    $obs    = trim($input['obs'] ?? '');
    if (!$id || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $pagoEm)) json_out(['error' => 'Dados inválidos'], 422);
    $pdo->prepare("UPDATE orc_comissoes SET status='paga', pago_em=?, obs=? WHERE id=?")->execute([$pagoEm,$obs?:null,$id]);
    json_out(['ok' => true]);
}

// ══════════════════════════════════════════════════════════════════════════════
// METAS
// ══════════════════════════════════════════════════════════════════════════════

if ($action === 'orc_metas_listar') {
    require_orc_admin();
    $mes = $input['mes'] ?? date('Y-m');
    $st  = $pdo->prepare("SELECT m.*, v.nome AS vendedor_nome FROM orc_metas_vendedor m LEFT JOIN aq_clientes v ON v.id = m.vendedor_id WHERE m.mes_referencia = ? ORDER BY m.vendedor_id ASC");
    $st->execute([$mes]);
    json_out(['metas' => $st->fetchAll(PDO::FETCH_ASSOC)]);
}

if ($action === 'orc_meta_salvar') {
    require_orc_admin();
    $id         = (int)($input['id'] ?? 0);
    $vendedorId = isset($input['vendedor_id']) && $input['vendedor_id'] !== '' ? (int)$input['vendedor_id'] : null;
    $mes        = trim($input['mes_referencia'] ?? date('Y-m'));
    $metaQtd    = max(1, (int)($input['meta_qtd']   ?? 1));
    $bonus      = max(0, (float)($input['bonus_valor'] ?? 0));
    if (!preg_match('/^\d{4}-\d{2}$/', $mes)) json_out(['error' => 'Mês inválido'], 422);

    if ($id) {
        $pdo->prepare('UPDATE orc_metas_vendedor SET vendedor_id=?,mes_referencia=?,meta_qtd=?,bonus_valor=? WHERE id=?')
            ->execute([$vendedorId,$mes,$metaQtd,$bonus,$id]);
    } else {
        $pdo->prepare('INSERT INTO orc_metas_vendedor (vendedor_id,mes_referencia,meta_qtd,bonus_valor) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE meta_qtd=VALUES(meta_qtd),bonus_valor=VALUES(bonus_valor)')
            ->execute([$vendedorId,$mes,$metaQtd,$bonus]);
        $id = (int)$pdo->lastInsertId();
    }
    json_out(['ok' => true, 'id' => $id]);
}

if ($action === 'orc_meta_excluir') {
    require_orc_admin();
    $id = (int)($input['id'] ?? 0);
    if (!$id) json_out(['error' => 'ID inválido'], 422);
    $pdo->prepare('DELETE FROM orc_metas_vendedor WHERE id = ?')->execute([$id]);
    json_out(['ok' => true]);
}

// ══════════════════════════════════════════════════════════════════════════════
// DASHBOARD
// ══════════════════════════════════════════════════════════════════════════════

if ($action === 'orc_dashboard') {
    $u   = require_vendedor();
    $mes = !empty($input['mes']) && preg_match('/^\d{4}-\d{2}$/', $input['mes']) ? $input['mes'] : date('Y-m');

    if ($u['admin']) {
        $totais = $pdo->prepare("SELECT
            COUNT(*) AS total_orcamentos,
            SUM(CASE WHEN status='rascunho'  THEN 1 ELSE 0 END) AS rascunhos,
            SUM(CASE WHEN status='enviado'   THEN 1 ELSE 0 END) AS enviados,
            SUM(CASE WHEN status='aprovado'  THEN 1 ELSE 0 END) AS aprovados,
            SUM(CASE WHEN status='reprovado' THEN 1 ELSE 0 END) AS reprovados,
            SUM(CASE WHEN status='expirado'  THEN 1 ELSE 0 END) AS expirados
            FROM orc_orcamentos WHERE DATE_FORMAT(criado_em,'%Y-%m') = ?");
        $totais->execute([$mes]);
        $kpi = $totais->fetch(PDO::FETCH_ASSOC);

        $receita = $pdo->prepare("SELECT COALESCE(SUM(oi.quantidade * oi.valor_unitario * (1 - oi.desconto_item_pct/100)),0)
            FROM orc_itens oi JOIN orc_orcamentos o ON o.id = oi.orcamento_id
            WHERE o.status = 'aprovado' AND DATE_FORMAT(o.aprovado_em,'%Y-%m') = ?");
        $receita->execute([$mes]);
        $receitaVal = (float)$receita->fetchColumn();

        $comissoesPend = $pdo->prepare("SELECT COALESCE(SUM(valor),0) FROM orc_comissoes WHERE status='pendente' AND DATE_FORMAT(criado_em,'%Y-%m') = ?");
        $comissoesPend->execute([$mes]);

        $stVend = $pdo->prepare("SELECT v.nome,
            SUM(CASE WHEN o.status='enviado'  THEN 1 ELSE 0 END) AS enviados,
            SUM(CASE WHEN o.status='aprovado' THEN 1 ELSE 0 END) AS aprovados,
            COALESCE(SUM(CASE WHEN o.status='aprovado' THEN (
                SELECT COALESCE(SUM(oi2.quantidade*oi2.valor_unitario*(1-oi2.desconto_item_pct/100)),0)
                FROM orc_itens oi2 WHERE oi2.orcamento_id=o.id) ELSE 0 END),0) AS receita,
            COALESCE((SELECT SUM(c2.valor) FROM orc_comissoes c2 WHERE c2.vendedor_id=o.vendedor_id AND DATE_FORMAT(c2.criado_em,'%Y-%m')=?),0) AS comissoes
            FROM orc_orcamentos o JOIN aq_clientes v ON v.id = o.vendedor_id
            WHERE o.vendedor_id IS NOT NULL AND DATE_FORMAT(o.criado_em,'%Y-%m') = ?
            GROUP BY o.vendedor_id ORDER BY aprovados DESC, receita DESC LIMIT 10");
        $stVend->execute([$mes, $mes]);

        $stKits = $pdo->prepare(
            "SELECT k.nome,
                COUNT(DISTINCT o.id) AS qtd_aprovados,
                COALESCE(SUM(oi.quantidade * oi.valor_unitario * (1 - oi.desconto_item_pct/100)), 0) AS receita
             FROM orc_orcamentos o
             JOIN orc_kits k ON k.id = o.kit_id
             JOIN orc_itens oi ON oi.orcamento_id = o.id
             WHERE o.status = 'aprovado' AND DATE_FORMAT(o.aprovado_em,'%Y-%m') = ?
             GROUP BY o.kit_id, k.nome ORDER BY receita DESC LIMIT 8"
        );
        $stKits->execute([$mes]);

        json_out(array_merge($kpi, [
            'receita_aprovada'   => $receitaVal,
            'comissoes_pendentes'=> (float)$comissoesPend->fetchColumn(),
            'margem_media'       => null,
            'por_vendedor'       => $stVend->fetchAll(PDO::FETCH_ASSOC),
            'ranking_kits'       => $stKits->fetchAll(PDO::FETCH_ASSOC),
            'mes'                => $mes,
        ]));
    } else {
        // Dashboard vendedor — apenas dados próprios
        $vid = $u['id'];
        $totais = $pdo->prepare("SELECT
            COUNT(*) AS total,
            SUM(CASE WHEN status='enviado'   THEN 1 ELSE 0 END) AS enviados,
            SUM(CASE WHEN status='aprovado'  THEN 1 ELSE 0 END) AS aprovados,
            SUM(CASE WHEN status='reprovado' THEN 1 ELSE 0 END) AS reprovados,
            SUM(CASE WHEN status='expirado'  THEN 1 ELSE 0 END) AS expirados
            FROM orc_orcamentos WHERE vendedor_id = ? AND DATE_FORMAT(criado_em,'%Y-%m') = ?");
        $totais->execute([$vid, $mes]);
        $kpi = $totais->fetch(PDO::FETCH_ASSOC);

        $stRec = $pdo->prepare("SELECT COALESCE(SUM(oi.quantidade*oi.valor_unitario*(1-oi.desconto_item_pct/100)),0)
            FROM orc_itens oi JOIN orc_orcamentos o ON o.id=oi.orcamento_id
            WHERE o.status='aprovado' AND o.vendedor_id=? AND DATE_FORMAT(o.aprovado_em,'%Y-%m')=?");
        $stRec->execute([$vid, $mes]);

        $stCom = $pdo->prepare("SELECT COALESCE(SUM(valor),0) AS pendente FROM orc_comissoes WHERE vendedor_id=? AND status IN ('pendente','aprovada')");
        $stCom->execute([$vid]);
        $comPend = (float)$stCom->fetchColumn();

        $metaSt = $pdo->prepare("SELECT m.meta_qtd, m.bonus_valor, m.atingida,
            (SELECT COUNT(*) FROM orc_orcamentos WHERE vendedor_id=? AND status='aprovado' AND DATE_FORMAT(aprovado_em,'%Y-%m')=?) AS aprovados_vendedor
            FROM orc_metas_vendedor m
            WHERE m.mes_referencia = ? AND (m.vendedor_id = ? OR m.vendedor_id IS NULL)
            ORDER BY m.vendedor_id DESC LIMIT 1");
        $metaSt->execute([$vid, $mes, $mes, $vid]);
        $metaRow = $metaSt->fetch(PDO::FETCH_ASSOC);

        json_out(array_merge($kpi, [
            'receita_aprovada'    => (float)$stRec->fetchColumn(),
            'comissoes_pendentes' => $comPend,
            'meta_mes'            => $metaRow ?: null,
            'por_vendedor'        => [],
            'mes'                 => $mes,
        ]));
    }
}

// ── Listar clientes/condomínios para o select do form ─────────────────────────
if ($action === 'orc_condominios_listar') {
    require_vendedor();
    $rows = $pdo->query("SELECT id, nome FROM aq_condominios ORDER BY nome ASC")->fetchAll(PDO::FETCH_ASSOC);
    json_out(['condominios' => $rows]);
}

// ── Listar vendedores (para admin) ────────────────────────────────────────────
if ($action === 'orc_vendedores_listar') {
    require_orc_admin();
    $st = $pdo->query("SELECT id, nome, email FROM aq_clientes WHERE vendedor = 1 AND ativo = 1 ORDER BY nome ASC");
    json_out(['vendedores' => $st->fetchAll(PDO::FETCH_ASSOC)]);
}

// ── O7: Exportar CSV ──────────────────────────────────────────────────────────
if ($action === 'orc_export_csv') {
    $u    = require_orc_admin();
    $tipo = $input['tipo'] ?? 'orcamentos'; // 'orcamentos' | 'comissoes'
    $mes  = !empty($input['mes']) && preg_match('/^\d{4}-\d{2}$/', $input['mes']) ? $input['mes'] : null;

    // Encerra o json_out padrão — responde como CSV
    ob_end_clean();
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="aquaiot-' . $tipo . '-' . ($mes ?: date('Y-m')) . '.csv"');
    echo "\xEF\xBB\xBF"; // BOM UTF-8 para Excel

    $out = fopen('php://output', 'w');

    if ($tipo === 'orcamentos') {
        fputcsv($out, ['Número','Cliente','Vendedor','Status','Total (R$)','Validade','Criado em','Aprovado em','Assinante'], ';');
        $where = $mes ? "WHERE DATE_FORMAT(o.criado_em,'%Y-%m') = '$mes'" : '';
        $rows = $pdo->query("SELECT o.numero, o.cliente_nome, v.nome AS vendedor_nome, o.status,
                                    o.validade, o.criado_em, o.aprovado_em, o.nome_assinante,
                                    o.id
                             FROM orc_orcamentos o LEFT JOIN aq_clientes v ON v.id=o.vendedor_id
                             $where ORDER BY o.criado_em DESC")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $r) {
            $tot = orc_calcular_totais((int)$r['id'], $pdo);
            fputcsv($out, [
                $r['numero'], $r['cliente_nome'], $r['vendedor_nome'] ?? '',
                $r['status'], number_format($tot['total'] ?? 0, 2, ',', '.'),
                $r['validade'] ?? '', $r['criado_em'], $r['aprovado_em'] ?? '', $r['nome_assinante'] ?? '',
            ], ';');
        }
    } else {
        fputcsv($out, ['Vendedor','Orçamento','Tipo','Valor (R$)','Status','Criado em','Pago em'], ';');
        $where = $mes ? "AND DATE_FORMAT(c.criado_em,'%Y-%m') = '$mes'" : '';
        $rows = $pdo->query("SELECT v.nome AS vendedor_nome, o.numero, c.tipo, c.valor, c.status, c.criado_em, c.pago_em
                             FROM orc_comissoes c
                             JOIN orc_orcamentos o ON o.id=c.orcamento_id
                             JOIN aq_clientes v ON v.id=c.vendedor_id
                             WHERE 1=1 $where ORDER BY c.criado_em DESC")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $r) {
            fputcsv($out, [
                $r['vendedor_nome'], $r['numero'],
                $r['tipo'] === 'kit' ? 'Kit' : 'Bônus Meta',
                number_format($r['valor'], 2, ',', '.'),
                $r['status'], $r['criado_em'], $r['pago_em'] ?? '',
            ], ';');
        }
    }

    fclose($out);
    exit;
}

// ── CONDIÇÕES DE PAGAMENTO PREDEFINIDAS ──────────────────────────────────────
if ($action === 'orc_condicoes_pag_get') {
    require_vendedor(); // qualquer usuário autenticado pode listar
    $row = $pdo->query("SELECT token FROM aq_config WHERE chave = 'orc_condicoes_pagamento' LIMIT 1")->fetch();
    $lista = $row ? (json_decode($row['token'], true) ?? []) : [];
    json_out(['condicoes' => $lista]);
}

if ($action === 'orc_condicoes_pag_save') {
    require_admin();
    $lista = $input['condicoes'] ?? [];
    if (!is_array($lista)) json_out(['error' => 'Formato inválido'], 422);
    $lista = array_values(array_filter(array_map('trim', $lista)));
    $pdo->prepare("INSERT INTO aq_config (chave, token, expira_em) VALUES ('orc_condicoes_pagamento',?,'2099-12-31 23:59:59') ON DUPLICATE KEY UPDATE token=VALUES(token)")
        ->execute([json_encode($lista, JSON_UNESCAPED_UNICODE)]);
    json_out(['ok' => true]);
}
