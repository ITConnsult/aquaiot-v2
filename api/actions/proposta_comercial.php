<?php
/**
 * AquaIOT — Proposta comercial (composição por tipo de solução + orçamento)
 * Acesso: admin (composição) e vendedor/admin (wizard / rascunho)
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/lib/PropostaComercial/PropostaSolucaoRepository.php';
require_once dirname(__DIR__, 2) . '/lib/PropostaComercial/PropostaSolucaoComposer.php';
require_once dirname(__DIR__, 2) . '/lib/PropostaComercial/PropostaService.php';

function prop_session(): array
{
    if (empty($_SESSION['aq_id'])) {
        json_out(['error' => 'Não autenticado'], 401);
    }
    $user = [
        'id'       => (int)$_SESSION['aq_id'],
        'nome'     => $_SESSION['aq_nome'] ?? '',
        'admin'    => (bool)($_SESSION['aq_admin'] ?? false),
        'vendedor' => (bool)($_SESSION['aq_vendedor'] ?? false),
    ];
    session_write_close();
    return $user;
}

function require_prop_admin(): array
{
    $u = prop_session();
    if (!$u['admin']) {
        json_out(['error' => 'Acesso negado'], 403);
    }
    return $u;
}

function require_prop_vendedor(): array
{
    $u = prop_session();
    if ($u['admin'] || $u['vendedor']) {
        return $u;
    }
    json_out(['error' => 'Acesso negado'], 403);
}

function prop_calcular_totais(int $orcId, PDO $pdo): array
{
    $itens = $pdo->prepare(
        'SELECT quantidade, valor_unitario, desconto_item_pct, custo_unitario FROM orc_itens WHERE orcamento_id = ?'
    );
    $itens->execute([$orcId]);
    $subtotalVenda = 0.0;
    $subtotalCusto = 0.0;
    foreach ($itens->fetchAll(PDO::FETCH_ASSOC) as $it) {
        $subtotalVenda += (float)$it['valor_unitario'] * (float)$it['quantidade']
            * (1 - (float)$it['desconto_item_pct'] / 100);
        $subtotalCusto += (float)$it['custo_unitario'] * (float)$it['quantidade'];
    }
    $orc = $pdo->prepare('SELECT despesa_deslocamento, desconto_pct, desconto_valor FROM orc_orcamentos WHERE id = ?');
    $orc->execute([$orcId]);
    $row = $orc->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        return [];
    }
    $deslocamento  = (float)($row['despesa_deslocamento'] ?? 0);
    $descontoPct   = (float)($row['desconto_pct'] ?? 0);
    $descontoValor = (float)($row['desconto_valor'] ?? 0);
    $subtotalVenda += $deslocamento;
    $subtotalCusto += $deslocamento;
    $desconto = max($descontoValor, round($subtotalVenda * $descontoPct / 100, 2));
    $total    = round(max(0, $subtotalVenda - $desconto), 2);
    $margem   = round($total - $subtotalCusto, 2);
    return [
        'subtotal_venda' => round($subtotalVenda, 2),
        'total'          => $total,
        'margem_bruta'   => $margem,
    ];
}

/** @return array Contexto normalizado para o composer */
function prop_montar_contexto(array $input): array
{
    $ctx = [
        'unidades'                     => (int)($input['unidades'] ?? 0),
        'torres'                       => max(1, (int)($input['torres'] ?? 1)),
        'reservatorios'                => (int)($input['reservatorios'] ?? 0),
        'possui_hidrometro_compativel' => array_key_exists('possui_hidrometro_compativel', $input)
            ? (bool)$input['possui_hidrometro_compativel']
            : null,
        'complexidade_mao_obra'        => $input['complexidade_mao_obra'] ?? 'media',
        'escolhas'                     => $input['escolhas'] ?? [],
        'incluir_despesas'             => $input['incluir_despesas'] ?? [],
        'incluir_opcionais'            => $input['incluir_opcionais'] ?? [],
        'gateways'                     => max(1, (int)($input['gateways'] ?? 1)),
        'andares'                      => max(0, (int)($input['andares'] ?? 0)),
        'medidores_por_andar'          => max(0, (int)($input['medidores_por_andar'] ?? 0)),
    ];
    return $ctx;
}

function prop_tabela_existe(PDO $pdo, string $table): bool
{
    $st = $pdo->prepare(
        'SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ? LIMIT 1'
    );
    $st->execute([$table]);
    return (bool)$st->fetchColumn();
}

function prop_coluna_existe(PDO $pdo, string $table, string $column): bool
{
    $st = $pdo->prepare(
        'SELECT 1 FROM information_schema.columns
         WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ? LIMIT 1'
    );
    $st->execute([$table, $column]);
    return (bool)$st->fetchColumn();
}

