<?php
// ═══════════════════════════════════════════════════════════════════════════
// ADMIN — Configuração, Manutenção, Renomear, Histórico
// ═══════════════════════════════════════════════════════════════════════════

// Extrai { configuracao, calibracao } do retorno do Monitron GET /config/{codigo}.
// Suporta formato aninhado { configuracao:{...}, calibracao:{...} }
// e formato plano { habilitaBomba1:..., calibracao:{...}, ... }.
function _parse_monitron_config(array $data): array {
    $cs = $data['config_sistema'] ?? [];
    if (isset($cs['configuracao'])) {
        return ['configuracao' => $cs['configuracao'], 'calibracao' => $cs['calibracao'] ?? null];
    }
    // Formato plano: separa calibracao dos demais campos
    $calibracao = $cs['calibracao'] ?? null;
    unset($cs['calibracao']);
    return ['configuracao' => $cs ?: [], 'calibracao' => $calibracao];
}

// Buscar configuração de um sistema
if ($action === 'admin_config_get') {
    require_admin();
    $codigo = intval($_GET['codigo'] ?? 0);
    if (!$codigo) json_out(['error' => 'Código inválido'], 400);
    $r = monitron('GET', "/config/{$codigo}", [], monitron_token());
    json_out($r['ok'] ? $r['data'] : ['error' => 'Erro ao buscar configuração'], $r['ok'] ? 200 : 502);
}

// Atualizar configuração de um sistema
if ($action === 'admin_config_update') {
    require_admin();
    $codigo     = intval($input['codigo'] ?? 0);
    $dataconfig = $input['dataconfig'] ?? null;
    if (!$codigo || !$dataconfig) json_out(['error' => 'Dados inválidos'], 400);
    // calibracao vem dentro do dataconfig (JS já inclui); se ausente, busca do Monitron para não perdê-la
    if (empty($dataconfig['calibracao'])) {
        $cfg_r = monitron('GET', "/config/{$codigo}", [], monitron_token());
        if ($cfg_r['ok']) {
            ['calibracao' => $cal] = _parse_monitron_config($cfg_r['data']);
            if ($cal) $dataconfig['calibracao'] = $cal;
        }
    }
    // Antes/depois para a auditoria (configuração atual no Monitron).
    $cfgAntes = [];
    $cfgAtual = monitron('GET', "/config/{$codigo}", [], monitron_token());
    if ($cfgAtual['ok'] && is_array($cfgAtual['data'])) {
        $cfgAntes = aquaiot_audit_achatar(_parse_monitron_config($cfgAtual['data']));
    }
    $r = monitron('POST', '/config/update', ['codigo' => $codigo, 'dataconfig' => $dataconfig], monitron_token());
    if ($r['ok']) {
        audit_log(['id' => $_SESSION['aq_id'] ?? 0, 'nome' => $_SESSION['aq_nome'] ?? 'Admin'],
            'config_update', 'sistema', (string)$codigo, '', ['campos' => array_keys((array)$dataconfig)],
            $cfgAntes ? aquaiot_audit_diff($cfgAntes, aquaiot_audit_achatar((array) $dataconfig)) : []);
        json_out(['ok' => true, 'message' => $r['data']['message'] ?? 'Configuração atualizada']);
    }
    json_out(['error' => $r['data']['message'] ?? 'Erro ao atualizar'], 502);
}

// Zerar contadores de bomba (horas e acionamentos) — enviado como one-shot ao dispositivo
if ($action === 'admin_zerar_bomba') {
    require_admin();
    $codigo = intval($input['codigo'] ?? 0);
    $bomba  = intval($input['bomba']  ?? 0);
    if (!$codigo || $bomba < 1 || $bomba > 3) json_out(['error' => 'Dados inválidos'], 400);
    // Busca config atual para não sobrescrever outros campos (inclusive calibração)
    $cfg_r = monitron('GET', "/config/{$codigo}", [], monitron_token());
    if (!$cfg_r['ok']) json_out(['error' => 'Erro ao buscar configuração atual'], 502);
    ['configuracao' => $configuracao, 'calibracao' => $calibracao] = _parse_monitron_config($cfg_r['data']);
    $configuracao["zerarBomba{$bomba}"] = 'S';
    $dataconfig = ['configuracao' => $configuracao];
    if ($calibracao) $dataconfig['calibracao'] = $calibracao;
    $r = monitron('POST', '/config/update', ['codigo' => $codigo, 'dataconfig' => $dataconfig], monitron_token());
    if ($r['ok']) {
        audit_log(['id' => $_SESSION['aq_id'] ?? 0, 'nome' => $_SESSION['aq_nome'] ?? 'Admin'],
            'zerar_bomba', 'sistema', (string)$codigo, '', ['bomba' => $bomba]);
        json_out(['ok' => true]);
    }
    json_out(['error' => $r['data']['message'] ?? 'Erro ao zerar contadores'], 502);
}

