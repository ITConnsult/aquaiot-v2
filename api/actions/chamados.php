<?php
/**
 * AquaIOT — Chamados Internos (A6) + SLA (A10)
 * Endpoints: chamado_listar, chamado_get, chamado_abrir,
 *            chamado_responder, chamado_status, chamado_fechar,
 *            chamado_stats, chamado_alerta_visualizar
 */

// ── LISTAR ────────────────────────────────────────────────────────────────────
if ($action === 'chamado_listar') {
    $pdo     = db();
    $isAdmin = !empty($_SESSION['aq_admin']);
    $meId    = (int)($_SESSION['aq_id'] ?? 0);
    if (!$meId) json_out(['error' => 'Não autenticado'], 401);

    $status      = $input['status']       ?? ($_GET['status']       ?? '');
    $condId      = (int)($input['condominio_id'] ?? ($_GET['condominio_id'] ?? 0));
    $prioridade  = $input['prioridade']   ?? ($_GET['prioridade']   ?? '');

    $where  = [];
    $params = [];

    if (!$isAdmin) {
        $where[]  = 'c.criado_por = ?';
        $params[] = $meId;
    } elseif ($condId) {
        $where[]  = 'c.condominio_id = ?';
        $params[] = $condId;
    }
    if ($status)     { $where[] = 'c.status = ?';     $params[] = $status; }
    if ($prioridade) { $where[] = 'c.prioridade = ?'; $params[] = $prioridade; }

    $sql = 'SELECT c.*,
               cl.nome AS criado_por_nome,
               r.nome  AS responsavel_nome,
               co.nome AS condominio_nome,
               (SELECT COUNT(*) FROM aq_chamados_msgs WHERE chamado_id = c.id) AS total_msgs,
               (SELECT MAX(criado_em) FROM aq_chamados_msgs WHERE chamado_id = c.id) AS ultima_msg
            FROM aq_chamados c
            LEFT JOIN aq_clientes cl  ON cl.id = c.criado_por
            LEFT JOIN aq_clientes r   ON r.id  = c.responsavel_id
            LEFT JOIN aq_condominios co ON co.id = c.condominio_id'
         . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
         . ' ORDER BY c.atualizado_em DESC LIMIT 200';

    $st = $pdo->prepare($sql);
    $st->execute($params);
    json_out(['chamados' => $st->fetchAll(PDO::FETCH_ASSOC)]);
}