function prop_ensure_colunas(PDO $pdo): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    if (!prop_coluna_existe($pdo, 'prop_tipos_solucao', 'textos_narrativa_json')) {
        try {
            $pdo->exec(
                "ALTER TABLE prop_tipos_solucao ADD COLUMN textos_narrativa_json JSON DEFAULT NULL
                 COMMENT 'Templates HTML por secção' AFTER notas_ia"
            );
        } catch (Throwable $e) {
            error_log('[prop_ensure_colunas] textos_narrativa_json: ' . $e->getMessage());
        }
    }
    if (!prop_coluna_existe($pdo, 'prop_propostas', 'assinante_email')) {
        try {
            $pdo->exec(
                'ALTER TABLE prop_propostas
                 ADD COLUMN assinante_email VARCHAR(255) DEFAULT NULL AFTER nome_assinante,
                 ADD COLUMN assinante_telefone VARCHAR(40) DEFAULT NULL AFTER assinante_email'
            );
        } catch (Throwable $e) {
            error_log('[prop_ensure_colunas] assinante: ' . $e->getMessage());
        }
    }
    if (!prop_coluna_existe($pdo, 'prop_propostas', 'dia_vencimento_mensalidade')) {
        try {
            $pdo->exec(
                'ALTER TABLE prop_propostas
                 ADD COLUMN dia_vencimento_mensalidade TINYINT UNSIGNED DEFAULT NULL
                 COMMENT "Dia vencimento mensalidade (5,10,15)" AFTER assinante_telefone'
            );
        } catch (Throwable $e) {
            error_log('[prop_ensure_colunas] dia_vencimento prop: ' . $e->getMessage());
        }
    }
    if (!prop_coluna_existe($pdo, 'orc_orcamentos', 'dia_vencimento_mensalidade')) {
        try {
            $pdo->exec(
                'ALTER TABLE orc_orcamentos
                 ADD COLUMN dia_vencimento_mensalidade TINYINT UNSIGNED DEFAULT NULL
                 COMMENT "Dia vencimento mensalidade (5,10,15)" AFTER mensalidade_proposta'
            );
        } catch (Throwable $e) {
            error_log('[prop_ensure_colunas] dia_vencimento orc: ' . $e->getMessage());
        }
    }
}

/** Próxima data de vencimento no dia fixo (5, 10 ou 15). */
function prop_proximo_vencimento_mensalidade(int $dia): string
{
    $dia = in_array($dia, [5, 10, 15], true) ? $dia : 10;
    $hoje = new DateTimeImmutable('today');
    $y = (int)$hoje->format('Y');
    $m = (int)$hoje->format('m');
    for ($i = 0; $i < 14; $i++) {
        $ultimo = (int)(new DateTimeImmutable(sprintf('%04d-%02d-01', $y, $m)))->format('t');
        $d = min($dia, $ultimo);
        $cand = DateTimeImmutable::createFromFormat('Y-m-d', sprintf('%04d-%02d-%02d', $y, $m, $d));
        if ($cand && $cand >= $hoje) {
            return $cand->format('Y-m-d');
        }
        $m++;
        if ($m > 12) {
            $m = 1;
            $y++;
        }
    }
    return $hoje->modify('+1 month')->format('Y-m-') . str_pad((string)$dia, 2, '0', STR_PAD_LEFT);
}

function prop_dia_vencimento_valido(int $dia): bool
{
    return in_array($dia, [5, 10, 15], true);
}

/** @return int|null 1=sim, 0=não */
function prop_parse_tera_assembleia(mixed $v): ?int
{
    if ($v === null || $v === '') {
        return null;
    }
    if (is_bool($v)) {
        return $v ? 1 : 0;
    }
    if (is_numeric($v)) {
        return ((int) $v) === 1 ? 1 : 0;
    }
    $s = strtolower(trim((string) $v));
    if (in_array($s, ['1', 'sim', 's', 'yes', 'true'], true)) {
        return 1;
    }
    if (in_array($s, ['0', 'nao', 'não', 'n', 'no', 'false'], true)) {
        return 0;
    }
    return null;
}

function prop_validar_data_assembleia(?string $data): ?string
{
    if ($data === null || trim($data) === '') {
        return null;
    }
    $raw = trim($data);
    $d = DateTimeImmutable::createFromFormat('Y-m-d', $raw);
    if (!$d || $d->format('Y-m-d') !== $raw) {
        return null;
    }
    $hoje = new DateTimeImmutable('today');
    if ($d < $hoje) {
        return null;
    }
    return $raw;
}

$pdo = db();
$repo = new PropostaSolucaoRepository($pdo);
$composer = new PropostaSolucaoComposer($repo);
$propSvc = new PropostaService($pdo);

if (!prop_tabela_existe($pdo, 'prop_tipos_solucao')) {
    if (str_starts_with($action, 'prop_')) {
        json_out([
            'error' => 'Módulo de proposta não instalado. Execute: php deploy/run_proposta_comercial_migration.php',
        ], 503);
    }
    return;
}

prop_ensure_colunas($pdo);

// ── Tipos e composição (leitura) ─────────────────────────────────────────────

if ($action === 'prop_tipos_listar') {
    require_prop_vendedor();
    json_out(['tipos' => $repo->listarTipos()]);
}

if ($action === 'prop_composicao_get') {
    require_prop_vendedor();
    $codigo = trim($input['tipo'] ?? $input['codigo'] ?? '');
    if ($codigo === '') {
        json_out(['error' => 'tipo obrigatório'], 422);
    }
    $tipo = $repo->tipoPorCodigo($codigo);
    if (!$tipo) {
        json_out(['error' => 'Tipo não encontrado'], 404);
    }
    json_out([
        'tipo'       => $tipo,
        'composicao' => $repo->composicaoAdmin((int)$tipo['id']),
    ]);
}

if ($action === 'prop_compor_preview') {
    require_prop_vendedor();
    $codigo = trim($input['tipo_solucao'] ?? $input['tipo'] ?? '');
    if ($codigo === '') {
        json_out(['error' => 'tipo_solucao obrigatório'], 422);
    }
    $ctx = prop_montar_contexto($input);
    try {
        $result = $composer->compor($codigo, $ctx);
    } catch (InvalidArgumentException $e) {
        json_out(['error' => $e->getMessage()], 422);
    }
    json_out(['ok' => true] + $result);
}

// ── Admin: ligar itens ao catálogo orc_* ────────────────────────────────────

