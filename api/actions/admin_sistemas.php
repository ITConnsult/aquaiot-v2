<?php
// Listar todos os sistemas disponíveis na API Monitron (para o admin vincular)
if ($action === 'admin_sistemas_monitron') {
    require_admin();
    $pdo = db();
    $forceFresh = !empty($_GET['refresh']);

    // Cache de 2 minutos na aq_config — evita bloquear workers PHP aguardando API lenta
    if (!$forceFresh) {
        $cached = $pdo->query("SELECT token, expira_em FROM aq_config WHERE chave = 'cache_sistemas_monitron' LIMIT 1")->fetch();
        if ($cached && strtotime($cached['expira_em']) > time()) {
            $data = json_decode($cached['token'], true);
            if ($data && !empty($data['sistemas'])) {
                // Re-merge alias e ativo do banco a cada HIT — o alias pode ter sido alterado após o cache ser gravado
                $codigos = array_column($data['sistemas'], 'codigo');
                $ph = implode(',', array_fill(0, count($codigos), '?'));
                $aRows = $pdo->prepare("SELECT sistema_codigo, alias, ativo FROM aq_condominio_sistemas WHERE sistema_codigo IN ($ph)");
                $aRows->execute($codigos);
                $dbMap = [];
                foreach ($aRows->fetchAll(PDO::FETCH_ASSOC) as $ar) {
                    $dbMap[$ar['sistema_codigo']] = ['alias' => $ar['alias'], 'ativo' => (int)$ar['ativo']];
                }
                // Fallback aq_config para sistemas não vinculados a nenhum condomínio
                $unlinked = array_values(array_diff($codigos, array_keys($dbMap)));
                if ($unlinked) {
                    $cfKeys = array_map(fn($c) => 'ativo_s_' . $c, $unlinked);
                    $ph2 = implode(',', array_fill(0, count($cfKeys), '?'));
                    $cfRows = $pdo->prepare("SELECT chave, token FROM aq_config WHERE chave IN ($ph2)");
                    $cfRows->execute($cfKeys);
                    foreach ($cfRows->fetchAll(PDO::FETCH_ASSOC) as $cr) {
                        $cod = (int)str_replace('ativo_s_', '', $cr['chave']);
                        $dbMap[$cod] = ['alias' => null, 'ativo' => (int)$cr['token']];
                    }
                }
                $data['sistemas'] = array_map(function($s) use ($dbMap) {
                    $m = $dbMap[$s['codigo']] ?? [];
                    $s['alias'] = $m['alias'] ?? null;
                    $s['ativo'] = isset($m['ativo']) ? (bool)$m['ativo'] : true;
                    return $s;
                }, $data['sistemas']);
            }
            if ($data) { header('X-Cache: HIT'); json_out($data); }
        }
    }

    $token = monitron_token();

    // Busca /sistema/lista e /local/lista em paralelo
    $mh = curl_multi_init();
    $chs = [];
    foreach (['sistemas' => '/sistema/lista', 'locais' => '/local/lista'] as $key => $path) {
        $ch = curl_init(MONITRON_BASE . $path);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . $token, 'Accept: application/json'],
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_HTTP_VERSION   => CURL_HTTP_VERSION_1_1,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        curl_multi_add_handle($mh, $ch);
        $chs[$key] = $ch;
    }
    $running = null;
    do {
        curl_multi_exec($mh, $running);
        if ($running) curl_multi_select($mh, 0.5);
    } while ($running > 0);

    $responses = [];
    foreach ($chs as $key => $ch) {
        $body = curl_multi_getcontent($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $responses[$key] = ['ok' => $code >= 200 && $code < 400, 'data' => json_decode($body, true) ?? []];
        curl_multi_remove_handle($mh, $ch);
        curl_close($ch);
    }
    curl_multi_close($mh);

    // Se API falhou, serve cache antigo (stale) se existir
    if (!$responses['sistemas']['ok']) {
        $stale = $pdo->query("SELECT token FROM aq_config WHERE chave = 'cache_sistemas_monitron' LIMIT 1")->fetch();
        if ($stale) { header('X-Cache: STALE'); json_out(json_decode($stale['token'], true)); }
        json_out(['error' => 'Erro ao buscar sistemas — tente novamente'], 502);
    }

    $locais = [];
    if ($responses['locais']['ok']) {
        foreach ($responses['locais']['data']['locais'] ?? [] as $l) $locais[$l['codigo']] = $l['nome'];
    } else {
        // Retry sequencial — primeira conexão do Monitron pode falhar em paralelo
        $rl = monitron('GET', '/local/lista', [], $token);
        if ($rl['ok']) {
            foreach ($rl['data']['locais'] ?? [] as $l) $locais[$l['codigo']] = $l['nome'];
        }
    }

    $sistemas = array_map(function($s) use ($locais) {
        $s['local_nome'] = $locais[$s['fk_local'] ?? ''] ?? 'Sem local';
        return $s;
    }, $responses['sistemas']['data']['sistemas'] ?? []);

    // Mescla alias e ativo do banco (aq_condominio_sistemas)
    $codigos = array_column($sistemas, 'codigo');
    $dbMap = [];
    if ($codigos) {
        $ph = implode(',', array_fill(0, count($codigos), '?'));
        $aRows = $pdo->prepare("SELECT sistema_codigo, alias, ativo FROM aq_condominio_sistemas WHERE sistema_codigo IN ($ph)");
        $aRows->execute($codigos);
        foreach ($aRows->fetchAll(PDO::FETCH_ASSOC) as $ar) {
            $dbMap[$ar['sistema_codigo']] = ['alias' => $ar['alias'], 'ativo' => (int)$ar['ativo']];
        }
        // Fallback aq_config para sistemas não vinculados a nenhum condomínio
        $unlinked = array_values(array_diff($codigos, array_keys($dbMap)));
        if ($unlinked) {
            $cfKeys = array_map(fn($c) => 'ativo_s_' . $c, $unlinked);
            $ph2 = implode(',', array_fill(0, count($cfKeys), '?'));
            $cfRows = $pdo->prepare("SELECT chave, token FROM aq_config WHERE chave IN ($ph2)");
            $cfRows->execute($cfKeys);
            foreach ($cfRows->fetchAll(PDO::FETCH_ASSOC) as $cr) {
                $cod = (int)str_replace('ativo_s_', '', $cr['chave']);
                $dbMap[$cod] = ['alias' => null, 'ativo' => (int)$cr['token']];
            }
        }
    }
    $sistemas = array_map(function($s) use ($dbMap) {
        $m = $dbMap[$s['codigo']] ?? [];
        $s['alias'] = $m['alias'] ?? null;
        $s['ativo'] = isset($m['ativo']) ? (bool)$m['ativo'] : true;
        return $s;
    }, $sistemas);

    $payload = ['sistemas' => $sistemas];
    // Só grava cache se locais foram obtidos para não envenenar com "Sem local" em tudo
    if (!empty($locais)) {
        $pdo->prepare("INSERT INTO aq_config (chave, token, expira_em) VALUES (?,?,?) ON DUPLICATE KEY UPDATE token=VALUES(token), expira_em=VALUES(expira_em)")
            ->execute(['cache_sistemas_monitron', json_encode($payload), date('Y-m-d H:i:s', time() + 120)]);
    }

    header('X-Cache: MISS');
    json_out($payload);
}

