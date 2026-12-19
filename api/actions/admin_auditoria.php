<?php
// ── LOG DE AUDITORIA ──────────────────────────────────────────────────────
if ($action === 'admin_auditoria') {
    require_admin();
    $limit  = min(200, max(10, intval($_GET['limit']  ?? 50)));
    $offset = max(0, intval($_GET['offset'] ?? 0));
    $filtro = trim($_GET['filtro'] ?? '');
    $resultado = (string) ($_GET['resultado'] ?? '');
    $de  = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($_GET['de'] ?? '')) ? $_GET['de'] : '';
    $ate = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($_GET['ate'] ?? '')) ? $_GET['ate'] : '';
    aquaiot_audit_schema(db());

    $cond = []; $params = [];
    if ($filtro !== '') {
        $cond[] = '(acao LIKE ? OR admin_nome LIKE ? OR alvo_nome LIKE ? OR ip LIKE ?)';
        array_push($params, "%$filtro%", "%$filtro%", "%$filtro%", "%$filtro%");
    }
    if (in_array($resultado, ['ok', 'falhou', 'negado'], true)) {
        $cond[] = 'resultado = ?';
        $params[] = $resultado;
    }
    if ($de !== '') { $cond[] = 'criado_em >= ?'; $params[] = $de . ' 00:00:00'; }
    if ($ate !== '') { $cond[] = 'criado_em <= ?'; $params[] = $ate . ' 23:59:59'; }
    $where = $cond ? 'WHERE ' . implode(' AND ', $cond) : '';

    $total = db()->prepare("SELECT COUNT(*) FROM aq_auditoria $where");
    $total->execute($params);
    $count = (int)$total->fetchColumn();

    $rows = db()->prepare("SELECT id, criado_em, admin_id, admin_nome, conta_id, acao, resultado, alvo_tipo, alvo_id, alvo_nome, detalhes, mudancas, ip, origem, user_agent FROM aq_auditoria $where ORDER BY id DESC LIMIT ? OFFSET ?");
    $rows->execute([...$params, $limit, $offset]);
    $logs = $rows->fetchAll(PDO::FETCH_ASSOC);
    foreach ($logs as &$l) {
        $l['detalhes'] = $l['detalhes'] ? json_decode($l['detalhes'], true) : null;
        $l['mudancas'] = $l['mudancas'] ? json_decode($l['mudancas'], true) : null;
    }
    unset($l);

    json_out(['total' => $count, 'logs' => $logs]);
}