if ($action === 'prop_item_catalogo_salvar') {
    require_prop_admin();
    $id = (int)($input['id'] ?? 0);
    if (!$id) {
        json_out(['error' => 'id obrigatório'], 422);
    }
    $prodId = isset($input['produto_id']) && $input['produto_id'] !== '' ? (int)$input['produto_id'] : null;
    $servId = isset($input['servico_id']) && $input['servico_id'] !== '' ? (int)$input['servico_id'] : null;
    $preco  = isset($input['preco_venda_override']) && $input['preco_venda_override'] !== ''
        ? (float)$input['preco_venda_override']
        : null;
    $pdo->prepare(
        'UPDATE prop_solucao_itens SET produto_id=?, servico_id=?, preco_venda_override=? WHERE id=?'
    )->execute([$prodId, $servId, $preco, $id]);
    json_out(['ok' => true]);
}

if ($action === 'prop_item_criar') {
    require_prop_admin();
    $tipoCodigo = trim($input['tipo'] ?? $input['tipo_solucao'] ?? '');
    $codigo     = preg_replace('/[^a-z0-9_]/', '', strtolower(trim($input['codigo'] ?? '')));
    $nome       = trim($input['nome_exibicao'] ?? '');
    if ($tipoCodigo === '' || $codigo === '' || $nome === '') {
        json_out(['error' => 'tipo, codigo e nome_exibicao são obrigatórios'], 422);
    }
    $tipo = $repo->tipoPorCodigo($tipoCodigo);
    if (!$tipo) {
        json_out(['error' => 'Tipo de solução não encontrado'], 404);
    }
    $tipoId = (int)$tipo['id'];
    $dup = $pdo->prepare('SELECT id FROM prop_solucao_itens WHERE tipo_solucao_id = ? AND codigo = ? LIMIT 1');
    $dup->execute([$tipoId, $codigo]);
    if ($dup->fetchColumn()) {
        json_out(['error' => 'Já existe um item com este código neste tipo'], 422);
    }
    $tipoLinha = in_array($input['tipo_linha'] ?? '', ['produto', 'servico', 'despesa'], true)
        ? $input['tipo_linha'] : 'produto';
    $obrig = in_array($input['obrigatoriedade'] ?? '', ['obrigatorio', 'opcional', 'condicional'], true)
        ? $input['obrigatoriedade'] : 'obrigatorio';
    $cond = $input['condicao'] ?? 'sempre';
    $condsValidas = [
        'sempre', 'se_nao_possui_medidor_compativel', 'se_possui_medidor_compativel',
        'por_unidade', 'por_torre', 'por_reservatorio', 'por_complexidade_mao_obra',
    ];
    if (!in_array($cond, $condsValidas, true)) {
        $cond = 'sempre';
    }
    $qtdTipo = in_array($input['quantidade_tipo'] ?? '', ['fixo', 'por_unidade', 'por_torre', 'por_reservatorio'], true)
        ? $input['quantidade_tipo'] : 'fixo';
    $grupoId = isset($input['grupo_id']) && $input['grupo_id'] !== '' ? (int)$input['grupo_id'] : null;
    if ($grupoId) {
        $gchk = $pdo->prepare('SELECT id FROM prop_solucao_grupos WHERE id = ? AND tipo_solucao_id = ?');
        $gchk->execute([$grupoId, $tipoId]);
        if (!$gchk->fetchColumn()) {
            json_out(['error' => 'Grupo inválido para este tipo'], 422);
        }
    }
    $ordem = (int)($input['ordem'] ?? 50);
    $pdo->prepare(
        'INSERT INTO prop_solucao_itens (
            tipo_solucao_id, grupo_id, codigo, nome_exibicao, tipo_linha,
            obrigatoriedade, condicao, quantidade_tipo, quantidade_padrao, ordem, ativo
        ) VALUES (?,?,?,?,?,?,?,?,?,?,1)'
    )->execute([
        $tipoId, $grupoId, $codigo, $nome, $tipoLinha,
        $obrig, $cond, $qtdTipo, max(0.001, (float)($input['quantidade_padrao'] ?? 1)), $ordem,
    ]);
    json_out(['ok' => true, 'id' => (int)$pdo->lastInsertId()]);
}

if ($action === 'prop_item_excluir') {
    require_prop_admin();
    $id = (int)($input['id'] ?? 0);
    if (!$id) {
        json_out(['error' => 'id obrigatório'], 422);
    }
    $pdo->prepare('UPDATE prop_solucao_itens SET ativo = 0 WHERE id = ?')->execute([$id]);
    json_out(['ok' => true]);
}

if ($action === 'prop_mao_obra_salvar') {
    require_prop_admin();
    $tipoId = (int)($input['tipo_solucao_id'] ?? 0);
    $complexidade = $input['complexidade'] ?? '';
    if (!$tipoId || !in_array($complexidade, ['simples', 'media', 'alta'], true)) {
        json_out(['error' => 'Parâmetros inválidos'], 422);
    }
    $valor = isset($input['valor_override']) ? (float)$input['valor_override'] : null;
    $servId = isset($input['servico_id']) && $input['servico_id'] !== '' ? (int)$input['servico_id'] : null;
    $desc = trim($input['descricao'] ?? '');
    $pdo->prepare(
        'INSERT INTO prop_solucao_mao_obra (tipo_solucao_id, complexidade, servico_id, valor_override, descricao)
         VALUES (?,?,?,?,?)
         ON DUPLICATE KEY UPDATE servico_id=VALUES(servico_id), valor_override=VALUES(valor_override), descricao=VALUES(descricao)'
    )->execute([$tipoId, $complexidade, $servId, $valor, $desc ?: null]);
    json_out(['ok' => true]);
}

if ($action === 'prop_despesa_salvar') {
    require_prop_admin();
    $id = (int)($input['id'] ?? 0);
    $valor = (float)($input['valor_padrao'] ?? 0);
    $obrig = (int)(bool)($input['obrigatorio'] ?? 0);
    if (!$id) {
        json_out(['error' => 'id obrigatório'], 422);
    }
    $pdo->prepare('UPDATE prop_solucao_despesas SET valor_padrao=?, obrigatorio=? WHERE id=?')
        ->execute([$valor, $obrig, $id]);
    json_out(['ok' => true]);
}