// Locais com seus sistemas agrupados
// Fix: busca /local/lista e /sistema/lista em paralelo (2 requests) em vez de N+1
if ($action === 'admin_locais') {
    require_admin();
    $token = monitron_token();

    $mh = curl_multi_init();
    $chs = [];
    foreach (['locais' => '/local/lista', 'sistemas' => '/sistema/lista'] as $key => $path) {
        $ch = curl_init(MONITRON_BASE . $path);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . $token, 'Accept: application/json'],
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_HTTP_VERSION   => CURL_HTTP_VERSION_1_1,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        curl_multi_add_handle($mh, $ch);
        $chs[$key] = $ch;
    }
    $running = null;
    do { curl_multi_exec($mh, $running); if ($running) curl_multi_select($mh, 0.5); } while ($running > 0);

    $responses = [];
    foreach ($chs as $key => $ch) {
        $body = curl_multi_getcontent($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $responses[$key] = ['ok' => $code >= 200 && $code < 400, 'data' => json_decode($body, true) ?? []];
        curl_multi_remove_handle($mh, $ch);
        curl_close($ch);
    }
    curl_multi_close($mh);

    if (!$responses['locais']['ok']) json_out(['error' => 'Erro ao buscar locais'], 502);

    // Agrupa sistemas por fk_local localmente — zero requests adicionais
    $sistemasPorLocal = [];
    foreach ($responses['sistemas']['data']['sistemas'] ?? [] as $s) {
        $fk = $s['fk_local'] ?? null;
        if ($fk !== null) $sistemasPorLocal[$fk][] = $s;
    }

    $locais = $responses['locais']['data']['locais'] ?? [];
    foreach ($locais as &$local) {
        $local['sistemas'] = $sistemasPorLocal[$local['codigo']] ?? [];
    }
    unset($local);

    json_out(['locais' => $locais]);
}

// Listar permissões de um cliente (inclui perfil_id e nome do perfil)
if ($action === 'admin_permissoes') {
    require_admin();
    $id = intval($_GET['cliente_id'] ?? 0);
    if (!$id) json_out(['error' => 'ID inválido'], 400);
    $st = db()->prepare(
        'SELECT p.sistema_codigo, p.sistema_nome, p.papel, p.local_nome,
                p.perfil_id, pf.nome AS perfil_nome, pf.slug AS perfil_slug
         FROM aq_permissoes p
         LEFT JOIN aq_perfis pf ON pf.id = p.perfil_id
         WHERE p.cliente_id = ?
         ORDER BY p.local_nome, p.sistema_nome'
    );
    $st->execute([$id]);
    json_out(['permissoes' => $st->fetchAll()]);
}

// Salvar permissões de um cliente (substitui todas) — agora usa perfil_id
if ($action === 'admin_salvar_permissoes') {
    require_admin();
    $cliente_id = intval($input['cliente_id'] ?? 0);
    $sistemas   = $input['sistemas'] ?? [];
    if (!$cliente_id) json_out(['error' => 'ID inválido'], 400);

    $pdo = db();

    // Valida que todos os perfil_id existem
    $perfisValidos = array_column(
        $pdo->query('SELECT id FROM aq_perfis')->fetchAll(), 'id'
    );

    // Antes/depois para a auditoria: sistema => perfil.
    $permAudit = function () use ($pdo, $cliente_id): array {
        $st = $pdo->prepare('SELECT sistema_codigo, sistema_nome, papel FROM aq_permissoes WHERE cliente_id = ? ORDER BY sistema_codigo');
        $st->execute([$cliente_id]);
        $out = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $p) {
            $out[$p['sistema_codigo'] . ' ' . $p['sistema_nome']] = $p['papel'];
        }
        return $out;
    };
    $permAntes = $permAudit();

    $pdo->beginTransaction();
    try {
        $pdo->prepare('DELETE FROM aq_permissoes WHERE cliente_id = ?')->execute([$cliente_id]);
        if ($sistemas) {
            // Bulk INSERT — 1 query para N sistemas ao invés de N queries
            $placeholders = implode(',', array_fill(0, count($sistemas), '(?,?,?,?,?,?,?)'));
            $values = [];
            // Busca slug do perfil para preencher campo papel (compatibilidade)
            $slugMap = [];
            foreach ($pdo->query('SELECT id, slug FROM aq_perfis')->fetchAll() as $pf) {
                $slugMap[$pf['id']] = $pf['slug'];
            }
            // perfil_id padrão = síndico (id=1)
            $defaultPerfil = $pdo->query("SELECT id FROM aq_perfis WHERE slug='sindico' LIMIT 1")->fetchColumn() ?: 1;
            foreach ($sistemas as $s) {
                $perfil_id = in_array(intval($s['perfil_id'] ?? 0), $perfisValidos, true)
                    ? intval($s['perfil_id'])
                    : $defaultPerfil;
                $papel = $slugMap[$perfil_id] ?? 'sindico';
                $values[] = $cliente_id;
                $values[] = intval($s['codigo']);
                $values[] = $s['nome']       ?? '';
                $values[] = $papel;
                $values[] = $perfil_id;
                $values[] = $s['local_cod']  ?? null;
                $values[] = $s['local_nome'] ?? null;
            }
            $pdo->prepare("INSERT INTO aq_permissoes (cliente_id, sistema_codigo, sistema_nome, papel, perfil_id, local_codigo, local_nome) VALUES {$placeholders}")
                ->execute($values);
        }
        $pdo->commit();
        $permDepois = $permAudit();
        $permMud = [];
        foreach (array_unique(array_merge(array_keys($permAntes), array_keys($permDepois))) as $k) {
            if (($permAntes[$k] ?? null) !== ($permDepois[$k] ?? null)) {
                $permMud['sistema ' . $k] = [$permAntes[$k] ?? null, $permDepois[$k] ?? null];
            }
        }
        $stNome = $pdo->prepare('SELECT nome FROM aq_clientes WHERE id = ?');
        $stNome->execute([$cliente_id]);
        audit_log(['id' => $_SESSION['aq_id'] ?? 0, 'nome' => $_SESSION['aq_nome'] ?? 'Admin'], 'salvar_permissoes', 'cliente', (string)$cliente_id, (string) $stNome->fetchColumn(), ['sistemas' => count($sistemas)], $permMud);
        json_out(['ok' => true, 'vinculados' => count($sistemas)]);
    } catch (Exception $e) {
        $pdo->rollBack();
        json_out(['error' => 'Erro ao salvar permissões'], 500);
    }
}

