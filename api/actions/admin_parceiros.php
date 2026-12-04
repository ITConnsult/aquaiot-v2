<?php

declare(strict_types=1);

/**
 * Admin — CRUD parceiros API (F1).
 * Actions: admin_parceiro_*
 */
require_once __DIR__ . '/../../lib/Partner/PartnerAuth.php';

if (!function_exists('require_admin_painel_full')) {
    // loaded from api/index.php
}

// ── Listar parceiros ─────────────────────────────────────────────────────────
if ($action === 'admin_parceiro_listar') {
    require_admin_painel_full();
    $rows = db()->query("
        SELECT p.*,
          (SELECT COUNT(*) FROM aq_parceiro_sistemas ps WHERE ps.parceiro_id = p.id AND ps.ativo = 1 AND ps.revogado_em IS NULL) AS n_sistemas,
          (SELECT COUNT(*) FROM aq_parceiro_api_keys k WHERE k.parceiro_id = p.id AND k.revogado_em IS NULL) AS n_keys
        FROM aq_parceiros p
        ORDER BY p.nome
    ")->fetchAll(PDO::FETCH_ASSOC);
    $perfis = db()->query('SELECT id, nome, slug FROM aq_parceiro_perfis ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
    json_out(['ok' => true, 'parceiros' => $rows, 'perfis' => $perfis]);
}

if ($action === 'admin_parceiro_get') {
    require_admin_painel_full();
    $id = (int) ($_GET['id'] ?? $input['id'] ?? 0);
    if ($id <= 0) {
        json_out(['error' => 'ID inválido'], 400);
    }
    $st = db()->prepare('SELECT * FROM aq_parceiros WHERE id = ?');
    $st->execute([$id]);
    $p = $st->fetch(PDO::FETCH_ASSOC);
    if (!$p) {
        json_out(['error' => 'Parceiro não encontrado'], 404);
    }
    $acoes = db()->prepare('SELECT acao FROM aq_parceiro_acoes WHERE parceiro_id = ?');
    $acoes->execute([$id]);
    $p['acoes'] = $acoes->fetchAll(PDO::FETCH_COLUMN) ?: [];
    json_out(['ok' => true, 'parceiro' => $p]);
}

if ($action === 'admin_parceiro_salvar') {
    require_admin_painel_full();
    require_not_demo();
    $user = session_cliente();
    $id = (int) ($input['id'] ?? 0);
    $slug = trim((string) ($input['slug'] ?? ''));
    $nome = trim((string) ($input['nome'] ?? ''));
    $email = trim((string) ($input['email_contato'] ?? ''));
    if ($slug === '' || $nome === '' || $email === '') {
        json_out(['error' => 'slug, nome e email_contato são obrigatórios'], 400);
    }
    if (!preg_match('/^[a-z0-9][a-z0-9_-]{1,62}$/', $slug)) {
        json_out(['error' => 'slug inválido (a-z, 0-9, _, -)'], 400);
    }
    $ambiente = ($input['ambiente'] ?? 'live') === 'sandbox' ? 'sandbox' : 'live';
    $perfilId = isset($input['perfil_id']) && $input['perfil_id'] !== '' && $input['perfil_id'] !== null
        ? (int) $input['perfil_id'] : null;
    $rpm = max(10, (int) ($input['rate_limit_rpm'] ?? 600));
    $ativo = !empty($input['ativo']) ? 1 : 0;
    $obs = trim((string) ($input['observacoes'] ?? ''));
    $cnpj = trim((string) ($input['cnpj'] ?? ''));
    $tel = trim((string) ($input['telefone'] ?? ''));
    $razao = trim((string) ($input['razao_social'] ?? ''));
    $site = trim((string) ($input['site_url'] ?? ''));

    if ($id > 0) {
        db()->prepare("
            UPDATE aq_parceiros SET slug=?, nome=?, razao_social=?, cnpj=?, email_contato=?, telefone=?,
              site_url=?, ambiente=?, perfil_id=?, rate_limit_rpm=?, ativo=?, observacoes=?
            WHERE id=?
        ")->execute([$slug, $nome, $razao ?: null, $cnpj ?: null, $email, $tel ?: null, $site ?: null,
            $ambiente, $perfilId, $rpm, $ativo, $obs ?: null, $id]);
    } else {
        db()->prepare("
            INSERT INTO aq_parceiros (slug, nome, razao_social, cnpj, email_contato, telefone, site_url,
              ambiente, perfil_id, rate_limit_rpm, ativo, observacoes)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?)
        ")->execute([$slug, $nome, $razao ?: null, $cnpj ?: null, $email, $tel ?: null, $site ?: null,
            $ambiente, $perfilId, $rpm, $ativo ?: 1, $obs ?: null]);
        $id = (int) db()->lastInsertId();
    }

    if (isset($input['acoes']) && is_array($input['acoes'])) {
        db()->prepare('DELETE FROM aq_parceiro_acoes WHERE parceiro_id = ?')->execute([$id]);
        $ins = db()->prepare('INSERT INTO aq_parceiro_acoes (parceiro_id, acao) VALUES (?,?)');
        foreach ($input['acoes'] as $a) {
            $a = trim((string) $a);
            if ($a !== '') {
                $ins->execute([$id, $a]);
            }
        }
        // se ações custom, limpar perfil para usar custom
        if (count($input['acoes']) > 0) {
            db()->prepare('UPDATE aq_parceiros SET perfil_id = NULL WHERE id = ?')->execute([$id]);
        }
    }

    audit_log($user, 'admin_parceiro_salvar', 'parceiro', (string) $id, $nome);
    json_out(['ok' => true, 'id' => $id]);
}