if ($action === 'prop_textos_narrativa_get') {
    require_prop_admin();
    $codigo = trim($input['tipo'] ?? $input['codigo'] ?? '');
    if ($codigo === '') {
        json_out(['error' => 'tipo obrigatório'], 422);
    }
    $tipo = $repo->tipoPorCodigo($codigo);
    if (!$tipo) {
        json_out(['error' => 'Tipo não encontrado'], 404);
    }
    $textos = $repo->textosNarrativaPorTipo((int)$tipo['id']);
    json_out([
        'tipo'     => ['id' => (int)$tipo['id'], 'codigo' => $tipo['codigo'], 'nome' => $tipo['nome']],
        'textos'   => $textos,
        'secoes'   => ['intro', 'situacao_atual', 'solucao', 'proximos_passos'],
        'placeholders' => [
            '{{cliente}}', '{{tipo_nome}}', '{{unidades_txt}}', '{{torres}}',
            '{{gateways}}', '{{andares}}', '{{complexidade}}', '{{medidor_label}}', '{{validade}}', '{{mensalidade_mensal}}',
        ],
    ]);
}

if ($action === 'prop_textos_narrativa_salvar') {
    require_prop_admin();
    $codigo = trim($input['tipo'] ?? $input['codigo'] ?? '');
    $textos = $input['textos'] ?? null;
    if ($codigo === '' || !is_array($textos)) {
        json_out(['error' => 'tipo e textos obrigatórios'], 422);
    }
    $tipo = $repo->tipoPorCodigo($codigo);
    if (!$tipo) {
        json_out(['error' => 'Tipo não encontrado'], 404);
    }
    $allowed = ['intro', 'situacao_atual', 'solucao', 'proximos_passos',
        'intro_titulo', 'situacao_atual_titulo', 'solucao_titulo', 'proximos_passos_titulo'];
    $clean = [];
    foreach ($allowed as $k) {
        if (isset($textos[$k]) && is_string($textos[$k])) {
            $clean[$k] = $textos[$k];
        }
    }
    $repo->salvarTextosNarrativa((int)$tipo['id'], $clean);
    json_out(['ok' => true]);
}

// ── Criar orçamento + proposta (MVP) ─────────────────────────────────────────