// ── CRUD DE PERFIS DE ACESSO ──────────────────────────────────────────────────

// Catálogo de ações disponíveis (label e categoria para o UI)
const ACOES_CATALOGO = [
    ['acao' => 'status',                  'label' => 'Status em tempo real (API)',    'categoria' => 'Monitoramento'],
    ['acao' => 'dashboard',               'label' => 'Painel de alarmes (API)',       'categoria' => 'Monitoramento'],
    ['acao' => 'nivel',                   'label' => 'Nível dos reservatórios',        'categoria' => 'Monitoramento'],
    ['acao' => 'consumo',                 'label' => 'Consumo e gráficos',             'categoria' => 'Monitoramento'],
    ['acao' => 'eventos',                 'label' => 'Eventos e histórico',            'categoria' => 'Monitoramento'],
    ['acao' => 'alertas_get',             'label' => 'Ver alertas',                   'categoria' => 'Monitoramento'],
    ['acao' => 'autonomia_get',           'label' => 'Autonomia hídrica',             'categoria' => 'Monitoramento'],
    ['acao' => 'push_subscribe',          'label' => 'Notificações push (por sistema)', 'categoria' => 'Monitoramento'],
    ['acao' => 'io_config_get',           'label' => 'Ver configuração de I/O',        'categoria' => 'Configurações'],
    ['acao' => 'sistema_config',          'label' => 'Configurações do sistema',       'categoria' => 'Configurações'],
    ['acao' => 'fatura_upload',           'label' => 'Enviar faturas',                'categoria' => 'Financeiro'],
    ['acao' => 'fatura_listar',           'label' => 'Ver faturas',                   'categoria' => 'Financeiro'],
    ['acao' => 'fatura_download',         'label' => 'Baixar faturas',                'categoria' => 'Financeiro'],
    ['acao' => 'resumo_mensal_computar',  'label' => 'Gerar resumo mensal',           'categoria' => 'Financeiro'],
    ['acao' => 'resumo_mensal_listar',    'label' => 'Ver resumos mensais',           'categoria' => 'Financeiro'],
    ['acao' => 'fatura_analisar',         'label' => 'Análise IA de fatura',          'categoria' => 'Inteligência Artificial'],
    ['acao' => 'ia_consumo_analisar',     'label' => 'Diagnóstico IA de consumo',     'categoria' => 'Inteligência Artificial'],
];

// Listar todos os perfis com suas ações
if ($action === 'admin_perfis_listar') {
    require_admin();
    $pdo = db();
    $perfis = $pdo->query('SELECT id, nome, slug, descricao, editavel, criado_em FROM aq_perfis ORDER BY id')->fetchAll();
    foreach ($perfis as &$p) {
        $ast = $pdo->prepare('SELECT acao FROM aq_perfis_acoes WHERE perfil_id = ?');
        $ast->execute([$p['id']]);
        $p['acoes'] = $ast->fetchAll(PDO::FETCH_COLUMN);
    }
    unset($p);
    json_out(['perfis' => $perfis, 'catalogo' => ACOES_CATALOGO]);
}