// Atualizar calibração dos sensores analógicos
if ($action === 'admin_calibracao_update') {
    require_admin();
    $codigo    = intval($input['codigo']    ?? 0);
    $calibracao = $input['calibracao'] ?? null;
    if (!$codigo || !$calibracao) json_out(['error' => 'Dados inválidos'], 400);
    // Busca config atual para enviar completo (não apenas a calibração)
    $cfg_r = monitron('GET', "/config/{$codigo}", [], monitron_token());
    if (!$cfg_r['ok']) json_out(['error' => 'Erro ao buscar configuração atual para merge'], 502);
    ['configuracao' => $configuracao] = _parse_monitron_config($cfg_r['data']);
    $dataconfig = ['configuracao' => $configuracao, 'calibracao' => $calibracao];
    $r = monitron('POST', '/config/update', ['codigo' => $codigo, 'dataconfig' => $dataconfig], monitron_token());
    if ($r['ok']) {
        audit_log(['id' => $_SESSION['aq_id'] ?? 0, 'nome' => $_SESSION['aq_nome'] ?? 'Admin'],
            'calibracao_update', 'sistema', (string)$codigo, '', []);
        json_out(['ok' => true, 'message' => $r['data']['message'] ?? 'Calibração atualizada']);
    }
    json_out(['error' => $r['data']['message'] ?? 'Erro ao atualizar calibração'], 502);
}

// Buscar manutenções de um sistema
if ($action === 'admin_manutencao_get') {
    require_admin();
    $codigo = intval($_GET['codigo'] ?? 0);
    if (!$codigo) json_out(['error' => 'Código inválido'], 400);
    $r = monitron('GET', "/manutencao/{$codigo}", [], monitron_token());
    json_out($r['ok'] ? $r['data'] : ['error' => 'Erro ao buscar manutenções'], $r['ok'] ? 200 : 502);
}

// Configurar manutenção de um sistema
if ($action === 'admin_manutencao_configurar') {
    require_admin();
    $codigo  = intval($input['codigo'] ?? 0);
    $tipo    = intval($input['fk_tipoManutencao'] ?? 0);
    $periodo = intval($input['periodoMeses'] ?? 0);
    if (!$codigo || !$tipo || !$periodo) json_out(['error' => 'Preencha todos os campos'], 400);
    $r = monitron('POST', '/manutencao/configurar', [
        'codigo'            => $codigo,
        'fk_tipoManutencao' => $tipo,
        'periodoMeses'      => $periodo,
    ], monitron_token());
    if ($r['ok']) json_out(['ok' => true]);
    json_out(['error' => $r['data']['message'] ?? 'Erro ao configurar manutenção'], 422);
}

// ── BACKUP DE CONFIGURAÇÃO ────────────────────────────────────────────────────
if ($action === 'admin_backup_salvar') {
    require_admin();
    $codigo      = intval($input['codigo'] ?? 0);
    $nome_backup = trim($input['nome_backup'] ?? '');
    $config_json = isset($input['config_json']) ? json_encode($input['config_json']) : null;
    $sis_nome    = trim($input['sistema_nome'] ?? '');
    $local_nome  = trim($input['local_nome']   ?? '') ?: null;
    if (!$codigo || !$nome_backup || !$config_json) json_out(['error' => 'Dados inválidos'], 400);
    // Se não veio local_nome do frontend, tenta buscar no banco
    if (!$local_nome) {
        $lrow = db()->prepare('SELECT local_nome FROM aq_permissoes WHERE sistema_codigo = ? AND local_nome IS NOT NULL LIMIT 1');
        $lrow->execute([$codigo]);
        $local_nome = $lrow->fetchColumn() ?: null;
    }
    db()->prepare('INSERT INTO aq_config_backups (sistema_codigo, sistema_nome, local_nome, nome_backup, config_json) VALUES (?,?,?,?,?)')
        ->execute([$codigo, $sis_nome, $local_nome, $nome_backup, $config_json]);
    json_out(['ok' => true, 'id' => db()->lastInsertId()]);
}