if ($action === 'prop_criar_rascunho') {
    $u = require_prop_vendedor();
    $codigo = trim($input['tipo_solucao'] ?? '');
    if ($codigo === '') {
        json_out(['error' => 'tipo_solucao obrigatório'], 422);
    }

    $tipo = $repo->tipoPorCodigo($codigo);
    if (!$tipo) {
        json_out(['error' => 'Tipo inválido'], 422);
    }

    $ctx = prop_montar_contexto($input);

    try {
        $comp = $composer->compor($codigo, $ctx);
    } catch (InvalidArgumentException $e) {
        json_out(['error' => $e->getMessage()], 422);
    }

    if ($comp['linhas'] === []) {
        json_out(['error' => 'Nenhuma linha gerada. Revise a composição ou o questionário.'], 422);
    }

    $condId      = isset($input['condominio_id']) && $input['condominio_id'] !== ''
        ? (int)$input['condominio_id']
        : null;
    $clienteNome = trim($input['cliente_nome'] ?? '');
    $contato     = trim($input['cliente_contato'] ?? '');
    $telefone    = trim($input['cliente_telefone'] ?? '');
    $endereco    = trim($input['cliente_endereco'] ?? '');
    $vendedorId  = $u['admin'] ? ((int)($input['vendedor_id'] ?? $u['id']) ?: $u['id']) : $u['id'];
    $validade    = date('Y-m-d', strtotime('+30 days'));
    $obsCli      = trim($input['obs_cliente'] ?? '');
    $mensalProp  = isset($input['mensalidade_proposta']) && $input['mensalidade_proposta'] !== ''
        ? max(0, (float)$input['mensalidade_proposta'])
        : null;
    if ($mensalProp === null && !empty($tipo['kit_id'])) {
        $km = $pdo->prepare('SELECT mensalidade FROM orc_kits WHERE id = ? AND ativo = 1 LIMIT 1');
        $km->execute([(int)$tipo['kit_id']]);
        $mk = $km->fetchColumn();
        if ($mk !== false && (float)$mk > 0) {
            $mensalProp = (float)$mk;
        }
    }

    if (!$clienteNome && $condId) {
        $cn = $pdo->prepare('SELECT nome FROM aq_condominios WHERE id = ?');
        $cn->execute([$condId]);
        $clienteNome = (string)($cn->fetchColumn() ?: '');
    }
    if (!$clienteNome) {
        json_out(['error' => 'Informe o cliente ou condomínio'], 422);
    }

    $wizardJson = json_encode([
        'escolhas'            => $ctx['escolhas'],
        'incluir_despesas'    => $ctx['incluir_despesas'],
        'incluir_opcionais'   => $ctx['incluir_opcionais'],
        'gateways'            => $ctx['gateways'],
        'andares'             => $ctx['andares'],
        'medidores_por_andar' => $ctx['medidores_por_andar'],
    ], JSON_UNESCAPED_UNICODE);

    $pdo->beginTransaction();
    try {
        $pdo->prepare(
            'INSERT INTO orc_orcamentos (
                condominio_id, cliente_nome, cliente_contato, cliente_telefone, cliente_endereco,
                vendedor_id, validade, obs_cliente, mensalidade_proposta, status
            ) VALUES (?,?,?,?,?,?,?,?,?,\'rascunho\')'
        )->execute([
            $condId,
            $clienteNome,
            $contato ?: null,
            $telefone ?: null,
            $endereco ?: null,
            $vendedorId,
            $validade,
            $obsCli ?: null,
            $mensalProp,
        ]);
        $orcId = (int)$pdo->lastInsertId();
        $numero = sprintf('ORC-%04d-%05d', (int)date('Y'), $orcId);
        $pdo->prepare('UPDATE orc_orcamentos SET numero=? WHERE id=?')->execute([$numero, $orcId]);

        foreach ($comp['linhas'] as $lin) {
            $tipoLinha = in_array($lin['tipo'], ['produto', 'servico', 'despesa', 'personalizado'], true)
                ? $lin['tipo']
                : 'personalizado';
            $pdo->prepare(
                'INSERT INTO orc_itens (
                    orcamento_id, tipo, produto_id, servico_id, descricao,
                    quantidade, custo_unitario, valor_unitario, desconto_item_pct
                ) VALUES (?,?,?,?,?,?,?,?,?)'
            )->execute([
                $orcId,
                $tipoLinha,
                $lin['produto_id'] ?? null,
                $lin['servico_id'] ?? null,
                $lin['descricao'],
                $lin['quantidade'],
                $lin['custo_unitario'] ?? 0,
                $lin['valor_unitario'],
                $lin['desconto_item_pct'] ?? 0,
            ]);
        }

        $token = bin2hex(random_bytes(32));
        $pdo->prepare(
            'INSERT INTO prop_propostas (
                orcamento_id, tipo_solucao_id, token, unidades, torres, reservatorios,
                possui_hidrometro_compativel, complexidade_mao_obra, wizard_json,
                composicao_snapshot_json, validade, status, vendedor_id, criado_por,
                tom_formal, tom_resumo_whatsapp
            ) VALUES (?,?,?,?,?,?,?,?,?,?,?,\'rascunho\',?,?,?,?)'
        )->execute([
            $orcId,
            (int)$tipo['id'],
            $token,
            $ctx['unidades'] ?: null,
            $ctx['torres'] ?: null,
            $ctx['reservatorios'] ?: null,
            $ctx['possui_hidrometro_compativel'] === null
                ? null
                : ($ctx['possui_hidrometro_compativel'] ? 1 : 0),
            $ctx['complexidade_mao_obra'],
            $wizardJson,
            json_encode($comp, JSON_UNESCAPED_UNICODE),
            $validade,
            $vendedorId,
            $u['id'],
            (int)(bool)($input['tom_formal'] ?? true),
            (int)(bool)($input['tom_resumo_whatsapp'] ?? false),
        ]);
        $propId = (int)$pdo->lastInsertId();

        $pdo->prepare(
            'INSERT INTO orc_historico (orcamento_id, usuario_id, usuario_nome, tipo, descricao) VALUES (?,?,?,?,?)'
        )->execute([
            $orcId,
            $u['id'],
            $u['nome'],
            'criado',
            'Orçamento via proposta comercial (' . $codigo . ')',
        ]);

        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        error_log('[prop_criar_rascunho] ' . $e->getMessage());
        json_out(['error' => 'Erro ao criar rascunho'], 500);
    }

    try {
        $propSvc->persistirSecoesNarrativa($propId);
    } catch (Throwable $e) {
        error_log('[prop_criar_rascunho secoes] ' . $e->getMessage());
    }

    $totais = prop_calcular_totais($orcId, $pdo);

    json_out([
        'ok'                => true,
        'orcamento_id'      => $orcId,
        'proposta_id'       => $propId,
        'numero'            => $numero,
        'token'             => $token,
        'link'              => $propSvc->linkPublico($token),
        'avisos'            => $comp['avisos'],
        'subtotal_estimado' => $comp['subtotal_estimado'],
        'totais'            => $totais,
        'linhas'            => $comp['linhas'],
    ]);
}

// ── Lista e envio (painel) ───────────────────────────────────────────────────

if ($action === 'prop_listar') {
    $u = require_prop_vendedor();
    $status = isset($input['status']) && $input['status'] !== '' ? trim((string)$input['status']) : null;
    $vendedorFiltro = $u['admin'] && !empty($input['vendedor_id']) ? (int)$input['vendedor_id'] : null;
    if (!$u['admin']) {
        $vendedorFiltro = $u['id'];
    }
    json_out(['propostas' => $propSvc->listar($vendedorFiltro, $status)]);
}

if ($action === 'prop_get') {
    $u = require_prop_vendedor();
    $id = (int)($input['id'] ?? 0);
    if (!$id) {
        json_out(['error' => 'id obrigatório'], 422);
    }
    $prop = $propSvc->porId($id);
    if (!$prop) {
        json_out(['error' => 'Proposta não encontrada'], 404);
    }
    if (!$u['admin'] && PropostaService::vendedorIdEfetivo($prop) !== $u['id']) {
        json_out(['error' => 'Acesso negado'], 403);
    }
    $inv = $propSvc->dadosInvestimento((int)$prop['orcamento_id']);
    json_out([
        'proposta' => $prop,
        'investimento' => $inv,
        'secoes' => $propSvc->secoesParaExibicao($prop),
        'link' => $prop['token'] ? $propSvc->linkPublico((string)$prop['token']) : null,
    ]);
}