// Salvar/criar perfil (upsert)
if ($action === 'admin_perfil_salvar') {
    require_admin();
    $id      = intval($input['id'] ?? 0);
    $nome    = trim($input['nome'] ?? '');
    $desc    = trim($input['descricao'] ?? '');
    $acoes   = array_values(array_filter((array)($input['acoes'] ?? []), 'is_string'));
    if (!$nome) json_out(['error' => 'Nome obrigatório'], 400);

    // Valida ações contra catálogo
    $validas = array_column(ACOES_CATALOGO, 'acao');
    $acoes   = array_values(array_intersect($acoes, $validas));

    $pdo = db();
    $pdo->beginTransaction();
    try {
        if ($id) {
            // Verifica se é editável
            $editavel = $pdo->prepare('SELECT editavel FROM aq_perfis WHERE id = ?');
            $editavel->execute([$id]);
            $row = $editavel->fetch();
            if (!$row) json_out(['error' => 'Perfil não encontrado'], 404);
            // Perfis do sistema (editavel=0) podem ter ações alteradas, mas não podem ser renomeados
            if ($row['editavel']) {
                // Gera slug a partir do nome
                $slug = preg_replace('/[^a-z0-9_]/', '_', strtolower(iconv('UTF-8', 'ASCII//TRANSLIT', $nome)));
                $pdo->prepare('UPDATE aq_perfis SET nome=?, slug=?, descricao=? WHERE id=?')
                    ->execute([$nome, $slug, $desc, $id]);
            } else {
                $pdo->prepare('UPDATE aq_perfis SET descricao=? WHERE id=?')
                    ->execute([$desc, $id]);
            }
        } else {
            // Novo perfil
            $slug = preg_replace('/[^a-z0-9_]/', '_', strtolower(iconv('UTF-8', 'ASCII//TRANSLIT', $nome)));
            // Garante slug único
            $exists = $pdo->prepare('SELECT COUNT(*) FROM aq_perfis WHERE slug = ?');
            $exists->execute([$slug]);
            if ($exists->fetchColumn()) $slug .= '_' . time();
            $pdo->prepare('INSERT INTO aq_perfis (nome, slug, descricao, editavel) VALUES (?,?,?,1)')
                ->execute([$nome, $slug, $desc]);
            $id = intval($pdo->lastInsertId());
        }
        // Substitui ações do perfil
        $pdo->prepare('DELETE FROM aq_perfis_acoes WHERE perfil_id = ?')->execute([$id]);
        if ($acoes) {
            $ph = implode(',', array_fill(0, count($acoes), '(?,?)'));
            $vals = [];
            foreach ($acoes as $a) { $vals[] = $id; $vals[] = $a; }
            $pdo->prepare("INSERT INTO aq_perfis_acoes (perfil_id, acao) VALUES {$ph}")->execute($vals);
        }
        $pdo->commit();
        audit_log(['id' => $_SESSION['aq_id'] ?? 0, 'nome' => $_SESSION['aq_nome'] ?? 'Admin'], 'perfil_salvar', 'perfil', (string)$id, '', ['nome' => $nome, 'acoes' => count($acoes)]);
        json_out(['ok' => true, 'id' => $id]);
    } catch (Exception $e) {
        $pdo->rollBack();
        error_log('[admin_perfil_salvar] ' . $e->getMessage());
        json_out(['error' => 'Erro interno ao salvar perfil.'], 500);
    }
}

// Excluir perfil (apenas perfis editáveis e sem uso ativo)
if ($action === 'admin_perfil_excluir') {
    require_admin();
    rl_check('admin_perfil_excluir_' . (int)($_SESSION['aq_id'] ?? 0), 30, 3600, get_real_ip());
    $id = intval($input['id'] ?? 0);
    if (!$id) json_out(['error' => 'ID inválido'], 400);
    $pdo = db();
    $row = $pdo->prepare('SELECT editavel FROM aq_perfis WHERE id = ?');
    $row->execute([$id]);
    $p = $row->fetch();
    if (!$p) json_out(['error' => 'Perfil não encontrado'], 404);
    if (!$p['editavel']) json_out(['error' => 'Perfis padrão do sistema não podem ser excluídos'], 403);
    // Verifica se há permissões usando este perfil
    $uso = $pdo->prepare('SELECT COUNT(*) FROM aq_permissoes WHERE perfil_id = ?');
    $uso->execute([$id]);
    if ($uso->fetchColumn() > 0) json_out(['error' => 'Perfil em uso — remova as permissões que usam este perfil antes de excluí-lo'], 409);
    $pdo->prepare('DELETE FROM aq_perfis WHERE id = ?')->execute([$id]);
    audit_log(['id' => $_SESSION['aq_id'] ?? 0, 'nome' => $_SESSION['aq_nome'] ?? 'Admin'], 'perfil_excluir', 'perfil', (string)$id, '', []);
    json_out(['ok' => true]);
}

// Renomear sistema na API Monitron
if ($action === 'admin_sistema_alterar') {
    require_admin();
    $codigo = intval($input['codigo'] ?? 0);
    $nome   = trim($input['nome'] ?? '');
    if (!$codigo || !$nome) json_out(['error' => 'Código e nome são obrigatórios'], 400);
    $r = monitron('POST', '/sistema/alteracao', ['codigo' => $codigo, 'nome' => $nome], monitron_token());
    if ($r['ok']) json_out(['ok' => true, 'message' => $r['data']['message'] ?? 'Sistema renomeado']);
    json_out(['error' => $r['data']['message'] ?? 'Erro ao renomear'], 502);
}

// Alias local (apelido do sistema no dashboard — não altera Monitron)
if ($action === 'admin_sistema_alias_save') {
    require_admin();
    $codigo = intval($input['codigo'] ?? 0);
    $alias  = isset($input['alias']) ? trim($input['alias']) : null;
    if ($alias === '') $alias = null; // string vazia = limpar alias
    if (!$codigo) json_out(['error' => 'Código inválido'], 400);
    db()->prepare('UPDATE aq_condominio_sistemas SET alias = ? WHERE sistema_codigo = ?')
        ->execute([$alias, $codigo]);
    json_out(['ok' => true]);
}

// Renomear local na API Monitron
if ($action === 'admin_local_alterar') {
    require_admin();
    $codigo = intval($input['codigo'] ?? 0);
    $nome   = trim($input['nome'] ?? '');
    if (!$codigo || !$nome) json_out(['error' => 'Código e nome são obrigatórios'], 400);
    $r = monitron('POST', '/local/alteracao', ['codigo' => $codigo, 'nome' => $nome], monitron_token());
    if ($r['ok']) json_out(['ok' => true, 'message' => $r['data']['message'] ?? 'Local renomeado']);
    json_out(['error' => $r['data']['message'] ?? 'Erro ao renomear'], 502);
}