if ($action === 'admin_backup_listar') {
    require_admin();
    $rows = db()->query('SELECT id, sistema_codigo, sistema_nome, local_nome, nome_backup, criado_em FROM aq_config_backups ORDER BY criado_em DESC');
    json_out(['backups' => $rows->fetchAll()]);
}

if ($action === 'admin_backup_restaurar') {
    require_admin();
    rl_check('admin_backup_restaurar_' . (int)($_SESSION['aq_id'] ?? 0), 15, 3600, get_real_ip());
    $id = intval($input['id'] ?? 0);
    if (!$id) json_out(['error' => 'ID inválido'], 400);
    $row = db()->prepare('SELECT sistema_codigo, config_json FROM aq_config_backups WHERE id = ?');
    $row->execute([$id]);
    $backup = $row->fetch();
    if (!$backup) json_out(['error' => 'Backup não encontrado'], 404);
    $stored  = json_decode($backup['config_json'], true);
    $destino = intval($input['destino_codigo'] ?? 0) ?: (int)$backup['sistema_codigo'];

    // Extrai configuracao e calibracao do backup
    // Formato novo: { configuracao:{...}, calibracao:{...} }
    // Formato antigo: objeto plano (sem wrapper configuracao)
    if (isset($stored['configuracao'])) {
        $configuracao = $stored['configuracao'];
        $calibracao   = $stored['calibracao'] ?? null;
    } else {
        $calibracao   = $stored['calibracao'] ?? null;
        unset($stored['calibracao']);
        $configuracao = $stored; // retrocompatibilidade com backups antigos
    }

    // Se o backup não tiver calibração, busca do dispositivo destino para não perdê-la
    if (!$calibracao) {
        $cur_r = monitron('GET', "/config/{$destino}", [], monitron_token());
        if ($cur_r['ok']) {
            ['calibracao' => $calibracao] = _parse_monitron_config($cur_r['data']);
        }
    }

    // Envia no formato correto: dataconfig = { configuracao:{...}, calibracao:{...} }
    $dataconfig = ['configuracao' => $configuracao];
    if ($calibracao) $dataconfig['calibracao'] = $calibracao;
    $r = monitron('POST', '/config/update', ['codigo' => $destino, 'dataconfig' => $dataconfig], monitron_token());
    if (!$r['ok']) json_out(['error' => $r['data']['message'] ?? 'Erro ao restaurar configuração'], 502);

    audit_log(['id' => $_SESSION['aq_id'] ?? 0, 'nome' => $_SESSION['aq_nome'] ?? 'Admin'],
        'backup_restaurar', 'sistema', (string)$destino, '', ['backup_id' => $id, 'sistema_origem' => $backup['sistema_codigo'], 'tem_calibracao' => !empty($calibracao)]);
    json_out(['ok' => true, 'message' => 'Configuração' . ($calibracao ? ' e calibração restauradas' : ' restaurada') . ' com sucesso!']);
}

if ($action === 'admin_backup_excluir') {
    require_admin();
    rl_check('admin_backup_excluir_' . (int)($_SESSION['aq_id'] ?? 0), 60, 3600, get_real_ip());
    $id = intval($input['id'] ?? 0);
    if (!$id) json_out(['error' => 'ID inválido'], 400);
    $bkRow = db()->prepare('SELECT nome_backup, sistema_codigo FROM aq_config_backups WHERE id = ?');
    $bkRow->execute([$id]);
    $bk = $bkRow->fetch();
    db()->prepare('DELETE FROM aq_config_backups WHERE id = ?')->execute([$id]);
    audit_log(['id' => $_SESSION['aq_id'] ?? 0, 'nome' => $_SESSION['aq_nome'] ?? 'Admin'],
        'backup_excluir', 'sistema', (string)($bk['sistema_codigo'] ?? ''), $bk['nome_backup'] ?? '', ['backup_id' => $id]);
    json_out(['ok' => true]);
}

