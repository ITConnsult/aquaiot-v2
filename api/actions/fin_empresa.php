<?php

declare(strict_types=1);

/**
 * AquaIOT — Financeiro da empresa: outras receitas, recorrentes, caixa e resumo do mês.
 * Acesso: administradores com painel completo.
 */

require_once dirname(__DIR__, 2) . '/lib/Financeiro/FinEmpresa.php';

require_admin_painel_full();
$pdo  = db();
$user = session_cliente();
FinEmpresa::schema($pdo);

$texto = static fn (string $k, int $max): string => mb_substr(trim((string) ($input[$k] ?? '')), 0, $max);
$valor = static function (string $k) use ($input): ?float {
    $v = $input[$k] ?? null;
    if ($v === null || $v === '') {
        return null;
    }

    return round((float) str_replace(',', '.', (string) $v), 2);
};

// ── Metadados (categorias e alíquota) ─────────────────────────────────────────
if ($action === 'fe_meta') {
    json_out([
        'categorias_custo'   => FinEmpresa::CATEGORIAS_CUSTO,
        'categorias_receita' => FinEmpresa::CATEGORIAS_RECEITA,
        'categorias_caixa'   => FinEmpresa::CATEGORIAS_CAIXA,
        'caixa_sentido'      => FinEmpresa::CAIXA_SENTIDO,
        'aliquota'           => FinEmpresa::aliquota($pdo),
    ]);
}

if ($action === 'fe_aliquota_salvar') {
    require_not_demo();
    $a = $valor('aliquota');
    if ($a === null || $a < 0 || $a > 40) {
        json_out(['error' => 'Informe uma alíquota entre 0 e 40%.'], 422);
    }
    $pdo->prepare("INSERT INTO fin_config (chave, valor) VALUES ('aliquota_simples', ?) ON DUPLICATE KEY UPDATE valor = VALUES(valor)")
        ->execute([(string) $a]);
    audit_log($user, 'fin_aliquota_alterada', 'fin_config', 'aliquota_simples', '', ['aliquota' => $a]);
    json_out(['ok' => true, 'aliquota' => $a]);
}