// ── ADMIN STATUS ALL (online/offline por sistema, paralelo) ───────────────────
if ($action === 'admin_status_all') {
    require_admin();
    $token = monitron_token();
    // monitron() já tem retry interno; /sistema/lista serve também como warmup TCP
    $r = monitron('GET', '/sistema/lista', [], $token);
    $sistemas = $r['data']['sistemas'] ?? [];
    if (empty($sistemas)) json_out(['status' => []]);

    $authHeader = ['Authorization: Bearer ' . $token, 'Accept: application/json'];
    $curlOpts   = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => $authHeader,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT        => 10,
        CURLOPT_SSL_VERIFYPEER => true,
    ];

    // Função auxiliar: executa batch curl_multi
    $runBatch = function(array $codigos) use ($curlOpts): array {
        $mh = curl_multi_init();
        $handles = [];
        foreach ($codigos as $codigo) {
            $ch = curl_init(MONITRON_BASE . '/status/' . $codigo);
            curl_setopt_array($ch, $curlOpts);
            curl_multi_add_handle($mh, $ch);
            $handles[$codigo] = $ch;
        }
        $running = null;
        do { curl_multi_exec($mh, $running); curl_multi_select($mh); } while ($running > 0);
        $out = [];
        foreach ($handles as $codigo => $ch) {
            $out[$codigo] = curl_multi_getcontent($ch);
            curl_multi_remove_handle($mh, $ch);
            curl_close($ch);
        }
        curl_multi_close($mh);
        return $out;
    };

    $codigos = array_column($sistemas, 'codigo');
    $raw     = $runBatch($codigos);

    // Detecta falhas (resposta vazia = timeout na primeira conexão) e faz retry
    $failed = [];
    foreach ($raw as $codigo => $body) {
        if (empty($body)) $failed[] = $codigo;
    }
    if (!empty($failed)) {
        $retried = $runBatch($failed);
        foreach ($retried as $codigo => $body) {
            $raw[$codigo] = $body;
        }
    }

    $result   = [];
    $updates  = [];
    $nivelSup = [];
    $nivelInf = [];
    foreach ($raw as $codigo => $body) {
        $data = json_decode($body, true) ?? [];
        $ss   = $data['status_sistema'] ?? [];
        $updates[$codigo]  = $data['data_update'] ?? null;
        // Online só com leitura recente (a Monitron devolve os últimos valores mesmo offline há meses).
        $result[$codigo]   = aquaiot_monitron_online(!empty($ss), $updates[$codigo]);
        $nivelSup[$codigo] = isset($ss['nivelPrcTanqueSuperior']) ? (float)$ss['nivelPrcTanqueSuperior'] : null;
        $nivelInf[$codigo] = isset($ss['nivelPrcTanqueInferior']) ? (float)$ss['nivelPrcTanqueInferior'] : null;
    }
    // MCX/MDR: complementar niveis a partir de mcx_leituras para sistemas offline na Monitron
    $pdo = db();
    $mcxRows = $pdo->query("
        SELECT l.sistema_codigo, l.ai01, d.ai01_reservatorio,
               d.cal_altura1, d.cal_valor1, d.cal_altura2, d.cal_valor2, d.reservatorio_altura
        FROM mcx_leituras l
        JOIN mcx_dispositivos d ON d.device_id = l.device_id
        JOIN (SELECT sistema_codigo, MAX(coletado_em) AS ts FROM mcx_leituras GROUP BY sistema_codigo) mx
          ON mx.sistema_codigo = l.sistema_codigo AND mx.ts = l.coletado_em
    ")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($mcxRows as $m) {
        $cod = (int)$m['sistema_codigo'];
        if ($m['cal_valor1'] !== null && $m['cal_valor2'] !== null
            && $m['cal_altura1'] !== null && $m['cal_altura2'] !== null
            && $m['reservatorio_altura'] !== null
            && (float)$m['cal_valor2'] != (float)$m['cal_valor1']
            && (float)$m['reservatorio_altura'] > 0) {
            $altura = (float)$m['cal_altura1']
                + ((float)$m['ai01'] - (float)$m['cal_valor1'])
                * ((float)$m['cal_altura2'] - (float)$m['cal_altura1'])
                / ((float)$m['cal_valor2'] - (float)$m['cal_valor1']);
            $pct = round($altura / (float)$m['reservatorio_altura'] * 100, 1);
            $pct = max(0, min(100, $pct));
            if (($m['ai01_reservatorio'] ?? 'superior') === 'superior') $nivelSup[$cod] = $pct;
            else                                                          $nivelInf[$cod] = $pct;
        }
    }
    json_out(['status' => $result, 'updates' => $updates, 'nivelSup' => $nivelSup, 'nivelInf' => $nivelInf]);
}

// ── STATUS DE SISTEMA ESPECÍFICO ─────────────────────────────────────────────
if ($action === 'admin_sistema_status') {
    require_admin();
    $codigo = intval($_GET['codigo'] ?? 0);
    if (!$codigo) json_out(['error' => 'Código inválido'], 400);
    $r = monitron('GET', "/status/{$codigo}", [], monitron_token());
    if (!$r['ok']) json_out(['error' => 'Erro ao buscar status'], 502);
    $s = $r['data']['status_sistema'] ?? null;
    if (!$s) json_out(['error' => 'Status não disponível'], 404);
    json_out([
        'ok'               => true,
        'EntradaAnalogica1' => $s['EntradaAnalogica1'] ?? null,
        'EntradaAnalogica2' => $s['EntradaAnalogica2'] ?? null,
        'data_update'      => $r['data']['data_update'] ?? null,
    ]);
}

// ── MONITRON STATUS (token info) ──────────────────────────────────────────────
if ($action === 'monitron_status') {
    require_admin();
    $pdo = db();
    $row = $pdo->query("SELECT token, expira_em FROM aq_config WHERE chave = 'monitron_token' LIMIT 1")->fetch();
    if ($row && strtotime($row['expira_em']) > time()) {
        $dias = ceil((strtotime($row['expira_em']) - time()) / 86400);
        // Avisa apenas quando o token está prestes a expirar (< 5 dias)
        if ($dias < 5) {
            json_out(['ok' => true, 'warning' => 'TOKEN_EXPIRING', 'message' => "Token Monitron expira em {$dias} dia(s)!", 'detected' => date('d/m/Y H:i', strtotime($row['expira_em']))]);
        }
    }
    json_out(['ok' => true]);
}

// ── API MONITRON: disponibilidade + registo de quedas (card Visão Geral) ─────
if ($action === 'admin_monitron_api_health') {
    require_admin();
    require_once dirname(__DIR__, 2) . '/lib/MonitronApiHealth.php';
    $result = aquaiot_monitron_api_health_run(db(), ['min_cache_sec' => 15, 'force' => false, 'notify' => false]);
    json_out($result['response']);
}