if ($action === 'admin_parceiro_sistemas_listar') {
    require_admin_painel_full();
    $id = (int) ($_GET['parceiro_id'] ?? $input['parceiro_id'] ?? 0);
    if ($id <= 0) {
        json_out(['error' => 'parceiro_id inválido'], 400);
    }
    $st = db()->prepare("
        SELECT ps.*, cs.alias AS sistema_alias, cs.tipo_hardware, c.nome AS condominio_nome
        FROM aq_parceiro_sistemas ps
        LEFT JOIN aq_condominio_sistemas cs ON cs.sistema_codigo = ps.sistema_codigo
        LEFT JOIN aq_condominios c ON c.id = cs.condominio_id
        WHERE ps.parceiro_id = ?
        ORDER BY ps.sistema_codigo
    ");
    $st->execute([$id]);
    json_out(['ok' => true, 'sistemas' => $st->fetchAll(PDO::FETCH_ASSOC)]);
}

if ($action === 'admin_parceiro_sistema_vincular') {
    require_admin_painel_full();
    require_not_demo();
    $user = session_cliente();
    $pid = (int) ($input['parceiro_id'] ?? 0);
    $codigo = (int) ($input['sistema_codigo'] ?? 0);
    $alias = trim((string) ($input['alias'] ?? ''));
    $sandbox = !empty($input['sandbox']) ? 1 : 0;
    if ($pid <= 0 || $codigo <= 0) {
        json_out(['error' => 'parceiro_id e sistema_codigo obrigatórios'], 400);
    }
    $chk = db()->prepare('SELECT 1 FROM aq_condominio_sistemas WHERE sistema_codigo = ? LIMIT 1');
    $chk->execute([$codigo]);
    if (!$chk->fetchColumn()) {
        json_out(['error' => 'sistema_codigo não existe em aq_condominio_sistemas'], 400);
    }
    db()->prepare("
        INSERT INTO aq_parceiro_sistemas (parceiro_id, sistema_codigo, alias, sandbox, ativo, concedido_por, concedido_em, revogado_em)
        VALUES (?,?,?,?,1,?,NOW(),NULL)
        ON DUPLICATE KEY UPDATE alias=VALUES(alias), sandbox=VALUES(sandbox), ativo=1, revogado_em=NULL,
          concedido_por=VALUES(concedido_por), concedido_em=NOW()
    ")->execute([$pid, $codigo, $alias ?: null, $sandbox, $user['id']]);
    audit_log($user, 'admin_parceiro_sistema_vincular', 'parceiro', (string) $pid, '', ['sistema_codigo' => $codigo]);
    json_out(['ok' => true]);
}

if ($action === 'admin_parceiro_sistema_desvincular') {
    require_admin_painel_full();
    require_not_demo();
    $user = session_cliente();
    $pid = (int) ($input['parceiro_id'] ?? 0);
    $codigo = (int) ($input['sistema_codigo'] ?? 0);
    if ($pid <= 0 || $codigo <= 0) {
        json_out(['error' => 'Dados inválidos'], 400);
    }
    db()->prepare('UPDATE aq_parceiro_sistemas SET ativo=0, revogado_em=NOW() WHERE parceiro_id=? AND sistema_codigo=?')
        ->execute([$pid, $codigo]);
    audit_log($user, 'admin_parceiro_sistema_desvincular', 'parceiro', (string) $pid, '', ['sistema_codigo' => $codigo]);
    json_out(['ok' => true]);
}

if ($action === 'admin_parceiro_api_key_listar') {
    require_admin_painel_full();
    $pid = (int) ($_GET['parceiro_id'] ?? $input['parceiro_id'] ?? 0);
    if ($pid <= 0) {
        json_out(['error' => 'parceiro_id inválido'], 400);
    }
    $st = db()->prepare("
        SELECT id, nome, key_prefix, ambiente, rate_limit_rpm, expira_em, revogado_em, ultimo_uso_em, ultimo_ip, criado_em
        FROM aq_parceiro_api_keys WHERE parceiro_id = ? ORDER BY id DESC
    ");
    $st->execute([$pid]);
    json_out(['ok' => true, 'keys' => $st->fetchAll(PDO::FETCH_ASSOC)]);
}

if ($action === 'admin_parceiro_api_key_criar') {
    require_admin_painel_full();
    require_not_demo();
    $user = session_cliente();
    $pid = (int) ($input['parceiro_id'] ?? 0);
    $nome = trim((string) ($input['nome'] ?? 'Produção'));
    $ambiente = ($input['ambiente'] ?? 'live') === 'sandbox' ? 'sandbox' : 'live';
    $rpm = isset($input['rate_limit_rpm']) && $input['rate_limit_rpm'] !== '' ? (int) $input['rate_limit_rpm'] : null;
    $dias = (int) ($input['expira_dias'] ?? 0);
    if ($pid <= 0) {
        json_out(['error' => 'parceiro_id inválido'], 400);
    }
    $gen = PartnerAuth::generateKey($ambiente);
    $expira = $dias > 0 ? date('Y-m-d H:i:s', time() + $dias * 86400) : null;
    db()->prepare("
        INSERT INTO aq_parceiro_api_keys
          (parceiro_id, nome, key_prefix, key_hash, ambiente, rate_limit_rpm, expira_em, criado_por)
        VALUES (?,?,?,?,?,?,?,?)
    ")->execute([$pid, $nome, $gen['prefix'], $gen['hash'], $ambiente, $rpm, $expira, $user['id']]);
    $kid = (int) db()->lastInsertId();
    audit_log($user, 'admin_parceiro_api_key_criar', 'parceiro_api_key', (string) $kid, $nome, [
        'parceiro_id' => $pid, 'prefix' => $gen['prefix'], 'ambiente' => $ambiente,
    ]);
    // plain só nesta resposta
    json_out([
        'ok'      => true,
        'id'      => $kid,
        'prefix'  => $gen['prefix'],
        'api_key' => $gen['plain'],
        'aviso'   => 'Guarde a API key agora — não será mostrada novamente.',
    ]);
}

if ($action === 'admin_parceiro_api_key_revogar') {
    require_admin_painel_full();
    require_not_demo();
    $user = session_cliente();
    $kid = (int) ($input['id'] ?? 0);
    if ($kid <= 0) {
        json_out(['error' => 'id inválido'], 400);
    }
    db()->prepare('UPDATE aq_parceiro_api_keys SET revogado_em = NOW() WHERE id = ? AND revogado_em IS NULL')
        ->execute([$kid]);
    audit_log($user, 'admin_parceiro_api_key_revogar', 'parceiro_api_key', (string) $kid);
    json_out(['ok' => true]);
}

if ($action === 'admin_parceiro_log_listar') {
    require_admin_painel_full();
    $pid = (int) ($_GET['parceiro_id'] ?? 0);
    $limit = min(200, max(1, (int) ($_GET['limit'] ?? 50)));
    $sql = 'SELECT * FROM aq_parceiro_api_log';
    $params = [];
    if ($pid > 0) {
        $sql .= ' WHERE parceiro_id = ?';
        $params[] = $pid;
    }
    $sql .= ' ORDER BY id DESC LIMIT ' . $limit;
    $st = db()->prepare($sql);
    $st->execute($params);
    json_out(['ok' => true, 'logs' => $st->fetchAll(PDO::FETCH_ASSOC)]);
}

// ── Webhooks (F2) ────────────────────────────────────────────────────────────
require_once __DIR__ . '/../../lib/Partner/PartnerWebhook.php';

if ($action === 'admin_parceiro_webhook_listar') {
    require_admin_painel_full();
    $pid = (int) ($_GET['parceiro_id'] ?? $input['parceiro_id'] ?? 0);
    if ($pid <= 0) {
        json_out(['error' => 'parceiro_id inválido'], 400);
    }
    json_out([
        'ok'       => true,
        'webhooks' => PartnerWebhook::listForPartner($pid, true),
        'events'   => PartnerWebhook::EVENTS,
    ]);
}

if ($action === 'admin_parceiro_webhook_criar') {
    require_admin_painel_full();
    require_not_demo();
    $user = session_cliente();
    $pid = (int) ($input['parceiro_id'] ?? 0);
    $url = trim((string) ($input['url'] ?? ''));
    $eventos = $input['eventos'] ?? [];
    if (!is_array($eventos)) {
        $eventos = [];
    }
    if ($pid <= 0) {
        json_out(['error' => 'parceiro_id inválido'], 400);
    }
    try {
        $created = PartnerWebhook::create($pid, $url, $eventos);
    } catch (InvalidArgumentException $e) {
        json_out(['error' => $e->getMessage()], 400);
    }
    audit_log($user, 'admin_parceiro_webhook_criar', 'parceiro_webhook', (string) $created['id'], $url, [
        'parceiro_id' => $pid,
        'eventos'     => $created['eventos'],
    ]);
    json_out([
        'ok'      => true,
        'id'      => $created['id'],
        'url'     => $created['url'],
        'eventos' => $created['eventos'],
        'secret'  => $created['secret'],
        'aviso'   => 'Guarde o secret agora — não será mostrado novamente.',
    ]);
}

if ($action === 'admin_parceiro_webhook_remover') {
    require_admin_painel_full();
    require_not_demo();
    $user = session_cliente();
    $pid = (int) ($input['parceiro_id'] ?? 0);
    $wid = (int) ($input['id'] ?? 0);
    if ($pid <= 0 || $wid <= 0) {
        json_out(['error' => 'Dados inválidos'], 400);
    }
    $ok = PartnerWebhook::delete($pid, $wid);
    if (!$ok) {
        json_out(['error' => 'Webhook não encontrado'], 404);
    }
    audit_log($user, 'admin_parceiro_webhook_remover', 'parceiro_webhook', (string) $wid);
    json_out(['ok' => true]);
}

if ($action === 'admin_parceiro_webhook_entregas') {
    require_admin_painel_full();
    $pid = (int) ($_GET['parceiro_id'] ?? 0);
    $limit = min(100, max(1, (int) ($_GET['limit'] ?? 30)));
    if ($pid <= 0) {
        json_out(['error' => 'parceiro_id inválido'], 400);
    }
    $st = db()->prepare("
        SELECT id, webhook_id, evento, http_status, tentativa, sucesso, criado_em, proxima_tentativa_em
        FROM aq_parceiro_webhook_entregas
        WHERE parceiro_id = ?
        ORDER BY id DESC
        LIMIT {$limit}
    ");
    $st->execute([$pid]);
    json_out(['ok' => true, 'entregas' => $st->fetchAll(PDO::FETCH_ASSOC)]);
}

if ($action === 'admin_parceiro_webhook_teste') {
    require_admin_painel_full();
    require_not_demo();
    $user = session_cliente();
    $pid = (int) ($input['parceiro_id'] ?? 0);
    $codigo = (int) ($input['sistema_codigo'] ?? 0);
    if ($pid <= 0) {
        json_out(['error' => 'parceiro_id inválido'], 400);
    }
    // dispara só para este parceiro via dispatch genérico (precisa vínculo se codigo>0)
    PartnerWebhook::dispatch('alert.disparado', $codigo, [
        'tipo'   => 'teste_admin',
        'valor'  => 0,
        'fonte'  => 'admin_parceiro_webhook_teste',
        'admin'  => $user['id'] ?? null,
    ], $pid);
    audit_log($user, 'admin_parceiro_webhook_teste', 'parceiro', (string) $pid, '', ['sistema_codigo' => $codigo]);
    json_out(['ok' => true, 'aviso' => 'Evento alert.disparado enfileirado/enviado para webhooks activos deste escopo.']);
}

if ($action === 'admin_parceiro_stats') {
    require_admin_painel_full();
    $pid = (int) ($_GET['parceiro_id'] ?? 0);
    $hours = max(1, min(168, (int) ($_GET['hours'] ?? 24)));
    $where = 'criado_em >= DATE_SUB(NOW(), INTERVAL ' . $hours . ' HOUR)';
    $params = [];
    if ($pid > 0) {
        $where .= ' AND parceiro_id = ?';
        $params[] = $pid;
    }
    $pdo = db();
    $st = $pdo->prepare("SELECT COUNT(*) FROM aq_parceiro_api_log WHERE {$where}");
    $st->execute($params);
    $total = (int) $st->fetchColumn();

    $st = $pdo->prepare("SELECT COUNT(*) FROM aq_parceiro_api_log WHERE {$where} AND http_status = 403");
    $st->execute($params);
    $n403 = (int) $st->fetchColumn();

    $st = $pdo->prepare("SELECT COUNT(*) FROM aq_parceiro_api_log WHERE {$where} AND http_status >= 500");
    $st->execute($params);
    $n5xx = (int) $st->fetchColumn();

    $st = $pdo->prepare("SELECT COUNT(*) FROM aq_parceiro_api_log WHERE {$where} AND http_status = 401");
    $st->execute($params);
    $n401 = (int) $st->fetchColumn();

    $st = $pdo->prepare("
        SELECT http_status, COUNT(*) AS n
        FROM aq_parceiro_api_log
        WHERE {$where}
        GROUP BY http_status
        ORDER BY n DESC
        LIMIT 12
    ");
    $st->execute($params);
    $byStatus = $st->fetchAll(PDO::FETCH_ASSOC);

    $st = $pdo->prepare("
        SELECT path, COUNT(*) AS n,
          SUM(CASE WHEN http_status = 403 THEN 1 ELSE 0 END) AS n403
        FROM aq_parceiro_api_log
        WHERE {$where}
        GROUP BY path
        ORDER BY n DESC
        LIMIT 10
    ");
    $st->execute($params);
    $byPath = $st->fetchAll(PDO::FETCH_ASSOC);

    $st = $pdo->prepare("
        SELECT AVG(latencia_ms) AS avg_ms, MAX(latencia_ms) AS max_ms
        FROM aq_parceiro_api_log
        WHERE {$where} AND latencia_ms IS NOT NULL
    ");
    $st->execute($params);
    $lat = $st->fetch(PDO::FETCH_ASSOC) ?: [];

    $whFail = 0;
    try {
        $wSql = 'SELECT COUNT(*) FROM aq_parceiro_webhook_entregas WHERE sucesso = 0 AND criado_em >= DATE_SUB(NOW(), INTERVAL ' . $hours . ' HOUR)';
        $wParams = [];
        if ($pid > 0) {
            $wSql .= ' AND parceiro_id = ?';
            $wParams[] = $pid;
        }
        $st = $pdo->prepare($wSql);
        $st->execute($wParams);
        $whFail = (int) $st->fetchColumn();
    } catch (Throwable $e) {
    }

    json_out([
        'ok'    => true,
        'hours' => $hours,
        'stats' => [
            'total'           => $total,
            'http_403'        => $n403,
            'http_401'        => $n401,
            'http_5xx'        => $n5xx,
            'latencia_avg_ms' => isset($lat['avg_ms']) ? (int) round((float) $lat['avg_ms']) : null,
            'latencia_max_ms' => isset($lat['max_ms']) ? (int) $lat['max_ms'] : null,
            'webhook_falhas'  => $whFail,
            'by_status'       => $byStatus,
            'by_path'         => $byPath,
        ],
    ]);
}

// ── Utilizadores portal + CORS (F3) ─────────────────────────────────────────
require_once __DIR__ . '/../../lib/Partner/PartnerPortalAuth.php';

if ($action === 'admin_parceiro_usuario_listar') {
    require_admin_painel_full();
    $pid = (int) ($_GET['parceiro_id'] ?? 0);
    if ($pid <= 0) {
        json_out(['error' => 'parceiro_id inválido'], 400);
    }
    $st = db()->prepare('SELECT id, nome, email, ativo, ultimo_login_em, criado_em FROM aq_parceiro_usuarios WHERE parceiro_id = ? ORDER BY id DESC');
    $st->execute([$pid]);
    json_out(['ok' => true, 'usuarios' => $st->fetchAll(PDO::FETCH_ASSOC)]);
}

if ($action === 'admin_parceiro_usuario_criar') {
    require_admin_painel_full();
    require_not_demo();
    $user = session_cliente();
    $pid = (int) ($input['parceiro_id'] ?? 0);
    $nome = trim((string) ($input['nome'] ?? ''));
    $email = strtolower(trim((string) ($input['email'] ?? '')));
    $senha = (string) ($input['senha'] ?? '');
    if ($pid <= 0 || $nome === '' || $email === '' || strlen($senha) < 8) {
        json_out(['error' => 'parceiro_id, nome, email e senha (≥8) obrigatórios'], 400);
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        json_out(['error' => 'E-mail inválido'], 400);
    }
    try {
        db()->prepare('INSERT INTO aq_parceiro_usuarios (parceiro_id, nome, email, senha_hash, ativo) VALUES (?,?,?,?,1)')
            ->execute([$pid, $nome, $email, PartnerPortalAuth::hashPassword($senha)]);
    } catch (Throwable $e) {
        json_out(['error' => 'E-mail já existe ou falha ao criar'], 400);
    }
    $uid = (int) db()->lastInsertId();
    audit_log($user, 'admin_parceiro_usuario_criar', 'parceiro_usuario', (string) $uid, $email, ['parceiro_id' => $pid]);
    json_out(['ok' => true, 'id' => $uid]);
}

if ($action === 'admin_parceiro_usuario_set_ativo') {
    require_admin_painel_full();
    require_not_demo();
    $user = session_cliente();
    $uid = (int) ($input['id'] ?? 0);
    $ativo = !empty($input['ativo']) ? 1 : 0;
    if ($uid <= 0) {
        json_out(['error' => 'id inválido'], 400);
    }
    db()->prepare('UPDATE aq_parceiro_usuarios SET ativo = ? WHERE id = ?')->execute([$ativo, $uid]);
    audit_log($user, 'admin_parceiro_usuario_set_ativo', 'parceiro_usuario', (string) $uid, '', ['ativo' => $ativo]);
    json_out(['ok' => true]);
}

if ($action === 'admin_parceiro_cors_listar') {
    require_admin_painel_full();
    $pid = (int) ($_GET['parceiro_id'] ?? 0);
    if ($pid <= 0) {
        json_out(['error' => 'parceiro_id inválido'], 400);
    }
    $st = db()->prepare('SELECT * FROM aq_parceiro_origens_cors WHERE parceiro_id = ? ORDER BY id DESC');
    $st->execute([$pid]);
    json_out(['ok' => true, 'origens' => $st->fetchAll(PDO::FETCH_ASSOC)]);
}

if ($action === 'admin_parceiro_cors_salvar') {
    require_admin_painel_full();
    require_not_demo();
    $user = session_cliente();
    $pid = (int) ($input['parceiro_id'] ?? 0);
    $origem = rtrim(trim((string) ($input['origem'] ?? '')), '/');
    if ($pid <= 0 || !preg_match('#^https://[a-z0-9.-]+#i', $origem)) {
        json_out(['error' => 'parceiro_id e origem https://… obrigatórios'], 400);
    }
    db()->prepare('INSERT INTO aq_parceiro_origens_cors (parceiro_id, origem, ativo) VALUES (?,?,1)
        ON DUPLICATE KEY UPDATE ativo=1')->execute([$pid, $origem]);
    audit_log($user, 'admin_parceiro_cors_salvar', 'parceiro', (string) $pid, $origem);
    json_out(['ok' => true]);
}

if ($action === 'admin_parceiro_cors_remover') {
    require_admin_painel_full();
    require_not_demo();
    $user = session_cliente();
    $id = (int) ($input['id'] ?? 0);
    if ($id <= 0) {
        json_out(['error' => 'id inválido'], 400);
    }
    db()->prepare('DELETE FROM aq_parceiro_origens_cors WHERE id = ?')->execute([$id]);
    audit_log($user, 'admin_parceiro_cors_remover', 'parceiro_cors', (string) $id);
    json_out(['ok' => true]);
}

// ── F5.1 Branding / white label ──────────────────────────────────────────────
require_once __DIR__ . '/../../lib/Partner/PartnerBranding.php';

if ($action === 'admin_parceiro_branding_get') {
    require_admin_painel_full();
    $pid = (int) ($_GET['parceiro_id'] ?? $input['parceiro_id'] ?? 0);
    if ($pid <= 0) {
        json_out(['error' => 'parceiro_id inválido'], 400);
    }
    PartnerBranding::ensureSchema();
    $row = PartnerBranding::getByParceiroId($pid);
    $slugSt = db()->prepare('SELECT slug FROM aq_parceiros WHERE id = ?');
    $slugSt->execute([$pid]);
    $slug = (string) ($slugSt->fetchColumn() ?: '');
    json_out([
        'ok'       => true,
        'branding' => PartnerBranding::adminView($row),
        'preview'  => $slug !== '' ? ('portal-parceiro.php?p=' . rawurlencode($slug)) : null,
    ]);
}

if ($action === 'admin_parceiro_branding_salvar') {
    require_admin_painel_full();
    require_not_demo();
    $user = session_cliente();
    $pid = (int) ($input['parceiro_id'] ?? 0);
    $res = PartnerBranding::save($pid, $input, isset($user['id']) ? (int) $user['id'] : null);
    if (!$res['ok']) {
        json_out(['error' => $res['error'] ?? 'Erro'], 400);
    }
    audit_log($user, 'admin_parceiro_branding_salvar', 'parceiro', (string) $pid, null, [
        'ativo' => !empty($input['ativo']) ? 1 : 0,
    ]);
    $slugSt = db()->prepare('SELECT slug FROM aq_parceiros WHERE id = ?');
    $slugSt->execute([$pid]);
    $slug = (string) ($slugSt->fetchColumn() ?: '');
    json_out([
        'ok'       => true,
        'branding' => $res['branding'],
        'preview'  => $slug !== '' ? ('portal-parceiro.php?p=' . rawurlencode($slug)) : null,
    ]);
}

if ($action === 'admin_parceiro_branding_upload') {
    require_admin_painel_full();
    require_not_demo();
    $user = session_cliente();
    $pid = (int) ($input['parceiro_id'] ?? $_POST['parceiro_id'] ?? 0);
    $field = (string) ($input['field'] ?? $_POST['field'] ?? 'logo');
    if (!in_array($field, ['logo', 'logo_login'], true)) {
        $field = 'logo';
    }
    if (empty($_FILES['logo'])) {
        json_out(['error' => 'Envie o ficheiro no campo logo'], 400);
    }
    $res = PartnerBranding::uploadLogo($pid, $_FILES['logo'], $field);
    if (!$res['ok']) {
        json_out(['error' => $res['error'] ?? 'Upload falhou'], 400);
    }
    audit_log($user, 'admin_parceiro_branding_upload', 'parceiro', (string) $pid, $res['logo_url'] ?? null);
    json_out($res + ['ok' => true, 'branding' => PartnerBranding::adminView(PartnerBranding::getByParceiroId($pid))]);
}
