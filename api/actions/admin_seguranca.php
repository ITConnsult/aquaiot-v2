<?php
// ── SEGURANÇA — Rate Limit ─────────────────────────────────────────────────────
if ($action === 'admin_rl_list') {
    require_admin();
    $rows = db()->query("SELECT chave, token, expira_em FROM aq_config WHERE chave LIKE 'rl_%' AND expira_em > NOW() ORDER BY expira_em ASC")->fetchAll();
    $bloqueios = array_map(function($r) {
        $d = json_decode($r['token'], true) ?? [];
        return [
            'chave'    => $r['chave'],
            'ip'       => $d['ip']    ?? '—',
            'tentativas' => $d['n']   ?? 0,
            'desde'    => $d['desde'] ?? null,
            'expira_em'=> $r['expira_em'],
        ];
    }, $rows);
    json_out(['bloqueios' => $bloqueios]);
}

if ($action === 'admin_rl_unblock') {
    require_admin();
    $chave = trim($input['chave'] ?? '');
    if (!$chave || strpos($chave, 'rl_') !== 0) json_out(['error' => 'Chave inválida'], 400);
    db()->prepare('DELETE FROM aq_config WHERE chave = ?')->execute([$chave]);
    json_out(['ok' => true]);
}

if ($action === 'admin_rl_unblock_all') {
    require_admin();
    db()->exec("DELETE FROM aq_config WHERE chave LIKE 'rl_%'");
    json_out(['ok' => true]);
}