// ── MQTT / MCX: ingestão (card Visão Geral — atraso de leituras + heartbeat do coletor) ──
if ($action === 'admin_mqtt_ingest_health') {
    require_admin();
    $pdo = db();

    $nDev = (int) $pdo->query('SELECT COUNT(*) FROM mcx_dispositivos WHERE ativo = 1')->fetchColumn();
    if ($nDev < 1) {
        json_out([
            'ok'                      => true,
            'mode'                    => 'disabled',
            'status'                  => 'ok',
            'summary'                 => 'Nenhum dispositivo MCX/MDR ativo — ingestão MQTT não esperada.',
            'dispositivos'            => 0,
            'last_coletado_em'        => null,
            'data_age_minutes'        => null,
            'heartbeat_at'            => null,
            'heartbeat_age_minutes'   => null,
            'threshold_warn_data_min' => null,
            'threshold_crit_data_min' => null,
            'threshold_crit_hb_min'   => null,
        ]);
    }

    $lastTs = $pdo->query('SELECT MAX(coletado_em) AS ts FROM mcx_leituras')->fetchColumn();
    $lastTs = $lastTs ? (string) $lastTs : null;
    $dataAge = null;
    if ($lastTs) {
        $t = strtotime($lastTs);
        $dataAge = $t ? (time() - $t) / 60.0 : null;
    }

    $hbAt  = null;
    $hbAge = null;
    $tok   = $pdo->query("SELECT token FROM aq_config WHERE chave = 'hb_mqtt_collector' LIMIT 1")->fetchColumn();
    if ($tok) {
        $hbJson = json_decode((string) $tok, true);
        $hbAt   = isset($hbJson['at']) ? (string) $hbJson['at'] : null;
        if ($hbAt) {
            $ht = strtotime($hbAt);
            if ($ht) {
                $hbAge = (time() - $ht) / 60.0;
            }
        }
    }

    $warnData = (float) ($_ENV['MQTT_VG_WARN_MIN'] ?? 4);
    $critData = (float) ($_ENV['MQTT_VG_CRIT_MIN'] ?? 10);
    $critHb   = (float) ($_ENV['MQTT_VG_HB_CRIT_MIN'] ?? 4);

    $status  = 'ok';
    $summary = 'Leituras MCX a chegar normalmente.';
    if ($lastTs === null || $dataAge === null) {
        $status  = 'critical';
        $summary = 'Sem registos em mcx_leituras — verificar broker (Docker), dispositivos e coletor (Supervisor).';
    } elseif ($dataAge > $critData) {
        $status  = 'critical';
        $summary = 'Última leitura há ~' . (int) round($dataAge) . ' min — dados MQTT provavelmente parados.';
    } elseif ($hbAge !== null && $hbAge > $critHb) {
        // HB antigo com dados frescos: o processo está a inserir; falha típica era heartbeat via db()
        // separado da PDO do coletor. Não elevar a crítico só pelo HB neste caso.
        if ($dataAge !== null && $dataAge <= $warnData) {
            $status  = 'warn';
            $summary = 'Leituras recentes na BD; heartbeat em aq_config atrasado — após atualização do coletor, reinicie o serviço MQTT uma vez.';
        } else {
            $status  = 'critical';
            $summary = 'Coletor MQTT sem heartbeat há ~' . (int) round($hbAge) . ' min — verificar `supervisorctl status` / processo PHP.';
        }
    } elseif ($dataAge > $warnData) {
        $status  = 'warn';
        $summary = 'Última leitura com atraso (~' . (int) round($dataAge) . ' min) — confirmar publicação e rede.';
    } elseif ($hbAge !== null && $hbAge > 2.5) {
        $status  = 'warn';
        $summary = 'Heartbeat do coletor mais antigo que o habitual — verificar.';
    }

    json_out([
        'ok'                      => true,
        'mode'                    => 'active',
        'status'                  => $status,
        'summary'                 => $summary,
        'dispositivos'            => $nDev,
        'last_coletado_em'        => $lastTs,
        'data_age_minutes'        => $dataAge !== null ? round($dataAge, 2) : null,
        'heartbeat_at'            => $hbAt,
        'heartbeat_age_minutes'   => $hbAge !== null ? round($hbAge, 2) : null,
        'threshold_warn_data_min' => $warnData,
        'threshold_crit_data_min' => $critData,
        'threshold_crit_hb_min'   => $critHb,
    ]);
}