// ── Outras receitas ───────────────────────────────────────────────────────────
if ($action === 'fe_receitas_listar') {
    $periodo = (string) ($input['periodo'] ?? date('Y-m'));
    if (! FinEmpresa::competenciaValida($periodo)) {
        json_out(['error' => 'Período inválido'], 422);
    }
    $st = $pdo->prepare("SELECT r.*, c.nome AS condominio_nome
        FROM fin_receitas r LEFT JOIN aq_condominios c ON c.id = r.condominio_id
        WHERE DATE_FORMAT(r.data, '%Y-%m') = ? ORDER BY r.data, r.id");
    $st->execute([$periodo]);
    json_out(['receitas' => $st->fetchAll(PDO::FETCH_ASSOC), 'periodo' => $periodo]);
}

if ($action === 'fe_receita_salvar') {
    require_not_demo();
    $id = (int) ($input['id'] ?? 0);
    $data = (string) ($input['data'] ?? '');
    $categoria = (string) ($input['categoria'] ?? 'outros');
    $descricao = $texto('descricao', 300);
    $v = $valor('valor');
    $status = (string) ($input['status'] ?? 'pendente');
    $recebidoEm = (string) ($input['recebido_em'] ?? '');
    $condId = (int) ($input['condominio_id'] ?? 0) ?: null;

    if (! FinEmpresa::dataValida($data) || $descricao === '' || $v === null || $v <= 0) {
        json_out(['error' => 'Campos obrigatórios: data, descrição e valor.'], 422);
    }
    if (! isset(FinEmpresa::CATEGORIAS_RECEITA[$categoria])) {
        $categoria = 'outros';
    }
    if (! in_array($status, ['pendente', 'recebido', 'cancelado'], true)) {
        $status = 'pendente';
    }
    if ($status === 'recebido') {
        if (! FinEmpresa::dataValida($recebidoEm)) {
            $recebidoEm = date('Y-m-d');
        }
    } else {
        $recebidoEm = '';
    }
    $campos = [
        $data, $categoria, $texto('cliente', 150) ?: null, $condId, $descricao, $v, $status,
        $recebidoEm ?: null, $status === 'recebido' ? $valor('valor_recebido') : null,
        $texto('forma_pagamento', 50) ?: null, $texto('nota_fiscal', 100) ?: null, $texto('observacao', 2000) ?: null,
    ];
    if ($id > 0) {
        $st = $pdo->prepare('UPDATE fin_receitas SET data=?, categoria=?, cliente=?, condominio_id=?, descricao=?, valor=?, status=?,
            recebido_em=?, valor_recebido=?, forma_pagamento=?, nota_fiscal=?, observacao=? WHERE id=?');
        $st->execute([...$campos, $id]);
    } else {
        $pdo->prepare('INSERT INTO fin_receitas (data, categoria, cliente, condominio_id, descricao, valor, status,
            recebido_em, valor_recebido, forma_pagamento, nota_fiscal, observacao) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)')
            ->execute($campos);
        $id = (int) $pdo->lastInsertId();
    }
    audit_log($user, 'fin_receita_salva', 'receita', (string) $id, $descricao, ['valor' => $v, 'status' => $status]);
    json_out(['ok' => true, 'id' => $id]);
}

if ($action === 'fe_receita_excluir') {
    require_not_demo();
    $id = (int) ($input['id'] ?? 0);
    $st = $pdo->prepare('SELECT descricao, valor FROM fin_receitas WHERE id = ?');
    $st->execute([$id]);
    $r = $st->fetch(PDO::FETCH_ASSOC);
    if (! $r) {
        json_out(['error' => 'Receita não encontrada'], 404);
    }
    $pdo->prepare('DELETE FROM fin_receitas WHERE id = ?')->execute([$id]);
    audit_log($user, 'fin_receita_excluida', 'receita', (string) $id, (string) $r['descricao'], ['valor' => (float) $r['valor']]);
    json_out(['ok' => true]);
}

// ── Recorrentes ───────────────────────────────────────────────────────────────
if ($action === 'fe_recorrentes_listar') {
    $rows = $pdo->query('SELECT r.*, c.nome AS condominio_nome FROM fin_recorrentes r
        LEFT JOIN aq_condominios c ON c.id = r.condominio_id ORDER BY r.ativo DESC, r.tipo, r.descricao')->fetchAll(PDO::FETCH_ASSOC);
    json_out(['recorrentes' => $rows]);
}

if ($action === 'fe_recorrente_salvar') {
    require_not_demo();
    $id = (int) ($input['id'] ?? 0);
    $tipo = (string) ($input['tipo'] ?? '');
    $categoria = (string) ($input['categoria'] ?? 'outros');
    $descricao = $texto('descricao', 300);
    $v = $valor('valor');
    $dia = max(1, min(31, (int) ($input['dia'] ?? 10)));
    $inicio = (string) ($input['inicio'] ?? date('Y-m'));
    $fim = (string) ($input['fim'] ?? '');

    if (! in_array($tipo, ['custo', 'receita'], true)) {
        json_out(['error' => 'Escolha se é custo ou receita.'], 422);
    }
    if ($descricao === '' || $v === null || $v <= 0) {
        json_out(['error' => 'Campos obrigatórios: descrição e valor.'], 422);
    }
    if (! FinEmpresa::competenciaValida($inicio) || ($fim !== '' && ! FinEmpresa::competenciaValida($fim))) {
        json_out(['error' => 'Mês de início ou fim inválido.'], 422);
    }
    if ($fim !== '' && strcmp($fim, $inicio) < 0) {
        json_out(['error' => 'O mês final é anterior ao inicial.'], 422);
    }
    $cats = $tipo === 'custo' ? FinEmpresa::CATEGORIAS_CUSTO : FinEmpresa::CATEGORIAS_RECEITA;
    if (! isset($cats[$categoria])) {
        $categoria = 'outros';
    }
    $campos = [
        $tipo, $categoria, $descricao, $v, $dia, $texto('cliente', 150) ?: null, $texto('fornecedor', 200) ?: null,
        (int) ($input['condominio_id'] ?? 0) ?: null, $inicio, $fim ?: null, ! empty($input['ativo']) ? 1 : 0,
        ! array_key_exists('antecipa_fds', $input) || ! empty($input['antecipa_fds']) ? 1 : 0,
        $texto('observacao', 2000) ?: null,
        $tipo === 'custo' ? FinEmpresa::rateio($input['rateio'] ?? null, $input['condominio_id'] ?? 0) : null,
    ];
    if ($id > 0) {
        $pdo->prepare('UPDATE fin_recorrentes SET tipo=?, categoria=?, descricao=?, valor=?, dia=?, cliente=?, fornecedor=?,
            condominio_id=?, inicio=?, fim=?, ativo=?, antecipa_fds=?, observacao=?, rateio=? WHERE id=?')->execute([...$campos, $id]);
    } else {
        $pdo->prepare('INSERT INTO fin_recorrentes (tipo, categoria, descricao, valor, dia, cliente, fornecedor, condominio_id,
            inicio, fim, ativo, antecipa_fds, observacao, rateio) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)')->execute($campos);
        $id = (int) $pdo->lastInsertId();
    }
    audit_log($user, 'fin_recorrente_salvo', 'recorrente', (string) $id, $descricao, ['tipo' => $tipo, 'valor' => $v]);
    json_out(['ok' => true, 'id' => $id]);
}

if ($action === 'fe_recorrente_excluir') {
    require_not_demo();
    $id = (int) ($input['id'] ?? 0);
    $st = $pdo->prepare('SELECT descricao FROM fin_recorrentes WHERE id = ?');
    $st->execute([$id]);
    $desc = $st->fetchColumn();
    if ($desc === false) {
        json_out(['error' => 'Recorrente não encontrado'], 404);
    }
    // Os lançamentos já gerados continuam; só perdem o vínculo.
    $pdo->prepare('UPDATE fin_custos SET recorrente_id = NULL WHERE recorrente_id = ?')->execute([$id]);
    $pdo->prepare('UPDATE fin_receitas SET recorrente_id = NULL WHERE recorrente_id = ?')->execute([$id]);
    $pdo->prepare('DELETE FROM fin_recorrentes WHERE id = ?')->execute([$id]);
    audit_log($user, 'fin_recorrente_excluido', 'recorrente', (string) $id, (string) $desc);
    json_out(['ok' => true]);
}

if ($action === 'fe_recorrentes_gerar') {
    require_not_demo();
    $comp = (string) ($input['competencia'] ?? date('Y-m'));
    if (! FinEmpresa::competenciaValida($comp)) {
        json_out(['error' => 'Competência inválida'], 422);
    }
    ['criados' => $criados, 'existentes' => $existentes] = FinEmpresa::gerarRecorrentes($pdo, $comp);
    if ($criados > 0) {
        audit_log($user, 'fin_recorrentes_gerados', 'recorrente', $comp, '', ['criados' => $criados]);
    }
    json_out(['ok' => true, 'criados' => $criados, 'existentes' => $existentes, 'competencia' => $comp]);
}

// ── Caixa ─────────────────────────────────────────────────────────────────────
if ($action === 'fe_caixa_listar') {
    $periodo = (string) ($input['periodo'] ?? date('Y-m'));
    if (! FinEmpresa::competenciaValida($periodo)) {
        json_out(['error' => 'Período inválido'], 422);
    }
    $cx = FinEmpresa::caixaDoMes($pdo, $periodo);
    $anterior = $cx['anterior'];
    $movs = $cx['movimentos'];
    $entradas = 0.0;
    $saidas = 0.0;
    $saldo = $anterior;
    foreach ($movs as &$m) {
        if ($m['tipo'] === 'entrada') {
            $entradas += $m['valor'];
            $saldo += $m['valor'];
        } else {
            $saidas += $m['valor'];
            $saldo -= $m['valor'];
        }
        $m['saldo'] = round($saldo, 2);
    }
    unset($m);
    $temSaldoInicial = (bool) $pdo->query("SELECT 1 FROM fin_caixa WHERE categoria = 'saldo_inicial' LIMIT 1")->fetchColumn();
    json_out([
        'periodo'           => $periodo,
        'saldo_anterior'    => $anterior,
        'entradas'          => round($entradas, 2),
        'saidas'            => round($saidas, 2),
        'saldo_final'       => round($saldo, 2),
        'movimentos'        => $movs,
        'tem_saldo_inicial' => $temSaldoInicial,
    ]);
}

if ($action === 'fe_caixa_salvar') {
    require_not_demo();
    $id = (int) ($input['id'] ?? 0);
    $data = (string) ($input['data'] ?? '');
    $categoria = (string) ($input['categoria'] ?? 'outros');
    if (! isset(FinEmpresa::CATEGORIAS_CAIXA[$categoria])) {
        $categoria = 'outros';
    }
    $tipo = FinEmpresa::sentidoCaixa($categoria, (string) ($input['tipo'] ?? ''));
    $descricao = $texto('descricao', 300) ?: FinEmpresa::CATEGORIAS_CAIXA[$categoria];
    $v = $valor('valor');
    if (! FinEmpresa::dataValida($data) || $tipo === null || $v === null || $v <= 0) {
        json_out(['error' => 'Campos obrigatórios: data, entrada ou saída, e valor.'], 422);
    }
    $obs = $texto('observacao', 2000) ?: null;
    if ($id > 0) {
        $pdo->prepare('UPDATE fin_caixa SET data=?, tipo=?, categoria=?, descricao=?, valor=?, observacao=? WHERE id=?')
            ->execute([$data, $tipo, $categoria, $descricao, $v, $obs, $id]);
    } else {
        $pdo->prepare('INSERT INTO fin_caixa (data, tipo, categoria, descricao, valor, observacao, criado_por) VALUES (?,?,?,?,?,?,?)')
            ->execute([$data, $tipo, $categoria, $descricao, $v, $obs, mb_substr((string) ($user['nome'] ?? ''), 0, 80)]);
        $id = (int) $pdo->lastInsertId();
    }
    audit_log($user, 'fin_caixa_salvo', 'caixa', (string) $id, $descricao, ['tipo' => $tipo, 'valor' => $v, 'categoria' => $categoria]);
    json_out(['ok' => true, 'id' => $id]);
}

if ($action === 'fe_caixa_get') {
    $st = $pdo->prepare('SELECT * FROM fin_caixa WHERE id = ?');
    $st->execute([(int) ($input['id'] ?? 0)]);
    $r = $st->fetch(PDO::FETCH_ASSOC);
    json_out($r ? ['lancamento' => $r] : ['error' => 'Lançamento não encontrado']);
}

if ($action === 'fe_caixa_excluir') {
    require_not_demo();
    $id = (int) ($input['id'] ?? 0);
    $st = $pdo->prepare('SELECT descricao, valor FROM fin_caixa WHERE id = ?');
    $st->execute([$id]);
    $r = $st->fetch(PDO::FETCH_ASSOC);
    if (! $r) {
        json_out(['error' => 'Lançamento não encontrado'], 404);
    }
    $pdo->prepare('DELETE FROM fin_caixa WHERE id = ?')->execute([$id]);
    audit_log($user, 'fin_caixa_excluido', 'caixa', (string) $id, (string) $r['descricao'], ['valor' => (float) $r['valor']]);
    json_out(['ok' => true]);
}

// ── Resumo do mês ─────────────────────────────────────────────────────────────
if ($action === 'fe_resumo') {
    $periodo = (string) ($input['periodo'] ?? date('Y-m'));
    if (! FinEmpresa::competenciaValida($periodo)) {
        json_out(['error' => 'Período inválido'], 422);
    }

    $receitas = [];
    $st = $pdo->prepare("SELECT COALESCE(SUM(valor),0) FROM fin_cobrancas WHERE competencia = ? AND status NOT IN ('cancelado','isento')");
    $st->execute([$periodo]);
    $mens = (float) $st->fetchColumn();
    if ($mens > 0) {
        $receitas['Mensalidades de condomínios'] = $mens;
    }
    $st = $pdo->prepare("SELECT categoria, SUM(valor) v FROM fin_receitas
        WHERE DATE_FORMAT(data,'%Y-%m') = ? AND status <> 'cancelado' GROUP BY categoria");
    $st->execute([$periodo]);
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $rot = FinEmpresa::CATEGORIAS_RECEITA[$r['categoria']] ?? $r['categoria'];
        $receitas[$rot] = ($receitas[$rot] ?? 0) + (float) $r['v'];
    }
    $st = $pdo->prepare("SELECT COALESCE(SUM(valor),0) FROM fin_servicos
        WHERE DATE_FORMAT(COALESCE(data_execucao, data_abertura),'%Y-%m') = ? AND status <> 'cancelado'
          AND status_pagamento NOT IN ('isento','cancelado') AND valor > 0");
    $st->execute([$periodo]);
    $os = (float) $st->fetchColumn();
    if ($os > 0) {
        $receitas['Ordens de serviço'] = $os;
    }

    $custosEmpresa = [];
    $custosCond = [];
    $impostos = 0.0;
    $st = $pdo->prepare("SELECT categoria, condominio_id IS NULL AS empresa, SUM(valor) v FROM fin_custos
        WHERE DATE_FORMAT(data,'%Y-%m') = ? AND status_pagamento <> 'cancelado' GROUP BY categoria, empresa");
    $st->execute([$periodo]);
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
        if ($r['categoria'] === 'impostos') {
            $impostos += (float) $r['v'];
            continue;
        }
        $rot = FinEmpresa::CATEGORIAS_CUSTO[$r['categoria']] ?? $r['categoria'];
        if ((int) $r['empresa'] === 1) {
            $custosEmpresa[$rot] = ($custosEmpresa[$rot] ?? 0) + (float) $r['v'];
        } else {
            $custosCond[$rot] = ($custosCond[$rot] ?? 0) + (float) $r['v'];
        }
    }
    arsort($receitas);
    arsort($custosEmpresa);
    arsort($custosCond);
    $todosCustos = [];
    foreach ([$custosEmpresa, $custosCond] as $grupo) {
        foreach ($grupo as $k => $v) {
            $todosCustos[] = $v;
        }
    }
    $res = FinEmpresa::resultado($receitas, $todosCustos, $impostos, FinEmpresa::aliquota($pdo));

    // Pendências do mês
    $st = $pdo->prepare("SELECT
        (SELECT COALESCE(SUM(valor),0) FROM fin_cobrancas WHERE competencia = ? AND status IN ('pendente','atrasado'))
      + (SELECT COALESCE(SUM(valor),0) FROM fin_receitas WHERE DATE_FORMAT(data,'%Y-%m') = ? AND status = 'pendente')");
    $st->execute([$periodo, $periodo]);
    $aReceber = (float) $st->fetchColumn();
    $st = $pdo->prepare("SELECT COALESCE(SUM(valor),0) FROM fin_custos WHERE DATE_FORMAT(data,'%Y-%m') = ? AND status_pagamento = 'pendente'");
    $st->execute([$periodo]);
    $aPagar = (float) $st->fetchColumn();

    $cx = FinEmpresa::caixaDoMes($pdo, $periodo);
    $movs = $cx['movimentos'];
    $saldoFinal = round($cx['anterior'] + FinEmpresa::saldoDe($movs), 2);
    $entradas = 0.0;
    $saidas = 0.0;
    foreach ($movs as $m) {
        $m['tipo'] === 'entrada' ? $entradas += $m['valor'] : $saidas += $m['valor'];
    }

    json_out([
        'periodo'        => $periodo,
        'receitas'       => $receitas,
        'custos_empresa' => $custosEmpresa,
        'custos_cond'    => $custosCond,
        'aliquota'       => FinEmpresa::aliquota($pdo),
        'resultado'      => $res,
        'a_receber'      => round($aReceber, 2),
        'a_pagar'        => round($aPagar, 2),
        'caixa'          => ['entradas' => round($entradas, 2), 'saidas' => round($saidas, 2), 'saldo_final' => $saldoFinal],
    ]);
}