if ($action === 'prop_enviar') {
    $u = require_prop_vendedor();
    $id = (int)($input['id'] ?? $input['proposta_id'] ?? 0);
    if (!$id) {
        json_out(['error' => 'id obrigatório'], 422);
    }
    $prop = $propSvc->porId($id);
    if (!$prop) {
        json_out(['error' => 'Proposta não encontrada'], 404);
    }
    if (!$u['admin'] && PropostaService::vendedorIdEfetivo($prop) !== $u['id']) {
        json_out(['error' => 'Acesso negado'], 403);
    }
    if (!in_array($prop['status'], ['rascunho', 'revisao'], true)) {
        json_out(['error' => 'Apenas propostas em rascunho/revisão podem ser enviadas'], 422);
    }

    $orcId = (int)$prop['orcamento_id'];
    $qt = $pdo->prepare('SELECT COUNT(*) FROM orc_itens WHERE orcamento_id = ?');
    $qt->execute([$orcId]);
    if (!(int)$qt->fetchColumn()) {
        json_out(['error' => 'Adicione itens ao orçamento antes de enviar'], 422);
    }

    $token = (string)($prop['token'] ?? '');
    if (strlen($token) !== 64) {
        $token = bin2hex(random_bytes(32));
    }
    $ov = $pdo->prepare('SELECT validade FROM orc_orcamentos WHERE id = ?');
    $ov->execute([$orcId]);
    $validadeOrc = (string)($ov->fetchColumn() ?: '');
    $validade = preg_match('/^\d{4}-\d{2}-\d{2}$/', $validadeOrc)
        ? $validadeOrc
        : date('Y-m-d', strtotime('+30 days'));

    try {
        $propSvc->persistirSecoesNarrativa($id);
    } catch (Throwable $e) {
        error_log('[prop_enviar secoes] ' . $e->getMessage());
    }

    $pdo->beginTransaction();
    try {
        $pdo->prepare(
            "UPDATE prop_propostas SET status='enviado', token=?, validade=?, enviado_em=NOW() WHERE id=?"
        )->execute([$token, $validade, $id]);
        $pdo->prepare(
            "UPDATE orc_orcamentos SET status='enviado', token_aprovacao=?, validade=?, atualizado_em=NOW() WHERE id=?"
        )->execute([$token, $validade, $orcId]);
        $pdo->prepare(
            'INSERT INTO orc_historico (orcamento_id, usuario_id, usuario_nome, tipo, descricao) VALUES (?,?,?,?,?)'
        )->execute([
            $orcId,
            $u['id'],
            $u['nome'],
            'enviado',
            'Proposta comercial enviada ao cliente',
        ]);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        error_log('[prop_enviar] ' . $e->getMessage());
        json_out(['error' => 'Erro ao enviar proposta'], 500);
    }

    $link = $propSvc->linkPublico($token);
    $contato = '';
    $cn = $pdo->prepare('SELECT cliente_contato, cliente_nome, numero FROM orc_orcamentos WHERE id = ?');
    $cn->execute([$orcId]);
    $orcRow = $cn->fetch(PDO::FETCH_ASSOC);
    $emailEnviado = false;
    if ($orcRow) {
        $contato = trim((string)($orcRow['cliente_contato'] ?? ''));
        if (filter_var($contato, FILTER_VALIDATE_EMAIL)) {
            $html = '<!DOCTYPE html><html><body style="font-family:Inter,sans-serif;background:#07111d;color:#d0e4f7;margin:0;padding:2rem">'
                . '<div style="max-width:560px;margin:0 auto;background:#0b1927;border:1px solid #1a3a5c;border-radius:12px;padding:2rem">'
                . '<div style="font-size:1.4rem;font-weight:800;margin-bottom:.5rem"><span style="color:#00b4ff">Aqua</span>IOT</div>'
                . '<h2 style="font-size:1rem;font-weight:700;margin-bottom:1rem">Sua proposta comercial está disponível</h2>'
                . '<p style="font-size:.9rem;color:#6b8fad;margin-bottom:1rem">Olá, <strong style="color:#d0e4f7">'
                . htmlspecialchars((string)$orcRow['cliente_nome']) . '</strong>.<br>'
                . 'A proposta <strong style="color:#d0e4f7">' . htmlspecialchars((string)$orcRow['numero']) . '</strong> '
                . 'está pronta para visualização e assinatura (validade 30 dias).</p>'
                . '<a href="' . htmlspecialchars($link) . '" style="display:inline-block;background:linear-gradient(135deg,#005fa3,#00b4ff);'
                . 'color:#fff;text-decoration:none;padding:.75rem 1.5rem;border-radius:8px;font-weight:700;font-size:.9rem">'
                . 'Ver proposta e assinar</a>'
                . '<p style="font-size:.75rem;color:#3d5f7a;margin-top:1rem">Link exclusivo — não compartilhe com terceiros.</p>'
                . '</div></body></html>';
            $emailEnviado = sendMail($contato, 'Proposta ' . $orcRow['numero'] . ' — AquaIOT', $html);
        }
    }

    json_out([
        'ok' => true,
        'token' => $token,
        'link' => $link,
        'validade' => $validade,
        'email_enviado' => $emailEnviado,
    ]);
}

// ── Público: visualização + aprovação ────────────────────────────────────────

