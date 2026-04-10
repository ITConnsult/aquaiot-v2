<?php
// ── LOG DE AUDITORIA ──────────────────────────────────────────────────────
if ($action === 'admin_auditoria') {
    require_admin();
    $limit  = min(200, max(10, intval($_GET['limit']  ?? 50)));
    $offset = max(0, intval($_GET['offset'] ?? 0));
    $filtro = trim($_GET['filtro'] ?? '');

    $where = $filtro ? 'WHERE acao LIKE ? OR admin_nome LIKE ? OR alvo_nome LIKE ?' : '';
    $params = $filtro ? ["%$filtro%", "%$filtro%", "%$filtro%"] : [];

    $total = db()->prepare("SELECT COUNT(*) FROM aq_auditoria $where");
    $total->execute($params);
    $count = (int)$total->fetchColumn();

    $rows = db()->prepare("SELECT id, criado_em, admin_nome, acao, alvo_tipo, alvo_id, alvo_nome, ip FROM aq_auditoria $where ORDER BY criado_em DESC LIMIT ? OFFSET ?");
    $rows->execute([...$params, $limit, $offset]);

    json_out(['total' => $count, 'logs' => $rows->fetchAll()]);
}