// ── GET (um chamado + mensagens) ──────────────────────────────────────────────
if ($action === 'chamado_get') {
    $pdo  = db();
    $meId = (int)($_SESSION['aq_id'] ?? 0);
    if (!$meId) json_out(['error' => 'Não autenticado'], 401);
    $id = (int)($_GET['id'] ?? $input['id'] ?? 0);
    if (!$id) json_out(['error' => 'ID inválido'], 400);

    $st = $pdo->prepare('SELECT c.*,
        cl.nome AS criado_por_nome, r.nome AS responsavel_nome,
        co.nome AS condominio_nome
        FROM aq_chamados c
        LEFT JOIN aq_clientes cl  ON cl.id = c.criado_por
        LEFT JOIN aq_clientes r   ON r.id  = c.responsavel_id
        LEFT JOIN aq_condominios co ON co.id = c.condominio_id
        WHERE c.id = ?');
    $st->execute([$id]);
    $cham = $st->fetch(PDO::FETCH_ASSOC);
    if (!$cham) json_out(['error' => 'Chamado não encontrado'], 404);

    // Só o criador ou admin pode ver
    if (empty($_SESSION['aq_admin']) && (int)$cham['criado_por'] !== $meId)
        json_out(['error' => 'Acesso negado'], 403);

    $msgs = $pdo->prepare('SELECT m.*, cl.nome AS autor_nome FROM aq_chamados_msgs m
        LEFT JOIN aq_clientes cl ON cl.id = m.cliente_id
        WHERE m.chamado_id = ? ORDER BY m.criado_em ASC');
    $msgs->execute([$id]);
    $cham['mensagens'] = $msgs->fetchAll(PDO::FETCH_ASSOC);

    json_out(['chamado' => $cham]);
}

// ── ABRIR novo chamado ────────────────────────────────────────────────────────
if ($action === 'chamado_abrir') {
    $pdo  = db();
    $meId = (int)($_SESSION['aq_id'] ?? 0);
    if (!$meId) json_out(['error' => 'Não autenticado'], 401);

    $assunto    = trim($input['assunto']    ?? '');
    $mensagem   = trim($input['mensagem']   ?? '');
    $categoria  = $input['categoria']   ?? 'suporte';
    $prioridade = $input['prioridade']  ?? 'media';
    $condId     = (int)($input['condominio_id']  ?? 0) ?: null;
    $sisCod     = (int)($input['sistema_codigo'] ?? 0) ?: null;
    $alertaId   = (int)($input['alerta_id']      ?? 0) ?: null;

    if (!$assunto || !$mensagem) json_out(['error' => 'Assunto e mensagem obrigatórios'], 400);

    $pdo->prepare('INSERT INTO aq_chamados
        (condominio_id, sistema_codigo, assunto, categoria, prioridade, criado_por, alerta_id)
        VALUES (?,?,?,?,?,?,?)')
        ->execute([$condId, $sisCod, $assunto, $categoria, $prioridade, $meId, $alertaId]);
    $chamId = (int)$pdo->lastInsertId();

    $isAdmin = !empty($_SESSION['aq_admin']);
    $pdo->prepare('INSERT INTO aq_chamados_msgs (chamado_id, cliente_id, mensagem, is_admin) VALUES (?,?,?,?)')
        ->execute([$chamId, $meId, $mensagem, $isAdmin ? 1 : 0]);

    // Push para todos os admins (se aberto por cliente)
    if (!$isAdmin) {
        require_once __DIR__ . '/../../lib/PushNotification.php';
        $nome = $_SESSION['aq_nome'] ?? 'Cliente';
        $adminIds = $pdo->query("SELECT id FROM aq_clientes WHERE admin=1 AND ativo=1")->fetchAll(PDO::FETCH_COLUMN);
        foreach ($adminIds as $aid) {
            PushNotification::enviarParaCliente((int)$aid, '🎫 Novo Chamado', "{$nome}: {$assunto}", '/aquaiot-v2/admin.php', true);
        }
    }

    json_out(['ok' => true, 'id' => $chamId]);
}

// ── RESPONDER (adicionar mensagem) ────────────────────────────────────────────
if ($action === 'chamado_responder') {
    $pdo  = db();
    $meId = (int)($_SESSION['aq_id'] ?? 0);
    if (!$meId) json_out(['error' => 'Não autenticado'], 401);

    $chamId   = (int)($input['chamado_id'] ?? 0);
    $mensagem = trim($input['mensagem']    ?? '');
    if (!$chamId || !$mensagem) json_out(['error' => 'Dados inválidos'], 400);

    // Verifica acesso
    $stC = $pdo->prepare('SELECT * FROM aq_chamados WHERE id = ?');
    $stC->execute([$chamId]);
    $cham = $stC->fetch(PDO::FETCH_ASSOC);
    if (!$cham) json_out(['error' => 'Chamado não encontrado'], 404);

    $isAdmin = !empty($_SESSION['aq_admin']);
    if (!$isAdmin && (int)$cham['criado_por'] !== $meId)
        json_out(['error' => 'Acesso negado'], 403);

    if (in_array($cham['status'], ['resolvido', 'fechado']))
        json_out(['error' => 'Chamado já encerrado'], 400);

    $pdo->prepare('INSERT INTO aq_chamados_msgs (chamado_id, cliente_id, mensagem, is_admin) VALUES (?,?,?,?)')
        ->execute([$chamId, $meId, $mensagem, $isAdmin ? 1 : 0]);

    // Atualiza status para em_andamento se era aguardando
    $novoStatus = null;
    if ($isAdmin && $cham['status'] === 'aberto')         $novoStatus = 'em_andamento';
    if (!$isAdmin && $cham['status'] === 'aguardando')    $novoStatus = 'aberto';
    if ($novoStatus) {
        $pdo->prepare('UPDATE aq_chamados SET status = ?, atualizado_em = NOW() WHERE id = ?')
            ->execute([$novoStatus, $chamId]);
    } else {
        $pdo->prepare('UPDATE aq_chamados SET atualizado_em = NOW() WHERE id = ?')->execute([$chamId]);
    }

    // Push para a outra parte
    require_once __DIR__ . '/../../lib/PushNotification.php';
    $nomeMeu = $_SESSION['aq_nome'] ?? ($isAdmin ? 'Admin' : 'Cliente');
    if ($isAdmin) {
        // Notifica o criador
        PushNotification::enviarParaCliente((int)$cham['criado_por'], '💬 Resposta no Chamado', "#{$chamId} {$cham['assunto']}: {$mensagem}", '/aquaiot-v2/dashboard.php', false);
    } else {
        // Notifica admins
        $adminIds = $pdo->query("SELECT id FROM aq_clientes WHERE admin=1 AND ativo=1")->fetchAll(PDO::FETCH_COLUMN);
        foreach ($adminIds as $aid) {
            PushNotification::enviarParaCliente((int)$aid, '💬 Resposta no Chamado', "#{$chamId} {$cham['assunto']}", '/aquaiot-v2/admin.php', false);
        }
    }

    json_out(['ok' => true]);
}

// ── ALTERAR STATUS (admin) ────────────────────────────────────────────────────
if ($action === 'chamado_status') {
    require_admin();
    $pdo    = db();
    $chamId = (int)($input['chamado_id'] ?? 0);
    $status = $input['status']        ?? '';
    $respId = (int)($input['responsavel_id'] ?? 0) ?: null;

    $validos = ['aberto', 'em_andamento', 'aguardando', 'resolvido', 'fechado'];
    if (!$chamId || !in_array($status, $validos)) json_out(['error' => 'Dados inválidos'], 400);

    $stC = $pdo->prepare('SELECT * FROM aq_chamados WHERE id = ?');
    $stC->execute([$chamId]);
    $cham = $stC->fetch(PDO::FETCH_ASSOC);
    if (!$cham) json_out(['error' => 'Chamado não encontrado'], 404);

    $resolvido = ($status === 'resolvido' || $status === 'fechado') ? 'NOW()' : 'NULL';
    $pdo->prepare("UPDATE aq_chamados SET status = ?, responsavel_id = ?,
        resolvido_em = {$resolvido}, atualizado_em = NOW() WHERE id = ?")
        ->execute([$status, $respId, $chamId]);

    // Push para o criador
    $labels = ['aberto' => 'Aberto', 'em_andamento' => 'Em andamento', 'aguardando' => 'Aguardando', 'resolvido' => '✅ Resolvido', 'fechado' => 'Fechado'];
    require_once __DIR__ . '/../../lib/PushNotification.php';
    PushNotification::enviarParaCliente((int)$cham['criado_por'], '🎫 Chamado Atualizado',
        "#{$chamId} {$cham['assunto']} — {$labels[$status]}", '/aquaiot-v2/dashboard.php', false);

    json_out(['ok' => true]);
}

// ── STATS (admin) ─────────────────────────────────────────────────────────────
if ($action === 'chamado_stats') {
    require_admin();
    $pdo = db();
    $row = $pdo->query("SELECT
        COUNT(*) AS total,
        SUM(status='aberto') AS aberto,
        SUM(status='em_andamento') AS em_andamento,
        SUM(status='aguardando') AS aguardando,
        SUM(status='resolvido' OR status='fechado') AS resolvido,
        SUM(prioridade='urgente' AND status NOT IN ('resolvido','fechado')) AS urgente,
        ROUND(AVG(TIMESTAMPDIFF(HOUR, criado_em, COALESCE(resolvido_em, NOW()))),1) AS avg_resolucao_h
        FROM aq_chamados")->fetch(PDO::FETCH_ASSOC);
    json_out(['ok' => true] + ($row ?: []));
}

// ── MARCAR ALERTA COMO VISUALIZADO (A10) ────────────────────────────────────
if ($action === 'chamado_alerta_visualizar') {
    require_admin();
    $pdo     = db();
    $alertId = (int)($input['alerta_id'] ?? 0);
    if (!$alertId) json_out(['error' => 'ID inválido'], 400);
    $pdo->prepare('UPDATE aq_alertas_disparados SET visualizado_em = NOW() WHERE id = ? AND visualizado_em IS NULL')
        ->execute([$alertId]);
    json_out(['ok' => true]);
}