if ($action === 'prop_aprovacao_get') {
    $token = trim($input['token'] ?? '');
    $prop = $propSvc->porToken($token);
    if (!$prop) {
        json_out(['error' => 'Proposta não encontrada'], 404);
    }

    $ip = function_exists('get_real_ip') ? get_real_ip() : ($_SERVER['REMOTE_ADDR'] ?? '');
    $estado = $propSvc->calcularEstadoPublico($prop);
    if ($estado === 'disponivel') {
        $propSvc->registrarVisualizacao((int)$prop['id'], $ip);
        $prop = $propSvc->porToken($token) ?: $prop;
        $estado = $propSvc->calcularEstadoPublico($prop);
    }

    $inv = $propSvc->dadosInvestimento((int)$prop['orcamento_id']);
    $diaVencApi = (int)($prop['dia_vencimento_mensalidade'] ?? 0);
    json_out([
        'proposta' => [
            'id' => (int)$prop['id'],
            'numero' => $prop['numero'],
            'cliente_nome' => $prop['cliente_nome'],
            'cliente_contato' => $prop['cliente_contato'],
            'cliente_telefone' => $prop['cliente_telefone'] ?? null,
            'cliente_endereco' => trim((string)($prop['cliente_endereco'] ?? '')) ?: null,
            'validade' => $prop['validade'],
            'dias_execucao' => (int)$prop['dias_execucao'],
            'dias_disponibilidade_equipamentos' => (int)($prop['dias_disponibilidade_equipamentos'] ?? 0) ?: null,
            'condicao_pagamento' => $prop['condicao_pagamento'],
            'mensalidade_proposta' => (float)($prop['mensalidade_proposta'] ?? 0),
            'dia_vencimento_mensalidade' => prop_dia_vencimento_valido($diaVencApi) ? $diaVencApi : null,
            'obs_cliente' => $prop['obs_cliente'],
            'status' => $prop['status'],
            'tipo_nome' => $prop['tipo_nome'],
            'tipo_codigo' => $prop['tipo_codigo'],
            'vendedor_nome' => $prop['vendedor_nome'],
            'visualizado_em' => $prop['visualizado_em'],
            'nome_assinante' => $prop['nome_assinante'] ?: $prop['orc_nome_assinante'],
            'aprovado_em' => $prop['aprovado_em'] ?: $prop['orc_aprovado_em'],
            'tera_assembleia' => isset($prop['tera_assembleia']) ? (int) $prop['tera_assembleia'] : null,
            'data_assembleia' => $prop['data_assembleia'] ?? null,
        ],
        'estado' => $estado,
        'secoes' => $propSvc->secoesParaExibicao($prop),
        'investimento' => $inv,
    ]);
}

if ($action === 'prop_registrar_pdf') {
    $token = trim($input['token'] ?? '');
    if (strlen($token) !== 64) {
        json_out(['error' => 'Token inválido'], 400);
    }

    $teraAssembleia = prop_parse_tera_assembleia($input['tera_assembleia'] ?? null);
    $dataAssembleiaRaw = trim((string) ($input['data_assembleia'] ?? ''));

    $prop = $propSvc->porToken($token);
    if (!$prop) {
        json_out(['error' => 'Proposta não encontrada'], 404);
    }

    $estado = $propSvc->calcularEstadoPublico($prop);
    if ($estado === 'expirado') {
        json_out(['error' => 'Proposta expirada. Solicite uma nova proposta à AquaIOT.'], 422);
    }
    if (!in_array($estado, ['disponivel', 'aprovado'], true)) {
        json_out(['error' => 'Proposta não disponível'], 422);
    }

    if ($teraAssembleia === null) {
        json_out(['error' => 'Informe se haverá assembleia de condomínio'], 422);
    }
    $dataAssembleia = null;
    if ($teraAssembleia === 1) {
        $dataAssembleia = prop_validar_data_assembleia($dataAssembleiaRaw);
        if ($dataAssembleia === null) {
            json_out(['error' => 'Informe a data prevista da assembleia (hoje ou data futura)'], 422);
        }
    }

    $orcId = (int) $prop['orcamento_id'];
    $propId = (int) $prop['id'];
    $clienteNome = trim((string) ($prop['cliente_nome'] ?? 'Cliente'));

    if (!prop_coluna_existe($pdo, 'prop_propostas', 'tera_assembleia')) {
        require_once dirname(__DIR__, 2) . '/lib/PropostaComercial/proposta_schema.php';
        proposta_public_ensure_colunas($pdo);
    }

    $pdo->beginTransaction();
    try {
        $sets = 'tera_assembleia=?, data_assembleia=?';
        $params = [$teraAssembleia, $dataAssembleia];
        if (prop_coluna_existe($pdo, 'prop_propostas', 'pdf_baixado_em')) {
            $sets .= ', pdf_baixado_em=NOW()';
        }
        $params[] = $propId;
        $pdo->prepare("UPDATE prop_propostas SET {$sets} WHERE id=?")->execute($params);

        $histDesc = 'PDF da proposta baixado pelo cliente';
        if ($teraAssembleia === 1 && $dataAssembleia) {
            $p = explode('-', $dataAssembleia);
            $histDesc .= ' — assembleia prevista: ' . ($p[2] ?? '') . '/' . ($p[1] ?? '') . '/' . ($p[0] ?? '');
        } elseif ($teraAssembleia === 0) {
            $histDesc .= ' — sem assembleia prevista';
        }
        $pdo->prepare(
            'INSERT INTO orc_historico (orcamento_id, usuario_id, usuario_nome, tipo, descricao) VALUES (?,?,?,?,?)'
        )->execute([
            $orcId,
            null,
            $clienteNome,
            'pdf_cliente',
            $histDesc,
        ]);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        error_log('[prop_registrar_pdf] ' . $e->getMessage());
        json_out(['error' => 'Erro ao registrar download do PDF'], 500);
    }

    json_out([
        'ok' => true,
        'tera_assembleia' => $teraAssembleia,
        'data_assembleia' => $dataAssembleia,
    ]);
}

