<?php
/**
 * AquaIOT — API: Dashboard Layout (drag & drop + múltiplas visualizações)
 * Actions: dashboard_layout_save, dashboard_layout_load, dashboard_layout_list,
 *          dashboard_layout_delete, dashboard_layout_reset
 */

// ── helpers ───────────────────────────────────────────────────────────────────
function _dlSanitizeTela(string $raw): string {
    return preg_replace('/[^a-z0-9_]/', '', $raw);
}
function _dlSanitizeNome(string $raw): string {
    $s = trim($raw);
    $s = preg_replace('/[^\p{L}\p{N} _\-\.]/u', '', $s);
    return mb_substr($s, 0, 60);
}

// ── dashboard_layout_save ─────────────────────────────────────────────────────
if ($action === 'dashboard_layout_save') {
    $user     = session_cliente();
    $tela     = _dlSanitizeTela($input['tela'] ?? '');
    $nomeRaw  = $input['nome_view'] ?? '_default';
    $nome     = $nomeRaw === '_default' ? '_default' : _dlSanitizeNome($nomeRaw);
    if (!$nome) $nome = '_default';
    $json     = $input['layout'] ?? null;

    if (!$tela || !is_array($json)) json_out(['error' => 'Parâmetros inválidos'], 400);

    $jsonStr = json_encode($json, JSON_UNESCAPED_UNICODE);
    db()->prepare('
        INSERT INTO aq_dashboard_layouts (cliente_id, tela, nome_view, layout_json)
        VALUES (?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE layout_json = VALUES(layout_json), atualizado_em = NOW()
    ')->execute([$user['id'], $tela, $nome, $jsonStr]);

    json_out(['ok' => true, 'nome_view' => $nome]);
}

// ── dashboard_layout_load ─────────────────────────────────────────────────────
if ($action === 'dashboard_layout_load') {
    $user = session_cliente();
    $tela = _dlSanitizeTela($_GET['tela'] ?? $input['tela'] ?? '');
    $nome = ($_GET['nome_view'] ?? $input['nome_view'] ?? '_default') ?: '_default';
    if (!$tela) json_out(['layout' => null]);

    $st = db()->prepare('SELECT layout_json FROM aq_dashboard_layouts WHERE cliente_id = ? AND tela = ? AND nome_view = ?');
    $st->execute([$user['id'], $tela, $nome]);
    $row = $st->fetch(PDO::FETCH_ASSOC);

    json_out(['layout' => $row ? json_decode($row['layout_json'], true) : null]);
}

// ── dashboard_layout_list ─────────────────────────────────────────────────────
if ($action === 'dashboard_layout_list') {
    $user = session_cliente();
    $tela = _dlSanitizeTela($_GET['tela'] ?? $input['tela'] ?? '');
    if (!$tela) json_out(['views' => []]);

    $st = db()->prepare('
        SELECT nome_view, atualizado_em
        FROM aq_dashboard_layouts
        WHERE cliente_id = ? AND tela = ?
        ORDER BY FIELD(nome_view, \'_default\') DESC, atualizado_em ASC
    ');
    $st->execute([$user['id'], $tela]);
    $rows = $st->fetchAll(PDO::FETCH_ASSOC);

    json_out(['views' => array_column($rows, 'nome_view')]);
}

// ── dashboard_layout_delete ───────────────────────────────────────────────────
if ($action === 'dashboard_layout_delete') {
    $user = session_cliente();
    $tela = _dlSanitizeTela($input['tela'] ?? '');
    $nome = trim($input['nome_view'] ?? '');

    if (!$tela || !$nome || $nome === '_default') {
        json_out(['error' => 'A visualização padrão não pode ser excluída'], 400);
    }

    db()->prepare('DELETE FROM aq_dashboard_layouts WHERE cliente_id = ? AND tela = ? AND nome_view = ?')
        ->execute([$user['id'], $tela, $nome]);

    json_out(['ok' => true]);
}

// ── dashboard_layout_reset ────────────────────────────────────────────────────
if ($action === 'dashboard_layout_reset') {
    $user = session_cliente();
    $tela = _dlSanitizeTela($input['tela'] ?? '');
    $nome = trim($input['nome_view'] ?? '_default');
    if (!$tela) json_out(['ok' => true]);

    db()->prepare('DELETE FROM aq_dashboard_layouts WHERE cliente_id = ? AND tela = ? AND nome_view = ?')
        ->execute([$user['id'], $tela, $nome]);

    json_out(['ok' => true]);
}