// ── ALERTAS CONFIGURÁVEIS POR SISTEMA ─────────────────────────────────────────
if ($action === 'admin_alertas_get') {
    require_admin();
    $codigo = intval($_GET['sistema'] ?? 0);
    if (!$codigo) json_out(['error' => 'Código inválido'], 400);
    $stmt = db()->prepare('SELECT nivel_sup_warn, nivel_sup_crit, nivel_inf_warn, nivel_inf_crit,
        vazamento_noturno_ativo, vazamento_noturno_lh, vazamento_diario_ativo, vazamento_diario_fator,
        wan_offline_ativo, wan_offline_duration_min, bomba_falha_ativo,
        manutencao_ativo, manutencao_inicio, manutencao_fim, dados_parados_ativo,
        capacidade_m3_sup, capacidade_m3_inf, consumo_diario_m3,
        autonomia_aviso_h, autonomia_critico_h
        FROM aq_alertas WHERE sistema_codigo = ?');
    $stmt->execute([$codigo]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [
        'nivel_sup_warn' => 25, 'nivel_sup_crit' => 15, 'nivel_inf_warn' => 25, 'nivel_inf_crit' => 15,
        'vazamento_noturno_ativo' => 1, 'vazamento_noturno_lh' => 20,
        'vazamento_diario_ativo'  => 1, 'vazamento_diario_fator' => '2.0',
        'wan_offline_ativo' => 1, 'wan_offline_duration_min' => 10, 'bomba_falha_ativo' => 1,
        'manutencao_ativo' => 0, 'manutencao_inicio' => null, 'manutencao_fim' => null,
        'dados_parados_ativo' => 1, 'capacidade_m3_sup' => null, 'capacidade_m3_inf' => null,
        'consumo_diario_m3' => null, 'autonomia_aviso_h' => 12, 'autonomia_critico_h' => 6,
    ];
    require_once __DIR__ . '/../../lib/AlertasPolitica.php';
    $row = aquaiot_alertas_mescla_niveis_com_defaults(db(), $row);
    // Verifica se tem Mikrotik vinculado
    $stMik = db()->prepare('SELECT COUNT(*) FROM rede_dispositivos d
        JOIN rede_dispositivos_sistemas ds ON ds.dispositivo_id = d.id
        WHERE ds.sistema_codigo = ? AND d.ativo = 1');
    $stMik->execute([$codigo]);
    $row['tem_mikrotik'] = (int)$stMik->fetchColumn() > 0;

    $pdo = db();
    $row['alertas_politicas_efetivas']   = [];
    $row['alertas_politicas_tabela_ok'] = false;
    $row['alertas_defaults_globais']    = null;
    try {
        if ((bool) $pdo->query("SHOW TABLES LIKE 'aq_alertas_politica'")->fetchColumn()) {
            $row['alertas_politicas_tabela_ok'] = true;
            $row['alertas_politicas_efetivas']  = aquaiot_alertas_politica_para_admin($pdo, $codigo);
        }
        if ((bool) $pdo->query("SHOW TABLES LIKE 'aq_alertas_defaults'")->fetchColumn()) {
            $stDef = $pdo->query('SELECT cooldown_min_padrao, nivel_sup_warn, nivel_sup_crit, nivel_inf_warn, nivel_inf_crit FROM aq_alertas_defaults WHERE id = 1 LIMIT 1');
            if ($stDef) {
                $row['alertas_defaults_globais'] = $stDef->fetch(PDO::FETCH_ASSOC) ?: null;
            }
        }
    } catch (Throwable $e) {
    }

    json_out(['ok' => true] + $row);
}

if ($action === 'admin_alertas_save') {
    require_admin();
    $codigo        = intval($input['sistema_codigo'] ?? 0);
    $sup_warn      = max(1, min(99, intval($input['nivel_sup_warn'] ?? 25)));
    $sup_crit      = max(1, min(99, intval($input['nivel_sup_crit'] ?? 15)));
    $inf_warn      = max(1, min(99, intval($input['nivel_inf_warn'] ?? 25)));
    $inf_crit      = max(1, min(99, intval($input['nivel_inf_crit'] ?? 15)));
    if ($sup_crit >= $sup_warn) {
        json_out(['error' => 'Reservatório superior: o crítico deve ser menor que o aviso (% crítico < % aviso).'], 400);
    }
    if ($inf_crit >= $inf_warn) {
        json_out(['error' => 'Reservatório inferior: o crítico deve ser menor que o aviso (% crítico < % aviso).'], 400);
    }
    $vaz_not_ativo = empty($input['vazamento_noturno_ativo']) ? 0 : 1;
    $vaz_not_lh    = max(1, min(9999, intval($input['vazamento_noturno_lh'] ?? 20)));
    $vaz_dia_ativo = empty($input['vazamento_diario_ativo'])  ? 0 : 1;
    $vaz_dia_fator = max(1.1, min(10.0, (float)($input['vazamento_diario_fator'] ?? 2.0)));
    $wan_ativo       = empty($input['wan_offline_ativo'])       ? 0 : 1;
    $wan_dur         = max(1, min(120, intval($input['wan_offline_duration_min'] ?? 10)));
    $bomba_ativo     = empty($input['bomba_falha_ativo'])       ? 0 : 1;
    $man_ativo       = empty($input['manutencao_ativo'])        ? 0 : 1;
    $man_inicio      = !empty($input['manutencao_inicio']) ? $input['manutencao_inicio'] : null;
    $man_fim         = !empty($input['manutencao_fim'])    ? $input['manutencao_fim']    : null;
    $dados_parados   = empty($input['dados_parados_ativo'])     ? 0 : 1;
    $cap_sup      = isset($input['capacidade_m3_sup']) && $input['capacidade_m3_sup'] !== '' ? max(0, (float)$input['capacidade_m3_sup']) : null;
    $cap_inf      = isset($input['capacidade_m3_inf']) && $input['capacidade_m3_inf'] !== '' ? max(0, (float)$input['capacidade_m3_inf']) : null;
    $cons_diario  = isset($input['consumo_diario_m3']) && $input['consumo_diario_m3'] !== '' ? max(0, (float)$input['consumo_diario_m3']) : null;
    $aut_aviso    = max(1, min(720, intval($input['autonomia_aviso_h']   ?? 12)));
    $aut_critico  = max(1, min(720, intval($input['autonomia_critico_h'] ?? 6)));
    if (!$codigo) json_out(['error' => 'Código inválido'], 400);
    db()->prepare("INSERT INTO aq_alertas
        (sistema_codigo, nivel_sup_warn, nivel_sup_crit, nivel_inf_warn, nivel_inf_crit,
         vazamento_noturno_ativo, vazamento_noturno_lh, vazamento_diario_ativo, vazamento_diario_fator,
         wan_offline_ativo, wan_offline_duration_min, bomba_falha_ativo,
         manutencao_ativo, manutencao_inicio, manutencao_fim, dados_parados_ativo,
         capacidade_m3_sup, capacidade_m3_inf, consumo_diario_m3,
         autonomia_aviso_h, autonomia_critico_h)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
        ON DUPLICATE KEY UPDATE
            nivel_sup_warn=VALUES(nivel_sup_warn), nivel_sup_crit=VALUES(nivel_sup_crit),
            nivel_inf_warn=VALUES(nivel_inf_warn),  nivel_inf_crit=VALUES(nivel_inf_crit),
            vazamento_noturno_ativo=VALUES(vazamento_noturno_ativo),
            vazamento_noturno_lh=VALUES(vazamento_noturno_lh),
            vazamento_diario_ativo=VALUES(vazamento_diario_ativo),
            vazamento_diario_fator=VALUES(vazamento_diario_fator),
            wan_offline_ativo=VALUES(wan_offline_ativo),
            wan_offline_duration_min=VALUES(wan_offline_duration_min),
            bomba_falha_ativo=VALUES(bomba_falha_ativo),
            manutencao_ativo=VALUES(manutencao_ativo),
            manutencao_inicio=VALUES(manutencao_inicio),
            manutencao_fim=VALUES(manutencao_fim),
            dados_parados_ativo=VALUES(dados_parados_ativo),
            capacidade_m3_sup=VALUES(capacidade_m3_sup),
            capacidade_m3_inf=VALUES(capacidade_m3_inf),
            consumo_diario_m3=VALUES(consumo_diario_m3),
            autonomia_aviso_h=VALUES(autonomia_aviso_h),
            autonomia_critico_h=VALUES(autonomia_critico_h),
            atualizado_em=NOW()")
        ->execute([$codigo, $sup_warn, $sup_crit, $inf_warn, $inf_crit,
                   $vaz_not_ativo, $vaz_not_lh, $vaz_dia_ativo, $vaz_dia_fator,
                   $wan_ativo, $wan_dur, $bomba_ativo, $man_ativo, $man_inicio, $man_fim,
                   $dados_parados, $cap_sup, $cap_inf, $cons_diario, $aut_aviso, $aut_critico]);
    audit_log(['id' => $_SESSION['aq_id'] ?? 0, 'nome' => $_SESSION['aq_nome'] ?? 'Admin'], 'alertas_save', 'sistema', (string)$codigo, '',
        ['sup_warn' => $sup_warn, 'sup_crit' => $sup_crit, 'inf_warn' => $inf_warn, 'inf_crit' => $inf_crit,
         'vaz_not_lh' => $vaz_not_lh, 'vaz_dia_fator' => $vaz_dia_fator]);
    json_out(['ok' => true]);
}

if ($action === 'admin_alertas_defaults_save') {
    require_admin();
    $cdPad = max(0, min(10080, intval($input['cooldown_min_padrao'] ?? 30)));
    $sup_warn = max(1, min(99, intval($input['nivel_sup_warn'] ?? 25)));
    $sup_crit = max(1, min(99, intval($input['nivel_sup_crit'] ?? 15)));
    $inf_warn = max(1, min(99, intval($input['nivel_inf_warn'] ?? 25)));
    $inf_crit = max(1, min(99, intval($input['nivel_inf_crit'] ?? 15)));
    if ($sup_crit >= $sup_warn) {
        json_out(['error' => 'Reservatório superior: o crítico deve ser menor que o aviso.'], 400);
    }
    if ($inf_crit >= $inf_warn) {
        json_out(['error' => 'Reservatório inferior: o crítico deve ser menor que o aviso.'], 400);
    }
    $pdo = db();
    try {
        if (!(bool) $pdo->query("SHOW TABLES LIKE 'aq_alertas_defaults'")->fetchColumn()) {
            json_out(['error' => 'Tabela aq_alertas_defaults inexistente. Execute a migração SQL.'], 503);
        }
    } catch (Throwable $e) {
        json_out(['error' => 'Erro ao verificar tabela de defaults.'], 503);
    }
    $pdo->prepare('UPDATE aq_alertas_defaults SET cooldown_min_padrao = ?, nivel_sup_warn = ?, nivel_sup_crit = ?, nivel_inf_warn = ?, nivel_inf_crit = ? WHERE id = 1')
        ->execute([$cdPad, $sup_warn, $sup_crit, $inf_warn, $inf_crit]);
    audit_log(['id' => $_SESSION['aq_id'] ?? 0, 'nome' => $_SESSION['aq_nome'] ?? 'Admin'], 'alertas_defaults_save', 'global', '1', '',
        ['cooldown_min_padrao' => $cdPad, 'nivel_sup_warn' => $sup_warn, 'nivel_sup_crit' => $sup_crit, 'nivel_inf_warn' => $inf_warn, 'nivel_inf_crit' => $inf_crit]);
    json_out(['ok' => true]);
}

if ($action === 'admin_alertas_politicas_save') {
    require_admin();
    require_once __DIR__ . '/../../lib/AlertasPolitica.php';
    $codigo = intval($input['sistema_codigo'] ?? 0);
    if ($codigo <= 0) {
        json_out(['error' => 'Código de sistema inválido'], 400);
    }
    $lista = $input['politicas'] ?? null;
    if (!is_array($lista)) {
        json_out(['error' => 'Lista de políticas inválida'], 400);
    }
    $allowed = array_flip(aquaiot_alertas_politica_catalogo_tipos());
    $pdo     = db();
    try {
        if (!(bool) $pdo->query("SHOW TABLES LIKE 'aq_alertas_politica'")->fetchColumn()) {
            json_out(['error' => 'Tabela aq_alertas_politica inexistente. Execute a migração SQL.'], 503);
        }
    } catch (Throwable $e) {
        json_out(['error' => 'Erro ao verificar tabela de políticas.'], 503);
    }
    $stDel = $pdo->prepare('DELETE FROM aq_alertas_politica WHERE sistema_codigo = ? AND tipo = ?');
    $temTpl = aquaiot_alertas_politica_colunas_mensagem($pdo);
    $stUp   = $temTpl
        ? $pdo->prepare('INSERT INTO aq_alertas_politica (sistema_codigo, tipo, ativo, cooldown_min, push_ativo, whatsapp_ativo, titulo_template, corpo_template)
            VALUES (?,?,?,?,?,?,?,?)
            ON DUPLICATE KEY UPDATE ativo = VALUES(ativo), cooldown_min = VALUES(cooldown_min), push_ativo = VALUES(push_ativo), whatsapp_ativo = VALUES(whatsapp_ativo),
                titulo_template = VALUES(titulo_template), corpo_template = VALUES(corpo_template)')
        : $pdo->prepare('INSERT INTO aq_alertas_politica (sistema_codigo, tipo, ativo, cooldown_min, push_ativo, whatsapp_ativo)
            VALUES (?,?,?,?,?,?)
            ON DUPLICATE KEY UPDATE ativo = VALUES(ativo), cooldown_min = VALUES(cooldown_min), push_ativo = VALUES(push_ativo), whatsapp_ativo = VALUES(whatsapp_ativo)');
    foreach ($lista as $item) {
        if (!is_array($item)) {
            continue;
        }
        $tipo = trim((string) ($item['tipo'] ?? ''));
        if ($tipo === '' || !isset($allowed[$tipo])) {
            continue;
        }
        if (!empty($item['herda_global'])) {
            $stDel->execute([$codigo, $tipo]);
            continue;
        }
        $ativo        = empty($item['ativo']) ? 0 : 1;
        $push         = empty($item['push_ativo']) ? 0 : 1;
        $wa           = empty($item['whatsapp_ativo']) ? 0 : 1;
        $cdRaw        = $item['cooldown_min'] ?? null;
        $cooldownMin  = null;
        if ($cdRaw !== null && $cdRaw !== '') {
            $cooldownMin = max(0, min(10080, (int) $cdRaw));
        }
        if ($temTpl) {
            $titTpl = isset($item['titulo_template']) ? trim((string) $item['titulo_template']) : '';
            $corpTpl = isset($item['corpo_template']) ? trim((string) $item['corpo_template']) : '';
            if ($titTpl !== '') {
                $titTpl = mb_substr($titTpl, 0, 200, 'UTF-8');
            } else {
                $titTpl = null;
            }
            if ($corpTpl !== '') {
                $corpTpl = mb_substr($corpTpl, 0, 2000, 'UTF-8');
            } else {
                $corpTpl = null;
            }
            $stUp->execute([$codigo, $tipo, $ativo, $cooldownMin, $push, $wa, $titTpl, $corpTpl]);
        } else {
            $stUp->execute([$codigo, $tipo, $ativo, $cooldownMin, $push, $wa]);
        }
    }
    audit_log(['id' => $_SESSION['aq_id'] ?? 0, 'nome' => $_SESSION['aq_nome'] ?? 'Admin'], 'alertas_politicas_save', 'sistema', (string) $codigo, '', ['n' => count($lista)]);
    json_out(['ok' => true]);
}

// ── HISTÓRICO DE ALERTAS DISPARADOS ──────────────────────────────────────────
if ($action === 'admin_alertas_historico') {
    require_admin();
    $sistema  = intval($input['sistema']  ?? 0);
    $tipo     = trim($input['tipo']       ?? '');
    $dt_ini   = trim($input['dt_ini']     ?? '');
    $dt_fim   = trim($input['dt_fim']     ?? '');
    $nao_vis  = !empty($input['nao_visualizados']);
    $limite   = min(1000, max(1, intval($input['limite'] ?? 500)));
    $exportar = !empty($input['exportar']);

    $where = ['1=1'];
    $params = [];

    if ($sistema > 0) {
        $where[] = 'ad.sistema_codigo = ?';
        $params[] = $sistema;
    }
    if ($tipo !== '' && $tipo !== 'todos') {
        // pode vir como "sup_critico,sup_aviso" separado por vírgulas
        $tipos = array_filter(array_map('trim', explode(',', $tipo)));
        if ($tipos) {
            $placeholders = implode(',', array_fill(0, count($tipos), '?'));
            $where[] = "ad.tipo IN ($placeholders)";
            $params  = array_merge($params, $tipos);
        }
    }
    if ($dt_ini !== '') {
        $where[] = 'ad.criado_em >= ?';
        $params[] = $dt_ini . ' 00:00:00';
    }
    if ($dt_fim !== '') {
        $where[] = 'ad.criado_em <= ?';
        $params[] = $dt_fim . ' 23:59:59';
    }
    if ($nao_vis) {
        $where[] = 'ad.visualizado_em IS NULL';
    }

    $sql = 'SELECT ad.id, ad.sistema_codigo, ad.tipo, ad.valor, ad.notificados,
                   ad.criado_em, ad.visualizado_em, ad.chamado_id,
                   COALESCE(co.nome, \'\') AS condominio_nome,
                   COALESCE(co.localizacao, \'\') AS local_nome
            FROM aq_alertas_disparados ad
            LEFT JOIN aq_condominio_sistemas cs ON cs.sistema_codigo = ad.sistema_codigo
            LEFT JOIN aq_condominios co ON co.id = cs.condominio_id
            WHERE ' . implode(' AND ', $where) . '
            ORDER BY ad.criado_em DESC
            LIMIT ' . $limite;

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // KPIs
    $total = count($rows);
    $tipo_count  = [];
    $sis_count   = [];
    $nao_vis_count = 0;
    foreach ($rows as $r) {
        $tipo_count[$r['tipo']] = ($tipo_count[$r['tipo']] ?? 0) + 1;
        $sis_key = $r['condominio_nome'] ?: ('Sistema ' . $r['sistema_codigo']);
        $sis_count[$sis_key] = ($sis_count[$sis_key] ?? 0) + 1;
        if ($r['visualizado_em'] === null) $nao_vis_count++;
    }
    arsort($tipo_count); arsort($sis_count);
    $top_tipo = key($tipo_count) ?? null;
    $top_sis  = key($sis_count)  ?? null;

    if ($exportar) {
        // CSV direto
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="alertas_' . date('Ymd_His') . '.csv"');
        $out = fopen('php://output', 'w');
        fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF)); // BOM UTF-8
        fputcsv($out, ['ID','Sistema','Local','Condominio','Tipo','Valor','Notificados','Criado Em','Visualizado Em','Chamado'], ';');
        foreach ($rows as $r) {
            fputcsv($out, [
                $r['id'], $r['sistema_codigo'], $r['local_nome'], $r['condominio_nome'],
                $r['tipo'], $r['valor'], $r['notificados'],
                $r['criado_em'], $r['visualizado_em'] ?? '', $r['chamado_id'] ?? '',
            ], ';');
        }
        fclose($out);
        exit;
    }

    json_out([
        'ok'       => true,
        'total'    => $total,
        'nao_vis'  => $nao_vis_count,
        'top_tipo' => $top_tipo,
        'top_sis'  => $top_sis,
        'registros'=> $rows,
    ]);
}

// ── IO CONFIG — salvar labels editáveis ──────────────────────────────────────
if ($action === 'admin_io_config_save') {
    require_admin();
    $config = $input['config'] ?? null;
    if (!$config || !is_array($config)) json_out(['error' => 'Dados inválidos'], 400);
    db()->prepare("
        INSERT INTO aq_config (chave, token, expira_em)
        VALUES ('io_config', ?, '2099-12-31 00:00:00')
        ON DUPLICATE KEY UPDATE token = VALUES(token), expira_em = VALUES(expira_em)
    ")->execute([json_encode($config, JSON_UNESCAPED_UNICODE)]);
    audit_log(['id' => $_SESSION['aq_id'] ?? 0, 'nome' => $_SESSION['aq_nome'] ?? 'Admin'],
        'io_config_save', 'config', 'io_config', 'Labels de entradas/saídas', []);
    json_out(['ok' => true]);
}