if ($action === 'prop_aprovar') {
    $token    = trim($input['token'] ?? '');
    $nome     = trim($input['nome_assinante'] ?? '');
    $email    = trim($input['email'] ?? $input['assinante_email'] ?? '');
    $telefone = preg_replace('/\D+/', '', trim($input['telefone'] ?? $input['assinante_telefone'] ?? ''));
    $aceite   = (bool)($input['aceite'] ?? false);
    $ip       = function_exists('get_real_ip') ? get_real_ip() : ($_SERVER['REMOTE_ADDR'] ?? '');

    if (strlen($token) !== 64) {
        json_out(['error' => 'Token inválido'], 400);
    }
    if ($nome === '' || strlen($nome) < 3) {
        json_out(['error' => 'Informe seu nome completo'], 422);
    }
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        json_out(['error' => 'Informe um e-mail válido'], 422);
    }
    if (strlen($telefone) < 10) {
        json_out(['error' => 'Informe um telefone com DDD (mín. 10 dígitos)'], 422);
    }
    if (!$aceite) {
        json_out(['error' => 'É necessário aceitar os termos'], 422);
    }

    $diaVenc = (int)($input['dia_vencimento_mensalidade'] ?? $input['dia_vencimento'] ?? 0);

    $prop = $propSvc->porToken($token);
    if (!$prop) {
        json_out(['error' => 'Proposta não encontrada'], 404);
    }

    $estado = $propSvc->calcularEstadoPublico($prop);
    if ($estado === 'aprovado') {
        json_out(['error' => 'Esta proposta já foi aprovada'], 409);
    }
    if ($estado === 'expirado') {
        json_out(['error' => 'Proposta expirada. Solicite uma nova proposta à AquaIOT.'], 422);
    }
    if ($estado !== 'disponivel') {
        json_out(['error' => 'Proposta não disponível para assinatura'], 422);
    }

    $orcId = (int)$prop['orcamento_id'];
    $propId = (int)$prop['id'];
    $mensal = max(0, (float)($prop['mensalidade_proposta'] ?? 0));

    if ($mensal > 0) {
        if (!prop_dia_vencimento_valido($diaVenc)) {
            json_out(['error' => 'Escolha o dia de vencimento da mensalidade: 5, 10 ou 15'], 422);
        }
    } else {
        $diaVenc = 0;
    }

    $pdo->beginTransaction();
    try {
        $telFmt = strlen($telefone) === 11
            ? '(' . substr($telefone, 0, 2) . ') ' . substr($telefone, 2, 5) . '-' . substr($telefone, 7)
            : (strlen($telefone) === 10
                ? '(' . substr($telefone, 0, 2) . ') ' . substr($telefone, 2, 4) . '-' . substr($telefone, 6)
                : $telefone);
        $setsProp = "status='aprovado', aprovado_em=NOW(), nome_assinante=?, ip_aprovacao=?";
        $paramsProp = [$nome, $ip];
        if (prop_coluna_existe($pdo, 'prop_propostas', 'assinante_email')) {
            $setsProp .= ', assinante_email=?, assinante_telefone=?';
            $paramsProp[] = $email;
            $paramsProp[] = $telFmt;
        }
        if ($diaVenc > 0 && prop_coluna_existe($pdo, 'prop_propostas', 'dia_vencimento_mensalidade')) {
            $setsProp .= ', dia_vencimento_mensalidade=?';
            $paramsProp[] = $diaVenc;
        }
        $paramsProp[] = $propId;
        $pdo->prepare("UPDATE prop_propostas SET {$setsProp} WHERE id=?")->execute($paramsProp);

        $setsOrc = "status='aprovado', aprovado_em=NOW(), ip_aprovacao=?,
             nome_assinante=?, cliente_contato=?, cliente_telefone=?, atualizado_em=NOW()";
        $paramsOrc = [$ip, $nome, $email, $telFmt];
        if ($diaVenc > 0 && prop_coluna_existe($pdo, 'orc_orcamentos', 'dia_vencimento_mensalidade')) {
            $setsOrc .= ', dia_vencimento_mensalidade=?';
            $paramsOrc[] = $diaVenc;
        }
        $paramsOrc[] = $orcId;
        $pdo->prepare("UPDATE orc_orcamentos SET {$setsOrc} WHERE id=?")->execute($paramsOrc);

        $histDesc = 'Proposta comercial aprovada online por "' . $nome . '"';
        if ($diaVenc > 0) {
            $histDesc .= ' — vencimento da mensalidade no dia ' . $diaVenc;
        }
        $pdo->prepare(
            'INSERT INTO orc_historico (orcamento_id, usuario_id, usuario_nome, tipo, descricao) VALUES (?,?,?,?,?)'
        )->execute([
            $orcId,
            null,
            $nome,
            'aprovado_cliente',
            $histDesc,
        ]);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        error_log('[prop_aprovar] ' . $e->getMessage());
        json_out(['error' => 'Erro ao registrar aprovação'], 500);
    }

    $vendedorComissao = PropostaService::vendedorIdEfetivo($prop);
    if ($vendedorComissao > 0) {
        if (!function_exists('orc_gerar_comissoes')) {
            require_once __DIR__ . '/orcamento.php';
        }
        orc_gerar_comissoes($orcId, $vendedorComissao, $pdo);
    }

    if (!empty($prop['condominio_id'] ?? null)) {
        $condId = (int)$prop['condominio_id'];
    } else {
        $cst = $pdo->prepare('SELECT condominio_id FROM orc_orcamentos WHERE id = ?');
        $cst->execute([$orcId]);
        $condId = (int)($cst->fetchColumn() ?: 0);
    }
    if ($condId && $mensal > 0 && $diaVenc > 0) {
        $venc = prop_proximo_vencimento_mensalidade($diaVenc);
        $numero = (string)$prop['numero'];
        $pdo->prepare(
            "INSERT INTO fin_cobrancas (condominio_id,competencia,valor,vencimento,status,observacao) VALUES (?,?,?,?,'pendente',?)"
        )->execute([
            $condId,
            date('Y-m'),
            $mensal,
            $venc,
            'Mensalidade proposta ' . $numero . ' (venc. dia ' . $diaVenc . ')',
        ]);
    }

    json_out(['ok' => true]);
}