// ── SCORE DE SAÚDE (R5) ────────────────────────────────────────────────────
if ($action === 'admin_scores_get') {
    require_admin();
    $pdo = db();

    // Sistemas solicitados (vazio = todos)
    $codigos_param = $_GET['codigos'] ?? '';
    $codigos = array_filter(array_map('intval', explode(',', $codigos_param)));

    // 1) Disponibilidade: alertas dados_parados/congelados últimos 30 dias por sistema
    $disp_sql = "SELECT sistema_codigo, COUNT(*) AS cnt
        FROM aq_alertas_disparados
        WHERE tipo IN ('dados_sem_retorno','dados_congelados')
          AND criado_em >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        GROUP BY sistema_codigo";
    $disp = [];
    foreach ($pdo->query($disp_sql)->fetchAll() as $r) $disp[$r['sistema_codigo']] = (int)$r['cnt'];

    // 2) Nível médio sup últimos 3 meses
    $nivel_sql = "SELECT sistema_codigo, AVG(nivel_sup_medio) AS media
        FROM aq_resumo_mensal
        WHERE competencia >= DATE_FORMAT(DATE_SUB(NOW(), INTERVAL 3 MONTH),'%Y-%m')
          AND nivel_sup_medio IS NOT NULL
        GROUP BY sistema_codigo";
    $niveis = [];
    foreach ($pdo->query($nivel_sql)->fetchAll() as $r) $niveis[$r['sistema_codigo']] = (float)$r['media'];

    // 3) Falhas de bomba últimos 30 dias
    $bomba_sql = "SELECT sistema_codigo, COUNT(*) AS cnt
        FROM aq_alertas_disparados
        WHERE tipo IN ('bomba0_falha','bomba1_falha','bomba2_falha','surto_eletrico')
          AND criado_em >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        GROUP BY sistema_codigo";
    $bombas = [];
    foreach ($pdo->query($bomba_sql)->fetchAll() as $r) $bombas[$r['sistema_codigo']] = (int)$r['cnt'];

    // 4) Última manutenção (dias atrás)
    $manut_sql = "SELECT sistema_codigo, MAX(data_inicio) AS ultima
        FROM aq_manutencoes
        GROUP BY sistema_codigo";
    $manuts = [];
    foreach ($pdo->query($manut_sql)->fetchAll() as $r) {
        $manuts[$r['sistema_codigo']] = $r['ultima'] ? (int)floor((time() - strtotime($r['ultima'])) / 86400) : null;
    }

    // Busca todos os sistemas se não especificados
    if (empty($codigos)) {
        $rows = $pdo->query("SELECT DISTINCT sistema_codigo FROM aq_alertas_disparados
            UNION SELECT DISTINCT sistema_codigo FROM aq_resumo_mensal
            UNION SELECT DISTINCT sistema_codigo FROM aq_manutencoes")->fetchAll();
        $codigos = array_unique(array_column($rows, 'sistema_codigo'));
    }

    $scores = [];
    foreach ($codigos as $cod) {
        // Componente 1: Disponibilidade (25 pts)
        $d = $disp[$cod] ?? 0;
        $p1 = $d === 0 ? 25 : ($d <= 2 ? 20 : ($d <= 5 ? 13 : 5));

        // Componente 2: Nível médio sup (25 pts)
        if (isset($niveis[$cod])) {
            $n = $niveis[$cod];
            $p2 = $n >= 65 ? 25 : ($n >= 45 ? 20 : ($n >= 25 ? 13 : 5));
        } else {
            $p2 = 13; // neutro sem dados
        }

        // Componente 3: Saúde das bombas (25 pts)
        $b = $bombas[$cod] ?? 0;
        $p3 = $b === 0 ? 25 : ($b <= 2 ? 20 : ($b <= 5 ? 13 : 5));

        // Componente 4: Manutenção em dia (25 pts)
        $dias_manut = $manuts[$cod] ?? null;
        if ($dias_manut === null)         $p4 = 5;
        elseif ($dias_manut <= 30)        $p4 = 25;
        elseif ($dias_manut <= 90)        $p4 = 20;
        elseif ($dias_manut <= 180)       $p4 = 13;
        else                              $p4 = 7;

        $total = $p1 + $p2 + $p3 + $p4;
        $scores[$cod] = [
            'score'        => $total,
            'disponibilidade' => $p1,
            'nivel_medio'  => $p2,
            'bombas'       => $p3,
            'manutencao'   => $p4,
            'nivel_med_val'=> isset($niveis[$cod]) ? round($niveis[$cod], 1) : null,
            'dias_manut'   => $dias_manut,
        ];
    }

    json_out(['ok' => true, 'scores' => $scores]);
}

// ── SYNC HARDWARE TYPES (MCX/MDR) ────────────────────────────────────────────
// Detecta todos os sistemas cadastrados em aq_condominio_sistemas que são MCX ou MDR
// pela API Monitron e atualiza tipo_hardware + mcx_dispositivos automaticamente.
if ($action === 'admin_sync_hardware') {
    require_admin();

    $mqttTypes = [11 => 'mdr', 62 => 'mcx30'];

    $mr = monitron('GET', '/sistema/lista', [], monitron_token());
    if (!$mr['ok']) json_out(['error' => 'Erro ao buscar sistemas da Monitron'], 502);

    $monitronIdx = array_column($mr['data']['sistemas'] ?? [], null, 'codigo');

    // Todos os sistemas cadastrados no banco
    $rows = db()->query("SELECT sistema_codigo FROM aq_condominio_sistemas")->fetchAll(PDO::FETCH_COLUMN);

    $upsertMcx = db()->prepare("
        INSERT INTO mcx_dispositivos (device_id, sistema_codigo, label_ai01)
        VALUES (?, ?, 'Nível Reservatório Superior')
        ON DUPLICATE KEY UPDATE sistema_codigo = VALUES(sistema_codigo)
    ");
    $updateHw = db()->prepare("UPDATE aq_condominio_sistemas SET tipo_hardware = ? WHERE sistema_codigo = ?");

    $updated = []; $skipped = [];
    foreach ($rows as $cod) {
        $info = $monitronIdx[$cod] ?? null;
        if (!$info) { $skipped[] = $cod; continue; }

        $tipoCodigo = (int)($info['tiposistemaCodigo'] ?? 0);
        if (!isset($mqttTypes[$tipoCodigo])) continue; // Monitron normal — sem alteração

        $hw   = $mqttTypes[$tipoCodigo];
        $imei = strtoupper(trim($info['imei'] ?? ''));
        if (!$imei) { $skipped[] = $cod; continue; }

        $updateHw->execute([$hw, $cod]);
        $upsertMcx->execute([$imei, $cod]);
        $updated[] = ['sistema_codigo' => $cod, 'imei' => $imei, 'hw' => $hw, 'nome' => $info['idtexto']];
    }

    json_out(['ok' => true, 'atualizados' => $updated, 'sem_dados_monitron' => $skipped]);
}

// ── MCX DISPOSITIVO GET ───────────────────────────────────────────────────────
// Retorna configuração de calibração de um sistema MCX/MDR pelo sistema_codigo
if ($action === 'mcx_dispositivo_get') {
    require_admin();
    $codigo = intval($_GET['codigo'] ?? 0);
    if (!$codigo) json_out(['error' => 'Código inválido'], 400);

    $pdo = db();

    // Tipo de hardware do sistema
    $hw = $pdo->prepare('SELECT tipo_hardware FROM aq_condominio_sistemas WHERE sistema_codigo = ? LIMIT 1');
    $hw->execute([$codigo]);
    $hwRow = $hw->fetch();

    // Configuração MCX do dispositivo
    $st = $pdo->prepare('SELECT device_id, label_ai01, ai01_reservatorio, reservatorio_forma, reservatorio_lado_a, reservatorio_lado_b, reservatorio_raio, cal_altura1, cal_valor1, cal_altura2, cal_valor2, reservatorio_altura FROM mcx_dispositivos WHERE sistema_codigo = ? LIMIT 1');
    $st->execute([$codigo]);
    $row = $st->fetch();

    // Última leitura bruta (para ajudar na calibração)
    $ai01Atual = null;
    if ($row && $row['device_id']) {
        $lr = $pdo->prepare('SELECT ai01 FROM mcx_leituras WHERE device_id = ? ORDER BY id DESC LIMIT 1');
        $lr->execute([$row['device_id']]);
        $lrRow = $lr->fetch();
        if ($lrRow) $ai01Atual = (float)$lrRow['ai01'];
    }

    json_out([
        'ok'                  => true,
        'tipo_hardware'       => $hwRow['tipo_hardware']     ?? 'monitron',
        'device_id'           => $row['device_id']           ?? null,
        'label_ai01'          => $row['label_ai01']          ?? 'Nível Reservatório Superior',
        'ai01_reservatorio'   => $row['ai01_reservatorio']   ?? 'superior',
        'reservatorio_forma'  => $row['reservatorio_forma']  ?? 'retangular',
        'reservatorio_lado_a' => $row['reservatorio_lado_a'] !== null ? (float)$row['reservatorio_lado_a'] : null,
        'reservatorio_lado_b' => $row['reservatorio_lado_b'] !== null ? (float)$row['reservatorio_lado_b'] : null,
        'reservatorio_raio'   => $row['reservatorio_raio']   !== null ? (float)$row['reservatorio_raio']   : null,
        'cal_altura1'         => $row['cal_altura1']         !== null ? (float)$row['cal_altura1']         : null,
        'cal_valor1'          => $row['cal_valor1']          !== null ? (float)$row['cal_valor1']          : null,
        'cal_altura2'         => $row['cal_altura2']         !== null ? (float)$row['cal_altura2']         : null,
        'cal_valor2'          => $row['cal_valor2']          !== null ? (float)$row['cal_valor2']          : null,
        'reservatorio_altura' => $row['reservatorio_altura'] !== null ? (float)$row['reservatorio_altura'] : null,
        'ai01_atual'          => $ai01Atual,
    ]);
}

// ── MCX DISPOSITIVO SAVE ──────────────────────────────────────────────────────
// Salva calibração de dois pontos + altura total do reservatório
if ($action === 'mcx_dispositivo_save') {
    require_admin();
    $codigo  = intval($input['sistema_codigo'] ?? 0);
    $reserv  = in_array($input['ai01_reservatorio'] ?? '', ['superior','inferior'], true)
               ? $input['ai01_reservatorio'] : 'superior';
    $forma   = in_array($input['reservatorio_forma'] ?? '', ['retangular','cilindrico'], true)
               ? $input['reservatorio_forma'] : 'retangular';
    $label   = trim($input['label_ai01'] ?? 'Nível Reservatório Superior');
    $fv = fn($k) => isset($input[$k]) && $input[$k] !== '' ? (float)$input[$k] : null;
    $cal_altura1         = $fv('cal_altura1');
    $cal_valor1          = $fv('cal_valor1');
    $cal_altura2         = $fv('cal_altura2');
    $cal_valor2          = $fv('cal_valor2');
    $reservatorio_altura = $fv('reservatorio_altura');
    $lado_a              = $fv('reservatorio_lado_a');
    $lado_b              = $fv('reservatorio_lado_b');
    $raio                = $fv('reservatorio_raio');
    if (!$codigo) json_out(['error' => 'Código inválido'], 400);

    $pdo = db();
    $exists = $pdo->prepare('SELECT device_id FROM mcx_dispositivos WHERE sistema_codigo = ? LIMIT 1');
    $exists->execute([$codigo]);
    if ($exists->fetch()) {
        $pdo->prepare('UPDATE mcx_dispositivos SET ai01_reservatorio=?, reservatorio_forma=?, label_ai01=?, cal_altura1=?, cal_valor1=?, cal_altura2=?, cal_valor2=?, reservatorio_altura=?, reservatorio_lado_a=?, reservatorio_lado_b=?, reservatorio_raio=? WHERE sistema_codigo=?')
            ->execute([$reserv, $forma, $label, $cal_altura1, $cal_valor1, $cal_altura2, $cal_valor2, $reservatorio_altura, $lado_a, $lado_b, $raio, $codigo]);
    } else {
        $pdo->prepare('INSERT INTO mcx_dispositivos (device_id, sistema_codigo, label_ai01, ai01_reservatorio, reservatorio_forma, cal_altura1, cal_valor1, cal_altura2, cal_valor2, reservatorio_altura, reservatorio_lado_a, reservatorio_lado_b, reservatorio_raio) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)')
            ->execute(['', $codigo, $label, $reserv, $forma, $cal_altura1, $cal_valor1, $cal_altura2, $cal_valor2, $reservatorio_altura, $lado_a, $lado_b, $raio]);
    }

    audit_log(['id' => $_SESSION['aq_id'] ?? 0, 'nome' => $_SESSION['aq_nome'] ?? 'Admin'], 'mcx_dispositivo_save', 'sistema', (string)$codigo, '', ['min' => $min, 'max' => $max, 'reservatorio' => $reserv]);
    json_out(['ok' => true]);
}


// ── Ativar / desativar sistema ────────────────────────────────────────────────
if ($action === 'admin_sistema_ativo_save') {
    require_admin();
    $codigo = intval($input['codigo'] ?? 0);
    $ativo  = isset($input['ativo']) ? (int)(bool)$input['ativo'] : 1;
    if (!$codigo) json_out(['error' => 'Código inválido'], 400);
    $pdo = db();
    $stmt = $pdo->prepare("UPDATE aq_condominio_sistemas SET ativo = ? WHERE sistema_codigo = ?");
    $stmt->execute([$ativo, $codigo]);
    if ($stmt->rowCount() === 0) {
        // Sistema não vinculado a nenhum condomínio — persiste em aq_config como fallback
        $pdo->prepare("INSERT INTO aq_config (chave, token) VALUES (?,?) ON DUPLICATE KEY UPDATE token=VALUES(token)")
            ->execute(['ativo_s_' . $codigo, (string)$ativo]);
    }
    audit_log(['id' => $_SESSION['aq_id'] ?? 0, 'nome' => $_SESSION['aq_nome'] ?? 'Admin'], 'sistema_ativo_save', 'sistema', (string)$codigo, '', ['ativo' => $ativo]);
    json_out(['ok' => true]);
}
